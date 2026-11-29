import json, matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
from matplotlib.patches import FancyBboxPatch, Rectangle, Patch

NAVY, INK, MUTED, LINE = "#1F3A5F", "#1E1E1E", "#5F6B78", "#8A96A3"
C_LLM, C_DET, C_HUM, C_IO = "#E3ECF7", "#E6F4EF", "#FDEBDD", "#F2F2F2"
E_LLM, E_DET, E_HUM, E_IO = "#2370cd", "#00876c", "#d65a1c", "#7a7a7a"
plt.rcParams.update({"font.family": "Calibri", "font.size": 8})

def box(ax, x, y, w, h, title, sub="", fc=C_IO, ec=E_IO, bold=True, ts=8, ss=6.6):
    ax.add_patch(FancyBboxPatch((x, y), w, h, boxstyle="round,pad=0.004,rounding_size=0.012",
                                fc=fc, ec=ec, lw=1.0))
    if sub:
        ax.text(x + w / 2, y + h * 0.66, title, ha="center", va="center", fontsize=ts,
                weight="bold" if bold else "normal", color=INK)
        ax.text(x + w / 2, y + h * 0.30, sub, ha="center", va="center", fontsize=ss, color=MUTED, linespacing=1.15)
    else:
        ax.text(x + w / 2, y + h / 2, title, ha="center", va="center", fontsize=ts,
                weight="bold" if bold else "normal", color=INK, linespacing=1.15)

def arrow(ax, x1, y1, x2, y2, color=LINE, style="-|>", ls="-", lw=1.0, rad=0.0):
    ax.annotate("", xy=(x2, y2), xytext=(x1, y1),
                arrowprops=dict(arrowstyle=style, color=color, lw=lw, ls=ls, shrinkA=0, shrinkB=0,
                                connectionstyle=f"arc3,rad={rad}", mutation_scale=9))

def legend(ax, x, y):
    items = [(C_LLM, E_LLM, "LLM agent (plans, interprets)"), (C_DET, E_DET, "Deterministic tool / solver"),
             (C_HUM, E_HUM, "Human decision"), (C_IO, E_IO, "Data / external system")]
    for i, (fc, ec, t) in enumerate(items):
        ax.add_patch(Rectangle((x + i * 0.245, y), 0.018, 0.022, fc=fc, ec=ec, lw=0.9))
        ax.text(x + i * 0.245 + 0.025, y + 0.011, t, va="center", fontsize=6.8, color=INK)

