# -*- coding: utf-8 -*-
"""QOYN final RoboCraft Phase 1 proposal — approved QOYN content (QOYN_Final_Proposal_EN),
rendered in the visual style of the reference report (OPTIFACT proposal: common.py + figs.py primitives)."""
import sys
from common import *
from common import _runs
from docx.enum.text import WD_ALIGN_PARAGRAPH as A
from docx.shared import Pt, Cm
from docx.oxml import OxmlElement
from docx.enum.table import WD_TABLE_ALIGNMENT

OUT = sys.argv[1]

d = new_doc(body_pt=11, margins_cm=1.8, top_cm=1.4)
footer(d, "QOYN · RoboCraft 2.0.0 Phase One · Small & Medium Enterprises")


def keep_box(t):
    """Keep a one-cell note box on one page (no row split, paragraphs kept together)."""
    tr = t.rows[0]._tr; tr.get_or_add_trPr().append(OxmlElement("w:cantSplit"))
    ps = t.rows[0].cells[0].paragraphs
    for p in ps[:-1]:
        p.paragraph_format.keep_with_next = True
    return t


def dialect_box(title, items, width_cm=17.4, size=9.5):
    """Reference note box, with right-to-left runs for the Jordanian Arabic lines."""
    t = d.add_table(rows=1, cols=1); t.alignment = WD_TABLE_ALIGNMENT.CENTER
    borders(t, color="2370CD", sz=6); cell_margins(t, 70, 70, 120, 120)
    c = t.rows[0].cells[0]; c.width = Cm(width_cm); t.columns[0].width = Cm(width_cm); shade(c, NOTE_FILL)
    p = c.paragraphs[0]; p.paragraph_format.space_after = Pt(1)
    _runs(p, title, size + 0.5, NAVY, True)
    for it in items:
        p = c.add_paragraph(); p.paragraph_format.space_after = Pt(1); p.paragraph_format.line_spacing = 1.0
        if isinstance(it, tuple):
            p.alignment = A.RIGHT
            r = p.add_run(it[1]); r.bold = True; r.font.size = Pt(size + 0.5)
            rp = r._r.get_or_add_rPr(); rp.append(OxmlElement("w:rtl")); rp.append(OxmlElement("w:bCs"))
        else:
            _runs(p, it, size)
    return keep_box(t)


# ---- title block (reference style: no cover page) ----
para(d, "QOYN — AI Agents that Turn a Company’s Real Need into a Selected Student Team",
     size=15, bold=True, color=NAVY, after=1)
para(d, "RoboCraft 2.0.0 · Phase One Proposal · Track 4: **Small & Medium Enterprises** · Team: QOYN",
     size=9.5, color=GREY, after=0)
rule(d, after=2)

# ---- 1 Team ----
h1(d, "1. Team Information")
para(d, "**Team name:** QOYN   **Track:** Track 4 – Small & Medium Enterprises", size=10.3, after=2)
para(d, "QOYN is a three-member student team building an AI-agent layer that connects companies with university students through real "
        "company projects. Phase Two work is split into three roles:", size=10.3, align="j", after=2)
table(d, ["Team role", "Responsibilities in Phase Two"], [
    ["Orchestration lead", "Orchestrator and plan generation, requirements analyst, approval flow, integration"],
    ["Data & testing lead", "Gap analyst and team builder, test data, testing and measurement"],
    ["Integration & reporting lead", "GitHub and e-mail integration, tracker agent, weekly reports"],
], [4.6, 12.8], size=9.3, bold_first_col=True)

# ---- 2 Problem (<= 100 words, guide §3) ----
PROBLEM = ("A small business owner in Jordan needs an online ordering page, a sales dashboard or a simple automation, but has no IT department "
           "and no budget for a software company. Technology students, meanwhile, graduate without hands-on experience on real company projects. "
           "Today the two meet through traditional internships or personal contacts: nobody analyses the project’s requirements, students are not "
           "selected by their actual skills, and delivery is not tracked weekly. Projects stall: SME owners are left with digital needs that never "
           "get built, and students leave with an attendance certificate instead of verifiable proof of work.")
h1(d, "2. Problem")
para(d, PROBLEM, align="j", after=1)
para(d, f"({words(PROBLEM)} words)", size=8, color=GREY, after=0)

