"""OPTIFACT illustrative simulation on FULLY SYNTHETIC factory data.
Baseline = manual-style EDD/ASAP dispatch; OPTIFACT = CP-SAT hierarchical optimisation.
Tariff = EMRC time-of-use, medium industry, July-2024 schedule (59/69/79 fils/kWh)."""
import json, math
from ortools.sat.python import cp_model

SLOT = 15                      # minutes
H = 48 * 60 // SLOT            # 192 slots = 48 h
def hour(s): return (s * SLOT // 60) % 24
def fils(s):
    h = hour(s)
    if 17 <= h < 23: return 79
    if 5 <= h < 14:  return 59
    return 69                   # 14-17 and 23-05
def sl(hh): return int(hh * 60 // SLOT)

# --- synthetic factory -------------------------------------------------
EXT = {"M1": dict(rate=120, kwh=0.85), "M2": dict(rate=100, kwh=1.10)}   # kg/h, kWh/kg
CONV = dict(rate=150, kwh=0.15)                                         # M3
SETUP_SLOTS, SCRAP_KG, RESIN_JOD = 2, 25, 1.20     # family change on an extruder
MAINT = ("M1", sl(8), sl(12))                       # day-1 08:00-12:00
C_ARRIVAL = sl(18)                                  # family-C resin arrives day-1 18:00
def crew_cap(s): return 3 if 7 <= hour(s) < 23 else 2
orders = [  # id, family, kg, deadline (h from day-1 00:00)
    ("O1","A",480,20),("O2","B",360,22),("O3","A",600,30),("O4","C",420,34),
    ("O5","B",300,36),("O6","A",540,40),("O7","C",360,44),("O8","B",420,46),
    ("O9","A",300,47),("O10","C",240,48)]
def dur(kg, rate): return math.ceil(kg / rate * 60 / SLOT)

def energy_cost_fils(start, d, kwh_total):
    per = kwh_total / d
    return sum(per * fils(t) for t in range(start, start + d))

# --- metrics -------------------------------------------------------------
def metrics(plan):
    """plan: list of dict(order, machine, start, end, kwh) incl. setups as scrap events"""
    kwh = sum(p["kwh"] for p in plan["ops"])
    cost = sum(energy_cost_fils(p["start"], p["end"] - p["start"], p["kwh"]) for p in plan["ops"]) / 1000
    peak_kwh = sum(p["kwh"] / (p["end"] - p["start"]) for p in plan["ops"]
                   for t in range(p["start"], p["end"]) if fils(t) == 79)
    scrap = plan["changeovers"] * SCRAP_KG
    late = sum(1 for o in orders if plan["finish"][o[0]] > sl(o[3]))
    mk = max(plan["finish"].values())
    return dict(kwh=round(kwh, 1), energy_jod=round(cost, 2), peak_kwh=round(peak_kwh, 1),
                changeovers=plan["changeovers"], scrap_kg=scrap,
                scrap_jod=round(scrap * RESIN_JOD, 2),
                total_jod=round(cost + scrap * RESIN_JOD, 2), late_orders=late,
                makespan_h=round(mk * SLOT / 60, 2))

# --- baseline: EDD, earliest-available extruder, ASAP --------------------
def baseline():
    busy = {m: [] for m in ["M1", "M2", "M3"]}
    busy["M1"].append((MAINT[1], MAINT[2]))
    crew = [0] * (H + 200)
    last_fam = {"M1": None, "M2": None}
    ops, finish, chg = [], {}, 0
    def free(m, s, d):
        if s + d > H + 150: return False
        if any(not (s + d <= a or s >= b) for a, b in busy[m]): return False
        return all(crew[t] < crew_cap(t) for t in range(s, s + d))
    for oid, fam, kg, dl in sorted(orders, key=lambda o: o[3]):
        rel = C_ARRIVAL if fam == "C" else 0
        best = None
        for m in ["M1", "M2"]:
            setup = SETUP_SLOTS if last_fam[m] not in (None, fam) else 0
            d = dur(kg, EXT[m]["rate"]) + setup
            s = max([rel] + [b for a, b in busy[m]] if busy[m] else [rel])
            s = max(rel, max((b for a, b in busy[m] if b > rel), default=rel)) if m != "M1" or True else s
            s = rel
            while not free(m, s, d): s += 1
            if best is None or s + d < best[1] + best[2]: best = (m, s, d, setup)
        m, s, d, setup = best
        if setup: chg += 1
        last_fam[m] = fam
        busy[m].append((s, s + d))
        for t in range(s, s + d): crew[t] += 1
        ops.append(dict(order=oid, machine=m, start=s + setup, end=s + d, kwh=kg * EXT[m]["kwh"]))
        d3 = dur(kg, CONV["rate"]); s3 = s + d
        while not free("M3", s3, d3): s3 += 1
        busy["M3"].append((s3, s3 + d3))
        for t in range(s3, s3 + d3): crew[t] += 1
        ops.append(dict(order=oid, machine="M3", start=s3, end=s3 + d3, kwh=kg * CONV["kwh"]))
        finish[oid] = s3 + d3
    return dict(ops=ops, finish=finish, changeovers=chg)

# --- OPTIFACT: CP-SAT hierarchical model ---------------------------------
def optimise(time_limit=60):
    def build():
        md = cp_model.CpModel()
        X = {}  # (o,m) -> (presence,start,end,interval,dur)
        conv = {}
        for oid, fam, kg, dl in orders:
            rel = C_ARRIVAL if fam == "C" else 0
            pres = []
            for m in EXT:
                d = dur(kg, EXT[m]["rate"])
                p = md.NewBoolVar(f"p_{oid}_{m}")
                s = md.NewIntVar(rel, H, f"s_{oid}_{m}")
                e = md.NewIntVar(rel, H, f"e_{oid}_{m}")
                iv = md.NewOptionalIntervalVar(s, d, e, p, f"i_{oid}_{m}")
                X[oid, m] = (p, s, e, iv, d); pres.append(p)
            md.AddExactlyOne(pres)
            d3 = dur(kg, CONV["rate"])
            s3 = md.NewIntVar(0, H, f"s3_{oid}"); e3 = md.NewIntVar(0, sl(dl), f"e3_{oid}")
            conv[oid] = (s3, e3, md.NewIntervalVar(s3, d3, e3, f"i3_{oid}"), d3)
            for m in EXT:
                md.Add(s3 >= X[oid, m][2]).OnlyEnforceIf(X[oid, m][0])
        # machines + maintenance + sequence-dependent setups (circuit)
        chg_lits = []
        for m in EXT:
            ivs = [X[o[0], m][3] for o in orders]
            if m == MAINT[0]:
                ivs.append(md.NewIntervalVar(MAINT[1], MAINT[2] - MAINT[1], MAINT[2], "maint"))
            md.AddNoOverlap(ivs)
            arcs = []
            n = len(orders)
            for i, oi in enumerate(orders):
                pi = X[oi[0], m][0]
                arcs.append((0, i + 1, md.NewBoolVar("")))           # first
                arcs.append((i + 1, 0, md.NewBoolVar("")))           # last
                arcs.append((i + 1, i + 1, pi.Not()))                 # skip
                for j, oj in enumerate(orders):
                    if i == j: continue
                    lit = md.NewBoolVar(f"a_{m}_{i}_{j}")
                    arcs.append((i + 1, j + 1, lit))
                    gap = SETUP_SLOTS if oi[1] != oj[1] else 0
                    md.Add(X[oj[0], m][1] >= X[oi[0], m][2] + gap).OnlyEnforceIf(lit)
                    if oi[1] != oj[1]: chg_lits.append(lit)
            empty = md.NewBoolVar(f"empty_{m}")
            arcs.append((0, 0, empty))
            md.AddCircuit(arcs)
        md.AddNoOverlap([conv[o[0]][2] for o in orders])
        # workforce: time-varying capacity via fixed blocker intervals
        crew_iv = [X[k][3] for k in X] + [conv[o][2] for o in conv]
        dem = [1] * len(crew_iv)
        for t in range(H + 1):
            gap = 3 - crew_cap(t)
            if gap:
                crew_iv.append(md.NewIntervalVar(t, 1, t + 1, "")); dem.append(gap)
        md.AddCumulative(crew_iv, dem, 3)
        # energy cost via element tables (milli-fils), kWh in Wh
        cost_terms, wh_terms = [], []
        for oid, fam, kg, dl in orders:
            for m in EXT:
                p, s, e, iv, d = X[oid, m]
                tab = [int(round(energy_cost_fils(t, d, kg * EXT[m]["kwh"]) * 1000)) if t + d <= H else 10**9 for t in range(H + 1)]
                c = md.NewIntVar(0, 10**9, ""); md.AddElement(s, tab, c)
                cp = md.NewIntVar(0, 10**9, ""); md.Add(cp == c).OnlyEnforceIf(p); md.Add(cp == 0).OnlyEnforceIf(p.Not())
                cost_terms.append(cp); wh_terms.append(int(kg * EXT[m]["kwh"] * 1000) * p)
            s3, e3, iv3, d3 = conv[oid]
            tab = [int(round(energy_cost_fils(t, d3, kg * CONV["kwh"]) * 1000)) if t + d3 <= H else 10**9 for t in range(H + 1)]
            c = md.NewIntVar(0, 10**9, ""); md.AddElement(s3, tab, c); cost_terms.append(c)
        scrap_millifils = int(SCRAP_KG * RESIN_JOD * 1000 * 1000)
        total = sum(cost_terms) + scrap_millifils * sum(chg_lits)
        return md, X, conv, chg_lits, total, sum(wh_terms)
    solver = cp_model.CpSolver(); solver.parameters.max_time_in_seconds = time_limit
    solver.parameters.num_workers = 8
    md, X, conv, chg, total, wh = build()
    md.Minimize(total); st1 = solver.Solve(md); best = solver.ObjectiveValue(); bound1 = solver.BestObjectiveBound()
    status1 = solver.StatusName(st1)
    # stage 2: keep cost within optimum, minimise kWh
    md2, X2, conv2, chg2, total2, wh2 = build()
    md2.Add(total2 <= int(best)); md2.Minimize(wh2)
    st2 = solver.Solve(md2); status2 = solver.StatusName(st2)
    ops, finish = [], {}
    for oid, fam, kg, dl in orders:
        for m in EXT:
            p, s, e, iv, d = X2[oid, m]
            if solver.Value(p):
                ops.append(dict(order=oid, machine=m, start=solver.Value(s), end=solver.Value(e), kwh=kg * EXT[m]["kwh"]))
        s3, e3, iv3, d3 = conv2[oid]
        ops.append(dict(order=oid, machine="M3", start=solver.Value(s3), end=solver.Value(e3), kwh=kg * CONV["kwh"]))
        finish[oid] = solver.Value(e3)
    nchg = sum(solver.Value(l) for l in chg2)
    return dict(ops=ops, finish=finish, changeovers=nchg), dict(stage1=status1, stage2=status2,
            stage1_obj_jod=round(best / 1e6, 3), stage1_bound_jod=round(bound1 / 1e6, 3))

if __name__ == "__main__":
    b = baseline(); mb = metrics(b)
    o, status = optimise(); mo = metrics(o)
    # independent validation of optimised plan
    def validate(plan):
        errs = []
        for oid, fam, kg, dl in orders:
            ex = [p for p in plan["ops"] if p["order"] == oid and p["machine"] != "M3"][0]
            cv = [p for p in plan["ops"] if p["order"] == oid and p["machine"] == "M3"][0]
            if cv["start"] < ex["end"]: errs.append(f"{oid} precedence")
            if cv["end"] > sl(dl): errs.append(f"{oid} late")
            if fam == "C" and ex["start"] < C_ARRIVAL: errs.append(f"{oid} material")
            if ex["machine"] == "M1" and not (ex["end"] <= MAINT[1] or ex["start"] >= MAINT[2]): errs.append(f"{oid} maint")
        for t in range(H):
            n = sum(1 for p in plan["ops"] if p["start"] <= t < p["end"])
            if n > crew_cap(t): errs.append(f"crew@{t}")
        return errs
    out = dict(baseline=mb, optifact=mo, solver=status, validation_errors=validate(o),
               baseline_validation=validate(b), opt_ops=o["ops"], base_ops=b["ops"])
    json.dump(out, open("sim_result.json", "w"), indent=1)
    print(json.dumps({k: out[k] for k in ["baseline", "optifact", "solver", "validation_errors", "baseline_validation"]}, indent=1))