# ---------------- Figure 1: architecture ----------------
def fig_arch(path):
    fig = plt.figure(figsize=(7.0, 3.95)); ax = fig.add_axes([0, 0, 1, 1]); ax.set_xlim(0, 1); ax.set_ylim(0, 0.93); ax.axis("off")
    # inputs
    box(ax, 0.01, 0.80, 0.17, 0.11, "Planner's compound goal", "web form / free text", C_IO, E_IO)
    box(ax, 0.01, 0.62, 0.17, 0.12, "Factory data", "CSV/XLSX uploads,\nMES/ERP export, SQL", C_IO, E_IO)
    box(ax, 0.01, 0.46, 0.17, 0.10, "Tariff & emission\nparameters", "", C_IO, E_IO, bold=False, ts=7)
    # orchestrator
    box(ax, 0.24, 0.80, 0.52, 0.11, "Central Orchestrator (LLM + state machine)",
        "builds plan  ·  assigns tasks  ·  calls tools  ·  detects failures  ·  replans", C_LLM, E_LLM)
    arrow(ax, 0.18, 0.855, 0.24, 0.855)
    # agents
    names = [("Factory Data\nIntelligence", "clean, reconcile IDs"), ("Production\nIntelligence", "routes, capacity,\nmaintenance"),
             ("Resource &\nEnergy", "kWh/unit, tariff,\ncrew, stock"), ("Supply Chain\n& Demand", "lead times,\norders, risk"),
             ("OR Modeling", "variables,\nconstraints,\nobjective → JSON")]
    xs = [0.24 + i * 0.1 for i in range(5)]
    for x, (t, s) in zip(xs, names):
        box(ax, x, 0.55, 0.093, 0.17, t, s, C_LLM, E_LLM, ts=7.2, ss=6.0)
        arrow(ax, x + 0.0465, 0.80, x + 0.0465, 0.72, color=E_LLM)
    arrow(ax, 0.18, 0.68, 0.24, 0.66)
    arrow(ax, 0.18, 0.51, 0.24, 0.60)
    # tools column
    box(ax, 0.80, 0.80, 0.19, 0.11, "Tool layer (deterministic)", "", C_DET, E_DET, ts=7.5)
    tools = ["T1 File parser & schema validator", "T2 Factory SQL database", "T3 OR solver (OR-Tools CP-SAT)",
             "T4 Constraint checker", "T5 Document & e-mail writer"]
    for i, t in enumerate(tools):
        ax.text(0.805, 0.755 - i * 0.048, t, fontsize=6.6, color=INK, va="center")
    ax.add_patch(Rectangle((0.80, 0.52), 0.19, 0.265, fc="none", ec=E_DET, lw=0.8, ls=(0, (3, 2))))
    arrow(ax, 0.76, 0.855, 0.80, 0.855, color=E_DET, style="<|-|>")
    # engine
    box(ax, 0.24, 0.31, 0.25, 0.15, "Operational Research Engine",
        "CP-SAT / MILP solver · hard constraints\nreturns plan, objective, status, gap", C_DET, E_DET)
    arrow(ax, xs[4] + 0.0465, 0.55, 0.40, 0.46, color=E_DET)
    box(ax, 0.53, 0.31, 0.23, 0.15, "Decision Validation",
        "agent + independent checker:\nconstraints, data, safety", C_DET, E_LLM)
    arrow(ax, 0.49, 0.385, 0.53, 0.385, color=E_DET)
    arrow(ax, 0.755, 0.46, 0.755, 0.80, color=E_LLM, ls=(0, (3, 2)))
    ax.text(0.774, 0.635, "reject → replan", fontsize=6.4, color=E_LLM, ha="center", va="center", rotation=90)
    box(ax, 0.80, 0.31, 0.19, 0.15, "HUMAN APPROVAL GATE", "planner approves /\nedits / rejects", C_HUM, E_HUM, ts=7.6)
    arrow(ax, 0.76, 0.385, 0.80, 0.385, color=E_HUM)
    # execution
    box(ax, 0.53, 0.08, 0.46, 0.15, "Execution (only after approval)",
        "write approved schedule to planning DB · generate work orders (PDF/XLSX)\n· e-mail shift supervisors · append audit log",
        C_IO, E_IO)
    arrow(ax, 0.895, 0.31, 0.895, 0.23, color=E_HUM)
    box(ax, 0.01, 0.08, 0.46, 0.15, "Monitoring & learning loop",
        "actual kWh, output, scrap, delays recorded per order →\npredicted vs actual report → parameter updates",
        C_IO, E_IO)
    arrow(ax, 0.53, 0.155, 0.47, 0.155)
    arrow(ax, 0.10, 0.23, 0.10, 0.46, ls=(0, (3, 2)))
    legend(ax, 0.02, 0.015)
    fig.savefig(path, dpi=300, bbox_inches="tight", pad_inches=0.03); plt.close(fig)

# ---------------- Figure 2: workflow ----------------
def fig_flow(path, w=7.0, h=2.75):
    fig = plt.figure(figsize=(w, h*0.88)); ax = fig.add_axes([0, 0, 1, 1]); ax.set_xlim(0, 1); ax.set_ylim(0, 0.88); ax.axis("off")
    steps = [  # (n, title, sub, kind)
        ("1", "Trigger", "goal submitted\nor data change", "io"),
        ("2", "Decompose", "orchestrator plans\nsub-tasks itself", "llm"),
        ("3", "Ingest & validate", "T1 parser, T2 SQL\n→ data-quality report", "det"),
        ("4", "Ask if missing", "blocking gaps →\nquestion to planner", "llm"),
        ("5", "Facts & constraints", "domain agents query T2\n→ typed constraints", "llm"),
        ("6", "Build model", "OR agent → JSON\nmodel spec", "llm"),
        ("7", "Solve", "T3 CP-SAT, 2-stage\n→ plan + status", "det"),
        ("8", "Validate", "T4 checker +\nagent review", "det"),
        ("9", "Explain", "one plan, impact,\nbinding constraints", "llm"),
        ("10", "APPROVE?", "planner approves,\nedits or rejects", "hum"),
        ("11", "Act", "T2 write + T5 work\norders & e-mails", "det"),
        ("12", "Measure", "predicted vs actual\nlogged per order", "io"),
    ]
    sty = {"llm": (C_LLM, E_LLM), "det": (C_DET, E_DET), "hum": (C_HUM, E_HUM), "io": (C_IO, E_IO)}
    bw, bh, gx = 0.148, 0.30, 0.0184
    for i, (n, t, s, k) in enumerate(steps):
        row, col = divmod(i, 6)
        if row == 1: col = 5 - col          # snake layout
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
    # replan loops
    x8 = 0.01 + 4 * (bw + gx); x7 = 0.01 + 5 * (bw + gx)
    ax.annotate("", xy=(0.01 + 5 * (bw + gx) + bw * 0.25, 0.56 + bh), xytext=(x8 + bw * 0.5, 0.12 + bh),
                arrowprops=dict(arrowstyle="-|>", color=E_LLM, lw=0.9, ls=(0, (3, 2)),
                                connectionstyle="arc3,rad=0", mutation_scale=8, alpha=0))
    ax.text(0.5, 0.505, "Replan loop: step 8 rejects or step 10 rejects  →  orchestrator returns to step 5/6 with the reason (max 3 cycles, then escalates)",
            ha="center", va="center", fontsize=6.8, color=E_LLM, style="italic")
    legend(ax, 0.02, 0.02)
    fig.savefig(path, dpi=300, bbox_inches="tight", pad_inches=0.03); plt.close(fig)

