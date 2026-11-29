import json, sys
from common import *
from docx.enum.text import WD_ALIGN_PARAGRAPH as A

OUT = sys.argv[1]
R = json.load(open("sim_result.json"))
b, o = R["baseline"], R["optifact"]
def pct(x, y): return f"{(y - x) / x * 100:+.1f}%"
EF = 92.44e6 / 203.87e6

d = new_doc(body_pt=11, margins_cm=2.0, top_cm=1.6)
footer(d, "OPTIFACT · Comprehensive Project Report")

para(d, "OPTIFACT", size=22, bold=True, color=NAVY, after=0)
para(d, "AI-Powered Industrial Operations Optimization Platform — Comprehensive Project Report", size=12.5, color=NAVY, after=1)
para(d, "RoboCraft 2.0.0 · Track: Green Economy & Energy · Team [[TEAM NAME]] · Version 1.0, 28 November 2026", size=9.5, color=GREY, after=0)
rule(d, after=4)

note_box(d, "Summary", [
    "Jordanian factories plan production across departments that each optimise their own target — procurement, stores, maintenance, "
    "production and energy. OPTIFACT puts these into one factory data model. Specialised AI agents turn a planner’s compound goal into a "
    "formal optimisation model, and a deterministic Operational Research (OR) solver computes the plan. The planner sees **one** "
    "validated plan with its reasoning, feasibility checks and expected kWh, JOD and scrap impact. The plan is executed only after "
    "human approval, as released schedules, work orders and notifications.",
    f"On a fully synthetic two-day test plant, the solver’s plan used {abs(float(pct(b['kwh'], o['kwh'])[:-1])):.1f}% less electricity, cost "
    f"{abs(float(pct(b['energy_jod'], o['energy_jod'])[:-1])):.1f}% less in energy and had 1 changeover instead of 8, with all orders on time. "
    "This is a **simulated** result on synthetic data, not a measured factory result.",
], 17.0, size=9.5)

# 1 Vision
h1(d, "1. Vision")
para(d, "Every planning decision in a factory — which order runs on which machine, when, with which crew and material — also decides "
        "how much electricity is used, at what tariff, and how much raw material is lost. OPTIFACT aims to make these decisions "
        "**factory-wide, constraint-aware and measurable**: one decision mechanism that weighs delivery, cost, energy and waste together, "
        "proves that the plan is feasible, and then checks after execution whether the predicted savings actually happened.", align="j")

# 2 Problem
h1(d, "2. The Industrial Problem: Operational Fragmentation")
para(d, "A typical small or medium factory runs on departmental files. Procurement buys in bulk to lower the unit price, regardless of "
        "storage space or cash flow. Production sequences orders by due date without knowing about tomorrow’s maintenance window or a late "
        "resin delivery. Machines are loaded one at a time, which creates bottlenecks on one line and idle time on another. Energy-intensive "
        "steps land in the 17:00–23:00 peak tariff because nobody owns the electricity bill at planning time. Each choice makes sense "
        "locally; together they produce a plan that is expensive, wasteful and sometimes infeasible.", align="j")
para(d, "The missing element is not more dashboards. It is a **decision mechanism**: something that takes all hard constraints at once, "
        "computes the best feasible plan for the factory as a whole, and explains it. Today, the production planner plays that role by hand, "
        "and has to repeat it whenever an order, a delivery or a machine status changes.", align="j")
h2(d, "Who is affected")
for t in ["**Production planners** — rebuild schedules by hand and absorb every change.",
          "**Production / plant managers** — trade delivery reliability against overtime and energy cost without quantified options.",
          "**Owners of SMEs** — pay for peak-tariff electricity, scrap and late-delivery penalties.",
          "**The national economy** — industry is 16% of Jordan’s final energy consumption, and 76% of Jordan’s energy supply is imported [R2]."]:
    bullet(d, t)

