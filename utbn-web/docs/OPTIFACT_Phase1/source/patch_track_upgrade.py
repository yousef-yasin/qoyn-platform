"""One-off patch: Green Economy & Energy track-alignment upgrade of build_b.py (applied 2026-11-28)."""
s = open("build_b.py", encoding="utf-8").read()

def rep(a, b_):
    global s
    assert a in s, a[:80]
    s = s.replace(a, b_)

# --- theme: forest-green identity (proposal only) ---
rep('from docx.enum.text import WD_ALIGN_PARAGRAPH as A\n',
    'from docx.enum.text import WD_ALIGN_PARAGRAPH as A\n'
    'import common\n'
    'FOREST = RGBColor(0x1B, 0x4D, 0x3E)\n'
    'common.NAVY = FOREST; common.HEAD_FILL = "1B4D3E"; common.ALT_FILL = "F1F6F3"; common.NOTE_FILL = "EAF3EE"\n'
    'GROUP_FILL = "DCEBE3"\n')
rep('size=15, bold=True, color=NAVY, after=1)', 'size=15, bold=True, color=FOREST, after=1)')
rep('para(d, "RoboCraft 2.0.0 · Phase One Proposal · Track 2: **Green Economy & Energy** · Team: [[TEAM NAME]]",\n'
    '     size=9.5, color=GREY, after=0)\n'
    'rule(d, after=2)',
    'para(d, "Green industrial decision intelligence: AI agents formulate the factory’s planning problem, an Operational Research solver "\n'
    '        "computes one production plan that cuts electricity cost, kWh and material scrap within every production constraint, and a planner approves it.",\n'
    '     size=9.8, italic=True, color=FOREST, after=1)\n'
    'para(d, "RoboCraft 2.0.0 · Phase One Proposal · Track 2: **Green Economy & Energy** · Team: [[TEAM NAME]]",\n'
    '     size=9.5, color=GREY, after=0)\n'
    'rule(d, color="1B4D3E", after=2)')

# --- evidence: sharpen 'what it proves' for the track ---
rep('"Factory energy use is material and largely imported."',
    '"Industrial energy use is a material share of a mostly imported supply: avoidable factory kWh matter nationally."')
rep('"Government recognises an unmet industrial efficiency gap, incl. SMEs."',
    '"Industrial efficiency is a national target incl. SMEs; daily scheduling is an operational lever beside audits."')

# --- section 4: green figure + division of labour ---
rep('figure(d, "fig_flow.png", 17.2, "Figure 1. OPTIFACT agent loop. Blue = LLM agents that decide; green = deterministic tools; orange = human decision.", size=8)',
    'figure(d, "fig_flow_green.png", 17.2, "Figure 1. OPTIFACT decision chain (top) and agent loop (12 steps). Blue = LLM agents that decide; '
    'green = deterministic tools and solver; orange = human decision.", size=8)\n'
    'para(d, "**Division of labour.** The agents decide *what* to solve (goal, data, constraints, model); the OR solver computes *the plan* and returns its "\n'
    '        "status as mathematical evidence; the independent checker decides *whether it is valid*; the planner decides *whether it runs*. No LLM output is "\n'
    '        "used as a numerical result, and the output is always **one** selected plan, never a list of suggestions.", size=10.3, align="j", after=2)')
rep('["5 Facts", "Production, Resource & Energy, Supply agents each return typed constraints: routes, capacities, maintenance windows, tariff periods, crew limits, material arrival times."',
    '["5 Energy & facts", "Resource & Energy agent returns kWh/kg per machine and the tariff slot table; Production and Supply agents return routes, '
    'capacities, maintenance windows, crew limits, material arrival times — all as typed constraints."')
rep('["7 Solve", "Stage 1 minimise total cost (energy JOD + scrap JOD); Stage 2 keep that cost, minimise kWh."',
    '["7 Solve", "Stage 1 minimise energy cost + scrap cost; Stage 2 keep that cost, minimise kWh (see optimisation core below)."')

# --- optimisation core table (energy at the centre) ---
rep('spacer(d, 4)\ntable(d, ["Mandatory condition (guide §2)"',
    'spacer(d, 4)\n'
    'para(d, "Optimisation core — where the green impact is decided", size=10.5, bold=True, color=FOREST, after=1, keep=True)\n'
    'table(d, ["Decision the solver changes", "How it enters the model", "Effect", "What prevents an unrealistic saving"], [\n'
    '    ["**Which machine** runs each job (assignment)", "kWh = kg × kWh/kg of the chosen machine", "Lower **consumption** (kWh)", "Only eligible machines; machine rate and capacity"],\n'
    '    ["**When** each job runs (start time vs tariff slot)", "cost = Σ kWh in each 15-min slot × that slot’s fils/kWh", "Lower **cost**, not lower kWh (load shifting)", "Hard due dates, maintenance windows, crew per shift, material arrival"],\n'
    '    ["**Sequence** of product families on each line", "each family change = purge time + scrap kg; scrap × material price enters the cost", "Lower **material waste**", "Route order; changeover time consumes capacity"],\n'
    '], [4.0, 5.2, 3.6, 4.6], size=9.3)\n'
    'para(d, "**Objective (two-stage, lexicographic):** Stage 1 minimises energy cost + scrap cost; Stage 2 keeps that minimum cost and minimises kWh. "\n'
    '        "Feasibility is never traded: deadlines, maintenance, safety and quality rules are hard constraints. Lower electricity **cost** does not imply lower "\n'
    '        "electricity **consumption**, so the two are optimised and reported separately.", size=10.3, align="j", before=2, after=3)\n'
    'table(d, ["Mandatory condition (guide §2)"')

