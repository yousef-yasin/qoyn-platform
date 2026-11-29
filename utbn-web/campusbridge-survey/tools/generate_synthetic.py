"""Generate 200 SYNTHETIC CampusBridge survey responses.

Usage:  python tools/generate_synthetic.py [--seed 2076] [--n 200]
Output: data/synthetic_responses.csv   (UTF-8 with BOM, opens correctly in Excel)
        data/synthetic_responses.js    (same rows, for the dashboard on file://)

These are NOT real answers. Each row records the persona that produced it and
the evidence IDs (tools/evidence.py) behind that persona.
"""
import argparse
import csv
import io
import json
import math
import os
import random
from datetime import datetime, timedelta

from evidence import PERSONAS, SUGGESTIONS

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def load_survey():
    with open(os.path.join(ROOT, "js", "questions.js"), encoding="utf-8") as f:
        src = f.read()
    start = src.index("window.CB_SURVEY =") + len("window.CB_SURVEY =")
    body = src[start:].strip().rstrip(";").strip()
    return json.loads(body)


def uniq(seq):
    out = []
    for x in seq:
        if x not in out:
            out.append(x)
    return out


def columns(S):
    """Must match columns() in js/core.js."""
    g = S["groups"]
    problems = uniq([p["code"] for p in g["hearing"]["problems"] + g["visual"]["problems"]])
    features = [f["code"] for f in g["hearing"]["features"] + g["visual"]["features"]]
    cols = ["response_id", "submitted_at", "data_type", "persona", "evidence_refs",
            "disability_type", "severity", "lecture_language", "problems"]
    for c in problems:
        cols += ["freq_" + c, "impact_" + c]
    cols += ["comprehension", "current_solutions", "satisfaction", "top_improvement"]
    cols += ["use_" + c for c in features]
    cols += ["likelihood", "top_features", "concerns", "suggestion"]
    return cols


def clamp(x, lo, hi):
    return max(lo, min(hi, x))


def logit(p):
    p = clamp(p, 0.001, 0.999)
    return math.log(p / (1 - p))


def sigmoid(x):
    return 1 / (1 + math.exp(-x))


def weighted_choice(rng, weights):
    keys = list(weights)
    return rng.choices(keys, weights=[weights[k] for k in keys], k=1)[0]


# per-problem offsets: how often / how badly a problem hits when present
PROBLEM_WEIGHT = {
    "follow_speech": .35, "no_interpreter": .45, "notes": .15, "terms": .1, "noise": .05,
    "discussion": .0, "no_review": -.15, "announcements": -.25,
    "slides_inaccessible": .4, "deictic": .2, "late_files": .15, "board": .2,
    "charts_math": .35, "small_font": .1,
}


