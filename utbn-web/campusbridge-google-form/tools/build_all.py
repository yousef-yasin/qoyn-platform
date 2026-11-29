"""Build every local deliverable from form_spec.json.

Usage:  python tools/build_all.py
Writes:
  apps_script/Code.gs                                  (paste into script.google.com)
  data/archive/CampusBridge_synthetic_pool_200.csv     (SYNTHETIC generation pool, archived)
  data/CampusBridge_synthetic_responses_57.csv         (SYNTHETIC - 57-row representative subset, SYN-0001..SYN-0057)
  data/archive/synthetic_57_id_mapping.csv             (new id -> pool id)
  data/CampusBridge_real_responses_TEMPLATE.csv        (header-only, same columns as the Google Sheet)
  docs/CampusBridge_Form_Questions.pdf
  docs/CampusBridge_Sources_and_Assumptions.pdf (+ .md)
"""
import csv
import html
import io
import json
import math
import os
import random
import subprocess
import sys
from collections import Counter
from datetime import datetime, timedelta
from statistics import mean

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from personas import OTHER, PERSONAS, SUGGESTIONS  # noqa: E402
from sources import SOURCES  # noqa: E402

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SEED = 2076
N = 200
e = html.escape


# ---------------------------------------------------------------- spec
def load_spec():
    with open(os.path.join(ROOT, "form_spec.json"), encoding="utf-8") as f:
        spec = json.load(f)
    titles = [q["title"] for s in spec["sections"] for q in s["items"]]
    assert len(titles) == len(set(titles)), "question titles must be unique (they become sheet columns)"
    ids = {s["id"] for s in spec["sections"]}
    for q in spec["sections"][0]["items"]:
        if q["type"] == "branch":
            assert all(c["goto"] in ids for c in q["choices"])
    return spec


def items(spec):
    return [q for s in spec["sections"] for q in s["items"]]


def sheet_columns(spec):
    """Exactly how Google Forms lays out the linked sheet: Timestamp, then items in form order,
    one column per grid row as 'Title [Row]'."""
    cols = ["Timestamp"]
    for q in items(spec):
        if q["type"] == "grid":
            cols += ["%s [%s]" % (q["title"], r) for r in q["rows"]]
        else:
            cols.append(q["title"])
    return cols


# ---------------------------------------------------------------- synthetic data
def clamp(x, lo, hi):
    return max(lo, min(hi, x))


def logit(p):
    p = clamp(p, 0.001, 0.999)
    return math.log(p / (1 - p))


def sig(x):
    return 1 / (1 + math.exp(-x))


def wchoice(rng, labels, weights):
    return rng.choices(labels, weights=weights, k=1)[0]


def q_by_id(spec):
    return {q["id"]: q for q in items(spec)}


def gen_row(rng, spec, pid, P):
    Q = q_by_id(spec)
    g = P["group"]
    p = "h_" if g == "hearing" else "v_"
    d = P["lat"] + rng.gauss(0, 0.55)
    dd = d - P["lat"]
    tech = rng.gauss(0, 1)
    skeptic = rng.random() < 0.09
    row = {}

    if "respondent_role" in Q:  # v2: synthetic rows are modelled as the student answering for themself
        row[Q["respondent_role"]["title"]] = Q["respondent_role"]["choices"][0]
    branch = Q["disability_type"]
    row[branch["title"]] = next(c["label"] for c in branch["choices"] if c["code"] == g)
    row[Q["study_year"]["title"]] = wchoice(rng, Q["study_year"]["choices"], [22, 25, 24, 24, 5])
    lang = wchoice(rng, Q["lecture_language"]["choices"], [42, 18, 40])
    row[Q["lecture_language"]["title"]] = lang
    non_native = lang != "العربية"

    row[Q[p + "severity"]["title"]] = Q[p + "severity"]["choices"][P["severity"]]
    comm_q = Q["h_communication" if g == "hearing" else "v_access_tool"]
    row[comm_q["title"]] = wchoice(rng, comm_q["choices"][:len(P["comm"])], P["comm"])

    fq = Q[p + "frequency"]
    freq = []
    for i, r in enumerate(fq["rows"]):
        m = P["freq"][i] + 0.6 * dd + (0.35 if (non_native and g == "hearing" and i == 1) else 0)
        v = int(round(clamp(m + rng.gauss(0, 0.8), 1, 5)))
        freq.append(v)
        row["%s [%s]" % (fq["title"], r)] = fq["columns"][v - 1]

    iq = Q[p + "impact"]
    for j, r in enumerate(iq["rows"]):
        v = int(round(clamp(P["impact"][j] + 0.6 * dd + rng.gauss(0, 0.7), 1, 5)))
        row["%s [%s]" % (iq["title"], r)] = iq["columns"][v - 1]

    cs = P["comp"] - 0.6 * dd + rng.gauss(0, 0.55)
    cq = Q[p + "comprehension"]
    row[cq["title"]] = cq["choices"][0 if cs < 1.5 else 1 if cs < 2.5 else 2 if cs < 3.4 else 3]

    sq = Q[p + "solutions"]
    chosen = []
    for k, label in enumerate(sq["choices"][:-1]):
        pr = P["sol"][k]
        if pr > 0 and ((g == "hearing" and k == 4) or (g == "visual" and k in (0, 4))):
            pr = sig(logit(pr) + 0.5 * tech)
        if rng.random() < pr:
            chosen.append(label)
    if rng.random() < 0.04:
        chosen.append(rng.choice(OTHER[p + "solutions"]))
    if not chosen:
        chosen = [sq["choices"][-1]]
    row[sq["title"]] = ", ".join(chosen)
    uses_sr = g == "visual" and sq["choices"][0] in chosen

    sat = int(round(clamp(P["sat"] - 0.45 * dd + rng.gauss(0, 0.8) - (0.4 if chosen == [sq["choices"][-1]] else 0), 1, 5)))
    row[Q[p + "satisfaction"]["title"]] = str(sat)

    imq = Q[p + "improvement"]
    w = list(P["improve"])
    if g == "hearing" and freq[5] >= 4:
        w[1] *= 1.6
    row[imq["title"]] = rng.choice(OTHER[p + "improvement"]) if rng.random() < 0.03 else wchoice(rng, imq["choices"], w)

    fu = Q[p + "feature_usefulness"]
    ratings = []
    for k, r in enumerate(fu["rows"]):
        m = P["feat"][k] + 0.3 * tech + 0.25 * dd - (1.1 if skeptic else 0)
        if g == "visual" and k == 1 and uses_sr:
            m -= 0.45
        if g == "hearing" and k in (0, 2) and freq[7] >= 4:
            m += 0.2
        v = int(round(clamp(m + rng.gauss(0, 0.7), 1, 5)))
        ratings.append(v)
        row["%s [%s]" % (fu["title"], r)] = fu["columns"][v - 1]

    cq2 = Q[p + "concerns"]
    conc = []
    for k, label in enumerate(cq2["choices"][:-1]):
        pr = P["conc"][k] + (0.12 if k == 0 and non_native else 0) + (0.12 if skeptic else 0) + (0.1 if k == 5 and uses_sr else 0)
        if rng.random() < clamp(pr, 0, 0.95):
            conc.append(label)
    if rng.random() < 0.02:
        conc.append(OTHER[p + "concerns"][0])
    if not conc:
        conc = [cq2["choices"][-1]]
    row[cq2["title"]] = ", ".join(conc)

    best2 = sorted(ratings, reverse=True)[:2]
    ls = sum(best2) / 2 - 0.35 - 0.12 * (0 if conc == [cq2["choices"][-1]] else len(conc)) + 0.15 * tech + rng.gauss(0, 0.45)
    lq = Q[p + "likelihood"]
    row[lq["title"]] = lq["choices"][0 if ls >= 4.25 else 1 if ls >= 3.55 else 2 if ls >= 2.85 else 3 if ls >= 2.2 else 4]

    tq = Q[p + "top_features"]
    pool = {tq["choices"][k]: math.exp(1.3 * ratings[k]) for k in range(4)}
    top = []
    for _ in range(1 if rng.random() < 0.12 else 2):
        c = wchoice(rng, list(pool), list(pool.values()))
        top.append(c)
        pool.pop(c)
    row[tq["title"]] = ", ".join(c for c in tq["choices"] if c in top)

    sug = ""
    if rng.random() < (0.5 if ls >= 3.55 else 0.3):
        sug = rng.choice(SUGGESTIONS[g])
        if rng.random() < 0.12:
            o = rng.choice(SUGGESTIONS[g])
            if o != sug:
                sug += "، و" + o
    row[Q[p + "suggestions"]["title"]] = sug
    return row


