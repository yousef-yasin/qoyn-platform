# -*- coding: utf-8 -*-
"""QOYN-English report style (navy/gold, numbered gold headings, cover banner, callouts),
exposing the same helper API as common.py so the OPTIFACT content can be rendered unchanged."""
import re
from docx import Document
from docx.shared import Pt, Cm, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK, WD_TAB_ALIGNMENT
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml.ns import qn
from docx.oxml import OxmlElement
from common import REFS, words  # verified facts + word counter, unchanged

FONT, BODY = "Calibri", 11
NAVY, NAVY_HEX = RGBColor(0x1B, 0x2A, 0x6B), "1B2A6B"
GOLD, GOLD_HEX = RGBColor(0xB7, 0x79, 0x1F), "B7791F"
INK = RGBColor(0x1A, 0x1A, 0x1A)
GREY = RGBColor(0x5A, 0x5F, 0x6B)
RED = RGBColor(0xC0, 0, 0)
WHITE = RGBColor(255, 255, 255)
LIGHT, ZEBRA, LINE = "EAF0FB", "F3F6FC", "BFC7DA"
CONTENT_W_CM = 17.0


def new_doc(body_pt=None, margins_cm=None, top_cm=None):
    doc = Document()
    sec = doc.sections[0]
    sec.page_width, sec.page_height = Cm(21), Cm(29.7)
    sec.left_margin = sec.right_margin = Cm(2.0)
    sec.top_margin, sec.bottom_margin = Cm(1.9), Cm(1.7)
    sec.header_distance, sec.footer_distance = Cm(0.8), Cm(0.7)
    sec.different_first_page_header_footer = True
    st = doc.styles["Normal"]
    st.font.name, st.font.size = FONT, Pt(BODY)
    st.font.color.rgb = INK
    rpr = st.element.get_or_add_rPr()
    rf = rpr.find(qn("w:rFonts"))
    if rf is None:
        rf = OxmlElement("w:rFonts"); rpr.append(rf)
    for a in ("w:ascii", "w:hAnsi", "w:eastAsia"):
        rf.set(qn(a), FONT)
    rf.set(qn("w:cs"), "Arial")
    st.paragraph_format.space_before, st.paragraph_format.space_after = Pt(0), Pt(5)
    st.paragraph_format.line_spacing = 1.12
    for ls in ("List Bullet", "List Number"):
        doc.styles[ls].font.name = FONT
    for sn in ("Header", "Footer"):
        doc.styles[sn].paragraph_format.tab_stops.clear_all()
    return doc


# ---------- runs ----------
TOK = re.compile(r"(\*\*.+?\*\*|\[\[.+?\]\]|\*[^*]+?\*)")


def run(p, text, bold=False, color=None, size=None, italic=False):
    r = p.add_run(text)
    r.bold, r.italic = bold, italic
    if size:
        r.font.size = Pt(size)
    if color is not None:
        r.font.color.rgb = color
    return r


def _runs(p, text, size=None, color=None, bold=None, italic=None):
    """**bold** (navy lead-in, as in the QOYN report), *italic*, [[placeholder]] (red bold)."""
    for t in TOK.split(text):
        if not t:
            continue
        if t.startswith("**"):
            run(p, t[2:-2], bold=True, size=size, color=color if color is not None else NAVY, italic=bool(italic))
        elif t.startswith("[["):
            run(p, "[" + t[2:-2] + "]", bold=True, size=size, color=RED)
        elif t.startswith("*"):
            run(p, t[1:-1], bold=bool(bold), italic=True, size=size, color=color)
        else:
            run(p, t, bold=bool(bold), italic=bool(italic), size=size, color=color)
    return p