# 3 Why existing approaches insufficient
h1(d, "3. Why Existing Approaches Are Insufficient")
table(d, ["Approach", "What it does well", "Why it does not solve the problem"], [
    ["Spreadsheets per department", "Flexible, cheap, familiar", "No shared model; conflicts are found late; no feasibility guarantee"],
    ["ERP / MRP reports", "Single record of orders and stock", "Show data and requirements; classic MRP plans against assumed lead times and does not optimise a finite-capacity schedule against a tariff"],
    ["Dedicated scheduling (APS) software", "Finite-capacity scheduling", "Specialist configuration; energy tariffs and scrap usually not in the objective; little explanation for non-experts"],
    ["Energy audits (national NEEAP focus [R3])", "Identify equipment-level savings", "Periodic studies; do not re-plan daily operations when orders or deliveries change"],
    ["General chat assistants (LLMs)", "Explain, summarise, suggest", "Produce several plausible suggestions with no proof that any of them satisfies all constraints; numbers can be invented"],
], [4.0, 4.4, 8.6], size=9)
para(d, "OPTIFACT keeps familiar file inputs and the ERP as the system of record, and adds an energy-aware, mathematically verified decision.", align="j", before=3)

# 4 Solution
h1(d, "4. Proposed Solution")
para(d, "OPTIFACT has four layers, and each kind of reasoning sits in the layer suited to it:", align="j")
for t in ["**Unified factory data model** (PostgreSQL): machines, routes, orders, materials, suppliers, maintenance, crew capacity, tariffs and execution logs, with one consistent set of identifiers.",
          "**AI agents** (LLM-based): interpret the goal, inspect data, find gaps and conflicts, choose the formulation and explain the result. They never produce the plan’s numbers.",
          "**OR engine** (OR-Tools CP-SAT; MILP solvers where suitable): computes the plan under hard constraints and reports status (OPTIMAL, FEASIBLE or INFEASIBLE) and the bound.",
          "**Control layer**: an independent constraint checker, a human approval gate, execution tools (database write, work orders, e-mail) and an audit and measurement log."]:
    bullet(d, t)

# 5 Architecture
h1(d, "5. Multi-Agent Architecture")
figure(d, "fig_arch.png", 15.6, "Figure 1. OPTIFACT architecture: LLM agents plan and interpret; deterministic tools compute and check; a human approves before execution.")
table(d, ["Component", "Responsibility", "Output (typed, Pydantic)"], [
    ["Central Orchestrator", "Builds and maintains the execution plan for a goal; assigns sub-tasks; chooses tools; detects failures, timeouts and missing data; replans when data or validation changes; assembles the decision package.", "Run plan, task states, decision package"],
    ["Factory Data Intelligence", "Reads uploads and DB tables; detects missing, duplicated or conflicting records; normalises machine, material and product IDs; asks the planner when a blocking value is missing.", "Clean tables + data-quality report"],
    ["Production Intelligence", "Routes, processing rates, eligible machines, precedence, maintenance windows, bottlenecks, due dates.", "Production constraints"],
    ["Resource & Energy", "Stock vs BOM, crew capacity per shift, kWh/kg and idle kW per machine, tariff periods; flags green-economy opportunities (load shifting, efficient-machine choice).", "Resource and energy constraints"],
    ["Supply Chain & Demand", "Supplier lead times, expected arrivals, order commitments; marks risks that make a plan infeasible (e.g. resin arriving after its latest start).", "Release dates, risk list"],
    ["OR Modeling", "Decomposes the goal into decision variables, objectives and constraints; selects the method (LP, MILP, CP, scheduling or routing); emits a model spec; never states solution values.", "JSON model spec"],
    ["Decision Validation", "Re-checks the solver output with an independent checker; checks data consistency and safety rules; rejects and triggers bounded replanning.", "Pass / violation list"],
], [3.6, 9.4, 4.0], size=9, bold_first_col=True)
h2(d, "Why this is genuinely agentic, not a fixed workflow or a chatbot")
para(d, "The sequence of work is not hard-coded. For a goal such as “absorb a rush order tomorrow”, the orchestrator skips the procurement "
        "analysis and adds a re-solve with locked in-progress jobs. If the data agent finds a missing energy rate, it inserts a clarification "
        "step. If the validator rejects a plan, it returns to modelling with the violated constraint. Runs also start without any chat, from "
        "database events such as a delayed delivery or a breakdown. Their effects are database records, files and e-mails. The LLM is "
        "deliberately confined to planning and interpretation; feasibility and optimality come from the solver and the checker.", align="j")

