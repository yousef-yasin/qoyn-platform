import json, sys
from common import *
from docx.enum.text import WD_ALIGN_PARAGRAPH as A
import common
FOREST = RGBColor(0x1B, 0x4D, 0x3E)
common.NAVY = FOREST; common.HEAD_FILL = "1B4D3E"; common.ALT_FILL = "F1F6F3"; common.NOTE_FILL = "EAF3EE"
GROUP_FILL = "DCEBE3"

OUT = sys.argv[1]
R = json.load(open("sim_result.json"))
b, o = R["baseline"], R["optifact"]
def pct(x, y): return f"{(y - x) / x * 100:+.1f}%"
EF = 92.44e6 / 203.87e6        # kgCO2e per kWh implied by NEEAP3 industry targets [R3]

d = new_doc(body_pt=11, margins_cm=1.8, top_cm=1.4)
footer(d, "OPTIFACT · RoboCraft 2.0.0 Phase One · Green Economy & Energy")

# ---- title block (no cover page) ----
para(d, "OPTIFACT — Constraint-Aware AI Agent for Energy- and Material-Efficient Factory Planning",
     size=15, bold=True, color=FOREST, after=1)
para(d, "Green industrial decision intelligence: AI agents formulate the factory’s planning problem, an Operational Research solver "
        "computes one production plan that cuts electricity cost, kWh and material scrap within every production constraint, and a planner approves it.",
     size=9.8, italic=True, color=FOREST, after=1)
para(d, "RoboCraft 2.0.0 · Phase One Proposal · Track 2: **Green Economy & Energy** · Team: [[TEAM NAME]]",
     size=9.5, color=GREY, after=0)
rule(d, color="1B4D3E", after=2)

# ---- 1 Team ----
h1(d, "1. Team Information")
table(d, ["Member", "University", "Major", "Academic year", "IEEE membership no."], [
    ["[[Member 1 – Team Leader]]", "[[University]]", "[[Major]]", "[[Year]]", "[[IEEE no. – required for ≥1 member]]"],
    ["[[Member 2]]", "[[University]]", "[[Major]]", "[[Year]]", "[[IEEE no. or —]]"],
    ["[[Member 3]]", "[[University]]", "[[Major]]", "[[Year]]", "[[IEEE no. or —]]"],
    ["[[Member 4]]", "[[University]]", "[[Major]]", "[[Year]]", "[[IEEE no. or —]]"],
], [4.4, 3.4, 3.1, 2.2, 4.3], size=8.5)
para(d, "**Team name:** [[TEAM NAME]]   **Track:** Green Economy & Energy   **Leader contact:** [[e-mail]] · [[mobile +962…]]",
     size=9, before=2, after=0)

# ---- 2 Problem (<=100 words) ----
PROBLEM = ('In Jordanian factories, procurement, stores, maintenance and production each plan in separate spreadsheets toward their own targets. Planners reconcile them manually, so a plan can run energy-intensive machines in the 17:00–23:00 peak, when medium industry pays 79 fils/kWh, 34% above off-peak (EMRC, Jul 2024 [R4]), clash with maintenance or late material, and add scrap-producing changeovers. Planners, managers and owners absorb higher bills, waste, overtime and late orders. Spreadsheets and ERP reports display data but cannot compute one feasible factory-wide plan. OPTIFACT’s AI agents and Operational Research solver calculate one optimal feasible plan for human approval before execution.')
h1(d, "2. Problem")
para(d, PROBLEM, align="j", after=1)
para(d, f"({words(PROBLEM)} words)", size=8, color=GREY, after=0)

# ---- 3 Evidence ----
h1(d, "3. Problem Evidence")
para(d, "Method used: **figures from official / reliable published sources, with source and date** (guide §3, option 3). "
        "All values below were read directly from the cited documents on 28 Nov 2026.", align="j", after=2)