def build_synthetic(spec):
    rng = random.Random(SEED)
    plan = [pid for pid, P in PERSONAS.items() for _ in range(P["n"])]
    assert len(plan) == N, len(plan)
    rng.shuffle(plan)
    start = datetime(2026, 10, 4, 8, 0)
    rows = []
    for pid in plan:
        P = PERSONAS[pid]
        r = gen_row(rng, spec, pid, P)
        r["Timestamp"] = (start + timedelta(seconds=rng.randint(0, 36 * 86400))).strftime("%Y-%m-%d %H:%M:%S")
        r["data_type"] = "SYNTHETIC - بيانات اصطناعية وليست ردوداً حقيقية"
        r["persona"] = pid
        r["evidence_refs"] = "|".join(P["refs"])
        rows.append(r)
    rows.sort(key=lambda r: r["Timestamp"])
    for i, r in enumerate(rows, 1):
        r["synthetic_id"] = "SYN-%04d" % i
    cols = ["synthetic_id", "data_type", "persona", "evidence_refs"] + sheet_columns(spec)
    write_csv(os.path.join(ROOT, "data", "archive", "CampusBridge_synthetic_pool_200.csv"), cols, rows)
    return rows


# ---------------------------------------------------------------- 57-row representative subset
SUBSET = {"hearing": 30, "visual": 27}


def quotas(pool, group, k):
    """Largest-remainder allocation of k rows across the group's personas, proportional to the pool."""
    counts = Counter(r["persona"] for r in pool if PERSONAS[r["persona"]]["group"] == group)
    total = sum(counts.values())
    exact = {p: k * n / total for p, n in counts.items()}
    q = {p: int(math.floor(v)) for p, v in exact.items()}
    for p in sorted(exact, key=lambda p: -(exact[p] - q[p]))[:k - sum(q.values())]:
        q[p] += 1
    return q


def answer_features(spec, rows, group):
    """Categorical features (one per sheet column of the group's questions; checkbox -> one per option)."""
    feats = []
    for s in spec["sections"]:
        if s.get("group") and s["group"] != group:
            continue
        for q in s["items"]:
            if q["type"] == "paragraph":
                continue
            if q["type"] == "grid":
                feats += [("v", "%s [%s]" % (q["title"], r)) for r in q["rows"]]
            elif q["type"] == "checkbox":
                feats += [("c", q["title"], c) for c in q["choices"]]
            else:
                feats.append(("v", q["title"]))

    def vec(r):
        out = []
        for f in feats:
            if f[0] == "v":
                out.append(r[f[1]])
            else:
                out.append(f[2] in [x.strip() for x in r[f[1]].split(", ")])
        return tuple(out)
    return [vec(r) for r in rows]


def distribution_error(vecs_all, vecs_sub):
    """Mean total-variation distance between the subset and the full group, over all features."""
    err = 0.0
    nf = len(vecs_all[0])
    for j in range(nf):
        a = Counter(v[j] for v in vecs_all)
        b = Counter(v[j] for v in vecs_sub)
        keys = set(a) | set(b)
        err += 0.5 * sum(abs(a[x] / len(vecs_all) - b[x] / len(vecs_sub)) for x in keys)
    return err / nf