# 6 OR model
h1(d, "6. Operational Research Integration and Mathematical Model")
para(d, "For the prototype, the core problem is a **flexible job-shop scheduling problem** with sequence-dependent setups, machine "
        "unavailability, release dates, a time-varying cumulative crew limit and a time-of-use energy cost. It is solved with constraint "
        "programming (CP-SAT). The horizon is divided into 15-minute slots t; each operation j of order o is assigned to one eligible machine m.", align="j")
table(d, ["Element", "Formulation", "Meaning"], [
    ["Assignment", "Σ_m x(j,m) = 1", "each operation j runs on exactly one eligible machine"],
    ["Precedence", "S(j+1) ≥ E(j)", "route order inside each customer order"],
    ["Machine capacity", "NoOverlap(intervals on m ∪ maintenance of m)", "one job at a time; maintenance windows blocked"],
    ["Setups", "y(i,j,m) = 1 and f(i) ≠ f(j)  ⇒  S(j) ≥ E(i) + σ", "family change costs σ time and κ scrap (circuit over each machine’s sequence)"],
    ["Material release", "S(j) ≥ r(o)", "cannot start before order o’s material arrives"],
    ["Crew", "Σ active operations at t ≤ W(t)", "cumulative crew limit per shift"],
    ["Delivery (hard)", "E(last op of o) ≤ d(o)", "every order on time"],
    ["Stage 1 objective", "min Σ_j Σ_t kWh(j,m,t)·c(t) + κ·Σ changeovers", "energy cost at the tariff of each slot + scrap cost"],
    ["Stage 2 objective", "min Σ_j kWh(j,m)  s.t.  Stage-1 cost ≤ z1*", "least electricity among the cheapest plans"],
], [3.2, 7.3, 6.5], size=9, bold_first_col=True)
para(d, "**Why a hierarchical (lexicographic) objective.** Delivery, safety and maintenance are hard constraints, never traded off. Among "
        "feasible plans, cost comes first because it is how SMEs judge adoption; electricity is the tie-breaker, so a plan never costs "
        "more in order to save kWh unless the factory chooses that. This avoids arbitrary weights. Where a factory wants an explicit trade-off, "
        "the model switches to a weighted objective, cost + λ·kgCO₂e, with λ set by the user as an internal carbon price; the approval "
        "screen then shows the cost/emissions trade-off for several λ values. Neither formulation is claimed to be universally better: the "
        "choice is a factory policy.", align="j", before=3)
para(d, "**Scientific honesty about optimality.** Scheduling of this kind is NP-hard. OPTIFACT reports the solver status exactly: "
        "*OPTIMAL* only when CP-SAT proves the objective equals its bound; otherwise *FEASIBLE* with the remaining gap and the time limit used. "
        "Larger instances use a rolling horizon (e.g. 48 h solved in detail, the rest of the week at a coarser level). Other sub-problems "
        "use the matching method: lot-sizing and purchasing as MILP, maintenance timing as scheduling, and inbound routing as a VRP — "
        "each introduced only when the goal requires it.", align="j")