table(d, ["#", "Verified figure (exact value)", "Source & date", "What it proves"], [
    ["E1", "≈254,000 workers in ≈18,000 industrial establishments; JCI calls for “reducing production, energy, and financing costs”.",
     "Jordan Chamber of Industry via Petra / Jordan News, 20–21 Jun 2026 [R1]", "Scale of affected users; energy cost is a declared industry priority."],
    ["E2", "Industry = 16% of Jordan’s final energy consumption (2023); imported energy = 76% of supply.",
     "MEMR Energy Balance 2023, 29 Oct 2024 [R2]", "Industrial energy use is a material share of a mostly imported supply: avoidable factory kWh matter nationally."],
    ["E3", "National plan targets 203.87 GWh industrial savings and 92.44 ktCO₂e by 2026; notes SMEs hold “an important share of energy consumption due to their large number”.",
     "MEMR, 3rd NEEAP 2024–2026 [R3]", "Industrial efficiency is a national target incl. SMEs; daily scheduling is an operational lever beside audits."],
    ["E4", "Medium-industry time-of-use tariff: 79 fils/kWh peak (17:00–23:00), 69 partial-peak, 59 off-peak; MEMR: savings “may reach up to 15%” by shifting load.",
     "EMRC via Jordan News, 1 Jul 2024 [R4]; MEMR, 21 Jan 2025 [R5]", "The same kWh costs 34% more at peak (79) than off-peak (59): timing is a scheduling decision."],
], [0.8, 6.9, 4.6, 5.1], size=9.3)
para(d, "**Current handling and why it falls short.** E4 shows the saving exists only if the schedule moves load, yet the schedule "
        "is set by people reconciling department files by hand. E3 shows national measures rely on audits and pilot projects, "
        "which do not re-plan daily operations. **Field evidence — status:** [[PENDING]]. No interviews or surveys have been carried out yet, "
        "and none is claimed. Plan before Phase Two: (i) 3 documented interviews with production planners (name, role, date, key quotes), "
        "(ii) a 10-question survey of ≥15 planners/plant engineers through IEEE and chamber contacts, "
        "(iii) one week of anonymised planning files from a volunteer factory, with written permission.", size=10.3, align="j", after=0)

# ---- 4 Workflow ----
h1(d, "4. Agent Workflow Design")
para(d, "**Example compound goal (input):** “Deliver this week’s 10 orders on time, minimise operating cost and electricity, avoid material "
        "shortages, respect machine maintenance and stay within crew capacity.” The trigger is the planner submitting this goal in the web app, "
        "or an automatic event (new order, delayed delivery, machine breakdown) recorded in the factory database. "
        "**Guide §2 quick test:** with the chat window removed, OPTIFACT still works — database events start the loop, and its outputs are "
        "database records, files and e-mails, not chat replies.", align="j", after=2)
figure(d, "fig_flow_green.png", 17.2, "Figure 1. OPTIFACT decision chain (top) and agent loop (12 steps). Blue = LLM agents that decide; green = deterministic tools and solver; orange = human decision.", size=8)
para(d, "**Division of labour.** The agents decide *what* to solve (goal, data, constraints, model); the OR solver computes *the plan* and returns its "
        "status as mathematical evidence; the independent checker decides *whether it is valid*; the planner decides *whether it runs*. No LLM output is "
        "used as a numerical result, and the output is always **one** selected plan, never a list of suggestions.", size=10.3, align="j", after=2)
