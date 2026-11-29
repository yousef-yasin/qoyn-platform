"""Build the deliverable documents from the single survey definition.

Usage:  python tools/build_docs.py
Output: docs/CampusBridge_Survey_Questions.pdf     (+ .html source)
        docs/CampusBridge_Sources_and_Assumptions.pdf (+ .html, + .md)

PDF rendering uses headless Chrome/Edge (Arabic shaping + RTL handled by the browser).
"""
import csv
import html
import os
import subprocess
import sys
from collections import Counter
from statistics import mean

from evidence import PERSONAS, SOURCES, SUGGESTIONS
from generate_synthetic import ROOT, columns, load_survey

DOCS = os.path.join(ROOT, "docs")
BROWSERS = [
    r"C:\Program Files\Google\Chrome\Application\chrome.exe",
    r"C:\Program Files (x86)\Google\Chrome\Application\chrome.exe",
    r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe",
    r"C:\Program Files\Microsoft\Edge\Application\msedge.exe",
]

e = html.escape

CSS = """
@page { size: A4; margin: 16mm 14mm; }
* { box-sizing: border-box; }
body { font-family: "IBM Plex Sans Arabic", "Segoe UI", Tahoma, Arial, sans-serif; color: #0f1b24; font-size: 10.5pt; line-height: 1.65; margin: 0; }
h1 { font-size: 20pt; margin: 0 0 4px; color: #0b6e75; }
h2 { font-size: 14pt; margin: 22px 0 8px; padding-bottom: 4px; border-bottom: 2px solid #0b6e75; break-after: avoid; }
h3 { font-size: 11.5pt; margin: 14px 0 6px; break-after: avoid; }
.sub { color: #44535f; margin: 0 0 12px; }
.box { border: 1px solid #d7dee4; border-radius: 8px; padding: 10px 12px; margin: 10px 0; background: #f6f9fa; break-inside: avoid; }
.warn { background: #fff4e0; border-color: #c98500; }
.q { border: 1px solid #d7dee4; border-radius: 8px; padding: 9px 12px; margin: 8px 0; break-inside: avoid; }
.q .n { display: inline-block; min-width: 26px; height: 22px; border-radius: 6px; background: #0b6e75; color: #fff; text-align: center; font-weight: 700; font-size: 9pt; line-height: 22px; margin-inline-end: 6px; padding: 0 5px; }
.q .t { font-weight: 700; }
.q .meta { color: #6b7883; font-size: 8.5pt; margin-inline-start: 6px; }
.q ul { margin: 6px 0 0; padding-inline-start: 22px; }
.q li { margin: 1px 0; }
code { font-family: Consolas, monospace; font-size: 8.5pt; color: #44535f; direction: ltr; unicode-bidi: embed; }
table { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 9pt; }
th, td { border: 1px solid #d7dee4; padding: 5px 7px; text-align: start; vertical-align: top; }
th { background: #eef2f5; }
.flow { display: flex; gap: 8px; align-items: stretch; flex-wrap: wrap; margin: 8px 0; }
.flow div { flex: 1; min-width: 120px; border: 1px solid #0b6e75; border-radius: 8px; padding: 6px 8px; font-size: 9pt; text-align: center; background: #e1f1f2; }
.tag-h { color: #2a78d6; font-weight: 700; } .tag-v { color: #c4501f; font-weight: 700; }
a { color: #0b6e75; word-break: break-all; }
.small { font-size: 8.5pt; color: #44535f; }
"""


def page(title, body):
    return ("<!doctype html><html lang='ar' dir='rtl'><head><meta charset='utf-8'><title>%s</title>"
            "<link href='https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap' rel='stylesheet'>"
            "<style>%s</style></head><body>%s</body></html>") % (e(title), CSS, body)


def opts_list(items, show_codes=True):
    return "<ul>" + "".join(
        "<li>%s%s</li>" % (e(o["label"]), (" <code>%s</code>" % e(o["code"])) if show_codes else "") for o in items
    ) + "</ul>"