# ---- 3 Evidence ----
h1(d, "3. Problem Evidence")
para(d, "Method used: **figures from official / reliable published sources, with source and date** (guide §3). "
        "Together they describe two sides that need each other: graduates who lack real proof of work, and businesses that make up most of the "
        "economy without technical resources.", align="j", after=2)
table(d, ["#", "Verified figure", "Source & date", "What it shows"], [
    ["1", "Unemployment among Jordanians **21.4%** in Q3 2025 (**33.9%** for women); **51.0%** of the unemployed hold a qualification above secondary school; the quarter coincides with new graduates entering the labour market.",
     "Department of Statistics, Jordan — press release, Q3 2025 (2 Dec 2025) [1]", "Graduates enter a crowded market."],
    ["2", "Only about **1,700 of the 8,000** ICT graduates each year (**21%**) work in their field; the education system is described as credential-based rather than built on demonstrated skills.",
     "World Bank — PID, Jordan Youth, Technology, and Jobs (P170669), PIDA27633 (7 Nov 2019) [2]", "A degree is not experience."],
    ["3", "Employers repeatedly report gaps in graduates’ **practical, digital and soft skills**; youth not in employment, education or training exceeds **50%** among those with advanced education.",
     "ILO — Y-NEET in Jordan (3 Feb 2026) [3]", "What employers report."],
    ["4", "Micro, small and medium enterprises are **more than 99%** of firms in Jordan and employ **60%** of the workforce.",
     "ERF — Policy Brief No. 133 (Oct 2024) [4]", "The other side of the equation."],
], [0.7, 8.2, 4.9, 3.6], size=9.0)
para(d, "**Current handling and why it falls short.** No structured mechanism turns a company’s need into a project delivered by a well-matched "
        "team under real follow-up: requirements are not analysed, selection is not skill-based, and delivery is not tracked.",
     size=10.3, align="j", after=2)

# ---- 4 Workflow ----
h1(d, "4. Agent Workflow Design")
para(d, "QOYN is a **multi-agent system**: an orchestrator receives the goal and builds the plan, then delegates to specialised agents, each with "
        "defined tools and permissions (Figure 1). The agents **coordinate the project; they do not do the technical work**. Students write the code "
        "and submit deliverables through GitHub or project files, while the agents plan, select, track and document. When the gap analysis finds a "
        "skill no candidate covers, the agent proposes a joint company–student workshop, which is scheduled only after human approval.", align="j", after=2)
figure(d, "fig_arch_qoyn.png", 16.0, "Figure 1. QOYN architecture. Blue = AI agents that plan and decide; green = external tools / APIs; orange = human decision.", size=8)
para(d, "**Input and goal.** Work starts when a company submits a project brief on the platform. The orchestrator receives the goal “deliver this "
        "project with a suitable student team within the timeframe” and generates its own step plan for the situation: it adds a clarification step "
        "if the brief is incomplete, or a re-scoping or preparatory-workshop step if a required skill is not covered by any student.", align="j", after=2)
figure(d, "fig_flow_qoyn.png", 17.2, "Figure 2. The QOYN agent loop from input to work evidence, with its three human approval points (steps 4, 8 and 11).", size=8)
table(d, ["Agent", "What it decides, and on what basis", "Tool called → returns"], [
    ["Requirements analyst", "Whether the brief is sufficient and which deliverables and skills it needs; asks a clarifying question if it is incomplete.", "LLM API, e-mail → requirements card"],
    ["Gap analyst", "Coverage of each required skill among candidates; weights skills **proven by evidence** (a repository or an accepted project) above self-declared skills.", "Platform DB → skills, evidence, availability"],
    ["Team builder", "The team whose proven skills best match the requirements, within the team size and students’ available hours, with the reason each student was chosen.", "Platform DB, LLM API → team, coverage matrix, fallback"],
    ["Delivery planner", "Milestones and tasks per student by skill and workload.", "LLM API → task plan"],
    ["Delivery tracker", "Flags a milestone as at risk by an explicit rule, e.g. one week left and fewer than half its tasks closed.", "GitHub REST API, PDF → reminders, weekly report, alerts"],
], [3.2, 9.0, 5.2], size=9.0, bold_first_col=True)
para(d, "**The real action.** Only after approval, the agent creates the project repository on GitHub with milestones and assigned issues, e-mails "
        "the student invitations and updates the assignment records; each week it issues a PDF progress report to the company and alerts to the supervisor.",
     align="j", before=2, after=2)
