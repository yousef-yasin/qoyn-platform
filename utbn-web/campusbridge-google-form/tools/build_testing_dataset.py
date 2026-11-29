"""Separate TESTING dataset for CampusBridge (never uploaded to the live Google Form or its response sheet).

From data/CampusBridge_synthetic_responses_57.csv (57 corrected SYNTHETIC rows) it writes, in testing_dataset/:
  CampusBridge_TESTING_synthetic_57.csv     copy of the dataset (SYNTHETIC label + SYN-xxxx id on every row)
  CampusBridge_TESTING_synthetic_57.xlsx    README / Data / Stats (COUNTIF formulas -> recalculated by Google Sheets or Excel)
  CampusBridge_TESTING_charts.html / .pdf   one chart per question, "synthetic test data" banner on every page

Every formula follows one of three templates (exact COUNTIF on a label cell, wildcard COUNTIF on a label cell,
COUNTA); the script re-evaluates those templates in Python and asserts they equal the directly computed counts.

Usage:  python -X utf8 tools/build_testing_dataset.py
"""
import csv
import html
import json
import os
import shutil
import sys
from collections import Counter

from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from build_all import to_pdf  # noqa: E402  (headless Chrome/Edge -> PDF)

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'testing_dataset')
SRC = os.path.join(ROOT, 'data', 'CampusBridge_synthetic_responses_57.csv')
spec = json.load(open(os.path.join(ROOT, 'form_spec.json'), encoding='utf-8'))
with open(SRC, encoding='utf-8-sig') as f:
    rd = csv.reader(f)
    HEAD = next(rd)
    ROWS = list(rd)
COL = {h: i for i, h in enumerate(HEAD)}
N = len(ROWS)
Q = [(s, q) for s in spec['sections'] for q in s['items']]
BR = next(q for _, q in Q if q['type'] == 'branch')
CODE = {c['label']: c['code'] for c in BR['choices']}
assert N == 57 and all(r[COL['data_type']].startswith('SYNTHETIC') for r in ROWS)
assert [r[0] for r in ROWS] == ['SYN-%04d' % i for i in range(1, 58)]
assert Counter(CODE[r[COL[BR['title']]]] for r in ROWS) == Counter({'hearing': 30, 'visual': 27})

BANNER = 'بيانات اصطناعية (SYNTHETIC) لاختبار التحليل فقط — ليست ردود طلاب حقيقيين ولا نتائج بحثية — منفصلة عن النموذج الحقيقي وردوده'
PATH = {'hearing': 'المسار السمعي', 'visual': 'المسار البصري', None: 'سؤال عام'}


def labels(q):
    return [c['label'] if isinstance(c, dict) else c for c in q.get('choices', [])]


def cell(r, title):
    return r[COL[title]]


def split(v):
    return [x.strip() for x in v.split(', ')] if v else []


# ------------------------------------------------------------------ statistics (single source for xlsx check + charts)
def stats():
    out = []
    for s, q in Q:
        g = s.get('group')
        rows = [r for r in ROWS if not g or CODE[cell(r, BR['title'])] == g]
        t = q['type']
        d = {'q': q, 'group': g, 'n_path': len(rows)}
        if t == 'grid':
            d['rows'] = [(w, [sum(1 for r in rows if cell(r, '%s [%s]' % (q['title'], w)) == c) for c in q['columns']]) for w in q['rows']]
            d['n'] = len(rows)
        elif t == 'paragraph':
            d['texts'] = [(r[0], cell(r, q['title'])) for r in rows if cell(r, q['title'])]
            d['n'] = len(d['texts'])
        else:
            labs = labels(q) or [str(i) for i in range(q['low'], q['high'] + 1)]
            vals = [split(cell(r, q['title'])) if t == 'checkbox' else [cell(r, q['title'])] for r in rows]
            c = Counter(x for v in vals for x in v)
            others = sorted(x for x in c if x not in labs)
            d['opts'] = [(x, c.get(x, 0), False) for x in labs] + [(x, c[x], True) for x in others]
            d['n'] = sum(1 for v in vals if v)
        out.append(d)
    return out


ST = stats()

# ------------------------------------------------------------------ workbook
ARIAL = 'Arial'
F = lambda **k: Font(name=ARIAL, **k)
thin = Side(style='thin', color='C3C2B7')
BOX = Border(left=thin, right=thin, top=thin, bottom=thin)
HEADFILL = PatternFill('solid', fgColor='E8F0FB')
WARNFILL = PatternFill('solid', fgColor='FFF4D6')
wb = Workbook()