def make_row(rng, S, pid, P, idx, start, span_days):
    g = P["group"]
    grp = S["groups"][g]
    d = P["difficulty"] + rng.gauss(0, 0.55)       # latent severity of lecture barriers
    tech = rng.gauss(0, 1)                         # latent technology affinity
    skeptic = rng.random() < 0.09                  # ~9% generally sceptical of new tools

    lang = weighted_choice(rng, {"ar": .42, "en": .18, "mixed": .40})

    # problems (logit shifted by latent difficulty)
    probs = {}
    for p in grp["problems"]:
        c = p["code"]
        probs[c] = sigmoid(logit(P["problems"][c]) + 0.9 * (d - P["difficulty"]))
    if lang == "en":   # specialised terms harder when teaching language is not native
        for c in ("terms",):
            if c in probs:
                probs[c] = clamp(probs[c] + .12, 0, .97)
    selected = [c for c, pr in probs.items() if rng.random() < pr]
    if not selected:
        selected = [max(probs, key=lambda c: probs[c] + rng.random() * .2)]

    row = {k: "" for k in columns(S)}
    ratings = {}
    for c in selected:
        w = PROBLEM_WEIGHT.get(c, 0)
        freq = round(clamp(2.5 + 0.75 * d + w + rng.gauss(0, 0.75), 1, 4))
        impact = round(clamp(2.7 + 0.8 * d + 0.45 * (freq - 2.5) + w + rng.gauss(0, 0.7), 1, 5))
        ratings[c] = (freq, impact)
        row["freq_" + c] = str(freq)
        row["impact_" + c] = str(impact)

    # comprehension bucket
    cs = P["comp"] - 0.6 * (d - P["difficulty"]) - 0.06 * (len(selected) - 4) + rng.gauss(0, 0.55)
    comp = "lt25" if cs < 1.5 else "25_50" if cs < 2.5 else "50_75" if cs < 3.4 else "gt75"

    # current solutions
    sol = []
    for s in grp["solutions"]:
        c = s["code"]
        if c == "none":
            continue
        pr = P["solutions"].get(c, 0)
        if c in ("stt_app", "ocr_app", "screen_reader"):
            pr = sigmoid(logit(pr) + 0.5 * tech) if pr > 0 else 0
        if rng.random() < pr:
            sol.append(c)
    if not sol:
        sol = ["none"]

    sat = round(clamp(P["sat"] - 0.45 * (d - P["difficulty"]) + rng.gauss(0, 0.8) - (0.4 if sol == ["none"] else 0), 1, 5))

    improve = dict(P["improve"])
    if "no_interpreter" in selected and "interpreters" in improve:
        improve["interpreters"] *= 1.6
    top_improvement = weighted_choice(rng, improve)

    # feature usefulness
    use = {}
    for f in grp["features"]:
        c = f["code"]
        m = P["features"][c] + 0.3 * tech + 0.25 * (d - P["difficulty"]) - (1.1 if skeptic else 0)
        if c == "tts" and "screen_reader" in sol:
            m -= 0.45       # already covered by their screen reader
        if c in ("live_captions", "synced_display") and "noise" in selected:
            m += 0.2
        use[c] = round(clamp(m + rng.gauss(0, 0.7), 1, 5))

    # concerns
    conc = []
    for item in S["concerns"]:
        c = item["code"]
        if c == "none":
            continue
        pr = P["concerns"].get(c, 0)
        if c == "accuracy" and lang in ("mixed", "en"):
            pr += .12
        if c == "usability" and "screen_reader" in sol:
            pr += .1
        if skeptic:
            pr += .12
        if rng.random() < clamp(pr, 0, .95):
            conc.append(c)
    if not conc:
        conc = ["none"]

    # people adopt a tool for the features they value most -> mean of their top-2 ratings
    best2 = sorted(use.values(), reverse=True)[:2]
    avg = sum(best2) / 2 - 0.35
    ls = avg - 0.12 * (0 if conc == ["none"] else len(conc)) + 0.15 * tech + rng.gauss(0, 0.45)
    likelihood = 5 if ls >= 4.25 else 4 if ls >= 3.55 else 3 if ls >= 2.85 else 2 if ls >= 2.2 else 1

    # top features (1 or 2), weighted by rating
    keys = list(use)
    k = 1 if rng.random() < .12 else 2
    top = []
    pool = {c: math.exp(1.3 * use[c]) for c in keys}
    for _ in range(k):
        c = weighted_choice(rng, pool)
        top.append(c)
        pool.pop(c)

    suggestion = ""
    if rng.random() < (0.55 if likelihood >= 4 else 0.35):
        suggestion = rng.choice(SUGGESTIONS[g])
        if rng.random() < .12:
            other = rng.choice(SUGGESTIONS[g])
            if other != suggestion:
                suggestion += "، و" + other

    ts = start + timedelta(seconds=rng.randint(0, span_days * 86400))
    row.update({
        "response_id": "",
        "submitted_at": ts.strftime("%Y-%m-%d %H:%M"),
        "data_type": "synthetic",
        "persona": pid,
        "evidence_refs": "|".join(P["refs"]),
        "disability_type": g,
        "severity": P["severity"],
        "lecture_language": lang,
        "problems": "|".join(selected),
        "comprehension": comp,
        "current_solutions": "|".join(sol),
        "satisfaction": str(sat),
        "top_improvement": top_improvement,
        "likelihood": str(likelihood),
        "top_features": "|".join(top),
        "concerns": "|".join(conc),
        "suggestion": suggestion,
    })
    for c, v in use.items():
        row["use_" + c] = str(v)
    return row


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--seed", type=int, default=2076)
    ap.add_argument("--n", type=int, default=200)
    args = ap.parse_args()

    S = load_survey()
    rng = random.Random(args.seed)
    total = sum(p["n"] for p in PERSONAS.values())
    plan = []
    for pid, P in PERSONAS.items():
        plan += [pid] * round(P["n"] * args.n / total)
    while len(plan) < args.n:
        plan.append(rng.choice(list(PERSONAS)))
    plan = plan[:args.n]
    rng.shuffle(plan)

    start = datetime(2026, 10, 4, 8, 0)
    rows = [make_row(rng, S, pid, PERSONAS[pid], i, start, 36) for i, pid in enumerate(plan)]
    rows.sort(key=lambda r: r["submitted_at"])
    for i, r in enumerate(rows, 1):
        r["response_id"] = "SYN-%04d" % i

    cols = columns(S)
    os.makedirs(os.path.join(ROOT, "data"), exist_ok=True)
    buf = io.StringIO()
    w = csv.DictWriter(buf, fieldnames=cols, lineterminator="\r\n")
    w.writeheader()
    w.writerows(rows)
    with open(os.path.join(ROOT, "data", "synthetic_responses.csv"), "w", encoding="utf-8-sig", newline="") as f:
        f.write(buf.getvalue())
    with open(os.path.join(ROOT, "data", "synthetic_responses.js"), "w", encoding="utf-8") as f:
        f.write("/* AUTO-GENERATED by tools/generate_synthetic.py - SYNTHETIC data, not real responses. */\n")
        f.write("window.CB_SYNTHETIC = " + json.dumps(rows, ensure_ascii=False) + ";\n")

    by = {}
    for r in rows:
        by[r["disability_type"]] = by.get(r["disability_type"], 0) + 1
    print("wrote %d rows %s (seed=%d)" % (len(rows), by, args.seed))


if __name__ == "__main__":
    main()