def select_subset(spec, pool):
    """Stratified by persona, then the most representative + diverse subset (deterministic).
    Once data/archive/synthetic_57_id_mapping.csv exists the selection is frozen and reused."""
    mpath = os.path.join(ROOT, "data", "archive", "synthetic_57_id_mapping.csv")
    if os.path.exists(mpath):
        with open(mpath, encoding="utf-8-sig") as f:
            frozen = [r["pool_id"] for r in csv.DictReader(f)]
        return write_subset(spec, pool, frozen)
    rng = random.Random(SEED + 57)
    chosen = []
    for group, k in SUBSET.items():
        G = [r for r in pool if PERSONAS[r["persona"]]["group"] == group]
        V = dict(zip((r["synthetic_id"] for r in G), answer_features(spec, G, group)))
        allv = list(V.values())
        q = quotas(pool, group, k)
        by_p = {p: [r["synthetic_id"] for r in G if r["persona"] == p] for p in q}

        def score(ids):
            sub = [V[i] for i in ids]
            ham = [sum(x != y for x, y in zip(sub[i], sub[j])) for i in range(len(sub)) for j in range(i + 1, len(sub))]
            # representativeness first; small bonus for spread, penalty for near-duplicates
            return distribution_error(allv, sub) - 0.0005 * mean(ham) + 0.01 * sum(h < 8 for h in ham)

        best, best_s = None, None
        for _ in range(300):
            ids = [i for p in sorted(q) for i in rng.sample(by_p[p], q[p])]
            s = score(ids)
            if best_s is None or s < best_s:
                best, best_s = ids, s
        improved = True
        while improved:  # swap within persona while it improves
            improved = False
            for pos in range(len(best)):
                p = next(r["persona"] for r in G if r["synthetic_id"] == best[pos])
                for cand in by_p[p]:
                    if cand in best:
                        continue
                    trial = best[:pos] + [cand] + best[pos + 1:]
                    s = score(trial)
                    if s < best_s - 1e-12:
                        best, best_s, improved = trial, s, True
        chosen += best
    return write_subset(spec, pool, chosen)


def write_subset(spec, pool, chosen):
    keep = set(chosen)
    assert len(keep) == sum(SUBSET.values()) and keep <= {r["synthetic_id"] for r in pool}
    rows = [dict(r) for r in pool if r["synthetic_id"] in keep]  # keep the pool's chronological order
    mapping = []
    for i, r in enumerate(rows, 1):
        mapping.append({"synthetic_id": "SYN-%04d" % i, "pool_id": r["synthetic_id"], "persona": r["persona"]})
        r["synthetic_id"] = "SYN-%04d" % i
    log = []
    for r in rows:
        log += repair_row(spec, r)
    log += dedupe_free_text(spec, rows)
    cols = ["synthetic_id", "data_type", "persona", "evidence_refs"] + sheet_columns(spec)
    write_csv(os.path.join(ROOT, "data", "CampusBridge_synthetic_responses_57.csv"), cols, rows)
    write_csv(os.path.join(ROOT, "data", "archive", "synthetic_57_id_mapping.csv"), ["synthetic_id", "pool_id", "persona"], mapping)
    write_csv(os.path.join(ROOT, "data", "archive", "synthetic_57_repair_log.csv"), ["synthetic_id", "rule", "question", "before", "after"], log)
    return rows


# ---------------------------------------------------------------- consistency repair of the 57 (deterministic, no RNG)
# The generator samples some related answers independently; these rules remove the resulting contradictions.
# Only the cells a rule names are changed; every change is logged in data/archive/synthetic_57_repair_log.csv.
H_PRIMARY_TO_SOLUTION = {"لغة الإشارة": "مترجم لغة إشارة", "قراءة الشفاه": "قراءة الشفاه",
                         "السمع بمساعدة سماعة طبية أو زراعة قوقعة": "سماعة طبية أو زراعة قوقعة"}
V_PRIMARY_TO_SOLUTION = {"قارئ الشاشة": "قارئ شاشة على الحاسوب أو الهاتف", "تكبير الشاشة أو عدسة مكبرة": "تكبير الشاشة أو عدسة مكبرة",
                         "برايل": "برايل", "مساعدة شخص آخر (زميل أو متطوع)": "زميل أو متطوع يقرأ للطالب"}
REPAIR_RULES = {
    "R1": "الكفيف لا يستخدم تكبير الشاشة/العدسة المكبرة: يُحذف من الحلول",
    "R2": "«الاستماع للشرح فقط» كوسيلة أساسية لا يتسق مع أداة وصول ضمن الحلول: تصبح الوسيلة الأساسية أداة الوصول المذكورة (قارئ الشاشة، ثم التكبير لغير الكفيف، ثم برايل، ثم الزميل/المتطوع)",
    "R3": "الوسيلة الأساسية للتواصل/الوصول تُضاف إلى الحلول المستخدمة إن لم تكن مذكورة",
    "R4": "«الاعتماد على السلايدات والكتاب فقط» يُحذف إذا اختار المستجيب حلولاً أخرى (كلمة «فقط» تناقضها)",
    "R5": "«لا يستخدم أي حل» / «لا توجد مخاوف» لا يُجمعان مع خيارات أخرى",
    "R6": "من يستخدم مترجم لغة إشارة لا يكون «عدم توفر مترجم عند الحاجة» عنده «دائماً»: يصبح «غالباً»",
    "R7": "نسبة الفهم تتسق مع «التأثير على فهم الطالب للمادة»: فهم >75% ⇒ التأثير ≤ «تأثير متوسط»؛ فهم <25% ⇒ التأثير ≥ «تأثير متوسط»",
    "R8": "«الأكثر فائدة» هي الميزات الأعلى تقييماً (بنفس عدد الاختيارات الأصلي، ويُحتفظ بالاختيار الأصلي عند التساوي)؛ وإذا كانت كل الميزات «غير مفيدة/قليلة الفائدة» تكون الإجابة «لا توجد ميزة مفيدة للطالب» وحدها",
    "B": "النص الحر: كل جملة اقتراح تبقى عند أول مستجيب فقط داخل المسار؛ التكرار الحرفي يُحذف ولا يُستبدل (يبقى السؤال الاختياري فارغاً إن لم يبقَ شيء)",
}


def _split(v):
    return [x.strip() for x in v.split(", ")] if v else []