readme = wb.active
readme.title = 'README'
readme.sheet_view.rightToLeft = True
lines = [
    ('CampusBridge — مجموعة بيانات اختبار اصطناعية (57)', F(bold=True, size=14)),
    (BANNER, F(bold=True, color='9C2B2B')),
    ('', None),
    ('• 57 استجابة اصطناعية: 30 مسار سمعي + 27 مسار بصري. لكل صف معرّف فريد SYN-0001 … SYN-0057 وعمود data_type = SYNTHETIC.', F()),
    ('• لم تُرفع إلى نموذج Google Forms الحقيقي ولا إلى جدول ردوده؛ النموذج الحقيقي مخصص لردود الطلاب الحقيقية فقط.', F()),
    ('• مولّدة من أنماط موثقة في دراسات منشورة (راجع ملف المصادر والافتراضات) ثم صُحّحت منطقياً؛ كل خلية متغيرة مسجلة في data/archive/synthetic_57_repair_log.csv.', F()),
    ('• لا تُستشهد بها كنتائج، ولا تُدمج مع الردود الحقيقية. الغرض: تجهيز التحليل والرسوم واختبارها قبل وصول الردود الحقيقية.', F()),
    ('', None),
    ('الأوراق: Data = الردود (صف لكل مستجيب) · Stats = عدد الإجابات وتوزيع كل خيار لكل سؤال (صيغ COUNTIF/COUNTA تُحسب تلقائياً).', F()),
    ('أسئلة الاختيار المتعدد: النسبة من عدد المجيبين، ومجموع الخيارات أكبر من عدد المجيبين (طبيعي). أسئلة الاختيار الواحد والشبكات: المجموع = عدد المجيبين.', F()),
    ('الأسئلة السمعية فارغة للمستجيبين البصريين والعكس (تفرع النموذج).', F()),
    ('', None),
    ('Google Sheets: Drive ← جديد ← تحميل ملف ← افتح الملف بـ Google Sheets (أو ملف ← استيراد ← إنشاء جدول بيانات جديد). لا تستورده داخل جدول ردود النموذج.', F(italic=True)),
    ('SYNTHETIC test data only — not real student responses, not research findings. Kept separate from the live form and its response sheet.', F(italic=True, color='52514E')),
]
for i, (t, font) in enumerate(lines, 1):
    c = readme.cell(row=i, column=1, value=t)
    if font:
        c.font = font
    c.alignment = Alignment(wrap_text=True, vertical='top')
readme['A2'].fill = WARNFILL
readme.column_dimensions['A'].width = 140

data = wb.create_sheet('Data')
data.sheet_view.rightToLeft = True
SCALE_TITLES = {q['title'] for _, q in Q if q['type'] == 'scale'}
for j, h in enumerate(HEAD, 1):
    c = data.cell(row=1, column=j, value=h)
    c.font = F(bold=True)
    c.fill = HEADFILL
    c.alignment = Alignment(wrap_text=True, vertical='top')
    data.column_dimensions[get_column_letter(j)].width = 14 if j <= 5 else 22
for i, r in enumerate(ROWS, 2):
    for j, v in enumerate(r, 1):
        if v == '':
            continue
        c = data.cell(row=i, column=j, value=int(v) if HEAD[j - 1] in SCALE_TITLES else v)
        c.font = F()
data.freeze_panes = 'C2'
data.row_dimensions[1].height = 90
LAST = N + 1
rng = lambda title: "Data!$%s$2:$%s$%d" % (get_column_letter(COL[title] + 1), get_column_letter(COL[title] + 1), LAST)

st = wb.create_sheet('Stats')
st.sheet_view.rightToLeft = True
for col, w in zip('ABCDEFGHI', (8, 60, 12, 12, 12, 12, 12, 12, 12)):
    st.column_dimensions[col].width = w
st['A1'] = BANNER
st['A1'].font = F(bold=True, color='9C2B2B')
st['A1'].fill = WARNFILL
st.merge_cells('A1:I1')
row = 3
pct = '0.0%'
checks = []   # (formula template, args, expected) re-evaluated below


def countif_exact(title, label):
    return sum(1 for r in ROWS if cell(r, title) == label)


def countif_wild(title, label):
    return sum(1 for r in ROWS if label in cell(r, title))


def counta(title):
    return sum(1 for r in ROWS if cell(r, title) != '')