keep_box(note_box(d, "Main human checkpoint — Step 8", [
    "The agent stops completely and shows the **academic supervisor and the company owner** the proposed team, the skill-coverage matrix, the reason "
    "each student was chosen, any uncovered gaps, the fallback option and the task plan. The decision — **approve, edit or reject** — is recorded with "
    "the approver’s name in the audit log. Two further checkpoints confirm the requirements (step 4) and accept the delivery (step 11)."], 17.4, size=9.3))
spacer(d, 3)
dialect_box("Jordanian Arabic input — illustrative example written by the team", [
    ("ar", "بدي موقع بسيط لمحلّي، الزباين يطلبوا منه وأنا أشوف الطلبات عالموبايل"),
    "“I want a simple website for my shop; customers order from it and I see the orders on my phone.” The agent extracts a responsive ordering "
    "page and a mobile order dashboard, then sends a clarifying question in the same dialect:",
    ("ar", "الدفع رح يكون عند الاستلام ولا بدك دفع إلكتروني؟"),
    "(“Will payment be cash on delivery, or do you want online payment?”) — because the answer changes the required skills and the team size."])
h2(d, "Team formation and task assignment by skill compatibility")
para(d, "The AI agents compare the confirmed requirements with each student’s skill profile. The gap analyst weights skills **proven by evidence** "
        "above self-declared skills; the team builder then proposes the students whose skills best fit the project, so that every critical skill is "
        "covered by at least one member, the team stays within the size the company set, each student has the available hours for their share, and no "
        "student is placed on more than one active project. The delivery planner assigns each task to the member whose skills match it, keeping "
        "workloads balanced. The proposal is **explainable**: the supervisor sees which skill each student covers and what remains uncovered.", align="j")
table(d, ["Mandatory condition (guide §2)", "How QOYN satisfies it"], [
    ["1. Receives a goal, decomposes it itself", "The orchestrator decomposes “deliver the project with a suitable team” into a plan that changes with the situation (steps 2 and 6, plus re-planning)."],
    ["2. Uses ≥ 2 external tools", "Platform database, GitHub REST API, SMTP e-mail, an LLM API and a PDF report generator."],
    ["3. Real action outside the chat", "Real GitHub repositories, milestones and issues; e-mail invitations and alerts; updated assignment records; weekly reports."],
    ["4. Human approval point", "Step 8 before any action, plus requirements confirmation (step 4) and delivery acceptance (step 11)."],
], [4.6, 12.8], size=9.3, bold_first_col=True)
para(d, "**Agent boundaries — never without explicit permission:** send an invitation, create a repository or add anyone to it before step-8 approval; "
        "change a student’s assignment after kick-off (it only proposes); write project code or submit deliverables on students’ behalf; award an academic "
        "grade; add work evidence before the company accepts the delivery; share student data beyond the minimum necessary; confirm any financial "
        "agreement or payment; close or cancel a project.", size=10.3, align="j", before=3, after=0)

# ---- 5 Data ----
h1(d, "5. Data")
para(d, "**Test data generated by the team** (fictitious records, no real people) and **officially published open data**, as permitted by the competition guide:", align="j", after=2)
table(d, ["Dataset", "Category", "Volume & format", "Contents"], [
    ["Student skill profiles", "Team-generated", "≈300 profiles, JSON/CSV", "skills and levels, available hours, major and year — fictitious names, realistic distributions"],
    ["Company project briefs", "Team-generated", "≈30 briefs, text or PDF", "Modern Standard Arabic and Jordanian dialect; some deliberately incomplete to test clarification"],
    ["Skills taxonomy", "Official open data", "ESCO subset, CSV", "technical subset of the European ESCO skills and occupations classification"],
    ["Delivery activity", "Team-generated", "≈10 test repositories", "created by the team in a sandbox GitHub organisation"],
], [3.6, 2.6, 3.6, 7.6], size=9.0)
para(d, "**Privacy.** No real personal data of identifiable people is used. A real company’s project brief is used only with the owner’s written consent "
        "and after anonymisation. GitHub and e-mail credentials are stored in environment variables, never in "
        "code, and every decision and approval is written to an audit log.", size=10.3, align="j", before=2, after=0)

