"""QOYN diagrams drawn with the reference report's own primitives (figs.py: box / arrow / legend / palette)."""
import matplotlib.pyplot as plt
from matplotlib.patches import Rectangle
from figs import box, arrow, C_LLM, C_DET, C_HUM, C_IO, E_LLM, E_DET, E_HUM, E_IO, INK


def legend(ax, x, y):
    """Same legend layout as figs.legend, with QOYN labels."""
    items = [(C_LLM, E_LLM, "AI agent (plans, decides)"), (C_DET, E_DET, "External tool / API"),
             (C_HUM, E_HUM, "Human decision"), (C_IO, E_IO, "Data / platform")]
    for i, (fc, ec, t) in enumerate(items):
        ax.add_patch(Rectangle((x + i * 0.245, y), 0.018, 0.022, fc=fc, ec=ec, lw=0.9))
        ax.text(x + i * 0.245 + 0.025, y + 0.011, t, va="center", fontsize=6.8, color=INK)


def fig_arch(path):
    fig = plt.figure(figsize=(7.0, 3.95)); ax = fig.add_axes([0, 0, 1, 1]); ax.set_xlim(0, 1); ax.set_ylim(0, 0.93); ax.axis("off")
    # inputs
    box(ax, 0.01, 0.80, 0.17, 0.11, "Company project brief", "submitted on the platform\n(MSA or Jordanian dialect)", C_IO, E_IO, ss=6.0)
    box(ax, 0.01, 0.62, 0.17, 0.12, "Student skill profiles", "skills, levels, evidence,\navailable hours", C_IO, E_IO)
    box(ax, 0.01, 0.46, 0.17, 0.10, "Platform database\n(PHP web app + MySQL)", "", C_IO, E_IO, bold=False, ts=7)
    # orchestrator
    box(ax, 0.24, 0.80, 0.52, 0.11, "Orchestrator (LLM)",
        "receives the goal  ·  builds its own plan  ·  delegates  ·  calls tools  ·  replans", C_LLM, E_LLM)
    arrow(ax, 0.18, 0.855, 0.24, 0.855)
    names = [("Requirements\nanalyst", "requirements card,\nclarifying question"), ("Gap\nanalyst", "skill coverage,\nproven > declared"),
             ("Team\nbuilder", "skill-compatible,\nexplained team"), ("Delivery\nplanner", "milestones\n& tasks"),
             ("Delivery\ntracker", "progress, risk,\nweekly report")]
    xs = [0.24 + i * 0.1 for i in range(5)]
    for x, (t, s) in zip(xs, names):
        box(ax, x, 0.55, 0.093, 0.17, t, s, C_LLM, E_LLM, ts=7.2, ss=6.0)
        arrow(ax, x + 0.0465, 0.80, x + 0.0465, 0.72, color=E_LLM)
    arrow(ax, 0.18, 0.68, 0.24, 0.66)
    arrow(ax, 0.18, 0.51, 0.24, 0.60)
    # tools column
    box(ax, 0.80, 0.80, 0.19, 0.11, "External tools", "", C_DET, E_DET, ts=7.5)
    tools = ["LLM API (Gemini): analyse, plan", "Platform DB: profiles, evidence","GitHub REST API: repo, issues",
             "SMTP e-mail: invites, alerts", "PDF reports (ReportLab)"]
    for i, t in enumerate(tools):
        ax.text(0.805, 0.755 - i * 0.048, t, fontsize=6.3, color=INK, va="center")
    ax.add_patch(Rectangle((0.80, 0.52), 0.19, 0.265, fc="none", ec=E_DET, lw=0.8, ls=(0, (3, 2))))
    arrow(ax, 0.76, 0.855, 0.80, 0.855, color=E_DET, style="<|-|>")
    # team & task proposal + checkpoint
    box(ax, 0.24, 0.31, 0.25, 0.15, "Team & task proposal",
        "requirements matched to proven skills;\ntasks by skill and workload", C_LLM, E_LLM)
    arrow(ax, xs[2] + 0.0465, 0.55, 0.40, 0.46, color=E_LLM)
    box(ax, 0.53, 0.31, 0.23, 0.15, "Decision package",
        "team, coverage matrix, reason per\nstudent, gaps, fallback, task plan", C_LLM, E_LLM)
    arrow(ax, 0.49, 0.385, 0.53, 0.385, color=E_LLM)
    arrow(ax, 0.755, 0.46, 0.755, 0.80, color=E_LLM, ls=(0, (3, 2)))
    ax.text(0.774, 0.635, "edit / reject → replan", fontsize=6.2, color=E_LLM, ha="center", va="center", rotation=90)
    box(ax, 0.80, 0.31, 0.19, 0.15, "HUMAN APPROVAL GATE", "supervisor + company:\napprove / edit / reject", C_HUM, E_HUM, ts=7.6)
    arrow(ax, 0.76, 0.385, 0.80, 0.385, color=E_HUM)
    # execution
    box(ax, 0.53, 0.08, 0.46, 0.15, "Execution (only after approval)",
        "GitHub repository, milestones & assigned issues · e-mail invitations\n· assignment records updated · weekly PDF report · audit log", C_IO, E_IO)
    arrow(ax, 0.895, 0.31, 0.895, 0.23, color=E_HUM)
    box(ax, 0.01, 0.08, 0.46, 0.15, "Delivery & work evidence",
        "students submit via GitHub or project files → company accepts\n→ repo link + accepted deliverable added to each student profile", C_IO, E_IO)
    arrow(ax, 0.53, 0.155, 0.47, 0.155)
    arrow(ax, 0.10, 0.23, 0.10, 0.46, ls=(0, (3, 2)))
    legend(ax, 0.02, 0.015)
    fig.savefig(path, dpi=300, bbox_inches="tight", pad_inches=0.03); plt.close(fig)