for num, d in enumerate(ST, 1):
    q, t = d['q'], d['q']['type']
    st.cell(row=row, column=1, value='س%d' % num).font = F(bold=True)
    c = st.cell(row=row, column=2, value=q['title'])
    c.font = F(bold=True)
    c.alignment = Alignment(wrap_text=True)
    st.cell(row=row, column=3, value=PATH[d['group']]).font = F(color='52514E')
    row += 1
    if t == 'grid':
        n_title = '%s [%s]' % (q['title'], q['rows'][0])
        st.cell(row=row, column=2, value='عدد المجيبين').font = F()
        st.cell(row=row, column=3, value='=COUNTA(%s)' % rng(n_title)).font = F(bold=True)
        checks.append(('counta', n_title, d['n']))
        nrow = row
        row += 1
        st.cell(row=row, column=2, value='البند').font = F(bold=True)
        for k, colname in enumerate(q['columns']):
            h = st.cell(row=row, column=3 + k, value=colname)
            h.font = F(bold=True)
            h.fill = HEADFILL
            h.alignment = Alignment(wrap_text=True)
        st.cell(row=row, column=8, value='المجموع').font = F(bold=True)
        st.cell(row=row, column=9, value='= عدد المجيبين؟').font = F(bold=True)
        hrow = row
        row += 1
        for w, counts in d['rows']:
            title = '%s [%s]' % (q['title'], w)
            st.cell(row=row, column=2, value=w).font = F()
            for k, colname in enumerate(q['columns']):
                st.cell(row=row, column=3 + k, value='=COUNTIF(%s,%s$%d)' % (rng(title), get_column_letter(3 + k), hrow)).font = F()
                checks.append(('exact', (title, colname), counts[k]))
            st.cell(row=row, column=8, value='=SUM(C%d:G%d)' % (row, row)).font = F()
            st.cell(row=row, column=9, value='=IF(H%d=$C$%d,"✓","✗")' % (row, nrow)).font = F(bold=True)
            row += 1
    elif t == 'paragraph':
        st.cell(row=row, column=2, value='عدد من كتب اقتراحاً (سؤال اختياري) — من أصل %d في المسار' % d['n_path']).font = F()
        st.cell(row=row, column=3, value='=COUNTA(%s)' % rng(q['title'])).font = F(bold=True)
        checks.append(('counta', q['title'], d['n']))
        row += 1
        for sid, txt in d['texts']:
            st.cell(row=row, column=2, value='%s — %s' % (sid, txt)).font = F(color='52514E')
            row += 1
    else:
        st.cell(row=row, column=2, value='عدد المجيبين').font = F()
        st.cell(row=row, column=3, value='=COUNTA(%s)' % rng(q['title'])).font = F(bold=True)
        checks.append(('counta', q['title'], d['n']))
        nrow = row
        row += 1
        for k, h in enumerate(('الخيار', 'العدد', 'النسبة من المجيبين'), 2):
            x = st.cell(row=row, column=k, value=h)
            x.font = F(bold=True)
            x.fill = HEADFILL
        row += 1
        first = row
        for lab, cnt, other in d['opts']:
            st.cell(row=row, column=2, value=('أخرى: ' if other else '') + lab).font = F(italic=other)
            st.cell(row=row, column=10, value=int(lab) if t == 'scale' else lab)   # criterion cell (hidden column J)
            if t == 'checkbox':
                st.cell(row=row, column=3, value='=COUNTIF(%s,"*"&J%d&"*")' % (rng(q['title']), row)).font = F()
                checks.append(('wild', (q['title'], lab), cnt))
            else:
                st.cell(row=row, column=3, value='=COUNTIF(%s,J%d)' % (rng(q['title']), row)).font = F()
                checks.append(('exact', (q['title'], int(lab) if t == 'scale' else lab), cnt))
            p = st.cell(row=row, column=4, value='=IF($C$%d=0,0,C%d/$C$%d)' % (nrow, row, nrow))
            p.number_format = pct
            p.font = F()
            row += 1
        st.cell(row=row, column=2, value='المجموع').font = F(bold=True)
        st.cell(row=row, column=3, value='=SUM(C%d:C%d)' % (first, row - 1)).font = F(bold=True)
        if t == 'checkbox':
            st.cell(row=row, column=4, value='متعدد الاختيار: المجموع أكبر من عدد المجيبين (طبيعي)').font = F(color='52514E')
        else:
            st.cell(row=row, column=4, value='=IF(C%d=C%d,"✓ = عدد المجيبين","✗")' % (row, nrow)).font = F(bold=True)
        row += 1
    row += 1
st.column_dimensions['J'].hidden = True