def pborder(p, side, sz, color, space=4):
    pPr = p._p.get_or_add_pPr()
    b = pPr.find(qn("w:pBdr"))
    if b is None:
        b = OxmlElement("w:pBdr"); pPr.append(b)
    x = OxmlElement(f"w:{side}")
    x.set(qn("w:val"), "single"); x.set(qn("w:sz"), str(sz)); x.set(qn("w:space"), str(space)); x.set(qn("w:color"), color)
    b.append(x)


def para(d, text, size=None, align="j", after=None, before=None, color=None, bold=None, italic=None, style=None, keep=False):
    p = d.add_paragraph(style=style) if style else d.add_paragraph()
    _runs(p, text, size, color, bold, italic)
    p.alignment = {"j": WD_ALIGN_PARAGRAPH.JUSTIFY, "c": WD_ALIGN_PARAGRAPH.CENTER,
                   "r": WD_ALIGN_PARAGRAPH.RIGHT, "l": WD_ALIGN_PARAGRAPH.LEFT, None: WD_ALIGN_PARAGRAPH.JUSTIFY}[align]
    if after is not None:
        p.paragraph_format.space_after = Pt(after)
    if before is not None:
        p.paragraph_format.space_before = Pt(before)
    if keep:
        p.paragraph_format.keep_with_next = True
    return p


def bullet(d, text, size=None, after=2.5, num=False):
    return para(d, text, size=size, style="List Number" if num else "List Bullet", after=after)


def _outline(p, lvl):
    o = OxmlElement("w:outlineLvl"); o.set(qn("w:val"), str(lvl)); p._p.get_or_add_pPr().append(o)


def h1(d, text):
    """'3. Problem Evidence' -> gold '03' + navy upper-case title + navy rule (QOYN section heading)."""
    m = re.match(r"\s*(\d+)\.\s*(.+)", text)
    p = d.add_paragraph()
    p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(10), Pt(5)
    p.paragraph_format.keep_with_next = True
    if m:
        run(p, f"{int(m.group(1)):02d}  ", bold=True, size=15, color=GOLD)
        title = m.group(2)
    else:
        title = text
    run(p, title.upper(), bold=True, size=14, color=NAVY)
    pborder(p, "bottom", 12, NAVY_HEX, space=3)
    _outline(p, 0)
    return p


def h2(d, text):
    p = d.add_paragraph()
    p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(5), Pt(3)
    p.paragraph_format.keep_with_next = True
    pborder(p, "left", 24, GOLD_HEX, space=6)
    run(p, text, bold=True, size=11.5, color=NAVY)
    _outline(p, 1)
    return p


# ---------- tables ----------
def shade(cell, fill):
    s = OxmlElement("w:shd"); s.set(qn("w:val"), "clear"); s.set(qn("w:color"), "auto"); s.set(qn("w:fill"), fill)
    cell._tc.get_or_add_tcPr().append(s)


def cell_borders(cell, **sides):
    tcPr = cell._tc.get_or_add_tcPr()
    b = OxmlElement("w:tcBorders")
    for side in ("top", "left", "bottom", "right"):
        x = OxmlElement(f"w:{side}")
        if side in sides:
            sz, col = sides[side]
            x.set(qn("w:val"), "single"); x.set(qn("w:sz"), str(sz)); x.set(qn("w:color"), col)
        else:
            x.set(qn("w:val"), "nil")
        b.append(x)
    tcPr.append(b)


def _tbl_base(t, widths, mar=(40, 40, 100, 100)):
    t.alignment = WD_TABLE_ALIGNMENT.CENTER; t.autofit = False
    tp = t._tbl.tblPr
    lay = OxmlElement("w:tblLayout"); lay.set(qn("w:type"), "fixed"); tp.append(lay)
    m = OxmlElement("w:tblCellMar")
    for k, v in zip(("top", "bottom", "left", "right"), mar):
        x = OxmlElement(f"w:{k}"); x.set(qn("w:w"), str(v)); x.set(qn("w:type"), "dxa"); m.append(x)
    tp.append(m)
    old = tp.find(qn("w:tblW"))
    if old is not None:
        tp.remove(old)
    tw = OxmlElement("w:tblW"); tw.set(qn("w:w"), str(int(sum(widths) * 567))); tw.set(qn("w:type"), "dxa"); tp.append(tw)
    for j, gc in enumerate(t._tbl.tblGrid.findall(qn("w:gridCol"))):
        gc.set(qn("w:w"), str(int(widths[j] * 567)))