def repair_row(spec, r):
    Q = q_by_id(spec)
    g = "hearing" if r[Q["disability_type"]["title"]] == Q["disability_type"]["choices"][0]["label"] else "visual"
    p = "h_" if g == "hearing" else "v_"
    log = []

    def setv(rule, title, new):
        if r[title] != new:
            log.append({"synthetic_id": r["synthetic_id"], "rule": rule, "question": title, "before": r[title], "after": new})
            r[title] = new

    sq = Q[p + "solutions"]
    none_sol = sq["choices"][-1]
    sol = _split(r[sq["title"]])

    def order(lst):  # form choice order, "Other" texts at the end
        return [c for c in sq["choices"] if c in lst] + [x for x in lst if x not in sq["choices"]]

    if g == "visual":
        blind = r[Q["v_severity"]["title"]] == Q["v_severity"]["choices"][0]
        mag = "تكبير الشاشة أو عدسة مكبرة"
        if blind and mag in sol:                                                           # R1
            sol = [x for x in sol if x != mag]
            setv("R1", sq["title"], ", ".join(order(sol)) if sol else none_sol)
        acc_q = Q["v_access_tool"]
        if r[acc_q["title"]] == "الاستماع للشرح فقط":                                      # R2
            for prim in ("قارئ الشاشة", mag, "برايل", "مساعدة شخص آخر (زميل أو متطوع)"):
                if prim == mag and blind:
                    continue
                if V_PRIMARY_TO_SOLUTION[prim] in sol:
                    setv("R2", acc_q["title"], prim)
                    break
        need = V_PRIMARY_TO_SOLUTION.get(r[acc_q["title"]])
    else:
        need = H_PRIMARY_TO_SOLUTION.get(r[Q["h_communication"]["title"]])
    sol = [x for x in _split(r[sq["title"]]) if x != none_sol]
    if need and need not in sol:                                                           # R3
        sol.append(need)
        setv("R3", sq["title"], ", ".join(order(sol)))
    only = "الاعتماد على السلايدات والكتاب فقط"
    sol = _split(r[sq["title"]])
    if only in sol and len([x for x in sol if x != only]) >= 1:                             # R4
        sol = [x for x in sol if x != only]
        setv("R4", sq["title"], ", ".join(order(sol)))
    for qid in (p + "solutions", p + "concerns"):                                          # R5
        q = Q[qid]
        v = _split(r[q["title"]])
        if q["choices"][-1] in v and len(v) > 1:
            setv("R5", q["title"], ", ".join(x for x in v if x != q["choices"][-1]))
    if g == "hearing" and "مترجم لغة إشارة" in _split(r[sq["title"]]):                       # R6
        fq = Q["h_frequency"]
        key = "%s [%s]" % (fq["title"], fq["rows"][5])
        if r[key] == fq["columns"][4]:
            setv("R6", key, fq["columns"][3])
    cq, iq = Q[p + "comprehension"], Q[p + "impact"]                                      # R7
    comp = cq["choices"].index(r[cq["title"]])
    key = "%s [%s]" % (iq["title"], iq["rows"][0])
    imp = iq["columns"].index(r[key])
    if comp == 3 and imp > 2:
        setv("R7", key, iq["columns"][2])
    if comp == 0 and imp < 2:
        setv("R7", key, iq["columns"][2])
    fu, tq = Q[p + "feature_usefulness"], Q[p + "top_features"]                           # R8
    ratings = [fu["columns"].index(r["%s [%s]" % (fu["title"], w)]) + 1 for w in fu["rows"]]
    chosen = [c for c in _split(r[tq["title"]]) if c in tq["choices"][:len(ratings)]]
    if max(ratings) <= 2:
        new = [tq["choices"][-1]]
    else:
        k = max(1, len(chosen))
        rank = sorted(range(len(ratings)), key=lambda i: (-ratings[i], 0 if tq["choices"][i] in chosen else 1, i))
        pick = set(rank[:k])
        new = [tq["choices"][i] for i in range(len(ratings)) if i in pick]
    setv("R8", tq["title"], ", ".join(new))
    return log


def dedupe_free_text(spec, rows):
    Q = q_by_id(spec)
    log = []
    for qid in ("h_suggestions", "v_suggestions"):
        title = Q[qid]["title"]
        seen = set()
        for r in rows:                                   # rows are in synthetic-id order
            v = r.get(title, "")
            if not v:
                continue
            parts = [x.strip() for x in v.replace("، و", "\n").split("\n") if x.strip()]
            keep = [x for x in parts if x not in seen]
            seen.update(parts)
            new = "، و".join(keep)
            if new != v:
                log.append({"synthetic_id": r["synthetic_id"], "rule": "B", "question": title, "before": v, "after": new})
                r[title] = new
    return log


def write_csv(path, cols, rows):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    buf = io.StringIO()
    w = csv.DictWriter(buf, fieldnames=cols, lineterminator="\r\n", extrasaction="raise")
    w.writeheader()
    for r in rows:
        w.writerow({c: r.get(c, "") for c in cols})
    with open(path, "w", encoding="utf-8-sig", newline="") as f:
        f.write(buf.getvalue())


# ---------------------------------------------------------------- Apps Script
def build_apps_script(spec):
    tpl = open(os.path.join(ROOT, "apps_script", "Code.template.gs"), encoding="utf-8").read()
    out = tpl.replace("__SPEC__", json.dumps(spec, ensure_ascii=False, indent=1))
    with open(os.path.join(ROOT, "apps_script", "Code.gs"), "w", encoding="utf-8") as f:
        f.write(out)