table(d, ["Step", "What the agent decides, and on what basis", "Tool called → returns"], [
    ["2 Decompose", "Orchestrator turns the goal into sub-tasks and an order of execution (not hard-coded): e.g. data check → production + energy + supply facts → model → solve → validate. Adds or skips sub-tasks based on what the data shows.", "— → task plan (JSON) stored in run log"],
    ["3 Ingest", "Data agent decides which files/tables are relevant and whether IDs conflict (e.g. ‘EXT-01’ vs ‘M1’).", "T1 file parser + T2 SQL → clean tables + data-quality report"],
    ["4 Clarify", "If a *blocking* value is missing (e.g. no kWh/kg for a machine), it asks the planner; for non-blocking gaps it uses a flagged default.", "— → question in app; run paused"],
    ["5 Energy & facts", "Resource & Energy agent returns kWh/kg per machine and the tariff slot table; Production and Supply agents return routes, capacities, maintenance windows, crew limits, material arrival times — all as typed constraints.", "T2 SQL queries → validated constraint objects (Pydantic)"],
    ["6 Model", "OR agent selects the formulation (here: flexible job-shop scheduling, CP-SAT) and writes the model spec; it never writes numbers into the answer.", "— → JSON model spec"],
    ["7 Solve", "Stage 1 minimise energy cost + scrap cost; Stage 2 keep that cost, minimise kWh (see optimisation core below).", "T3 OR-Tools CP-SAT → schedule, objective, status (OPTIMAL / FEASIBLE), bound"],
    ["8 Validate", "Independent re-check of every hard constraint on the returned plan; reject → replan with the reason (max 3 cycles, then escalate).", "T4 constraint checker → pass / list of violations"],
    ["9 Explain", "Writes the decision package for ONE selected plan: what changes vs the current plan, binding constraints, kWh / JOD / scrap. Every number is copied from T3/T4 output, never generated.", "— → decision package shown at step 10"],
    ["11 Act", "After approval only: release schedule, issue work orders, notify supervisors, log.", "T2 write + T5 PDF/XLSX + SMTP e-mail → files, DB rows, e-mails"],
    ["12 Measure", "Compares predicted vs actual per order; deviation > 10% is flagged and the parameter (e.g. kWh/kg) is proposed for update.", "T2 read → variance report"],
], [2.4, 9.7, 5.3], size=9.3)
spacer(d, 4)
para(d, "Optimisation core — where the green impact is decided", size=10.5, bold=True, color=FOREST, after=1, keep=True)
table(d, ["Decision the solver changes", "How it enters the model", "Effect", "What prevents an unrealistic saving"], [
    ["**Which machine** runs each job (assignment)", "kWh = kg × kWh/kg of the chosen machine", "Lower **consumption** (kWh)", "Only eligible machines; machine rate and capacity"],
    ["**When** each job runs (start time vs tariff slot)", "cost = Σ kWh in each 15-min slot × that slot’s fils/kWh", "Lower **cost**, not lower kWh (load shifting)", "Hard due dates, maintenance windows, crew per shift, material arrival"],
    ["**Sequence** of product families on each line", "each family change = purge time + scrap kg; scrap × material price enters the cost", "Lower **material waste**", "Route order; changeover time consumes capacity"],
], [4.0, 5.2, 3.6, 4.6], size=9.3)
para(d, "**Objective (two-stage, lexicographic):** Stage 1 minimises energy cost + scrap cost; Stage 2 keeps that minimum cost and minimises kWh. "
        "Feasibility is never traded: deadlines, maintenance, safety and quality rules are hard constraints. Lower electricity **cost** does not imply lower "
        "electricity **consumption**, so the two are optimised and reported separately.", size=10.3, align="j", before=2, after=3)
table(d, ["Mandatory condition (guide §2)", "How OPTIFACT satisfies it"], [
    ["1. Receives a goal, decomposes it itself", "Step 2: the orchestrator produces the task plan from the goal text and the data state. A different goal (e.g. “absorb a rush order”) or a data event (resin delayed) produces a different plan and different sub-tasks."],
    ["2. Uses ≥ 2 external tools", "T1 file parser (CSV/XLSX in → clean tables out); T2 PostgreSQL factory DB (queries/writes); T3 OR-Tools CP-SAT solver (model in → plan + status out); T4 constraint checker; T5 document generator + SMTP e-mail."],
    ["3. Real action outside the chat", "Step 11: approved schedule written to the planning DB (status = RELEASED), per-machine work orders generated as PDF/XLSX, e-mail sent to shift supervisors, audit-log row added."],
    ["4. Human approval point", "Step 10, before any write or e-mail. The planner sees: the one selected plan (Gantt), cost / kWh / scrap vs. current plan, binding constraints, data warnings, solver status. Options: Approve · Edit (lock order/machine, re-solve) · Reject with reason."],
], [4.6, 12.8], size=9.3, bold_first_col=True)
para(d, "**Agent boundaries — never without explicit permission:** send commands to machines/PLC/SCADA; send a purchase order to a supplier "
        "(only drafts); override a maintenance window, safety limit or quality rule; silently change source data (corrections are proposed); "
        "release a plan the validator rejected; describe a plan as “optimal” unless the solver status is OPTIMAL; process personal data.",
     size=10.3, align="j", before=3, after=0)