def gap(d, pt=3):
    sp = d.add_paragraph(); sp.paragraph_format.space_after = Pt(0)
    sp.paragraph_format.line_spacing = Pt(pt)


def table(d, header, rows, widths_cm, size=9.5, head=True, zebra=True, bold_first_col=False, align_cols=None):
    allrows = ([header] if head else []) + rows
    t = d.add_table(rows=len(allrows), cols=len(widths_cm))
    _tbl_base(t, widths_cm)
    for i, r in enumerate(allrows):
        trPr = t.rows[i]._tr.get_or_add_trPr(); trPr.append(OxmlElement("w:cantSplit"))
        is_head = head and i == 0
        if is_head:
            trPr.append(OxmlElement("w:tblHeader"))
        body_i = i - (1 if head else 0)
        for j, val in enumerate(r):
            c = t.cell(i, j); c.width = Cm(widths_cm[j])
            c.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            parts = str(val).split("\n")
            for k, part in enumerate(parts):
                p = c.paragraphs[0] if k == 0 else c.add_paragraph()
                p.paragraph_format.space_after = Pt(0); p.paragraph_format.line_spacing = 1.05
                p.paragraph_format.keep_with_next = (i < len(allrows) - 1) and (len(allrows) <= 6 or i == 0)
                if is_head:
                    run(p, part, bold=True, size=size, color=WHITE)
                elif bold_first_col and j == 0:
                    run(p, part.replace("**", ""), bold=True, size=size, color=NAVY)
                else:
                    _runs(p, part, size)
                if align_cols and j in align_cols:
                    p.alignment = align_cols[j]
            if is_head:
                shade(c, NAVY_HEX)
                cell_borders(c, top=(4, NAVY_HEX), bottom=(4, NAVY_HEX), left=(4, NAVY_HEX), right=(4, NAVY_HEX))
            else:
                if zebra and body_i % 2 == 1:
                    shade(c, ZEBRA)
                cell_borders(c, top=(4, LINE), bottom=(4, LINE), left=(4, LINE), right=(4, LINE))
    gap(d, 3)
    return t


def note_box(d, title, lines, width_cm=CONTENT_W_CM, size=10, fill="FFF6E5", bar=GOLD_HEX):
    """QOYN callout: tinted single cell with a thick coloured bar on the left."""
    t = d.add_table(rows=1, cols=1)
    _tbl_base(t, [width_cm], mar=(70, 70, 160, 140))
    c = t.cell(0, 0); c.width = Cm(width_cm); shade(c, fill)
    cell_borders(c, left=(30, bar))
    p = c.paragraphs[0]; p.paragraph_format.space_after = Pt(2); p.paragraph_format.keep_with_next = True
    run(p, title, bold=True, size=size + 0.5, color=NAVY)
    for k, ln in enumerate(lines):
        q = c.add_paragraph(); q.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
        q.paragraph_format.space_after = Pt(1.5); q.paragraph_format.line_spacing = 1.08
        q.paragraph_format.keep_with_next = k < len(lines) - 1
        _runs(q, ln, size)
    gap(d, 4)
    return t


def figure(d, path, width_cm, caption, size=9, before=2):
    p = d.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before, p.paragraph_format.space_after = Pt(before), Pt(1)
    p.paragraph_format.keep_with_next = True
    p.add_run().add_picture(path, width=Cm(width_cm))
    if caption:
        c = d.add_paragraph(); c.alignment = WD_ALIGN_PARAGRAPH.CENTER
        c.paragraph_format.space_after = Pt(6)
        run(c, caption, size=size, color=GREY, italic=True)


