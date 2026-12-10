# QOYN Chapters 1–2 — v3 changelog (2026-12-03)

**Files:** `QOYN_Chapters_1_2_Final_v3.docx` and `.pdf`, 27 pages.

**Backups** in `backup/`:
- the v2 files;
- the earlier v3 draft (`*_v3_prev.*`).

The v2 files themselves are unchanged.

## Concept
- The whole report now describes the approved concept as one workflow: student profile and skill analysis → company project creation (structured form or AI-assisted proposal) → company approval → AI project analysis → explainable matching → team formation and role assignment → project workspace → student execution → AI evaluation and a separate company evaluation → verified individual-contribution portfolio → company discovery (planned).
- Removed every product Phase 1/2/3, individual practice project, course module and learning-path workflow from the text, tables, figures and captions. No replacement phases were introduced.
- The Gantt chart is labelled as the academic development schedule. Its work-package labels no longer mention product phases.

## Chapter 1
- Problems P1–P7 and objectives O1–O8 follow the requested list. Each objective has a measurable indicator and is traced to a problem in Figure 1.2.
- The research question was rewritten.
- The research strategy (DSR, DSRM, FEDS) now maps to the workflow. An Operational Research formulation of matching and team formation was added, with a greedy heuristic compared against optimal solutions of small cases.
- The scope adds decision boundaries (AI proposes, the matching engine computes, the company approves and decides, students build) and a privacy limitation.
- Table 1.1 reports status and testing evidence from the code base:
  - Matching is described exactly as implemented: a role-family gate, then a weighted score (0.40 role, 0.30 skill overlap, 0.20 performance, 0.05 activity points, 0.05 success history, which is not yet populated), with the top-5 candidates shown.
  - Proficiency levels, AI progress monitoring and company discovery are listed as Planned.
  - Team complementarity is not optimised.

## Chapter 2
- Reorganised around the workflow themes:
  - employability;
  - taxonomies and skill gaps;
  - explainable matching;
  - team formation;
  - industry projects;
  - LLM agents, requirements and task decomposition;
  - monitoring;
  - assessment and portfolios.
- Table 2.1 now has evidence-type and limitation columns.
- Critical discussion added on:
  - the difference between AI-generated recommendations and deterministic scores;
  - matching fairness (activity points);
  - company approval as the safeguard against inaccurate AI specifications;
  - team-level results versus individual contribution evidence;
  - AI evaluation versus company evaluation.
- Eight challenges, including privacy and accountability.
- Gaps G1–G3 are framed as a specific design integration, with no claim to be the first platform.

## Figures
- Redrawn: central workflow (Figure 1.1), traceability (Figure 1.2) and gap analysis (Figure 2.5).
- Labels updated: skill analysis, lifecycle, dual evaluation, architecture and Gantt chart.
- 10 figures in total, all using the same terminology.

## References
- Added two references, both checked against Crossref and arXiv:
  - Juárez et al., 2021, ACM Computing Surveys (doi:10.1145/3465399);
  - Arora et al., 2023 (arXiv:2310.13976).
- Zawacki-Richter et al. (2019) was dropped because it is no longer cited.
- 44 references, all cited, IEEE order.

## Needs confirmation
- Whether a company or administrator review step exists for formed teams. It is not claimed.
- Whether there is a direct company–student messaging channel. Only team chat is claimed.
- Whether the AI agents produce non-functional requirements and workload estimates, and how good that output is.
- Chapter 4 still describes the old three-phase structure and the individual practice project.
- The individual practice-project feature still exists in the code base. The report omits it but does not claim it was removed.
- WP8 dates still need to be set with the supervisor.