# ---------------- Figure 3: Gantt baseline vs optimised ----------------
def fig_gantt(path, res):
    fam = {"O1":"A","O2":"B","O3":"A","O4":"C","O5":"B","O6":"A","O7":"C","O8":"B","O9":"A","O10":"C"}
    col = {"A": "#257de0", "B": "#f47230", "C": "#00b894"}
    def tariff(h):
        h %= 24
        return 79 if 17 <= h < 23 else 59 if 5 <= h < 14 else 69
    fig, axs = plt.subplots(2, 1, figsize=(7.0, 2.9), sharex=True)
    for ax, key, title in [(axs[0], "base_ops", "Baseline: earliest-due-date, as-soon-as-possible dispatch"),
                           (axs[1], "opt_ops", "OPTIFACT: CP-SAT plan (cost-optimal, then minimum kWh)")]:
        for h0 in range(48):
            f = tariff(h0)
            if f == 79: ax.axvspan(h0, h0 + 1, color="#FBE3E3", lw=0)
            elif f == 69: ax.axvspan(h0, h0 + 1, color="#F4F1E6", lw=0)
        ax.axvspan(8, 12, ymin=0.70, ymax=0.97, color="none", hatch="////", ec="#999999", lw=0)
        rows = {"M1": 2, "M2": 1, "M3": 0}
        for p in res[key]:
            s, e = p["start"] / 4, p["end"] / 4
            ax.barh(rows[p["machine"]], e - s, left=s, height=0.62, color=col[fam[p["order"]]], ec="white", lw=0.8)
            if e - s >= 1.6:
                ax.text((s + e) / 2, rows[p["machine"]], p["order"], ha="center", va="center", fontsize=5.6, color="white", weight="bold")
        ax.set_yticks([0, 1, 2]); ax.set_yticklabels(["M3 convert", "M2 extruder", "M1 extruder"], fontsize=6.6)
        ax.set_title(title, fontsize=7.6, loc="left", color=INK, pad=3)
        for s in ["top", "right", "left"]: ax.spines[s].set_visible(False)
        ax.spines["bottom"].set_color("#BBBBBB"); ax.tick_params(length=0, labelsize=6.6)
        ax.set_xlim(0, 48)
    axs[1].set_xticks(range(0, 49, 4)); axs[1].set_xticklabels([f"{h%24:02d}:00" for h in range(0, 49, 4)])
    axs[1].set_xlabel("Hours from Day-1 00:00 (two-day horizon)", fontsize=6.8, color=MUTED)
    handles = [Patch(color=col[k], label=f"Family {k}") for k in "ABC"] + [
        Patch(fc="#FBE3E3", label="Peak 79 fils/kWh"), Patch(fc="#F4F1E6", label="Partial peak 69"),
        Patch(fc="white", ec="#BBBBBB", label="Off-peak 59"), Patch(fc="white", ec="#999999", hatch="////", label="M1 maintenance")]
    fig.legend(handles=handles, loc="lower center", ncol=7, fontsize=6.2, frameon=False, bbox_to_anchor=(0.5, -0.005),
               handlelength=1.2, columnspacing=1.0)
    fig.tight_layout(rect=(0, 0.07, 1, 1), h_pad=0.6)
    fig.savefig(path, dpi=300, bbox_inches="tight", pad_inches=0.03); plt.close(fig)

if __name__ == "__main__":
    import sys
    res = json.load(open("sim_result.json"))
    fig_arch("fig_arch.png"); fig_flow("fig_flow.png"); fig_gantt("fig_gantt.png", res)
    print("ok")