def spacer(d, pt=3):
    gap(d, pt)


def rule(d, color=NAVY_HEX, sz=12, after=4):
    p = d.add_paragraph(); p.paragraph_format.space_after = Pt(after)
    pborder(p, "bottom", sz, color, space=1)
    p.paragraph_format.line_spacing = Pt(2)


def page_break(d):
    p = d.add_paragraph(); p.paragraph_format.space_after = Pt(0)
    p.add_run().add_break(WD_BREAK.PAGE)


def _field(p, code, size=8.5, color=GREY, bold=True):
    r = p.add_run(); r.font.size = Pt(size); r.font.color.rgb = color; r.bold = bold
    for kind, txt in (("begin", None), (None, code), ("end", None)):
        if kind:
            f = OxmlElement("w:fldChar"); f.set(qn("w:fldCharType"), kind); r._r.append(f)
        else:
            it = OxmlElement("w:instrText"); it.set(qn("xml:space"), "preserve"); it.text = txt; r._r.append(it)


def header_footer(d, right_header, left_footer):
    """QOYN header ('BRAND' left, context right, navy rule) and footer (team · university left, Page N right)."""
    sec = d.sections[0]
    w = Cm(CONTENT_W_CM)
    hp = sec.header.paragraphs[0]
    hp.paragraph_format.tab_stops.add_tab_stop(w, WD_TAB_ALIGNMENT.RIGHT)
    run(hp, "OPTIFACT", bold=True, size=9, color=NAVY)
    run(hp, "\t" + right_header, size=8.5, color=GREY)
    pborder(hp, "bottom", 8, NAVY_HEX, space=3)
    fp = sec.footer.paragraphs[0]
    fp.paragraph_format.tab_stops.add_tab_stop(w, WD_TAB_ALIGNMENT.RIGHT)
    pborder(fp, "top", 4, LINE, space=3)
    run(fp, left_footer, size=8.5, color=GREY)
    run(fp, "\tPage ", size=8.5, color=GREY); _field(fp, "PAGE")


def footer(d, left_text, size=8):  # API compatibility with common.py
    header_footer(d, left_text, left_text)


def cover(d, wordmark_png, title, subtitle, kicker, fig_png=None, fig_w=15.5, fig_caption=None, logo_w=6.0):
    """QOYN cover: centred wordmark, navy banner with gold underline, then the cover figure."""
    p = d.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(4); p.paragraph_format.space_after = Pt(8)
    p.add_run().add_picture(wordmark_png, width=Cm(logo_w))
    ban = d.add_table(rows=1, cols=1); _tbl_base(ban, [CONTENT_W_CM], mar=(160, 150, 260, 260))
    c = ban.cell(0, 0); c.width = Cm(CONTENT_W_CM); shade(c, NAVY_HEX); cell_borders(c, bottom=(36, GOLD_HEX))
    bp = c.paragraphs[0]; bp.alignment = WD_ALIGN_PARAGRAPH.CENTER; bp.paragraph_format.space_after = Pt(3)
    run(bp, title, bold=True, size=19, color=WHITE)
    bp2 = c.add_paragraph(); bp2.alignment = WD_ALIGN_PARAGRAPH.CENTER; bp2.paragraph_format.space_after = Pt(5)
    run(bp2, subtitle, size=11, color=RGBColor(0xDD, 0xE3, 0xF5))
    bp3 = c.add_paragraph(); bp3.alignment = WD_ALIGN_PARAGRAPH.CENTER; bp3.paragraph_format.space_after = Pt(0)
    _runs(bp3, kicker, size=9, color=RGBColor(0xF2, 0xC9, 0x7D), bold=True)
    gap(d, 4)
    if fig_png:
        figure(d, fig_png, fig_w, fig_caption, before=6)