def fig_flow(path, w=7.0, h=2.75):
    fig = plt.figure(figsize=(w, h * 0.88)); ax = fig.add_axes([0, 0, 1, 1]); ax.set_xlim(0, 1); ax.set_ylim(0, 0.88); ax.axis("off")
    steps = [
        ("1", "Input", "company submits\nproject brief", "io"),
        ("2", "Plan", "orchestrator builds\nits own step plan", "llm"),
        ("3", "Requirements", "deliverables, skills;\nasks if incomplete", "llm"),
        ("4", "CONFIRM?", "company approves\nrequirements card", "hum"),
        ("5", "Skill gaps", "coverage per skill;\nDB → evidence", "llm"),
        ("6", "Form team", "skill-compatible\nteam + fallback", "llm"),
        ("7", "Assign tasks","milestones, tasks\nby skill & workload", "llm"),
        ("8", "APPROVE?", "supervisor + company:\napprove/edit/reject", "hum"),
        ("9", "Real action", "GitHub repo, issues,\ne-mail invitations", "det"),
        ("10", "Track weekly", "GitHub activity →\nreminders, PDF report", "llm"),
        ("11", "ACCEPT?", "company accepts\nthe delivery", "hum"),
        ("12", "Work evidence", "deliverable linked\nto student profile", "io"),
    ]
    sty = {"llm": (C_LLM, E_LLM), "det": (C_DET, E_DET), "hum": (C_HUM, E_HUM), "io": (C_IO, E_IO)}
    bw, bh, gx = 0.148, 0.30, 0.0184
    for i, (n, t, s, k) in enumerate(steps):
        row, col = divmod(i, 6)
        if row == 1: col = 5 - col
        x = 0.01 + col * (bw + gx); y = 0.56 - row * 0.44
        fc, ec = sty[k]
        box(ax, x, y, bw, bh, f"{n}. {t}", s, fc, ec, ts=7.6, ss=6.4)
        if i < 11:
            if i == 5:
                arrow(ax, x + bw / 2, y, x + bw / 2, y - 0.14, color=ec)
            elif row == 0:
                arrow(ax, x + bw, y + bh / 2, x + bw + gx, y + bh / 2)
            else:
                arrow(ax, x, y + bh / 2, x - gx, y + bh / 2)
    ax.text(0.5, 0.505, "Re-planning: no feasible team, a withdrawal or a slipped milestone  →  back to step 5/6 with a new option; executed only after step-8 approval",
            ha="center", va="center", fontsize=6.4, color=E_LLM, style="italic")
    legend(ax, 0.02, 0.02)
    fig.savefig(path, dpi=300, bbox_inches="tight", pad_inches=0.03); plt.close(fig)


if __name__ == "__main__":
    fig_arch("fig_arch_qoyn.png"); fig_flow("fig_flow_qoyn.png"); print("ok")