# ---- 5 Data ----
h1(d, "5. Data")
para(d, "**Category: (b) fully synthetic data generated by the team**, plus **(a) officially published open data** for tariffs and "
        "energy context [R2–R5]. No real personal data: the workforce is represented only as anonymous crew counts per shift. "
        "If a factory later shares data, it will be used only with written owner permission and after anonymisation (category c).",
     align="j", after=2)
table(d, ["Dataset", "Format", "Expected volume (prototype)", "Key fields"], [
    ["Machines", "CSV/XLSX", "5–15 machines", "machine_id, type, rate (kg/h), kWh/kg, idle kW, eligible operations"],
    ["Orders & routes", "CSV/XLSX", "50–300 orders / month", "order_id, product family, qty, due date, route (op sequence)"],
    ["Materials & suppliers", "CSV", "20–60 SKUs", "sku, on-hand qty, BOM qty/unit, supplier lead time, arrival date"],
    ["Maintenance", "CSV", "≈10–40 windows / month", "machine_id, start, end, type (planned/breakdown)"],
    ["Crew capacity", "CSV", "3 shifts × 30 days", "shift, operators available, skills (no names)"],
    ["Energy & emissions", "JSON (open data)", "1 tariff table", "EMRC time-of-use periods & fils/kWh [R4–R5]‡; emission factor (see §7)"],
    ["Execution log", "PostgreSQL", "≈1–5 MB / month", "planned vs actual start, kWh, output, scrap per order"],
], [3.4, 2.4, 3.6, 8.0], size=9.3)
para(d, "Synthetic data is generated by a Python script with deliberate defects (missing kWh values, duplicate IDs, late deliveries) "
        "so the data-quality step is tested on realistic, imperfect input — not one clean file. ‡The tariff is a configurable input: the July-2024 "
        "periods are used [R4], while MEMR’s Jan-2025 note gives off-peak as 05:00–17:00 [R5]; the current EMRC schedule will be confirmed before Phase Two.", size=10.3, align="j", before=2, after=0)

# ---- 6 Implementation ----
h1(d, "6. Implementation Plan")
table(d, ["Layer", "Tool / technology", "Why"], [
    ["Agents", "Python 3.11, LLM with JSON-schema tool calling (provider-agnostic wrapper), Pydantic", "Planning and interpretation only; typed, checkable outputs"],
    ["Optimisation", "Google OR-Tools CP-SAT (open source)", "Proves optimality or reports FEASIBLE + bound; handles scheduling, setups, cumulative crew"],
    ["Data & action", "PostgreSQL, pandas, openpyxl/ReportLab, SMTP", "Factory model, validation, work orders, e-mails, audit log"],
    ["App", "FastAPI backend, React frontend (upload, goal form, Gantt, approval screen)", "Simple, widely documented stack suitable for a student team"],
], [2.4, 8.2, 6.8], size=9.3)
spacer(d, 3)
table(d, ["Member (role)", "Responsibilities"], [
    ["[[Member 1]] – Agent lead", "Orchestrator, task planning, tool-calling, replan logic, prompt/eval tests"],
    ["[[Member 2]] – OR lead", "Scheduling model, two-stage objective, T4 constraint checker, solver benchmarks"],
    ["[[Member 3]] – Data & backend", "Synthetic data generator, T1 parser, PostgreSQL schema, FastAPI, e-mail/work-order tools"],
    ["[[Member 4]] – Frontend & evaluation", "Upload/goal/approval UI, Gantt, impact report, test scenarios and measurement"],
], [5.0, 12.4], size=9.3)
para(d, "Assign members by their actual majors before submission; roles above are the intended split.", size=8, color=GREY, before=1, after=2)
table(d, ["Phase Two week", "Milestone (what will be ready)"], [
    ["W1–W2", "Synthetic data generator; DB schema; T1 parser with data-quality report; baseline (manual-rule) planner"],
    ["W3–W4", "CP-SAT model (machines, routes, maintenance, materials, crew, tariff, setups); T4 checker; solver tests on 3 sizes"],
    ["W5–W6", "Orchestrator + 5 agents + replan loop; approval screen; T5 work orders and e-mail; audit log"],
    ["W7–W8", "End-to-end demo on 5 scenarios (incl. delayed material, breakdown, rush order); impact report; hardening"],
], [2.8, 14.6], size=9.3)
para(d, "**Estimated monthly operating cost (prototype):** cloud VM 2 vCPU/4 GB ≈ 10 JOD; LLM API with a hard spending cap of 15 JOD "
        "(≈300 planning runs; a local open-weight model is the fallback at 0 JOD API cost); e-mail and domain ≈ 2 JOD; OR-Tools, PostgreSQL, "
        "FastAPI and React are free. **Total ≈ 27 JOD/month (estimate; to be re-checked against provider prices when the model is chosen).** "
        "Timeline assumes 8 weeks; it will be aligned to the official Phase-Two dates.", size=10.3, align="j", before=3, after=0)