def questionnaire_html(S):
    steps = S["steps"]
    n = 0
    common_before, branch, common_after = [], [], []

    def q(step, opts_html, num_override=None, note=""):
        req = "إلزامي" if step.get("required") else "اختياري"
        kind = {"group": "اختيار واحد", "single": "اختيار واحد", "multi": "اختيار متعدد", "scale": "مقياس 1–5",
                "matrix": "مصفوفة", "features": "تقييم 1–5 لكل ميزة", "text": "نص حر"}[step["type"]]
        if step.get("max"):
            kind += " (حد أقصى %d)" % step["max"]
        return ("<div class='q'><span class='n'>%s</span><span class='t'>%s</span><span class='meta'>%s · %s · <code>%s</code></span>%s%s</div>"
                % (num_override, e(step["title"]), kind, req, step["id"], ("<div class='small'>%s</div>" % note) if note else "", opts_html))

    out = []
    out.append("<h1>استبيان CampusBridge</h1><p class='sub'>احتياجات الطلبة الصم وضعاف السمع، والمكفوفين وضعاف البصر داخل المحاضرات الجامعية — النسخة %s</p>" % e(S["version"]))
    out.append("<div class='box'><b>الهدف:</b> التحقق من وجود مشاكل فعلية تواجه الطلبة ذوي الإعاقة السمعية والبصرية أثناء المحاضرات الجامعية، وقياس مدى فائدة الحلول التي يقترحها CampusBridge. "
               "<b>النطاق:</b> تجربة الطالب داخل المحاضرات فقط، ولا يتضمن أي ميزة تعتمد على الكاميرا أو التعرف على الإشارات أو تتبع حركات الجسم.</div>")
    out.append("<h2>منطق التفرع</h2><div class='flow'><div>صفحة البداية</div><div>س1: نوع الإعاقة (إلزامي)</div>"
               "<div><span class='tag-h'>سمعية</span> ← أسئلة الصم وضعاف السمع فقط<br><span class='tag-v'>بصرية</span> ← أسئلة المكفوفين وضعاف البصر فقط</div>"
               "<div>تعريف بميزات الفئة</div><div>تقييم الحل</div><div>ملخص الإجابات والإرسال</div></div>"
               "<p class='small'>الأسئلة المشتركة تظهر للفئتين بنفس الصياغة، أما خياراتها فتتغير حسب الفئة حيث يُذكر ذلك. سؤال التكرار والتأثير يعرض فقط المشاكل التي اختارها الطالب في السؤال السابق. عند تغيير نوع الإعاقة تُمسح إجابات الأسئلة الخاصة بالفئة.</p>")

    out.append("<h2>القسم الأول: أسئلة مشتركة</h2>")
    num = 0
    for st in steps:
        num += 1
        if st["type"] == "group":
            body = "<ul>" + "".join("<li>%s — %s <code>%s</code></li>" % (e(g["label"]), e(g["hint"]), k) for k, g in S["groups"].items()) + "</ul>"
            out.append(q(st, body, num))
        elif st["id"] == "severity":
            body = "".join("<div class='small'><span class='%s'>%s:</span></div>%s" % (t, e(S["groups"][gk]["label"]), opts_list(S["groups"][gk]["severity"]))
                           for gk, t in (("hearing", "tag-h"), ("visual", "tag-v")))
            out.append(q(st, body, num, "الخيارات تتغير حسب نوع الإعاقة المختار في السؤال 1."))
        elif st["id"] == "lecture_language":
            out.append(q(st, opts_list(S["lecture_language"]), num))
        if st["id"] == "lecture_language":
            break

    def branch_section(gk, tag):
        G = S["groups"][gk]
        res = ["<h2>القسم %s: أسئلة فئة %s</h2>" % ("الثاني" if gk == "hearing" else "الثالث", e(G["label"])),
               "<p class='small'>تظهر فقط لمن اختار <span class='%s'>%s</span>. ترقيم الأسئلة يتبع ترتيب ظهورها للطالب.</p>" % (tag, e(G["label"]))]
        k = 0
        for st in steps:
            k += 1
            src = st.get("source", "")
            if st["id"] in ("disability_type", "severity", "lecture_language"):
                continue
            elif st["id"] == "feature_usefulness":
                res.append("<div class='box'><b>شاشة تعريفية قبل أسئلة التقييم — ميزات CampusBridge لهذه الفئة:</b><ul>" +
                           "".join("<li><b>%s</b> <code>%s</code>: %s</li>" % (e(f["label"]), f["code"], e(f["desc"])) for f in G["features"]) + "</ul></div>")
                scale = " · ".join("%s = %s" % (kk, e(v)) for kk, v in S["scale5"].items())
                res.append(q(st, opts_list(G["features"]), k, "المقياس لكل ميزة: " + scale))
            elif st["type"] == "matrix":
                body = ("<div class='small'>يُعرض لكل مشكلة اختارها الطالب في السؤال السابق:</div><ul>"
                        "<li>التكرار: %s</li><li>التأثير على الفهم: %s</li></ul>" % (
                            " · ".join("%s (%s)" % (e(o["label"]), o["code"]) for o in S["frequency"]),
                            " · ".join("%s (%s)" % (e(o["label"]), o["code"]) for o in S["impact"])))
                res.append(q(st, body, k))
            elif st["type"] == "scale":
                res.append(q(st, "<ul>" + "".join("<li>%s = %s</li>" % (kk, e(v)) for kk, v in st["labels"].items()) + "</ul>", k))
            elif st["type"] == "text":
                res.append(q(st, "<div class='small'>حقل نصي حر (حتى 1000 حرف).</div>", k))
            elif src.startswith("group."):
                res.append(q(st, opts_list(G[src[6:]]), k))
            else:
                res.append(q(st, opts_list(S[src]), k))
        return res

    out += branch_section("hearing", "tag-h")
    out += branch_section("visual", "tag-v")

    out.append("<h2>ملاحظات التصميم</h2><ul class='small'>"
               "<li>عدد الشاشات لكل طالب: 14 سؤالاً + شاشة تعريف بالميزات + صفحة ملخص.</li>"
               "<li>جميع الأسئلة إلزامية ما عدا سؤال الاقتراحات.</li>"
               "<li>الخيار «لا أستخدم أي حل» و«لا توجد مخاوف» حصري: لا يمكن اختياره مع غيره.</li>"
               "<li>الواجهة تدعم قارئ الشاشة، والتنقل بلوحة المفاتيح، وتكبير الخط، والتباين العالي، وقراءة السؤال صوتياً.</li>"
               "<li>الرموز (code) هي القيم المخزنة في ملف CSV.</li></ul>")
    return page("استبيان CampusBridge — الأسئلة", "".join(out))


