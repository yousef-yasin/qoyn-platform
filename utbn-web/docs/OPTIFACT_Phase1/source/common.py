"""Shared python-docx helpers for the OPTIFACT reports."""
from docx import Document
from docx.shared import Pt, Cm, RGBColor, Emu
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.section import WD_SECTION
from docx.oxml.ns import qn
from docx.oxml import OxmlElement
import re

NAVY = RGBColor(0x1F, 0x3A, 0x5F)
GREY = RGBColor(0x5F, 0x6B, 0x78)
RED = RGBColor(0xC0, 0x00, 0x00)
HEAD_FILL = "1F3A5F"
ALT_FILL = "F3F6FA"
NOTE_FILL = "EEF3F9"
BODY_FONT = "Calibri"

def new_doc(body_pt=10.5, margins_cm=1.9, top_cm=1.6):
    d = Document()
    s = d.sections[0]
    s.page_height, s.page_width = Cm(29.7), Cm(21.0)
    s.left_margin = s.right_margin = Cm(margins_cm)
    s.top_margin = Cm(top_cm); s.bottom_margin = Cm(1.6)
    s.header_distance = Cm(0.8); s.footer_distance = Cm(0.8)
    st = d.styles["Normal"]; st.font.name = BODY_FONT; st.font.size = Pt(body_pt)
    st.element.rPr.rFonts.set(qn("w:eastAsia"), BODY_FONT)
    pf = st.paragraph_format; pf.space_before = Pt(0); pf.space_after = Pt(3); pf.line_spacing = 1.08
    for name, size, before, after in [("Heading 1", body_pt + 2.5, 8, 3), ("Heading 2", body_pt + 0.5, 5, 2)]:
        h = d.styles[name]; h.font.name = BODY_FONT; h.font.size = Pt(size); h.font.bold = True
        h.font.color.rgb = NAVY; h.font.italic = False
        rpr = h.element.get_or_add_rPr(); rf = rpr.find(qn("w:rFonts"))
        if rf is None: rf = OxmlElement("w:rFonts"); rpr.append(rf)
        for a in ("w:ascii", "w:hAnsi", "w:eastAsia", "w:cs"): rf.set(qn(a), BODY_FONT)
        for a in ("w:asciiTheme", "w:hAnsiTheme", "w:eastAsiaTheme", "w:cstheme"):
            if rf.get(qn(a)) is not None: del rf.attrib[qn(a)]
        h.paragraph_format.space_before = Pt(before); h.paragraph_format.space_after = Pt(after)
        h.paragraph_format.keep_with_next = True
    # list style
    for ls in ("List Bullet", "List Number"):
        l = d.styles[ls]; l.font.name = BODY_FONT; l.font.size = Pt(body_pt)
        l.paragraph_format.space_after = Pt(1.5)
    return d

def _runs(p, text, size=None, color=None, bold=None, italic=None):
    """**bold**, *italic*, [[placeholder]] (red bold) inline markup."""
    for tok in re.split(r"(\*\*.+?\*\*|\[\[.+?\]\]|\*[^*]+?\*)", text):
        if not tok: continue
        if tok.startswith("**"):
            r = p.add_run(tok[2:-2]); r.bold = True
        elif tok.startswith("[["):
            r = p.add_run("[" + tok[2:-2] + "]"); r.bold = True; r.font.color.rgb = RED
        elif tok.startswith("*"):
            r = p.add_run(tok[1:-1]); r.italic = True
        else:
            r = p.add_run(tok)
        if size: r.font.size = Pt(size)
        if color is not None and not tok.startswith("[["): r.font.color.rgb = color
        if bold: r.bold = True
        if italic: r.italic = True
    return p

def para(d, text, size=None, align=None, after=None, before=None, color=None, bold=None, italic=None, style=None, keep=False):
    p = d.add_paragraph(style=style) if style else d.add_paragraph()
    _runs(p, text, size, color, bold, italic)
    if align == "j": p.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
    elif align == "c": p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    elif align == "r": p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    if after is not None: p.paragraph_format.space_after = Pt(after)
    if before is not None: p.paragraph_format.space_before = Pt(before)
    if keep: p.paragraph_format.keep_with_next = True
    return p

def bullet(d, text, size=None, after=1.5, num=False):
    p = para(d, text, size=size, style="List Number" if num else "List Bullet", after=after)
    p.paragraph_format.left_indent = Cm(0.75 if num else 0.55); p.paragraph_format.first_line_indent = Cm(-0.55 if num else -0.4)
    return p

def h1(d, text): return d.add_heading(text, level=1)
def h2(d, text): return d.add_heading(text, level=2)