# ---- 7 Impact ----
h1(d, "7. Impact")
para(d, "**Why this is a Green Economy & Energy project:** electricity cost, kWh and scrap are terms of the objective function — removing them "
        "changes the plan. The green effect is therefore a direct output of each planning decision, and it is measured per order after execution.",
     size=10.3, align="j", after=2)
para(d, "**Simulated impact (synthetic data, not measured).** A two-day synthetic plant (2 extruders with different kWh/kg, 1 converting line, "
        "10 orders, 3 product families, a 4-h maintenance window, a late resin delivery, 2–3 operators per shift, EMRC medium-industry tariff [R4]) "
        "was solved with OR-Tools CP-SAT and compared with an earliest-due-date, start-as-soon-as-possible rule that stands in for manual planning. "
        "Both solver stages returned **OPTIMAL**; the independent checker found **0 violations** in either plan.", align="j", after=2)
TONNES = 4.02  # total kg produced in the synthetic run (4,020 kg) / 1000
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
# allow the impact table to break between rows (header row repeats); keep each group heading with its first row
for k, row in enumerate(t.rows):
    keep = (k == 0) or (k >= 1 and len(rows[k - 1]) == 1)
    for c in row.cells:
        for p in c.paragraphs: p.paragraph_format.keep_with_next = keep
para(d, f"†Working factor implied by MEMR’s NEEAP industry targets (92.44 ktCO₂e ÷ 203.87 GWh) [R3]; to be replaced by an official grid emission "
        f"factor before any measured claim. The plan finishes later ({o['makespan_h']:.1f} h vs {b['makespan_h']:.1f} h) but every order is still on time; "
        "this trade-off is shown to the planner at the approval step.", size=9.3, color=GREY, align="j", before=1, after=2)
figure(d, "fig_gantt.png", 17.0, "Figure 2. Synthetic two-day schedules. OPTIFACT moves extrusion out of the 17:00–23:00 peak, groups product families "
          "(1 changeover instead of 8) and uses the more efficient extruder M1 where deadlines allow.", size=8)
para(d, "**Expected impact (pilot target, not yet achieved):** ≥10% lower energy cost and ≥5% lower kWh per tonne at an unchanged on-time "
        "rate, plus lower changeover scrap and fewer manual re-planning hours. **Measured impact:** after each approved plan, actual kWh "
        "(meter or machine log), output, scrap and delays are recorded per order, and OPTIFACT reports predicted vs actual. "
        "Only these logged values will be reported as achieved results.", align="j", after=2)

# ---- references ----
para(d, "References", size=9, bold=True, color=FOREST, before=2, after=1)
for k, t in REFS:
    para(d, f"[{k}] {t}", size=7.3, after=0.5)

d.save(OUT)
print("problem words:", words(PROBLEM))