def data_stats(S):
    path = os.path.join(ROOT, "data", "synthetic_responses.csv")
    rows = list(csv.DictReader(open(path, encoding="utf-8-sig")))
    stats = {"n": len(rows), "groups": {}}
    for g in ("hearing", "visual"):
        R = [r for r in rows if r["disability_type"] == g]
        G = S["groups"][g]
        probs = Counter(p for r in R for p in r["problems"].split("|"))
        stats["groups"][g] = {
            "n": len(R),
            "severity": Counter(r["severity"] for r in R),
            "top_problems": [(next(x["label"] for x in G["problems"] if x["code"] == c), round(v * 100 / len(R))) for c, v in probs.most_common(3)],
            "sat": round(mean(int(r["satisfaction"]) for r in R), 2),
            "will": round(sum(int(r["likelihood"]) >= 4 for r in R) * 100 / len(R)),
            "interest": [(f["label"], round(sum(int(r["use_" + f["code"]]) >= 4 for r in R) * 100 / len(R))) for f in G["features"]],
        }
    return stats


def sources_md_and_html(S):
    st = data_stats(S)
    md, hb = [], []

    def both(m, h):
        md.append(m)
        hb.append(h)

    both("# CampusBridge — المصادر البحثية والافتراضات المستخدمة في توليد البيانات الاصطناعية\n",
         "<h1>المصادر البحثية والافتراضات</h1><p class='sub'>توثيق طريقة توليد 200 استجابة اصطناعية لاستبيان CampusBridge</p>")
    warn = ("**تنبيه أساسي:** ملف `data/synthetic_responses.csv` يحتوي **200 استجابة اصطناعية** مولّدة برمجياً لمحاكاة الاستبيان واختبار المشروع ولوحة النتائج. "
            "هي **ليست** إجابات حقيقية من 200 طالب، ولا تمثل دراسة ميدانية، ولا يجوز عرض أرقامها كنتائج فعلية أو الاستشهاد بها كدليل على حجم المشكلة. "
            "الدراسات المذكورة أدناه حددت **اتجاه** الأنماط (أي المشاكل أكثر شيوعاً لكل فئة، وأين يكون الرضا متوسطاً، وما المخاوف المتوقعة)، أما النسب الرقمية الدقيقة فهي **افتراضات** من فريق المشروع.")
    both(warn + "\n", "<div class='box warn'>%s</div>" % e(warn).replace("**", ""))

    both("\n## 1. طريقة التوليد\n", "<h2>1. طريقة التوليد</h2>")
    method = [
        "حُددت 8 «شخصيات» (Personas)، أربع لكل فئة، تمثل أنماطاً موثقة في الأدبيات (مثلاً: طالب أصم يعتمد على مترجم، طالب كفيف يعتمد على قارئ بشري).",
        "لكل شخصية: احتمال ظهور كل مشكلة، والحلول المستخدمة، ومستوى الصعوبة، والرضا، ومتوسط تقييم كل ميزة، واحتمال كل مخاوف.",
        "لكل مستجيب متغيرات كامنة عشوائية: شدة الصعوبة (توزيع طبيعي)، والميل للتقنية، وكونه متشككاً من الأدوات الجديدة (≈9%) — لتجنب الإجابات المتشابهة أو المثالية.",
        "التكرار والتأثير مترابطان مع شدة الصعوبة مع ضوضاء عشوائية؛ نسبة الفهم تنخفض مع زيادة الصعوبة وعدد المشاكل.",
        "قواعد واقعية إضافية: من يستخدم قارئ شاشة يقيّم ميزة تحويل النص إلى كلام أقل (لأنها متوفرة لديه)؛ مخاوف الدقة أعلى عندما تكون لغة المحاضرة إنجليزية أو مختلطة؛ من يعاني من ضوضاء القاعة يقيّم النص المباشر أعلى.",
        "النية في الاستخدام مشتقة من أعلى تقييمين للميزات مطروحاً منها أثر عدد المخاوف.",
        "المولّد حتمي (seed = 2076) ويمكن إعادة إنتاج الملف نفسه: `python tools/generate_synthetic.py`.",
        "كل صف في CSV يحمل عمود `persona` وعمود `evidence_refs` الذي يربطه بالمصادر أدناه، وعمود `data_type = synthetic`.",
    ]
    both("\n".join("- " + m for m in method) + "\n", "<ul>" + "".join("<li>%s</li>" % e(m).replace("`", "") for m in method) + "</ul>")

    both("\n## 2. المصادر\n", "<h2>2. المصادر</h2><p class='small'>مرتبة حسب الأولوية: دراسات أكاديمية محكّمة أولاً، ثم مصادر رسمية/مؤسسية، ثم صحفية. مستوى الاطلاع: قُرئ النص الكامل لـ S1 وS9 وملخص S6؛ بقية المصادر اعتُمد فيها على الملخص أو صفحة النشر — يُنصح بمراجعة النص الكامل قبل الاقتباس في التقرير النهائي.</p>")
    hb.append("<table><thead><tr><th>#</th><th>المصدر</th><th>النوع</th><th>النتيجة المستخدمة</th></tr></thead><tbody>")
    for k, s in SOURCES.items():
        md.append("### %s\n- **المرجع:** %s\n- **الرابط:** %s\n- **النوع:** %s\n- **ما استُخدم منه:** %s\n" % (k, s["cite"], s["url"], s["type"], s["finding"]))
        hb.append("<tr><td><b>%s</b></td><td>%s<br><a href='%s'>%s</a></td><td>%s</td><td>%s</td></tr>" % (
            k, e(s["cite"]), e(s["url"]), e(s["url"]), e(s["type"]), e(s["finding"])))
    hb.append("</tbody></table>")

    both("\n## 3. الشخصيات (Personas) والافتراضات الرقمية\n", "<h2>3. الشخصيات والافتراضات الرقمية</h2>")
    for pid, P in PERSONAS.items():
        G = S["groups"][P["group"]]
        lab = lambda lst, c: next((x["label"] for x in lst if x["code"] == c), c)
        probs = "، ".join("%s %d%%" % (lab(G["problems"], c), round(v * 100)) for c, v in sorted(P["problems"].items(), key=lambda x: -x[1]))
        feats = "، ".join("%s %.1f" % (lab(G["features"], c), v) for c, v in P["features"].items())
        md.append("### %s — %s (%d استجابة)\n- **الفئة:** %s / %s\n- **المصادر:** %s\n- **احتمال المشاكل:** %s\n- **متوسط الرضا الأساسي:** %.1f من 5\n- **متوسط تقييم الميزات الأساسي:** %s\n"
                  % (pid, P["title"], P["n"], G["label"], lab(G["severity"], P["severity"]), ", ".join(P["refs"]), probs, P["sat"], feats))
        hb.append("<div class='q'><span class='n'>%d</span><span class='t'>%s</span> <code>%s</code><span class='meta'>%s / %s · المصادر: %s</span>"
                  "<div class='small'><b>احتمال المشاكل:</b> %s<br><b>الرضا الأساسي:</b> %.1f/5 · <b>تقييم الميزات الأساسي:</b> %s</div></div>"
                  % (P["n"], e(P["title"]), pid, e(G["label"]), e(lab(G["severity"], P["severity"])), ", ".join(P["refs"]), e(probs), P["sat"], e(feats)))

    both("\n## 4. افتراضات عامة\n", "<h2>4. افتراضات عامة</h2>")
    assumptions = [
        "التوزيع: 104 إعاقة سمعية (50 أصم، 54 ضعيف سمع) و96 إعاقة بصرية (50 كفيف، 46 ضعيف بصر). لا توجد إحصاءات رسمية لأعداد هؤلاء الطلبة في الجامعات الأردنية (S14)، لذا اختير توزيع شبه متوازن لأغراض الاختبار.",
        "لغة المحاضرة: عربية 42%، مختلطة 40%، إنجليزية 18% — افتراض يعكس الجامعات الأردنية حيث تُدرَّس التخصصات العلمية غالباً بالإنجليزية.",
        "الرضا عن الحلول الحالية «متوسط» إجمالاً (≈2.6–2.9 من 5) بما يتسق مع نتائج S6 وS7 عن مستوى «متوسط» للخدمات والبيئة التعليمية.",
        "الطلبة المكفوفون كلياً يواجهون صعوبات أكثر من ضعاف البصر (S11)، والصم بلا مترجم منتظم أكثر من غيرهم (S1، S8).",
        "مخاوف الدقة هي الأعلى لدى فئة السمع بسبب تفاوت دقة التعرف الآلي على الكلام خاصة في البث المباشر (S3، S4).",
        "مخاوف التوافق مع أدوات الوصول أعلى لدى المكفوفين، وتقييم ميزة المساعد الذكي مرتفع مع قلق من الموثوقية (S9).",
        "≈40–55% يكتبون اقتراحاً إضافياً؛ الاقتراحات مأخوذة من قائمة مستوحاة من المصادر (مثل إشعار تغيّر الشريحة من S9، والتحكم بالخط والرجوع للخلف من S2، وقاموس المصطلحات من S3)، ولا يتضمن أي منها ميزة تعتمد على الكاميرا.",
        "التواريخ: موزعة عشوائياً بين 4 أكتوبر و9 نوفمبر 2026.",
    ]
    both("\n".join("- " + a for a in assumptions) + "\n", "<ul>" + "".join("<li>%s</li>" % e(a) for a in assumptions) + "</ul>")

    both("\n## 5. ملخص البيانات المولّدة (للتحقق فقط — ليست نتائج)\n", "<h2>5. ملخص البيانات المولّدة (للتحقق فقط — ليست نتائج)</h2>")
    for g, label in (("hearing", "إعاقة سمعية"), ("visual", "إعاقة بصرية")):
        x = st["groups"][g]
        line = "%s: n=%d · أعلى المشاكل: %s · متوسط الرضا %.2f · سيستخدمه (4–5): %d%% · الاهتمام بالميزات (4–5): %s" % (
            label, x["n"], "، ".join("%s %d%%" % p for p in x["top_problems"]), x["sat"], x["will"],
            "، ".join("%s %d%%" % p for p in x["interest"]))
        both("- " + line + "\n", "<p class='small'>%s</p>" % e(line))

    both("\n## 6. قاموس أعمدة CSV\n", "<h2>6. قاموس أعمدة CSV</h2>")
    dictionary = [
        ("response_id", "معرّف الاستجابة (SYN-xxxx للاصطناعية)"), ("submitted_at", "وقت الإرسال"),
        ("data_type", "synthetic أو real"), ("persona", "الشخصية التي ولّدت الصف (للاصطناعية فقط)"),
        ("evidence_refs", "المصادر الداعمة للشخصية مفصولة بـ |"), ("disability_type", "hearing / visual"),
        ("severity", "deaf, hoh, blind, low_vision"), ("lecture_language", "ar, en, mixed"),
        ("problems", "رموز المشاكل المختارة مفصولة بـ |"), ("freq_<code> / impact_<code>", "التكرار 1–4 والتأثير 1–5 لكل مشكلة مختارة (فارغ إن لم تُختر)"),
        ("comprehension", "lt25, 25_50, 50_75, gt75"), ("current_solutions", "رموز الحلول الحالية"),
        ("satisfaction", "1–5"), ("top_improvement", "رمز أكثر ما يحتاج تحسيناً"),
        ("use_<feature>", "تقييم فائدة الميزة 1–5 (ميزات الفئة فقط)"), ("likelihood", "1–5 (5 = بالتأكيد سأستخدمه)"),
        ("top_features", "أهم ميزتين"), ("concerns", "رموز المخاوف"), ("suggestion", "نص الاقتراح"),
    ]
    md.append("| العمود | الوصف |\n|---|---|\n" + "\n".join("| `%s` | %s |" % d for d in dictionary) + "\n")
    hb.append("<table><thead><tr><th>العمود</th><th>الوصف</th></tr></thead><tbody>" +
              "".join("<tr><td><code>%s</code></td><td>%s</td></tr>" % (e(a), e(b)) for a, b in dictionary) + "</tbody></table>")

    both("\n## 7. حدود البيانات\n", "<h2>7. حدود البيانات</h2>")
    limits = [
        "معظم المصادر دراسات نوعية بعينات صغيرة ومن مؤسسة واحدة، وكثير منها من خارج الأردن؛ لذا الأنماط تقريبية.",
        "لا تتضمن البيانات ارتباطات معقدة حقيقية (مثل التخصص أو السنة الدراسية) لأنها خارج نطاق الأسئلة.",
        "الغرض الوحيد من البيانات هو اختبار الاستبيان ولوحة النتائج وتجربة التحليل قبل جمع بيانات حقيقية.",
        "عند جمع إجابات حقيقية تُحفظ في storage/responses.jsonl وتظهر في لوحة النتائج تحت «حقيقية» منفصلة عن الاصطناعية.",
    ]
    both("\n".join("- " + l for l in limits) + "\n", "<ul>" + "".join("<li>%s</li>" % e(l) for l in limits) + "</ul>")
    return "\n".join(md), page("المصادر والافتراضات — CampusBridge", "".join(hb))