# ---- 6 Execution plan ----
h1(d, "6. Execution Plan")
para(d, "**Starting point.** The team already has a working prototype of the QOYN platform (PHP web app, MySQL database and a Python AI service) with "
        "student skill profiles, weighted role matching, generation of a technical blueprint for a company project, and a GitHub integration that is "
        "implemented but not yet enabled. **Phase Two builds the agent layer described here:** autonomous planning, skill-based team formation, real actions "
        "on GitHub and e-mail, tracking and the approval checkpoints. **Tools:** Python (FastAPI), Gemini API, GitHub REST API, SMTP and ReportLab.",
     align="j", after=2)
table(d, ["Phase Two week", "Milestone (what will be ready)", "Team role"], [
    ["Week 1", "Generate test data, prepare the ESCO subset, database schema, sandbox GitHub organisation", "Data & testing + Integration"],
    ["Week 2", "Orchestrator and plan generation, requirements analyst (MSA + dialect), checkpoint 1", "Orchestration"],
    ["Week 3", "Gap analyst and team builder, compared with random selection", "Data & testing"],
    ["Week 4", "Main approval screen, GitHub and e-mail actions, audit log", "Orchestration + Integration"],
    ["Week 5", "Tracker agent, reminders, PDF report, delivery acceptance and work evidence", "Integration & reporting"],
    ["Week 6", "End-to-end run on 10 test projects, metric measurement, demo", "Whole team"],
], [2.6, 10.6, 4.2], size=9.3)
para(d, "**Ready in Phase Two:** the complete path on team-generated test data — from project brief to a real GitHub repository, invitations and a weekly report — "
        "with all three approval checkpoints. **Out of scope:** payments, academic grading and operation with real students. "
        "The weekly plan will be aligned with the official Phase Two dates.", size=10.3, align="j", before=2, after=2)
para(d, "**Estimated monthly operating cost** (about 30 projects per month): a small cloud server at USD 6–12, LLM API usage at USD 5–10 (or the free "
        "tier during development) and a domain at about USD 1; GitHub and e-mail stay within free tiers. **Total: roughly USD 12–23 "
        "(JOD 9–17) per month**, to be re-checked against provider pricing at launch.", size=10.3, align="j", after=0)

# ---- 7 Impact ----
h1(d, "7. Impact")
para(d, "If the agent works, a small business gets a structured project with a selected team and weekly follow-up without an IT department; the student "
        "leaves with real proof of work instead of an attendance certificate; and the supervisor gets an explained decision instead of an arbitrary "
        "selection. **The indicators below are targets to be measured in Phase Two on the team’s test projects — not achieved results.**", align="j", after=2)
table(d, ["Indicator", "Phase Two target"], [
    ["Time", "Brief turned into a team and plan ready for approval in **under 15 minutes** of processing time."],
    ["Team quality", "**100%** of critical skills covered wherever a feasible team exists, compared with random selection and “first come, first served” on the same projects."],
    ["Early warning", "At least **80%** of late milestones flagged one week before their due date in test delay scenarios."],
    ["Safety", "**Zero** sensitive actions executed without a human decision recorded in the audit log."],
    ["Work evidence", "Repository link and accepted deliverable attached to every student’s profile in **100%** of accepted projects, at an operating cost of a few dinars per project."],
], [3.4, 14.0], size=9.3, bold_first_col=True)
para(d, "**How impact will be measured.** Each indicator is measured on 10 test projects against two baselines on the same data: random selection "
        "and “first come, first served”. Timings and decisions come from the audit log, not from the team’s own estimates. If a real company gives "
        "written consent after the competition, the same indicators will be repeated in a small pilot, adding the company’s time saved, the accepted "
        "work evidence on each student’s profile, and the number of students who took part in a real project or joint workshop.",
     align="j", before=2, after=2)

# ---- references ----
para(d, "References", size=9, bold=True, color=NAVY, before=2, after=1)
for ref in ("[1] Department of Statistics, Jordan — press release on the unemployment rate, Q3 2025 (2 December 2025).",
            "[2] World Bank — Project Information Document, Jordan Youth, Technology, and Jobs (P170669), report PIDA27633 (7 November 2019).",
            "[3] International Labour Organization — Y-NEET in Jordan (3 February 2026).",
            "[4] Economic Research Forum (ERF) — Policy Brief No. 133 (October 2024)."):
    para(d, ref, size=7.6, after=0.5)

d.save(OUT)
print("problem words:", words(PROBLEM), "| plain split:", len(PROBLEM.split()))