def shade(cell, hexfill):
    tcPr = cell._tc.get_or_add_tcPr()
    sh = OxmlElement("w:shd"); sh.set(qn("w:val"), "clear"); sh.set(qn("w:color"), "auto"); sh.set(qn("w:fill"), hexfill)
    tcPr.append(sh)

def cell_margins(table, top=40, bottom=40, left=80, right=80):
    tblPr = table._tbl.tblPr
    m = OxmlElement("w:tblCellMar")
    for k, v in (("top", top), ("left", left), ("bottom", bottom), ("right", right)):
        e = OxmlElement(f"w:{k}"); e.set(qn("w:w"), str(v)); e.set(qn("w:type"), "dxa"); m.append(e)
    tblPr.append(m)

def borders(table, color="B8C2CC", sz=4):
    tblPr = table._tbl.tblPr
    b = OxmlElement("w:tblBorders")
    for k in ("top", "left", "bottom", "right", "insideH", "insideV"):
        e = OxmlElement(f"w:{k}"); e.set(qn("w:val"), "single"); e.set(qn("w:sz"), str(sz))
        e.set(qn("w:space"), "0"); e.set(qn("w:color"), color); b.append(e)
    tblPr.append(b)

def table(d, header, rows, widths_cm, size=9, head=True, zebra=True, bold_first_col=False, align_cols=None):
    t = d.add_table(rows=(1 if head else 0) + len(rows), cols=len(widths_cm))
    t.alignment = WD_TABLE_ALIGNMENT.CENTER; t.autofit = False
    borders(t); cell_margins(t)
    # fixed layout
    lay = OxmlElement("w:tblLayout"); lay.set(qn("w:type"), "fixed"); t._tbl.tblPr.append(lay)
    allrows = ([header] if head else []) + rows
    for i, r in enumerate(allrows):
        tr = t.rows[i]
        if head and i == 0:
            trPr = tr._tr.get_or_add_trPr(); th = OxmlElement("w:tblHeader"); th.set(qn("w:val"), "true"); trPr.append(th)
        cant = OxmlElement("w:cantSplit"); tr._tr.get_or_add_trPr().append(cant)
        for j, val in enumerate(r):
            c = tr.cells[j]; c.width = Cm(widths_cm[j]); c.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            p = c.paragraphs[0]; p.paragraph_format.space_after = Pt(0); p.paragraph_format.line_spacing = 1.0
            parts = str(val).split("\n")
            for k, part in enumerate(parts):
                if k: p = c.add_paragraph(); p.paragraph_format.space_after = Pt(0); p.paragraph_format.line_spacing = 1.0
                if head and i == 0:
                    _runs(p, part, size, RGBColor(0xFF, 0xFF, 0xFF), True)
                else:
                    _runs(p, part, size, None, True if (bold_first_col and j == 0) else None)
                if align_cols and j in align_cols: p.alignment = align_cols[j]
            if head and i == 0: shade(c, HEAD_FILL)
            elif zebra and (i - (1 if head else 0)) % 2 == 1: shade(c, ALT_FILL)
    # keep table rows together (and with nothing split) — every row but the last keeps with next
    for tr in t.rows[:-1]:
        for c in tr.cells:
            for p in c.paragraphs: p.paragraph_format.keep_with_next = True
    for j, w in enumerate(widths_cm):
        t.columns[j].width = Cm(w)
        for c in t.columns[j].cells: c.width = Cm(w)
    tw = OxmlElement("w:tblW"); tw.set(qn("w:w"), str(int(sum(widths_cm) * 567))); tw.set(qn("w:type"), "dxa")
    old = t._tbl.tblPr.find(qn("w:tblW"))
    if old is not None: t._tbl.tblPr.remove(old)
    t._tbl.tblPr.append(tw)
    return t

def note_box(d, title, lines, width_cm, size=9, fill=NOTE_FILL):
    t = d.add_table(rows=1, cols=1); t.alignment = WD_TABLE_ALIGNMENT.CENTER
    borders(t, color="2370CD", sz=6); cell_margins(t, 70, 70, 120, 120)
    c = t.rows[0].cells[0]; c.width = Cm(width_cm); t.columns[0].width = Cm(width_cm); shade(c, fill)
    p = c.paragraphs[0]; p.paragraph_format.space_after = Pt(1)
    _runs(p, title, size + 0.5, NAVY, True)
    for ln in lines:
        p = c.add_paragraph(); p.paragraph_format.space_after = Pt(1); p.paragraph_format.line_spacing = 1.0
        _runs(p, ln, size)
    return t

def figure(d, path, width_cm, caption, size=8.5):
    p = d.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_after = Pt(1); p.paragraph_format.keep_with_next = True
    p.add_run().add_picture(path, width=Cm(width_cm))
    para(d, caption, size=size, align="c", color=GREY, italic=True, after=4)

