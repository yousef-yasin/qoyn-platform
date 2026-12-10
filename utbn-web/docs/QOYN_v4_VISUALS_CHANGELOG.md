# QOYN Chapters 1–2 — v4 visualization changelog (2026-12-03)

**Files:** `QOYN_Chapters_1_2_Final_v4.docx` and `.pdf` (29 pages).

v3 is unchanged. Concept, references (44), AAU template and section structure are the same as v3.

The figure count went from 10 to 13: 5 added, 1 redesigned, 1 removed. The List of Figures and the Table of Contents were regenerated.

## Added
| Figure | Content | Data basis |
|---|---|---|
| 1.2 | Cited evidence. Panel (a): Jordan unemployment (21.0%) and NEET rates (39%, 58%). Panel (b): returns to internship experience (≈14%, 12.6%, ≈6%). | Only values already cited in the text, from DoS 2026, Atallah & Alattas 2026, Nunley 2016, Baert 2021 and Margaryan 2022. The figure says the measures are not comparable with one another. |
| 2.2 | Worked example. Panel (a): skill-coverage heatmap. Panel (b): student–task matching matrix with the role-gate exclusions, the greedy pick and the optimal assignment. | **Illustrative**: 7 fictitious candidates and 5 tasks. Scores are computed with the real matching formula from `matching_engine.py` (role gate; weights 0.40/0.30/0.20/0.05/0.05; success history = 0). The figure and its caption are labelled "illustrative". |
| 2.3 | Team composition. Panel (a): radar chart of team skill coverage against project demand. Panel (b): demand vs. supply across the candidate pool. | Same illustrative dataset as Figure 2.2. |
| 2.5 | Project analysis: company brief → FR/NFR requirements → tasks with role and requirement → dependencies → milestones and deliverables. | **Illustrative**. It shows the target structure, not a recorded agent output. |

## Modified
- **Figure 2.6 (was 2.4).** Redesigned as three layers, separated by authority:
  - deterministic checks: reproducible, can only reject;
  - AI evaluation: advisory;
  - company evaluation: binding.

  The AI record and the company record are drawn separately. The smoke test is marked as an optional tool that is not installed in the development environment.
- **Renumbered:** framework 1.2→1.3, DSRM 1.3→1.4, architecture 1.4→1.5, Gantt chart 1.5→1.6, Luma 2.3→2.4, gap analysis 2.5→2.7. The in-text references were updated to match.

## Removed
- **Lifecycle swimlane (old Figure 2.2).** It duplicated the central workflow in Figure 1.1. The text now refers to Figure 1.1 instead.

## Text added
Each new figure has a discussion paragraph. The worked example draws only mechanism-level conclusions, all from the illustrative data:
- the role gate excludes S7 before any score is computed;
- the S3/S4 tie on skills is broken by performance and activity points;
- greedy assignment scores 3.82 against an optimum of 3.89;
- web security testing is a single-candidate bottleneck.

No claim of QOYN performance is made.

## Format
- **DOCX:** every figure is embedded as vector SVG, with a 300-dpi PNG fallback. Word uses the SVG.
- **PDF:** exported by WPS, which uses the 300-dpi PNGs.
- **Design:** consistent semantic colours throughout (blue = student, orange = company/demand, teal = deterministic, amber = AI, purple = human decision).
- **Validation:** the docx validator reports the same 3 schema warnings (document.xml and styles.xml) as v3, and the SVG embedding adds none.