# ---- re-evaluate the three formula templates in Python against the directly computed counts
for kind, arg, expected in checks:
    if kind == 'counta':
        got = counta(arg)
    elif kind == 'exact':
        title, lab = arg
        got = sum(1 for r in ROWS if cell(r, title) == str(lab))
    else:
        title, lab = arg
        assert not any(ch in lab for ch in '*?~'), lab          # no COUNTIF wildcard characters inside labels
        got = countif_wild(title, lab)
        # substring safety: a label may only match cells where it is one of the comma-separated entries
        assert got == sum(1 for r in ROWS if lab in split(cell(r, title))), ('substring clash', lab)
    assert got == expected, (kind, arg, got, expected)
os.makedirs(OUT, exist_ok=True)
xlsx = os.path.join(OUT, 'CampusBridge_TESTING_synthetic_57.xlsx')
wb.save(xlsx)
shutil.copyfile(SRC, os.path.join(OUT, 'CampusBridge_TESTING_synthetic_57.csv'))

# ------------------------------------------------------------------ charts (HTML -> PDF)
e = html.escape
BLUE = '#2a78d6'
RAMP = ['#86b6ef', '#5598e7', '#2a78d6', '#1c5cab', '#104281']          # validated ordinal ramp (light -> dark)
INK_ON = ['#0b0b0b', '#0b0b0b', '#ffffff', '#ffffff', '#ffffff']


def wrap(t, width=34):
    words, lines, cur = t.split(), [], ''
    for w in words:
        if cur and len(cur) + 1 + len(w) > width:
            lines.append(cur)
            cur = w
        else:
            cur = (cur + ' ' + w).strip()
    lines.append(cur)
    if len(lines) > 2:
        lines = [lines[0], ' '.join(lines[1:])[:width - 1] + '…']
    return lines


def label_svg(x, y, t, bh):
    ls = wrap(t)
    if len(ls) == 1:
        return '<text x="%d" y="%d" class="lab" text-anchor="start">%s</text>' % (x, y + bh - 5, e(ls[0]))
    return ('<text x="%d" y="%d" class="lab" text-anchor="start">' % (x, y + 8) +
            ''.join('<tspan x="%d" dy="%d">%s</tspan>' % (x, 0 if i == 0 else 13, e(l)) for i, l in enumerate(ls)) + '</text>')


def hbars(items, n, multi):
    """items: [(label, count, is_other)] -> horizontal bar chart, % of respondents, direct labels."""
    W, LW, BH, GAP = 640, 250, 18, 8
    hs = [BH + GAP + (13 if len(wrap(('أخرى: ' if o else '') + l)) > 1 else 0) for l, _, o in items]
    H = sum(hs) + 6
    mx = max([c for _, c, _ in items] + [1])
    out = ['<svg viewBox="0 0 %d %d" width="100%%" role="img">' % (W, H)]
    y = 3
    for i, (lab, c, other) in enumerate(items):
        if i:
            y += hs[i - 1]
        w = 0 if not mx else (W - LW - 70) * c / mx
        out.append(label_svg(W - 4, y, ('أخرى: ' if other else '') + lab, BH))
        x0 = W - LW - 8
        if c:
            out.append('<rect x="%.1f" y="%d" width="%.1f" height="%d" rx="4" fill="%s"><title>%s: %d من %d</title></rect>'
                       % (x0 - w, y, w, BH, BLUE, e(lab), c, n))
        out.append('<text x="%.1f" y="%d" class="val" text-anchor="end">%d (%d%%)</text>' % (x0 - w - 6, y + BH - 5, c, round(100 * c / n) if n else 0))
    out.append('<line x1="%d" y1="0" x2="%d" y2="%d" class="axis"/>' % (W - LW - 8, W - LW - 8, H))
    out.append('</svg>')
    return ''.join(out)


def stacked(d):
    q = d['q']
    W, LW, BH, GAP = 640, 250, 20, 8
    hs = [BH + GAP + (13 if len(wrap(w)) > 1 else 0) for w, _ in d['rows']]
    H = sum(hs) + 6
    out = ['<div class="legend">' + ''.join('<span><i style="background:%s"></i>%s</span>' % (RAMP[k], e(c)) for k, c in enumerate(q['columns'])) + '</div>',
           '<svg viewBox="0 0 %d %d" width="100%%" role="img">' % (W, H)]
    span = W - LW - 12
    y = 3
    for i, (w, counts) in enumerate(d['rows']):
        if i:
            y += hs[i - 1]
        out.append(label_svg(W - 4, y, w, BH))
        x = W - LW - 8
        tot = sum(counts)
        for k, c in enumerate(counts):
            if not c:
                continue
            ww = span * c / tot
            out.append('<rect x="%.1f" y="%d" width="%.1f" height="%d" fill="%s" stroke="#fcfcfb" stroke-width="2"><title>%s — %s: %d من %d</title></rect>'
                       % (x - ww, y, ww, BH, RAMP[k], e(w), e(q['columns'][k]), c, tot))
            if c / tot >= 0.1:
                out.append('<text x="%.1f" y="%d" class="seg" fill="%s" text-anchor="middle">%d</text>' % (x - ww / 2, y + BH - 6, INK_ON[k], c))
            x -= ww
    out.append('</svg>')
    return ''.join(out)