def spacer(d, pt=3):
    p = d.add_paragraph(); p.paragraph_format.space_after = Pt(0)
    r = p.add_run(""); r.font.size = Pt(pt); p.paragraph_format.line_spacing = Pt(pt)

def rule(d, color="1F3A5F", sz=12, after=4):
    p = d.add_paragraph(); p.paragraph_format.space_after = Pt(after)
    pPr = p._p.get_or_add_pPr(); bd = OxmlElement("w:pBdr"); b = OxmlElement("w:bottom")
    b.set(qn("w:val"), "single"); b.set(qn("w:sz"), str(sz)); b.set(qn("w:space"), "1"); b.set(qn("w:color"), color)
    bd.append(b); pPr.append(bd)
    r = p.add_run(""); r.font.size = Pt(2); p.paragraph_format.line_spacing = Pt(2)

def footer(d, left_text, size=8):
    from docx.enum.text import WD_TAB_ALIGNMENT
    sec = d.sections[0]; p = sec.footer.paragraphs[0]; p.text = ""
    width = sec.page_width - sec.left_margin - sec.right_margin
    ts = p.paragraph_format.tab_stops
    ts.add_tab_stop(Emu(2971800), alignment=WD_TAB_ALIGNMENT.CLEAR)   # Footer style centre tab
    ts.add_tab_stop(Emu(5943600), alignment=WD_TAB_ALIGNMENT.CLEAR)   # Footer style right tab
    ts.add_tab_stop(width, alignment=WD_TAB_ALIGNMENT.RIGHT)
    r = p.add_run(left_text); r.font.size = Pt(size); r.font.color.rgb = GREY
    r = p.add_run("\tPage "); r.font.size = Pt(size); r.font.color.rgb = GREY
    for code in ("PAGE",):
        r = p.add_run(); r.font.size = Pt(size); r.font.color.rgb = GREY
        f1 = OxmlElement("w:fldChar"); f1.set(qn("w:fldCharType"), "begin")
        it = OxmlElement("w:instrText"); it.set(qn("xml:space"), "preserve"); it.text = code
        f2 = OxmlElement("w:fldChar"); f2.set(qn("w:fldCharType"), "end")
        r._r.append(f1); r._r.append(it); r._r.append(f2)
    r = p.add_run(" of "); r.font.size = Pt(size); r.font.color.rgb = GREY
    r = p.add_run(); r.font.size = Pt(size); r.font.color.rgb = GREY
    f1 = OxmlElement("w:fldChar"); f1.set(qn("w:fldCharType"), "begin")
    it = OxmlElement("w:instrText"); it.set(qn("xml:space"), "preserve"); it.text = "NUMPAGES"
    f2 = OxmlElement("w:fldChar"); f2.set(qn("w:fldCharType"), "end")
    r._r.append(f1); r._r.append(it); r._r.append(f2)

def words(text):
    return len(re.findall(r"[A-Za-z0-9][A-Za-z0-9'’:\-–/.,%]*", text))

# ---------------- shared facts (verified 2026-11-28) ----------------
REFS = [
    ("R1", "Jordan News (source: Petra), “Jordan Chamber of Industry: Manufacturing Output Reaches $21 Billion Annually”, last updated 21 Jun 2026. "
           "https://www.jordannews.jo/Section-112/Economy/Jordan-Chamber-of-Industry-Manufacturing-Output-Reaches-21-Billion-Annually-52167 "
           "(same JCI statement on Petra, 20 Jun 2026)."),
    ("R2", "Ministry of Energy and Mineral Resources (MEMR), “Facts & Numbers 2023 – Energy Balance Data 2023”, PDF dated 29 Oct 2024. "
           "https://www.memr.gov.jo/ebv4.0/root_storage/en/eb_list_page/energy_balance_2023.pdf"),
    ("R3", "MEMR, “Third National Energy Efficiency Action Plan (NEEAP) 2024–2026”, PDF created 27 Apr 2025. "
           "https://www.memr.gov.jo/EBV4.0/Root_Storage/EN/EB_Info_Page/3NEEAP2024-2026.pdf"),
    ("R4", "Jordan News, “Time-Based Electricity Tariffs Implemented” (EMRC announcement), last updated 1 Jul 2024. "
           "https://jordannews.jo/Section-109/News/Time-Based-Electricity-Tariffs-Implemented-36287"),
    ("R5", "MEMR, “MEMR and EMRC Grant an Incentivizing Off-Peak Electricity Tariff to Several Vital Productive Sectors”, 21 Jan 2025. "
           "https://www.memr.gov.jo/En/NewsDetails/MEMR_and_EMRC_Grant_an_Incentivizing_OffPeak_Electricity_Tariff_to_Several_Vital_Productive_Sectors"),
]