# ---------------------------------------------------------------- documents
CSS = """
@page { size: A4; margin: 16mm 14mm; }
body { font-family: "IBM Plex Sans Arabic", "Segoe UI", Tahoma, Arial, sans-serif; color: #0f1b24; font-size: 10.5pt; line-height: 1.65; margin: 0; }
h1 { font-size: 18pt; margin: 0 0 4px; color: #0b6e75; }
h2 { font-size: 13.5pt; margin: 20px 0 8px; padding-bottom: 4px; border-bottom: 2px solid #0b6e75; break-after: avoid; }
.sub { color: #44535f; margin: 0 0 10px; }
.box { border: 1px solid #d7dee4; border-radius: 8px; padding: 10px 12px; margin: 10px 0; background: #f6f9fa; break-inside: avoid; white-space: pre-line; }
.warn { background: #fff4e0; border-color: #c98500; white-space: normal; }
.q { border: 1px solid #d7dee4; border-radius: 8px; padding: 9px 12px; margin: 8px 0; break-inside: avoid; }
.n { display: inline-block; min-width: 24px; height: 22px; border-radius: 6px; background: #0b6e75; color: #fff; text-align: center; font-weight: 700; font-size: 9pt; line-height: 22px; margin-inline-end: 6px; padding: 0 5px; }
.t { font-weight: 700; } .meta { color: #6b7883; font-size: 8.5pt; }
ul { margin: 6px 0 0; padding-inline-start: 22px; }
table { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 9pt; }
th, td { border: 1px solid #d7dee4; padding: 5px 7px; text-align: start; vertical-align: top; }
th { background: #eef2f5; }
.flow { display: flex; gap: 6px; flex-wrap: wrap; margin: 8px 0; }
.flow div { flex: 1; min-width: 110px; border: 1px solid #0b6e75; border-radius: 8px; padding: 6px 8px; font-size: 9pt; text-align: center; background: #e1f1f2; }
.h { color: #2a78d6; font-weight: 700; } .v { color: #c4501f; font-weight: 700; }
.small { font-size: 8.5pt; color: #44535f; }
a { color: #0b6e75; word-break: break-all; }
"""

TYPE_AR = {"branch": "اختيار من متعدد (يحدد القسم التالي)", "mc": "اختيار من متعدد", "checkbox": "مربعات اختيار",
           "grid": "شبكة اختيار من متعدد", "scale": "مقياس خطي", "paragraph": "فقرة (نص حر)"}


def page(title, body):
    return ("<!doctype html><html lang='ar' dir='rtl'><head><meta charset='utf-8'><title>%s</title>"
            "<link href='https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap' rel='stylesheet'>"
            "<style>%s</style></head><body>%s</body></html>") % (e(title), CSS, body)


def questions_html(spec):
    secs = spec["sections"]
    title_of = {s["id"]: s["title"] for s in secs}
    out = ["<h1>%s</h1><p class='sub'>نموذج Google Forms — مشروع التخرج CampusBridge · جميع الأسئلة والخيارات والأقسام</p>" % e(spec["title"])]
    out.append("<h2>مقدمة النموذج</h2><div class='box'>%s</div>" % e(spec["description"]))
    out.append("<h2>هيكل الأقسام والتفرع</h2><div class='flow'><div>القسم 1: معلومات عامة</div>"
               "<div><span class='h'>سمعية</span> ← القسم 2 ثم 3 ← إرسال</div><div><span class='v'>بصرية</span> ← القسم 4 ثم 5 ← إرسال</div></div>"
               "<p class='small'>يحدد السؤال الأول القسم التالي. بعد القسم 3 يُرسَل النموذج مباشرة، فلا يرى طالب الإعاقة السمعية أسئلة الإعاقة البصرية والعكس. "
               "عدد الأسئلة التي يراها كل مشارك: 16 سؤالاً (3 عامة + 8 عن التجربة + 5 عن الفكرة).</p>")
    num = 0
    for si, s in enumerate(secs, 1):
        tag = {"hearing": " <span class='h'>(تظهر للإعاقة السمعية فقط)</span>", "visual": " <span class='v'>(تظهر للإعاقة البصرية فقط)</span>"}.get(s.get("group"), "")
        out.append("<h2>القسم %d: %s%s</h2>" % (si, e(s["title"]), tag))
        if s.get("description"):
            out.append("<div class='box'>%s</div>" % e(s["description"]))
        if s.get("group") and (si == len(secs) or secs[si].get("group") != s.get("group")):
            end_note = "بعد هذا القسم: إرسال النموذج."
        else:
            end_note = ""
        for q in s["items"]:
            num += 1
            meta = "%s · %s" % (TYPE_AR[q["type"]], "إلزامي" if q.get("required") else "اختياري")
            if q.get("max"):
                meta += " · حد أقصى %d اختيارات" % q["max"]
            if q.get("other"):
                meta += " · يتضمن خيار «أخرى»"
            body = ""
            if q["type"] == "branch":
                body = "<ul>" + "".join("<li>%s ← ينتقل إلى قسم: %s</li>" % (e(c["label"]), e(title_of[c["goto"]])) for c in q["choices"]) + "</ul>"
            elif q["type"] in ("mc", "checkbox"):
                body = "<ul>" + "".join("<li>%s</li>" % e(c) for c in q["choices"]) + ("<li>أخرى: ……</li>" if q.get("other") else "") + "</ul>"
            elif q["type"] == "grid":
                body = ("<table><tr><th>البند</th>%s</tr>%s</table>" % ("".join("<th>%s</th>" % e(c) for c in q["columns"]),
                        "".join("<tr><td>%s</td>%s</tr>" % (e(r), "<td>○</td>" * len(q["columns"])) for r in q["rows"])))
            elif q["type"] == "scale":
                body = "<p class='small'>%d (%s) — 2 — 3 — 4 — %d (%s)</p>" % (q["low"], e(q["lowLabel"]), q["high"], e(q["highLabel"]))
            elif q["type"] == "paragraph":
                body = "<p class='small'>إجابة نصية حرة.</p>"
            help_ = "<div class='small'>%s</div>" % e(q["help"]) if q.get("help") else ""
            out.append("<div class='q'><span class='n'>%d</span><span class='t'>%s</span><div class='meta'>%s</div>%s%s</div>" % (num, e(q["title"]), meta, help_, body))
        if end_note:
            out.append("<p class='small'><b>%s</b></p>" % end_note)
    out.append("<h2>رسالة التأكيد بعد الإرسال</h2><div class='box'>%s</div>" % e(spec["confirmation"]))
    out.append("<h2>إعدادات النموذج</h2><ul class='small'><li>لا يُجمع البريد الإلكتروني ولا يُطلب تسجيل الدخول (استبيان مجهول الهوية).</li>"
               "<li>شريط التقدم مفعّل، ولا يمكن تعديل الإجابة بعد الإرسال.</li>"
               "<li>الردود تُحفظ تلقائياً في جدول Google Sheets مرتبط بالنموذج.</li>"
               "<li>ملاحظة: Google Forms لا يمنع اختيار «لا أستخدم أي حل» أو «لا توجد مخاوف» مع خيارات أخرى؛ يُعالج ذلك عند التحليل.</li></ul>")
    return page("أسئلة استبيان CampusBridge", "".join(out))