# --- section 7: identity statement + grouped impact table ---
i = s.index('table(d, ["Metric (2-day synthetic run)"')
j = s.index('para(d, f"†Working factor')
new_tab = '''TONNES = 4.02  # total kg produced in the synthetic run (4,020 kg) / 1000
avg_b = b["energy_jod"] / b["kwh"]
from_kwh = (b["kwh"] - o["kwh"]) * avg_b
from_time = (b["energy_jod"] - o["energy_jod"]) - from_kwh
rows = [
    ["§A. Environmental impact"],
    ["Electricity (kWh)", f"{b['kwh']:,.0f}", f"{o['kwh']:,.0f}", pct(b['kwh'], o['kwh']), "≥5% lower kWh/t", "Σ kg × kWh/kg of the assigned machine"],
    ["Electricity per tonne (kWh/t)", f"{b['kwh']/TONNES:,.0f}", f"{o['kwh']/TONNES:,.0f}", pct(b['kwh'], o['kwh']), "≥5% lower", "kWh ÷ 4.02 t produced"],
    ["Peak-period electricity (kWh)", f"{b['peak_kwh']:,.0f}", f"{o['peak_kwh']:,.0f}", pct(b['peak_kwh'], o['peak_kwh']), "track", "kWh scheduled 17:00–23:00"],
    ["Changeover scrap (kg)", f"{b['scrap_kg']}", f"{o['scrap_kg']}", pct(b['scrap_kg'], o['scrap_kg']), "track", "changeovers × 25 kg purge (synthetic)"],
    ["Emissions avoided (kgCO₂e)", "—", f"≈{(b['kwh'] - o['kwh']) * EF:.0f}", "", "—", f"kWh saved × {EF:.3f} kgCO₂e/kWh†"],
    ["§B. Economic impact"],
    ["Electricity cost (JOD)", f"{b['energy_jod']:.2f}", f"{o['energy_jod']:.2f}", pct(b['energy_jod'], o['energy_jod']), "≥10% lower", "Σ slot kWh × tariff (fils) / 1000"],
    ["   of which: fewer kWh", "", "", f"−{from_kwh:.2f} JOD", "", f"kWh saved × baseline avg. {avg_b*1000:.2f} fils/kWh"],
    ["   of which: cheaper hours", "", "", f"−{from_time:.2f} JOD", "", "remainder: load moved out of the peak"],
    ["Scrap material cost (JOD)", f"{b['scrap_jod']:.2f}", f"{o['scrap_jod']:.2f}", pct(b['scrap_jod'], o['scrap_jod']), "track", "scrap kg × 1.20 JOD/kg (synthetic price)"],
    ["§C. Operational impact"],
    ["Late orders", f"{b['late_orders']}", f"{o['late_orders']}", "—", "0 (hard)", "finish time > due date"],
    ["Completion of last job (h)", f"{b['makespan_h']:.1f}", f"{o['makespan_h']:.1f}", pct(b['makespan_h'], o['makespan_h']), "shown at approval", "trade-off: later finish, all orders on time"],
    ["Constraint violations", "0", "0", "—", "0", "T4 independent checker"],
    ["Planning time, re-plans/week, machine utilisation", "not simulated", "", "", "measure in pilot", "goal → approved plan; logged runs; busy h ÷ available h"],
]
t = table(d, ["Metric", "Baseline", "OPTIFACT", "Change", "Pilot target (expected)", "Calculation"],
          [r if len(r) > 1 else [r[0], "", "", "", "", ""] for r in rows],
          [4.3, 1.75, 1.75, 1.85, 2.45, 5.3], size=8.8, zebra=False,
          align_cols={1: A.CENTER, 2: A.CENTER, 3: A.CENTER, 4: A.CENTER})
for k, r in enumerate(rows, start=1):
    if len(r) == 1:
        row = t.rows[k]; c = row.cells[0].merge(row.cells[-1])
        for p in c.paragraphs:
            for run in p.runs:
                run.text = run.text.lstrip("§"); run.bold = True; run.font.color.rgb = FOREST
        shade(c, GROUP_FILL)
'''
s = s[:i] + new_tab + s[j:]
rep('para(d, "**Simulated impact (synthetic data, not measured).** A two-day',
    'para(d, "**Why this is a Green Economy & Energy project:** electricity cost, kWh and scrap are terms of the objective function — removing them "\n'
    '        "changes the plan. The green effect is therefore a direct output of each planning decision, and it is measured per order after execution.",\n'
    '     size=10.3, align="j", after=2)\n'
    'para(d, "**Simulated impact (synthetic data, not measured).** A two-day')
rep('para(d, "References", size=9, bold=True, color=NAVY', 'para(d, "References", size=9, bold=True, color=FOREST')
open("build_b.py", "w", encoding="utf-8").write(s)
print("patched")