# 7 Website & workflow
h1(d, "7. Web Platform and User Workflow")
table(d, ["Screen", "Purpose"], [
    ["Data & health", "Upload CSV/XLSX or connect a DB export; see the data-quality report (missing, duplicate, conflicting values) and fix or confirm"],
    ["Goal composer", "Write the compound goal in plain language or pick a template; set the horizon and any locked orders"],
    ["Run monitor", "Live agent trace: sub-tasks, tool calls, questions to the planner, solver status"],
    ["Decision review (approval gate)", "One plan as a Gantt chart; kWh, JOD, scrap and on-time rate vs the current plan; binding constraints; warnings. Approve · Edit & re-solve · Reject"],
    ["Released plans", "Released schedules, generated work orders, e-mail log"],
    ["Impact", "Predicted vs actual per order and per week; kWh/tonne, energy JOD, scrap kg, on-time %"],
], [4.6, 12.4], size=9, bold_first_col=True)
para(d, "Roles: the **planner** prepares and approves routine plans; the **production manager** must co-approve plans that "
        "cancel or move a confirmed customer delivery. All approvals are logged with user, time and the plan version.", align="j", before=3)

# 8 Worked example
h1(d, "8. Worked Example (synthetic plant)")
para(d, "Goal: *“Fulfil the 10 open orders before their deadlines, minimise operating cost and electricity, avoid material shortages, "
        "respect machine maintenance and stay within crew capacity.”* Plant (synthetic): extruders M1 (120 kg/h, 0.85 kWh/kg) and M2 (100 kg/h, "
        "1.10 kWh/kg), converting line M3; 3 product families with a 30-min purge (25 kg scrap) per family change; M1 maintenance 08:00–12:00 "
        "on day 1; family-C resin arrives day 1 at 18:00; 3 operators by day and 2 at night; EMRC medium-industry tariff [R4].", align="j")
steps = [
    "**Receive.** The planner submits the goal; the run is created with a 48-hour horizon.",
    "**Decompose.** Orchestrator plan: data check → facts → model → solve → validate → explain.",
    "**Retrieve and validate data.** T1 and T2 load 6 tables; the data agent reports that M2 has no idle-power value (non-blocking, so a flagged default is used) and that ‘EXT-01’ and ‘M1’ are the same machine.",
    "**Identify missing information.** Nothing blocking remains. Had kWh/kg been missing for M1, the run would have paused with a question to the planner.",
    "**Determine constraints.** Routes, rates, maintenance, crew per shift, resin arrival, three tariff periods.",
    "**Build the model.** The OR agent selects job-shop scheduling with setups; emits the JSON spec.",
    "**Invoke the solver.** CP-SAT solves Stage 1 (minimum energy + scrap cost) and Stage 2 (minimum kWh at that cost). Both return OPTIMAL.",
    "**Validate.** The independent checker re-verifies precedence, deadlines, maintenance, material and crew limits: 0 violations.",
    "**Select one plan.** There is no menu of options. The selected plan runs families in blocks, keeps extrusion out of the peak and prefers the more efficient M1.",
    f"**Explain.** Energy {o['energy_jod']:.2f} vs {b['energy_jod']:.2f} JOD; {o['kwh']:,.0f} vs {b['kwh']:,.0f} kWh; 1 vs 8 changeovers; all orders on time. Binding constraints: O9’s deadline and the resin arrival. The plan finishes 7 h later than the baseline but within every due date.",
    "**Request approval.** The planner approves, or locks an order and re-solves.",
    "**Act.** The schedule is written as RELEASED, per-machine work orders (PDF/XLSX) are generated and supervisors are e-mailed.",
    "**Log predicted vs actual.** Actual kWh, output and scrap are recorded per order and compared with the forecast.",
]
for t in steps: bullet(d, t, num=True, after=1)

# 9 Green economy
h1(d, "9. Green Economy and Energy Impact")
para(d, "Sustainability is in the objective function, not in an appendix: energy cost is computed per 15-minute slot at the applicable "
        "tariff, kWh depends on which machine is chosen, and changeover scrap is a cost term. The three levers are **load shifting** to "
        "cheaper periods (EMRC peak 79 vs off-peak 59 fils/kWh for medium industry [R4]; MEMR estimates savings “may reach up to 15%” [R5]), "
        "**efficient-machine assignment** (lower kWh/kg) and **sequencing to cut changeover scrap**.", align="j")