def sources_docs(spec, rows, pool):
    Q = q_by_id(spec)
    md, hb = [], []

    def both(m, h):
        md.append(m)
        hb.append(h)

    both("# المصادر والافتراضات — البيانات الاصطناعية لاستبيان CampusBridge\n",
         "<h1>المصادر والافتراضات</h1><p class='sub'>توثيق طريقة توليد واختيار 57 استجابة اصطناعية (30 سمعية و27 بصرية) لنموذج Google Forms الخاص بـ CampusBridge</p>")
    warn = ("تنبيه أساسي: الملف data/CampusBridge_synthetic_responses_57.csv يحتوي 57 استجابة اصطناعية مولّدة برمجياً (30 إعاقة سمعية و27 إعاقة بصرية) لاختبار التحليل وتجهيزه قبل وصول الردود الحقيقية. "
            "هي ليست إجابات من طلاب حقيقيين، ولا تمثل دراسة ميدانية. مصدرها محفوظ صراحةً: لكل رد معرّف اصطناعي فريد (SYN-0001 … SYN-0057) وعمود data_type = SYNTHETIC في هذا الملف، "
            "وفي جدول Google Sheets يُصنَّف كل رد منها SYNTHETIC في عمود «نوع الرد (response_type)» مع معرّفه الاصطناعي، دون أي علامة داخل إجابات الأسئلة، "
            "ويظهر في تبويب «ردود اصطناعية (SYNTHETIC)» فقط؛ أما تبويب «ردود حقيقية فقط (GENUINE)» فلا يحتوي إلا ردود المشاركين الفعليين. "
            "الدراسات المذكورة حددت اتجاه الأنماط فقط (أي الصعوبات أكثر شيوعاً لكل فئة، ومستوى الرضا، والمخاوف المتوقعة)؛ أما القيم الرقمية فهي افتراضات من فريق المشروع.")
    both("> **%s**\n" % warn, "<div class='box warn'><b>%s</b></div>" % e(warn))

    method = [
        "الملف يستخدم نفس أعمدة جدول Google Sheets المرتبط بالنموذج (Timestamp ثم الأسئلة بالترتيب، وعمود لكل بند في أسئلة الشبكة)، مع 4 أعمدة إضافية في البداية: synthetic_id و data_type و persona و evidence_refs. لذلك يمكن تشغيل نفس التحليل على البيانات الحقيقية لاحقاً بحذف الأعمدة الأربعة.",
        "حُددت 8 شخصيات (Personas)، أربع لكل فئة، تمثل أنماطاً موثقة في الدراسات، ولكل منها متوسطات للتكرار والتأثير والرضا وتقييم الميزات واحتمالات للحلول والمخاوف.",
        "لكل مستجيب متغيرات كامنة عشوائية: شدة الصعوبات، والميل للتقنية، وكونه متشككاً من الأدوات الجديدة (≈9%)، مع ضوضاء عشوائية على كل إجابة — لتجنب الإجابات المتطابقة أو المثالية.",
        "قواعد واقعية: من يستخدم قارئ شاشة يقيّم «تحويل النصوص إلى كلام» أقل لأنه يملكه أصلاً؛ مخاوف الدقة أعلى عندما تكون لغة المحاضرة إنجليزية أو مختلطة؛ صعوبة المصطلحات أعلى لضعاف السمع في المحاضرات غير العربية؛ من يواجه ضوضاء القاعة يقيّم النص المباشر أعلى.",
        "احتمال الاستخدام مشتق من أعلى تقييمين للميزات مطروحاً منه أثر عدد المخاوف، لذا توجد ردود سلبية ومحايدة حقيقية وليست كلها مؤيدة.",
        "نسبة صغيرة تستخدم خيار «أخرى» بنص حر، و30–50% يكتبون اقتراحاً، وبعض الاقتراحات تنتقد الفكرة أو تفضّل حلولاً بشرية (مثل المترجم).",
        "وُلّدت أولاً مجموعة من 200 استجابة (محفوظة في data/archive/CampusBridge_synthetic_pool_200.csv)، ثم اختيرت منها 57 استجابة: توزيع نسبي على الشخصيات داخل كل فئة (طريقة أكبر الباقي)، ثم اختيار العينة الأقرب لتوزيع إجابات المجموعة الكاملة (أقل متوسط لمسافة التباين الكلي عبر كل الأسئلة) مع مكافأة للتنوع ومنع الردود شبه المتطابقة. أُعيد ترقيم المعرفات من SYN-0001 إلى SYN-0057، وربطها بالمعرفات الأصلية في data/archive/synthetic_57_id_mapping.csv.",
        "المولّد والاختيار حتميان (seed = 2076): python tools/build_all.py يعيد إنتاج الملفات نفسها، والاختيار مثبّت في ملف الربط.",
        "النسخة الثانية من النموذج: أُضيف سؤال «من الذي يقوم بتعبئة هذا الاستبيان؟» وصيغت الأسئلة عن «الطالب» ليتمكن ولي الأمر من الإجابة نيابةً عنه، وأُضيف خيار «أصم ولديه صعوبة في الكلام أو لا يستخدم الكلام للتواصل» منفصلاً عن «أصم» دون افتراض أن كل أصم لديه صعوبة في الكلام. نطاق الاستبيان: الإعاقة السمعية والبصرية فقط. جميع الاستجابات الاصطناعية الـ57 بقيت بنفس إجاباتها، ومصاغة كأن الطالب نفسه يجيب (لم تُولَّد ردود باسم أولياء أمور)، وحالاتها: أصم أو ضعيف سمع أو كفيف أو ضعيف بصر. الخيارات الجديدة («أصم ولديه صعوبة في الكلام أو لا يستخدم الكلام للتواصل»، «السمع دون أدوات مساعدة»، «لا توجد ميزة مفيدة للطالب») لا تظهر في البيانات الاصطناعية لعدم وجود مصادر تحدد نسبها، وستظهر فقط في الردود الحقيقية.",
    ]
    method.append("تصحيح الاتساق بعد التوليد (على الـ57 فقط، بلا عشوائية، وكل خلية متغيرة مسجلة في data/archive/synthetic_57_repair_log.csv): " +
                  "؛ ".join("%s: %s" % kv for kv in REPAIR_RULES.items()) +
                  ". لم تُعدَّل أي نسب عمداً، ولم تُخترع نصوص حرة جديدة. علامة «بيانات اصطناعية» لا تُكتب داخل إجابات الأسئلة؛ مصدر البيانات يُحفظ في عمودي synthetic_id و data_type وفي عمود «نوع الرد (response_type)» بجدول Google Sheets.")
    both("\n## 1. طريقة التوليد\n" + "\n".join("- " + m for m in method) + "\n",
         "<h2>1. طريقة التوليد</h2><ul>" + "".join("<li>%s</li>" % e(m) for m in method) + "</ul>")

    both("\n## 2. المصادر\n", "<h2>2. المصادر</h2><p class='small'>الأولوية للدراسات الأكاديمية المحكّمة، ثم المصادر الرسمية والمؤسسية، ثم الصحفية. "
         "قُرئ النص الكامل لـ S1 وS9 وملخص S6؛ بقية المصادر اعتُمد فيها على الملخص أو صفحة النشر — يُنصح بمراجعة النص الكامل قبل الاقتباس في التقرير.</p>")
    hb.append("<table><tr><th>#</th><th>المرجع والرابط</th><th>النوع</th><th>ما استُخدم منه</th></tr>")
    for k, s in SOURCES.items():
        md.append("### %s\n- **المرجع:** %s\n- **الرابط:** %s\n- **النوع:** %s\n- **ما استُخدم منه:** %s\n" % (k, s["cite"], s["url"], s["type"], s["finding"]))
        hb.append("<tr><td><b>%s</b></td><td>%s<br><a href='%s'>%s</a></td><td>%s</td><td>%s</td></tr>" % (k, e(s["cite"]), e(s["url"]), e(s["url"]), e(s["type"]), e(s["finding"])))
    hb.append("</table>")

    n_sub = Counter(r["persona"] for r in rows)
    both("\n## 3. الشخصيات والافتراضات الرقمية\n", "<h2>3. الشخصيات والافتراضات الرقمية</h2>")
    for pid, P in PERSONAS.items():
        p = "h_" if P["group"] == "hearing" else "v_"
        fq, iq, fu = Q[p + "frequency"], Q[p + "impact"], Q[p + "feature_usefulness"]
        top = sorted(zip(fq["rows"], P["freq"]), key=lambda x: -x[1])[:4]
        freq_txt = "، ".join("%s (%.1f)" % (r, v) for r, v in top)
        imp_txt = "، ".join("%s %.1f" % (r, v) for r, v in zip(iq["rows"], P["impact"]))
        feat_txt = "، ".join("%s %.1f" % (r, v) for r, v in zip(fu["rows"], P["feat"]))
        sev = Q[p + "severity"]["choices"][P["severity"]]
        md.append("### %s — %s (%d استجابة في العينة من %d في مجموعة التوليد)\n- **الفئة:** %s · **المصادر:** %s\n- **أعلى الصعوبات تكراراً (متوسط 1–5):** %s\n- **التأثير:** %s\n- **الرضا الأساسي:** %.1f/5 · **تقييم الميزات:** %s\n"
                  % (pid, P["title"], n_sub[pid], P["n"], sev, ", ".join(P["refs"]), freq_txt, imp_txt, P["sat"], feat_txt))
        hb.append("<div class='q'><span class='n'>%d</span><span class='t'>%s</span> <span class='meta'>%s · %s · المصادر: %s · من %d في مجموعة التوليد</span>"
                  "<div class='small'><b>أعلى الصعوبات تكراراً (متوسط 1–5):</b> %s<br><b>التأثير:</b> %s<br><b>الرضا الأساسي:</b> %.1f/5 · <b>تقييم الميزات:</b> %s</div></div>"
                  % (n_sub[pid], e(P["title"]), pid, e(sev), ", ".join(P["refs"]), P["n"], e(freq_txt), e(imp_txt), P["sat"], e(feat_txt)))

    assumptions = [
        "التوزيع في العينة النهائية: %d إعاقة سمعية (%d أصم، %d ضعيف سمع) و%d إعاقة بصرية (%d كفيف، %d ضعيف بصر)، بنفس نسب الشخصيات في مجموعة التوليد (104 سمعية و96 بصرية). لا توجد إحصاءات رسمية لأعدادهم في الجامعات الأردنية (S14)، فاختير توزيع شبه متوازن لأغراض الاختبار." % (
            sum(v for k, v in n_sub.items() if k.startswith("H_")), sum(v for k, v in n_sub.items() if k.startswith("H_DEAF")), sum(v for k, v in n_sub.items() if k.startswith("H_HOH")),
            sum(v for k, v in n_sub.items() if k.startswith("V_")), sum(v for k, v in n_sub.items() if k.startswith("V_BLIND")), sum(v for k, v in n_sub.items() if k.startswith("V_LOW"))),
        "السنة الدراسية: أولى 22%، ثانية 25%، ثالثة 24%، رابعة فأكثر 24%، دراسات عليا 5%.",
        "لغة المحاضرة: عربية 42%، مختلطة 40%، إنجليزية 18% — افتراض يعكس تدريس التخصصات العلمية بالإنجليزية في كثير من الجامعات الأردنية.",
        "الرضا عن الحلول الحالية متوسط إجمالاً (≈2.6–2.9 من 5)، بما يتسق مع نتائج S6 وS7 عن مستوى «متوسط» للخدمات والبيئة التعليمية.",
        "المكفوفون كلياً يواجهون صعوبات أكثر من ضعاف البصر (S11)، والصم بلا مترجم منتظم أكثر من غيرهم (S1، S8).",
        "مخاوف الدقة هي الأعلى لفئة السمع بسبب تفاوت دقة التعرف الآلي على الكلام خاصة في البث المباشر (S3، S4)، ومخاوف التوافق مع قارئ الشاشة أعلى لدى المكفوفين (S9).",
        "التواريخ موزعة عشوائياً بين 4 أكتوبر و9 نوفمبر 2026.",
    ]
    both("\n## 4. افتراضات عامة\n" + "\n".join("- " + a for a in assumptions) + "\n",
         "<h2>4. افتراضات عامة</h2><ul>" + "".join("<li>%s</li>" % e(a) for a in assumptions) + "</ul>")

    # verification summary of the generated file
    lines = []
    for g, p, lab in (("hearing", "h_", "إعاقة سمعية"), ("visual", "v_", "إعاقة بصرية")):
        R = [r for r in rows if r["persona"].startswith(g[0].upper())]
        fq = Q[p + "frequency"]
        often = sorted(((r, 100 * sum(x["%s [%s]" % (fq["title"], r)] in ("غالباً", "دائماً") for x in R) / len(R)) for r in fq["rows"]), key=lambda t: -t[1])[:3]
        sat = mean(int(x[Q[p + "satisfaction"]["title"]]) for x in R)
        will = 100 * sum(x[Q[p + "likelihood"]["title"]] in ("مرتفع جداً", "مرتفع") for x in R) / len(R)
        P0 = [r for r in pool if r["persona"].startswith(g[0].upper())]
        sat0 = mean(int(x[Q[p + "satisfaction"]["title"]]) for x in P0)
        will0 = 100 * sum(x[Q[p + "likelihood"]["title"]] in ("مرتفع جداً", "مرتفع") for x in P0) / len(P0)
        lines.append("%s: n=%d · أكثر الصعوبات (غالباً/دائماً): %s · متوسط الرضا %.2f (المجموعة الكاملة %.2f) · احتمال استخدام مرتفع/مرتفع جداً %.0f%% (المجموعة الكاملة %.0f%%)"
                     % (lab, len(R), "، ".join("%s %.0f%%" % t for t in often), sat, sat0, will, will0))
    both("\n## 5. ملخص العينة النهائية (57) مقارنة بمجموعة التوليد (200) — للتحقق فقط، ليست نتائج\n" + "\n".join("- " + l for l in lines) + "\n",
         "<h2>5. ملخص العينة النهائية (57) مقارنة بمجموعة التوليد (200) — للتحقق فقط، ليست نتائج</h2>" + "".join("<p class='small'>%s</p>" % e(l) for l in lines))

    limits = [
        "معظم المصادر دراسات نوعية بعينات صغيرة ومن مؤسسة واحدة، وكثير منها من خارج الأردن؛ لذا الأنماط تقريبية.",
        "البيانات لا تصلح للاستشهاد بها كنتائج، وغرضها الوحيد تجهيز التحليل واختبار الجداول والرسوم قبل جمع الردود الحقيقية.",
        "عند تحليل الردود الحقيقية: استخدم تبويب «ردود حقيقية فقط (GENUINE)» في Google Sheets أو صفّ عمود «نوع الرد (response_type)» على GENUINE. ملخص الرسوم البيانية داخل تبويب Responses في Google Forms يشمل الردود الاصطناعية الـ57، فلا يُعتمد عليه للنتائج.",
    ]
    both("\n## 6. حدود البيانات\n" + "\n".join("- " + l for l in limits) + "\n",
         "<h2>6. حدود البيانات</h2><ul>" + "".join("<li>%s</li>" % e(l) for l in limits) + "</ul>")
    return "\n".join(md), page("المصادر والافتراضات — CampusBridge", "".join(hb))


