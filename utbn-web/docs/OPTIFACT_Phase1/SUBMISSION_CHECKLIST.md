# OPTIFACT – RoboCraft 2.0.0 Phase One: submission checklist

Deadline: **30 Nov 2026, 11:59 PM**. Submit at https://robocraft.ras-ju.com. Late submissions are not accepted.

## A. You must fill these in (red `[...]` placeholders in the proposal .docx)

1. **Team name.** Appears in the title line, Section 1, and the **file name**: rename `[Team Name] – Green Economy & Energy.pdf` to `<Your Team Name> – Green Economy & Energy.pdf`.
2. For every member (Section 1): **name, university, major, academic year**.
3. **An IEEE membership number for at least one member.** This is mandatory; missing team/IEEE info costs points.
4. **Team leader contact:** e-mail and mobile.
5. Section 6 roles: replace `[Member 1..4]` with names, and match roles to the real majors.
6. If the team has fewer or more than 4 members, add or delete table rows.

After editing: export the PDF from the .docx, then check it is **≤ 5 pages** (it is 4 pages now).

## B. Evidence status (Section 3) – honest gaps

- The proposal uses four **verified published sources** (R1–R5, all read on 28 Nov 2026). This satisfies guide §3, option 3.
- **No interviews, surveys or field data exist.** The proposal marks this as `[PENDING]` and gives a plan. If you complete even one documented interview before submitting (person's name, role, date, key quotes), add it to Section 3 and remove `[PENDING]`. This is the cheapest way to raise the 9-point evidence score.
- No published statistic directly measures "fragmented planning" in Jordanian factories. The sources prove scale, energy relevance and the tariff signal; the interviews would prove the fragmentation itself.

## C. Figures to re-check if time allows

| Item | Value used | Note |
|---|---|---|
| EMRC tariff, medium industry | 79 / 69 / 59 fils/kWh (Jul 2024) | MEMR's Jan-2025 note gives off-peak as 05:00–17:00 (the 2024 article gave 05:00–14:00). Confirm the current schedule on emrc.gov.jo. |
| Emission factor | 0.453 kgCO₂e/kWh | **Derived** from the NEEAP industry target ratio. It is labelled as a working factor, not an official grid factor. |
| Imported energy share | 76 % (2023) | Read from the MEMR Energy Balance 2023 pie chart (local 24 %). |
| Monthly cost ≈ 27 JOD | Estimate | Re-check against the chosen LLM provider's price list. |

## D. Simulation – what it is and isn't

`source/sim.py` uses OR-Tools CP-SAT on a **fully synthetic** 2-day plant (10 orders, 3 machines). Both solver stages returned OPTIMAL, and the independent checker found 0 violations. Results are labelled *simulated*. The baseline is a heuristic rule, not observed factory practice. Re-run: `python sim.py && python figs.py && python build_a.py A.docx && python build_b.py B.docx`.

## E. Internal rubric QC matrix (not in the proposal)

| Rubric item (pts) | Where it is satisfied in the proposal |
|---|---|
| A1 Specific problem in users' language (8) | §2, 91 words, written from the planner's view |
| A2 Stakeholders & harm (5) | §2 (planners, managers, owners; bills, waste, overtime, late orders) + E1 |
| A3 Documented evidence (9) | §3 table E1–E4 with values, sources, dates; field evidence marked PENDING |
| A4 Limits of current handling (3) | §3 "Current handling and why it falls short"; §2 last sentence |
| B1 Goal decomposition (7) | §4 example goal, step 2 row, conditions table row 1, Figure 1 replan loop |
| B2 ≥ 2 external tools (6) | §4 T1–T5 with inputs → outputs; conditions table row 2 |
| B3 Real external action (7) | Step 11; conditions row 3 (DB RELEASED, PDF/XLSX work orders, e-mail, audit log) |
| B4 Human approval point (5) | Step 10 in Figure 1; conditions row 4 (what is shown, options) |
| C1 Complete workflow (9) | Figure 1 (12 steps, trigger → measure) + step table |
| C2 Agent decisions & basis (7) | Step table "What the agent decides, and on what basis" |
| C3 Tools, roles, outputs (5) | Step table, tool column + §6 technology table |
| C4 Agent boundaries (4) | "Agent boundaries — never without explicit permission" paragraph |
| D1 Realistic scope (6) | §6 8-week milestones; synthetic plant; no machine control |
| D2 Data available & policy (5) | §5 category (b) + (a), no personal data, field list |
| D3 Appropriate tools (4) | §6 technology table with reasons |
| E1 Task allocation (5) | §6 member/role table (**fill names and majors**) |
| E2 Timeline (3) | §6 W1–W8 table |
| E3 Team info + IEEE (2) | §1 (**fill**) |
| Track: energy price / emission source | §7 + R3–R5; footnotes † and ‡ |
| Track: impact in numbers | §7 table (kWh, JOD, kgCO₂e, scrap kg) |
| Track: proposes vs executes | Step 11 executes only after approval; supplier POs are drafts only |