figure(d, "fig_gantt.png", 15.8, "Figure 2. Synthetic two-day schedules: rule-based baseline vs OPTIFACT (EMRC medium-industry tariff bands shaded).")
table(d, ["Metric (synthetic 2-day run)", "Baseline", "OPTIFACT", "Change", "Calculation"], [
    ["Electricity (kWh)", f"{b['kwh']:,.0f}", f"{o['kwh']:,.0f}", pct(b['kwh'], o['kwh']), "Σ kg × kWh/kg of the assigned machine"],
    ["Energy cost (JOD)", f"{b['energy_jod']:.2f}", f"{o['energy_jod']:.2f}", pct(b['energy_jod'], o['energy_jod']), "Σ slot kWh × tariff / 1000"],
    ["kWh in peak period", f"{b['peak_kwh']:,.0f}", f"{o['peak_kwh']:,.0f}", pct(b['peak_kwh'], o['peak_kwh']), "kWh scheduled 17:00–23:00"],
    ["Changeovers / scrap (kg)", f"{b['changeovers']} / {b['scrap_kg']}", f"{o['changeovers']} / {o['scrap_kg']}", pct(b['scrap_kg'], o['scrap_kg']), "changeovers × 25 kg (assumed)"],
    ["Late orders", "0", "0", "—", "finish > due date"],
    ["Emissions avoided (kgCO₂e)", "—", f"≈{(b['kwh'] - o['kwh']) * EF:.0f}", "", f"kWh saved × {EF:.3f}†"],
], [4.3, 2.2, 2.2, 1.7, 6.6], size=9, align_cols={1: A.CENTER, 2: A.CENTER, 3: A.CENTER})
para(d, "†Working factor derived from MEMR’s NEEAP industry targets (92.44 ktCO₂e ÷ 203.87 GWh) [R3], used until an official grid "
        "emission factor is adopted. The baseline is an earliest-due-date, start-as-soon-as-possible rule standing in for manual planning; "
        "it is not observed factory practice. One instance does not establish general savings: Phase Two will report the distribution over "
        "at least 30 randomised synthetic instances.", size=8.5, color=GREY, align="j", before=1)
para(d, "**Three kinds of impact are always kept apart:** *expected* (targets: ≥10% lower energy cost and ≥5% lower kWh/tonne at an "
        "unchanged on-time rate), *simulated* (solver results on synthetic data, as above) and *measured* (logged actual values after "
        "approved plans run). Only measured values will be presented as achieved.", align="j", before=2)

# 10 Jordan
h1(d, "10. Jordanian Context and Adoption Path")
for t in ["**Scale:** the Jordan Chamber of Industry reports ≈254,000 workers in ≈18,000 industrial establishments (June 2026) and calls for "
          "reducing production and energy costs [R1].",
          "**Energy dependence:** industry is 16% of final energy consumption, and 76% of energy supply is imported (2023) [R2].",
          "**Policy fit:** the Third NEEAP targets 203.87 GWh of industrial savings by 2026, notes that SMEs hold “an important share of "
          "energy consumption due to their large number”, and names food processing and textiles as target industries [R3].",
          "**Price signal:** the EMRC time-of-use tariff for medium and large industry (in force since July 2024) makes the timing of "
          "operations directly worth money [R4, R5]. MEMR notes that it requires a smart meter, which also provides OPTIFACT’s measurement data."]:
    bullet(d, t)
para(d, "**Adoption path.** (1) Pilot: one production line in a volunteer SME — food processing, plastics or textiles — using file "
        "exports only. (2) Plant: all lines, a connection to the factory’s ERP export and smart-meter data. (3) Multi-site and sector "
        "level: shared templates per industry through chamber partnerships. **Evidence still required:** no interviews, survey, "
        "factory data or partnership exists yet. The plan is 3 documented planner interviews, a short survey of ≥15 planners or plant "
        "engineers, and one anonymised week of planning files with written permission.", align="j", before=2)