def to_pdf(html_path):
    browser = next((b for b in [r"C:\Program Files\Google\Chrome\Application\chrome.exe",
                                r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"] if os.path.exists(b)), None)
    if not browser:
        print("no Chrome/Edge - skipped", html_path)
        return
    pdf = html_path[:-5] + ".pdf"
    if os.path.exists(pdf):
        os.remove(pdf)
    subprocess.run([browser, "--headless=new", "--disable-gpu", "--no-pdf-header-footer", "--virtual-time-budget=8000",
                    "--print-to-pdf=" + pdf, "file:///" + html_path.replace("\\", "/")],
                   check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, timeout=120)
    assert os.path.getsize(pdf) > 2000
    print("wrote", os.path.relpath(pdf, ROOT), os.path.getsize(pdf))


def main():
    spec = load_spec()
    build_apps_script(spec)
    pool = build_synthetic(spec)
    rows = select_subset(spec, pool)
    write_csv(os.path.join(ROOT, "data", "CampusBridge_real_responses_TEMPLATE.csv"), sheet_columns(spec), [])
    os.makedirs(os.path.join(ROOT, "docs"), exist_ok=True)
    qh = os.path.join(ROOT, "docs", "CampusBridge_Form_Questions.html")
    open(qh, "w", encoding="utf-8").write(questions_html(spec))
    md, sh = sources_docs(spec, rows, pool)
    open(os.path.join(ROOT, "docs", "CampusBridge_Sources_and_Assumptions.md"), "w", encoding="utf-8").write(md)
    shp = os.path.join(ROOT, "docs", "CampusBridge_Sources_and_Assumptions.html")
    open(shp, "w", encoding="utf-8").write(sh)
    to_pdf(qh)
    to_pdf(shp)
    print("pool:", len(pool), "subset:", len(rows), dict(Counter(r["persona"] for r in rows)), "columns:", len(sheet_columns(spec)) + 4)


if __name__ == "__main__":
    main()