cards = []
for num, d in enumerate(ST, 1):
    q, t = d['q'], d['q']['type']
    head = '<div class="qh"><span class="num">س%d</span> %s</div><div class="meta">%s · ' % (num, e(q['title']), PATH[d['group']])
    if t == 'grid':
        body = stacked(d)
        meta = 'عدد المجيبين %d · كل صف = %d' % (d['n'], d['n'])
    elif t == 'paragraph':
        body = '<ul class="txt">' + ''.join('<li><b>%s</b> — %s</li>' % (sid, e(x)) for sid, x in d['texts']) + '</ul>'
        meta = 'كتب اقتراحاً %d من %d (سؤال اختياري)' % (d['n'], d['n_path'])
    else:
        opts = d['opts']
        if t == 'scale':
            ends = {str(q['low']): q['lowLabel'], str(q['high']): q['highLabel']}
            opts = [(x + (' — ' + ends[x] if x in ends else ''), c, o) for x, c, o in opts]
        body = hbars(opts, d['n'], t == 'checkbox')
        meta = 'عدد المجيبين %d' % d['n'] + (' · اختيار متعدد: النسب من المجيبين ومجموعها أكبر من 100%' if t == 'checkbox' else '')
    cards.append('<section class="card">%s%s</div>%s</section>' % (head, meta, body))

page = '''<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>CampusBridge — رسوم بيانات الاختبار</title>
<style>
:root{--surface:#fcfcfb;--page:#f9f9f7;--ink:#0b0b0b;--ink2:#52514e;--muted:#898781;--grid:#e1e0d9;--axis:#c3c2b7}
@page{size:A4;margin:14mm 12mm 16mm}
body{font-family:"Segoe UI",Tahoma,Arial,sans-serif;background:var(--page);color:var(--ink);margin:0}
.banner{position:sticky;top:0;background:#fff4d6;color:#7a2a1e;border:1px solid #e9c46a;padding:8px 12px;font-weight:700;font-size:13px}
h1{font-size:20px;margin:14px 0 4px}.sub{color:var(--ink2);font-size:13px;margin-bottom:12px}
.card{background:var(--surface);border:1px solid var(--grid);border-radius:8px;padding:10px 14px;margin:10px 0;break-inside:avoid}
.qh{font-weight:700;font-size:14px}.num{color:var(--ink2);margin-left:6px}.meta{color:var(--ink2);font-size:12px;margin:2px 0 6px}
svg{direction:ltr}svg text{font-family:inherit}svg text.lab{direction:rtl;unicode-bidi:embed}.lab{font-size:11px;fill:var(--ink)}.val{font-size:11px;fill:var(--ink2)}.seg{font-size:10px;font-weight:700}
.axis{stroke:var(--axis);stroke-width:1}.legend{display:flex;flex-wrap:wrap;gap:12px;font-size:11px;color:var(--ink2);margin:2px 0 6px}
.legend i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-left:4px;vertical-align:-1px}
.txt{font-size:12px;color:var(--ink2);margin:4px 0;padding-right:18px}
.foot{color:var(--muted);font-size:11px;margin:16px 0}
@media print{.banner{position:fixed;top:-11mm;left:0;right:0}}
</style></head><body>
<div class="banner">%s</div>
<h1>CampusBridge — رسوم وإحصاءات بيانات الاختبار الاصطناعية</h1>
<div class="sub">57 استجابة اصطناعية (30 سمعية · 27 بصرية) · المصدر: data/CampusBridge_synthetic_responses_57.csv · ليست ردود النموذج الحقيقي</div>
%s
<div class="foot">%s</div>
</body></html>''' % (BANNER, ''.join(cards), BANNER)
hp = os.path.join(OUT, 'CampusBridge_TESTING_charts.html')
open(hp, 'w', encoding='utf-8').write(page)
to_pdf(hp)
print('xlsx', xlsx, '| formula checks', len(checks), 'all equal | charts', len(cards))