# 11 Tech
h1(d, "11. Technical Implementation")
table(d, ["Concern", "Technology", "Purpose / separation"], [
    ["Planning & interpretation", "LLM with JSON-schema tool calling, provider-agnostic wrapper", "Decides sub-tasks and tools; writes explanations from tool outputs"],
    ["Structured outputs", "Pydantic models", "Every agent output is typed and validated before use"],
    ["Data validation", "pandas + rule checks", "Deterministic data-quality report (no LLM judgement on numbers)"],
    ["Optimisation", "Google OR-Tools CP-SAT (HiGHS/CBC for MILP)", "Computes plans; returns status, objective, bound"],
    ["Verification", "Independent Python constraint checker", "Re-checks the plan without sharing solver code"],
    ["Approval & execution", "FastAPI, PostgreSQL, ReportLab/openpyxl, SMTP", "Approval gate, released schedules, work orders, e-mail"],
    ["Front end", "React + a Gantt component", "Upload, goal, trace, decision review, impact"],
    ["Logging", "PostgreSQL audit tables", "Every tool call, approval and predicted-vs-actual record"],
], [3.8, 5.6, 7.6], size=9, bold_first_col=True)

# 12 Prototype & evaluation
h1(d, "12. Prototype Scope and Evaluation Plan")
para(d, "**Prototype (Phase Two):** one synthetic plant (5–15 machines, 50–300 orders/month), the full loop from goal to released work "
        "orders, and five scenarios: a normal week, a delayed material delivery, a machine breakdown, a rush order and missing data. Not in "
        "scope: live machine control, supplier ordering, multi-site planning.", align="j")
table(d, ["Dimension", "Metric", "Target"], [
    ["Correctness", "Constraint violations in released plans (independent checker)", "0"],
    ["Solver", "Status and gap; solve time at 3 instance sizes", "OPTIMAL or gap ≤ 5% within 60 s"],
    ["Agent", "Correct decomposition on 20 test goals; detection of injected data defects", "≥ 90%; ≥ 95%"],
    ["Impact (simulated)", "Energy JOD, kWh/tonne, scrap, on-time vs baseline over ≥ 30 instances", "Report median and range"],
    ["Usability", "Planner time from goal to approved plan (pilot, pending)", "Measure; no target claimed"],
], [3.2, 9.8, 4.0], size=9)

# 13 Risks
h1(d, "13. Risks, Limitations and Scalability")
table(d, ["Risk / limitation", "Mitigation"], [
    ["Poor or incomplete factory data", "Data-quality report; blocking-gap questions; flagged defaults; never silent edits"],
    ["LLM misinterprets the goal or invents values", "Typed outputs; numbers only from tools; the checker rejects invalid plans; the human gate"],
    ["Model does not match shop-floor reality", "Predicted-vs-actual log; parameter updates; planner can lock or adjust before approval"],
    ["Large instances solve slowly", "Time limits with honest FEASIBLE status; rolling horizon; decomposition by line"],
    ["Tariff or emission factor changes", "Tariff and factor are configurable inputs with source and date"],
    ["Trust and adoption", "One explained plan, binding constraints shown, small pilot first, and the human keeps the final say"],
    ["Safety", "No machine/PLC control; maintenance and safety rules are hard constraints that cannot be overridden"],
], [6.0, 11.0], size=9)
para(d, "**Scalability.** New modules (procurement lot-sizing, maintenance timing, smart-meter re-planning, ERP connectors) enter "
        "through the same path: model spec, solver, checker and human approval.", align="j", before=3)

para(d, "References", size=10, bold=True, color=NAVY, before=6, after=1)
for k, t in REFS:
    para(d, f"[{k}] {t}", size=8, after=1)
d.save(OUT)
print("ok")

