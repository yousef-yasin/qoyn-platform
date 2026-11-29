"""Green-identity workflow figure for the official proposal (fig_flow_green.png)."""
import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
from matplotlib.patches import FancyBboxPatch, Rectangle, Polygon

FOREST, INK, MUTED, LINE, AMBER = "#1B4D3E", "#1E1E1E", "#55615B", "#8C9A93", "#B7791F"
C_LLM, E_LLM = "#E7EEF5", "#2E6A8E"     # LLM agents (steel blue)
C_DET, E_DET = "#E3F1EA", "#1B6B4A"     # deterministic tools / solver (green)
C_HUM, E_HUM = "#FCEBDC", "#C65A1E"     # human decision
C_IO,  E_IO  = "#F2F3F2", "#7A7F7C"     # data / external systems
plt.rcParams.update({"font.family": "Calibri", "font.size": 8})

def box(ax, x, y, w, h, title, sub, fc, ec):
    ax.add_patch(FancyBboxPatch((x, y), w, h, boxstyle="round,pad=0.004,rounding_size=0.012", fc=fc, ec=ec, lw=1.0))
    ax.text(x + w / 2, y + h * 0.67, title, ha="center", va="center", fontsize=7.6, weight="bold", color=INK)
    ax.text(x + w / 2, y + h * 0.30, sub, ha="center", va="center", fontsize=6.4, color=MUTED, linespacing=1.15)

def arrow(ax, x1, y1, x2, y2, color=LINE):
    ax.annotate("", xy=(x2, y2), xytext=(x1, y1),
                arrowprops=dict(arrowstyle="-|>", color=color, lw=1.0, shrinkA=0, shrinkB=0, mutation_scale=9))

def chevron(ax, x, y, w, h, label, sub, fc, first=False):
    n = 0.012
    pts = [(x, y), (x + w - n, y), (x + w, y + h / 2), (x + w - n, y + h), (x, y + h)]
    if not first: pts.append((x + n, y + h / 2))
    ax.add_patch(Polygon(pts, closed=True, fc=fc, ec="white", lw=1.2))
    ax.text(x + w / 2 + (0 if first else n / 2), y + h * 0.63, label, ha="center", va="center", fontsize=7.0, weight="bold", color="white")
    ax.text(x + w / 2 + (0 if first else n / 2), y + h * 0.26, sub, ha="center", va="center", fontsize=5.9, color="#DCEBE3")

def fig_flow_green(path):
    H = 1.06
    fig = plt.figure(figsize=(7.0, 2.75 * H)); ax = fig.add_axes([0, 0, 1, 1])
    ax.set_xlim(0, 1); ax.set_ylim(0, H); ax.axis("off")
    # phase strip: Factory Data -> AI Agents -> OR -> Energy-efficient plan -> Human approval -> Execution -> Measured impact
    phases = [("Factory data", "steps 1·3·4", "#5E7F71"), ("AI agents", "steps 2·5·6", "#2E6A8E"),
              ("OR engine", "step 7", FOREST), ("Efficient plan", "steps 8·9", "#2F7D57"),
              ("Human approval", "step 10", E_HUM), ("Execution", "step 11", "#4F5B55"), ("Measured impact", "step 12", AMBER)]
    w = 0.98 / len(phases)
    for i, (l, s, c) in enumerate(phases):
        chevron(ax, 0.01 + i * w, H - 0.125, w + 0.004, 0.105, l, s, c, first=(i == 0))
    steps = [
        ("1", "Trigger", "goal submitted\nor data event", "io"),
        ("2", "Decompose", "orchestrator plans\nsub-tasks itself", "llm"),
        ("3", "Ingest & validate", "T1 parser, T2 SQL\n→ data-quality report", "det"),
        ("4", "Ask if missing", "blocking gaps →\nquestion to planner", "llm"),
        ("5", "Energy & constraints", "kWh/kg, tariff slots,\nmaintenance, crew, stock", "llm"),
        ("6", "Build model", "OR agent → JSON\nmodel spec", "llm"),
        ("7", "Solve", "T3 CP-SAT: min JOD,\nthen min kWh", "det"),
        ("8", "Validate", "T4 independent\nconstraint check", "det"),
        ("9", "Explain", "ONE plan: kWh, JOD,\nscrap, binding limits", "llm"),
        ("10", "APPROVE?", "planner approves,\nedits or rejects", "hum"),
        ("11", "Act", "T2 write + T5 work\norders & e-mails", "det"),
        ("12", "Measure", "actual kWh, scrap\nvs predicted", "io"),
    ]
    sty = {"llm": (C_LLM, E_LLM), "det": (C_DET, E_DET), "hum": (C_HUM, E_HUM), "io": (C_IO, E_IO)}
    bw, bh, gx = 0.148, 0.27, 0.0184
    y0, y1 = 0.555, 0.135
    for i, (n, t, s, k) in enumerate(steps):
        row, col = divmod(i, 6)
        if row == 1: col = 5 - col
        x = 0.01 + col * (bw + gx); y = y0 if row == 0 else y1
        fc, ec = sty[k]
        box(ax, x, y, bw, bh, f"{n}. {t}", s, fc, ec)
        if i < 11:
            if i == 5: arrow(ax, x + bw / 2, y, x + bw / 2, y1 + bh, color=ec)
            elif row == 0: arrow(ax, x + bw, y + bh / 2, x + bw + gx, y + bh / 2)
            else: arrow(ax, x, y + bh / 2, x - gx, y + bh / 2)
    ax.text(0.5, (y0 + y1 + bh) / 2, "Replan loop: a rejection at step 8 or step 10 returns the run to step 5/6 with the reason (max 3 cycles, then escalate to the planner)",
            ha="center", va="center", fontsize=6.7, color=E_LLM, style="italic")
    items = [(C_LLM, E_LLM, "LLM agent (decides what to solve)"), (C_DET, E_DET, "Deterministic tool / solver (computes, checks)"),
             (C_HUM, E_HUM, "Human decision"), (C_IO, E_IO, "Data / external system")]
    xs = [0.02, 0.27, 0.58, 0.76]
    for (fc, ec, t), x in zip(items, xs):
        ax.add_patch(Rectangle((x, 0.03), 0.018, 0.024, fc=fc, ec=ec, lw=0.9))
        ax.text(x + 0.025, 0.042, t, va="center", fontsize=6.8, color=INK)
    fig.savefig(path, dpi=300); plt.close(fig)

if __name__ == "__main__":
    fig_flow_green("fig_flow_green.png"); print("ok")