def find_browser():
    for b in BROWSERS:
        if os.path.exists(b):
            return b
    return None


def to_pdf(browser, html_path, pdf_path):
    url = "file:///" + html_path.replace("\\", "/")
    cmd = [browser, "--headless=new", "--disable-gpu", "--no-pdf-header-footer", "--virtual-time-budget=8000",
           "--print-to-pdf=" + pdf_path, url]
    subprocess.run(cmd, check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, timeout=120)
    if not os.path.exists(pdf_path) or os.path.getsize(pdf_path) < 2000:
        raise RuntimeError("PDF not produced: " + pdf_path)


def main():
    S = load_survey()
    assert len(columns(S)) > 10
    os.makedirs(DOCS, exist_ok=True)
    q_html = os.path.join(DOCS, "CampusBridge_Survey_Questions.html")
    s_html = os.path.join(DOCS, "CampusBridge_Sources_and_Assumptions.html")
    with open(q_html, "w", encoding="utf-8") as f:
        f.write(questionnaire_html(S))
    md, sh = sources_md_and_html(S)
    with open(s_html, "w", encoding="utf-8") as f:
        f.write(sh)
    with open(os.path.join(DOCS, "CampusBridge_Sources_and_Assumptions.md"), "w", encoding="utf-8") as f:
        f.write(md)
    browser = find_browser()
    if not browser:
        print("No Chrome/Edge found - HTML written, PDF skipped.", file=sys.stderr)
        return 1
    for h in (q_html, s_html):
        p = h[:-5] + ".pdf"
        if os.path.exists(p):
            os.remove(p)
        to_pdf(browser, h, p)
        print("wrote", os.path.relpath(p, ROOT), os.path.getsize(p), "bytes")
    return 0


if __name__ == "__main__":
    sys.exit(main())
