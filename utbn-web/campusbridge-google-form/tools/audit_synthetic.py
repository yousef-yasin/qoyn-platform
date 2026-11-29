"""Read-only audit of the 57 SYNTHETIC responses (data/CampusBridge_synthetic_responses_57.csv) against
form_spec.json. Validates: cross-question logic, variation, single/multi-choice distributions, grids,
open-ended text (quality + duplication), branching, per-question counts, synthetic ids and provenance
(every difference from the original generation must be in the repair log).
Writes docs/CampusBridge_Data_Audit.md. Changes nothing else.

Usage:  python -X utf8 tools/audit_synthetic.py
"""
import csv
import itertools
import json
import os
from collections import Counter, defaultdict

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
J = lambda *p: os.path.join(ROOT, *p)
rd = lambda p: list(csv.DictReader(open(p, encoding='utf-8-sig')))
spec = json.load(open(J('form_spec.json'), encoding='utf-8'))
R = rd(J('data', 'CampusBridge_synthetic_responses_57.csv'))
POOL = {r['synthetic_id']: r for r in rd(J('data', 'archive', 'CampusBridge_synthetic_pool_200.csv'))}
MAP = {m['synthetic_id']: m['pool_id'] for m in rd(J('data', 'archive', 'synthetic_57_id_mapping.csv'))}
LOG = rd(J('data', 'archive', 'synthetic_57_repair_log.csv'))
BEFORE = {r['synthetic_id']: r for r in rd(J('data', 'archive', 'CampusBridge_synthetic_responses_57_v2_before_repair.csv'))}
Q = {q['id']: q for s in spec['sections'] for q in s['items']}
SEC = {q['id']: s for s in spec['sections'] for q in s['items']}
BR = next(q for q in Q.values() if q['type'] == 'branch')
CODE = {c['label']: c['code'] for c in BR['choices']}
GROUP = {r['synthetic_id']: CODE.get(r[BR['title']], '?') for r in R}
MARKER_WORDS = ('بيانات اصطناعية', 'SYN-', 'AI-generated', 'SYNTHETIC', 'مولّدة بالذكاء')

labels = lambda q: [c['label'] if isinstance(c, dict) else c for c in q.get('choices', [])]
val = lambda r, qid: r.get(Q[qid]['title'], '')
lst = lambda r, qid: [x.strip() for x in val(r, qid).split(', ')] if val(r, qid) else []
gkey = lambda qid, w: '%s [%s]' % (Q[qid]['title'], w)
grid = lambda r, qid: [Q[qid]['columns'].index(r[gkey(qid, w)]) + 1 for w in Q[qid]['rows']]
rows_for = lambda qid: [r for r in R if not SEC[qid].get('group') or GROUP[r['synthetic_id']] == SEC[qid]['group']]
parts = lambda t: [x.strip() for x in t.replace('، و', '\n').split('\n') if x.strip()]

checks = []          # (category, name, ok, detail)
issues = defaultdict(list)   # (qids, severity, text) -> ids


def check(cat, name, ok, detail=''):
    checks.append((cat, name, ok, detail))


def flag(qids, sev, text, r, extra=''):
    issues[(qids, sev, text)].append(r['synthetic_id'] + (' ' + extra if extra else ''))


# ================================================================== provenance & ids
ids = [r['synthetic_id'] for r in R]
check('المعرفات والمصدر', 'المعرفات SYN-0001 … SYN-0057 بالترتيب، بلا تكرار', ids == ['SYN-%04d' % i for i in range(1, 58)], '%d معرفاً' % len(set(ids)))
check('المعرفات والمصدر', 'كل صف موسوم data_type = SYNTHETIC', all(r['data_type'].startswith('SYNTHETIC') for r in R))
check('المعرفات والمصدر', 'نفس المعرفات ونفس الأشخاص (persona) قبل التصحيح وبعده', [(r['synthetic_id'], r['persona']) for r in R] == [(i, BEFORE[i]['persona']) for i in ids])
check('المعرفات والمصدر', 'التوزيع 30 سمعية / 27 بصرية', Counter(GROUP.values()) == Counter({'hearing': 30, 'visual': 27}), str(dict(Counter(GROUP.values()))))
# every cell that differs from the original generation (pool row, relabelled to v2 columns) is in the repair log
logged = {(l['synthetic_id'], l['question']) for l in LOG}
unlogged = []
for r in R:
    o = POOL[MAP[r['synthetic_id']]]
    for k, v in r.items():
        if k == 'synthetic_id':
            continue
        if o.get(k, '') != v and (r['synthetic_id'], k) not in logged:
            unlogged.append((r['synthetic_id'], k))
check('المعرفات والمصدر', 'كل خلية تختلف عن التوليد الأصلي مسجلة في سجل التصحيح', not unlogged, '%d خلية مسجلة، %d غير مسجلة' % (len(LOG), len(unlogged)))
free = [val(r, q) for r in R for q in ('h_suggestions', 'v_suggestions')]
check('المعرفات والمصدر', 'لا توجد علامة «اصطناعي/SYN/AI» داخل أي إجابة', not any(w in str(v) for r in R for k, v in r.items()
                                                                                    if k not in ('synthetic_id', 'data_type', 'persona', 'evidence_refs') for w in MARKER_WORDS))

# ================================================================== branching + counts + valid values
leaks, invalid = 0, []
for r in R:
    g = GROUP[r['synthetic_id']]
    for qid, q in Q.items():
        og = SEC[qid].get('group')
        cells = [r.get(gkey(qid, w), '') for w in q['rows']] if q['type'] == 'grid' else [r.get(q['title'], '')]
        if og and og != g:
            leaks += sum(1 for c in cells if c)
            continue
        if q['type'] == 'grid':
            invalid += [(r['synthetic_id'], qid) for c in cells if c not in q['columns']]
        elif q['type'] in ('mc', 'branch'):
            if cells[0] not in labels(q) and not (q.get('other') and cells[0]):
                invalid.append((r['synthetic_id'], qid))
        elif q['type'] == 'checkbox':
            v = lst(r, qid)
            if not v or any(x not in q['choices'] and not q.get('other') for x in v) or (q.get('max') and len(v) > q['max']):
                invalid.append((r['synthetic_id'], qid))
        elif q['type'] == 'scale':
            if not (cells[0].isdigit() and q['low'] <= int(cells[0]) <= q['high']):
                invalid.append((r['synthetic_id'], qid))
check('التفرع', 'لا توجد أي إجابة في أسئلة المسار الآخر', leaks == 0, '%d إجابة متسربة' % leaks)
check('التفرع', 'كل مستجيب أجاب عن كل الأسئلة الإلزامية في مساره فقط', not invalid, '%d إجابة غير صالحة' % len(invalid))
for qid, q in Q.items():
    if q['type'] == 'grid':
        for w in q['rows']:
            rs = rows_for(qid)
            if sum(1 for r in rs if r[gkey(qid, w)] in q['columns']) != len(rs):
                invalid.append(('grid-row', qid, w))
check('الشبكات', 'كل صف في كل شبكة مُجاب بقيمة صالحة من أعمدتها، ومجموع كل صف = عدد المجيبين', not [x for x in invalid if x[0] == 'grid-row'])

# ================================================================== cross-question logic
H_NEED = {'لغة الإشارة': 'مترجم لغة إشارة', 'قراءة الشفاه': 'قراءة الشفاه', 'السمع بمساعدة سماعة طبية أو زراعة قوقعة': 'سماعة طبية أو زراعة قوقعة'}
V_NEED = {'قارئ الشاشة': 'قارئ شاشة على الحاسوب أو الهاتف', 'تكبير الشاشة أو عدسة مكبرة': 'تكبير الشاشة أو عدسة مكبرة', 'برايل': 'برايل',
          'مساعدة شخص آخر (زميل أو متطوع)': 'زميل أو متطوع يقرأ للطالب'}
for r in R:
    g = GROUP[r['synthetic_id']]
    p = 'h_' if g == 'hearing' else 'v_'
    sol = lst(r, p + 'solutions')
    if g == 'hearing':
        com = val(r, 'h_communication')
        if com in H_NEED and H_NEED[com] not in sol:
            flag(('h_communication', 'h_solutions'), 'مشكلة', 'الوسيلة الأساسية غير مذكورة ضمن الحلول', r)
        if 'الاعتماد على السلايدات والكتاب فقط' in sol and len(sol) > 1:
            flag(('h_solutions',), 'مشكلة', '«الاعتماد على السلايدات والكتاب فقط» مع حلول أخرى', r)
        if 'مترجم لغة إشارة' in sol and grid(r, 'h_frequency')[5] == 5:
            flag(('h_solutions', 'h_frequency'), 'مشكلة', 'يستخدم مترجماً و«عدم توفر مترجم» = دائماً', r)
        if val(r, 'h_severity') == 'ضعيف سمع' and com == 'لغة الإشارة':
            flag(('h_severity', 'h_communication'), 'مقبول', 'ضعيف سمع يعتمد أساساً على لغة الإشارة — ممكن (أقل شيوعاً)', r)
    else:
        acc, blind = val(r, 'v_access_tool'), val(r, 'v_severity') == 'كفيف'
        if acc in V_NEED and V_NEED[acc] not in sol:
            flag(('v_access_tool', 'v_solutions'), 'مشكلة', 'الوسيلة الأساسية غير مذكورة ضمن الحلول', r)
        if blind and (acc == 'تكبير الشاشة أو عدسة مكبرة' or 'تكبير الشاشة أو عدسة مكبرة' in sol):
            flag(('v_severity', 'v_solutions'), 'مشكلة', 'كفيف ويستخدم التكبير', r)
        if acc == 'الاستماع للشرح فقط' and any(V_NEED[k] in sol for k in V_NEED if not (blind and k == 'تكبير الشاشة أو عدسة مكبرة')):
            flag(('v_access_tool', 'v_solutions'), 'مشكلة', '«الاستماع للشرح فقط» مع أداة وصول ضمن الحلول', r)
        if 'زميل أو متطوع يقرأ للطالب' not in sol and grid(r, 'v_frequency')[7] >= 4:
            flag(('v_frequency', 'v_solutions'), 'مقبول', 'يعتمد غالباً على شخص آخر دون ذكر زميل/متطوع — ممكن (قد يكون من الأسرة، وهو غير مدرج في الخيارات)', r)
    for qid in (p + 'solutions', p + 'concerns'):
        v = lst(r, qid)
        if Q[qid]['choices'][-1] in v and len(v) > 1:
            flag((qid,), 'مشكلة', 'خيار «لا يوجد» مع خيارات أخرى', r)
    if Q[p + 'solutions']['choices'][-1] in sol and int(val(r, p + 'satisfaction')) >= 4:
        flag((p + 'solutions', p + 'satisfaction'), 'مشكلة', 'لا يستخدم أي حل مع رضا مرتفع', r)
    fu = grid(r, p + 'feature_usefulness')
    top = lst(r, p + 'top_features')
    none_f = Q[p + 'top_features']['choices'][-1]
    if max(fu) <= 2:
        if top != [none_f]:
            flag((p + 'top_features',), 'مشكلة', 'كل الميزات منخفضة والإجابة ليست «لا توجد ميزة مفيدة» وحدها', r)
    else:
        idx = [Q[p + 'top_features']['choices'].index(t) for t in top]
        if none_f in top or any(fu[i] < fu[j] for i in idx for j in range(len(fu)) if j not in idx):
            flag((p + 'top_features', p + 'feature_usefulness'), 'مشكلة', 'الأكثر فائدة ليست الأعلى تقييماً', r, str(fu))
    lk = Q[p + 'likelihood']['choices'].index(val(r, p + 'likelihood'))
    if max(fu) <= 2 and lk <= 1:
        flag((p + 'likelihood',), 'مشكلة', 'كل الميزات منخفضة واحتمال الاستخدام مرتفع', r)
    if min(fu) >= 4 and lk >= 3:
        flag((p + 'likelihood', p + 'feature_usefulness'), 'مقبول', 'ميزات مفيدة واحتمال استخدام منخفض — ممكن مع %d مخاوف' % len(lst(r, p + 'concerns')), r)
    comp = Q[p + 'comprehension']['choices'].index(val(r, p + 'comprehension'))
    imp = grid(r, p + 'impact')[0]
    if (comp == 3 and imp >= 4) or (comp == 0 and imp <= 2):
        flag((p + 'comprehension', p + 'impact'), 'مشكلة', 'نسبة الفهم تتناقض مع التأثير على الفهم', r)
    for gi in ('frequency', 'impact', 'feature_usefulness'):
        x = grid(r, p + gi)
        if len(set(x)) == 1:
            flag((p + gi,), 'مقبول', 'نفس الإجابة لكل بنود الشبكة (straight-lining) — يحدث في الاستبيانات الحقيقية', r, str(x[0]))
problems = {k: v for k, v in issues.items() if k[1] == 'مشكلة'}
check('الاتساق المنطقي', 'لا توجد تناقضات بين إجابات المستجيب الواحد', not problems, '%d تناقض' % sum(len(v) for v in problems.values()))
check('الاتساق المنطقي', 'الوسيلة الأساسية مذكورة ضمن الحلول الحالية (57/57)',
      not [k for k in problems if 'الوسيلة الأساسية' in k[2] or 'الاستماع للشرح فقط' in k[2] or 'كفيف ويستخدم' in k[2]])
check('الاتساق المنطقي', '«الأكثر فائدة» = الأعلى تقييماً، و«لا توجد ميزة مفيدة» فقط عند تقييمات منخفضة', not [k for k in problems if 'الأكثر فائدة' in k[2] or 'كل الميزات منخفضة' in k[2]])

# ================================================================== open text
for g, qid in (('hearing', 'h_suggestions'), ('visual', 'v_suggestions')):
    rs = rows_for(qid)
    txt = [val(r, qid) for r in rs if val(r, qid)]
    comp = Counter(c for t in txt for c in parts(t))
    dup = {c: n for c, n in comp.items() if n > 1}
    check('النص الحر', '%s: لا يتكرر أي نص أو جملة حرفياً' % ('السمعي' if g == 'hearing' else 'البصري'), not dup,
          '%d اقتراحاً من %d مستجيباً، %d جملة مختلفة' % (len(txt), len(rs), len(comp)))
    for r in rs:
        t = val(r, qid)
        if t and (len(t) < 8 or t.strip() != t):
            flag((qid,), 'مشكلة', 'نص قصير جداً أو بمسافات زائدة', r)

# ================================================================== variation (no forcing)
dominant, zeros = [], []
for qid, q in Q.items():
    if q['type'] in ('mc', 'branch', 'scale'):
        rs = rows_for(qid)
        c = Counter(val(r, qid) for r in rs)
        top = c.most_common(1)[0]
        if top[1] / len(rs) >= 0.9 and qid != 'respondent_role':
            dominant.append((qid, top))
pairs = [sum(a[k] != b[k] for k in a if k not in ('synthetic_id', 'Timestamp')) for a, b in itertools.combinations(R, 2)]
check('التنوع', 'لا يوجد ردّان متطابقان أو شبه متطابقين', min(pairs) >= 8, 'أقل اختلاف بين أي ردّين: %d إجابة' % min(pairs))
check('التنوع', 'لا يسيطر خيار واحد (≥90%%) على أي سؤال اختيار واحد/مقياس (عدا سؤال المجيب — بالتصميم)', not dominant, str(dominant))
straight = sum(len(v) for k, v in issues.items() if 'straight' in k[2])
check('التنوع', 'نسبة straight-lining في الشبكات معقولة (< 10% من إجابات الشبكات)', straight / (57 * 3) < 0.10, '%d من %d شبكة' % (straight, 57 * 3))


# ================================================================== per-question table
def dist(qid):
    q, rs = Q[qid], rows_for(qid)
    t = q['type']
    if t == 'grid':
        out = []
        for w in q['rows']:
            c = Counter(r[gkey(qid, w)] for r in rs)
            b = Counter(BEFORE[r['synthetic_id']][gkey(qid, w)] for r in rs)
            ch = ' (قبل: %s)' % ' / '.join(str(b.get(x, 0)) for x in q['columns']) if b != c else ''
            out.append('%s: %s = %d%s' % (w, ' / '.join(str(c.get(x, 0)) for x in q['columns']), sum(c.values()), ch))
        return 'الأعمدة: ' + ' / '.join(q['columns']) + '<br>' + '<br>'.join(out), len(rs), True
    if t == 'paragraph':
        txt = [val(r, qid) for r in rs if val(r, qid)]
        before = [BEFORE[r['synthetic_id']][q['title']] for r in rs if BEFORE[r['synthetic_id']][q['title']]]
        return 'اقتراحات: %d من %d (قبل: %d)، كلها مختلفة؛ الباقون تركوا السؤال الاختياري فارغاً' % (len(txt), len(rs), len(before)), len(txt), True
    def counts(src):
        c = Counter()
        for r in rs:
            for x in ([x.strip() for x in src(r).split(', ')] if t == 'checkbox' else [src(r)]):
                if x:
                    c[x] += 1
        return c
    c = counts(lambda r: val(r, qid))
    b = counts(lambda r: BEFORE[r['synthetic_id']][q['title']])
    labs = labels(q) or [str(i) for i in range(q['low'], q['high'] + 1)]
    rows = []
    for x in labs + [x for x in c if x not in labs] + [x for x in b if x not in labs and x not in c]:
        tag = '' if x in labs else 'أخرى «%s»' % x
        rows.append('%s: %d%s' % (tag or x, c.get(x, 0), ' (قبل %d)' % b.get(x, 0) if b.get(x, 0) != c.get(x, 0) else ''))
    tot = sum(c.values())
    if t == 'checkbox':
        per = Counter(len(lst(r, qid)) for r in rs)
        rows.append('اختيارات لكل مستجيب: ' + ', '.join('%d→%d' % kv for kv in sorted(per.items())) + ' · مجموع الاختيارات %d (متعدد: أكبر من %d، طبيعي)' % (tot, len(rs)))
        ok = all(1 <= n for n in per) and len(rs) == sum(per.values())
    else:
        rows.append('المجموع %d = عدد المجيبين %d' % (tot, len(rs)))
        ok = tot == len(rs)
    return '<br>'.join(rows), len(rs), ok


md = ['# تدقيق بيانات استبيان CampusBridge — الاستجابات الاصطناعية (57) بعد التصحيح\n\n',
      '> **بيانات اصطناعية (SYNTHETIC) لاختبار التحليل فقط — ليست ردود مشاركين ولا نتائج بحثية.** '
      'المصدر: `data/CampusBridge_synthetic_responses_57.csv`؛ مقارنةً بالنسخة قبل التصحيح `data/archive/CampusBridge_synthetic_responses_57_v2_before_repair.csv`؛ '
      'كل خلية متغيرة في `data/archive/synthetic_57_repair_log.csv`. **لم يُرفع أو يُعدَّل أي شيء في Google Forms أو Google Sheets.**\n\n',
      '## 1. نتيجة التحقق\n\n| الفئة | الفحص | النتيجة | التفاصيل |\n|---|---|---|---|\n']
for cat, name, ok, det in checks:
    md.append('| %s | %s | %s | %s |\n' % (cat, name, '✅ PASS' if ok else '❌ FAIL', det))
rc = Counter(l['rule'] for l in LOG)
md.append('\n## 2. التصحيحات المطبّقة (%d خلية لدى %d مستجيباً)\n\n| القاعدة | عدد الخلايا |\n|---|---|\n' % (len(LOG), len({l['synthetic_id'] for l in LOG})))
for k in sorted(rc):
    md.append('| %s | %d |\n' % (k, rc[k]))
md.append('\nنص القواعد في `tools/build_all.py` (REPAIR_RULES) وفي ملف المصادر والافتراضات. لم تُعدَّل أي نسبة عمداً؛ التغيرات في التوزيعات أدناه ناتجة عن القواعد فقط وتظهر بجانب «قبل».\n')
md.append('\n## 3. الأعداد المتوقعة في Google Forms بعد الرفع\n\n| مجموعة الأسئلة | اصطناعي | الرد الحقيقي | المتوقع |\n|---|---|---|---|\n'
          '| العامة (4) | 57 | +1 إن أجاب | 58 (سؤال «من الذي يقوم…» = 57 إن كان الرد الحقيقي سابقاً لإضافته) |\n'
          '| السمعي (13) | 30 | +1 إن كان سمعياً | 30 أو 31 |\n| البصري (13) | 27 | +1 إن كان بصرياً | 27 أو 28 |\n')
sh = sum(1 for r in rows_for('h_suggestions') if val(r, 'h_suggestions'))
sv = sum(1 for r in rows_for('v_suggestions') if val(r, 'v_suggestions'))
md.append('| الاقتراحات (اختياري) | %d / %d | +1 إن كتب | %d–%d / %d–%d |\n\n' % (sh, sv, sh, sh + 1, sv, sv + 1))
md.append('بعد إزالة العلامة من النص الحر يعود سؤال الاقتراحات الاختياري إلى عدده الفعلي (لم يعد 30/27).\n')
md.append('\n## 4. حالة كل سؤال\n\n| # | السؤال | المسار | الإجابات | التوزيع (الفرق عن «قبل» بين قوسين) | التحقق |\n|---|---|---|---|---|---|\n')
by_q = defaultdict(list)
for (qids, sev, text), v in issues.items():
    for qid in qids:
        by_q[qid].append((sev, text, v))
summary = Counter()
for i, (qid, q) in enumerate(((q['id'], q) for s in spec['sections'] for q in s['items']), 1):
    d, n, ok = dist(qid)
    notes = ['**%s** (%d): %s — %s' % (sev, len(v), text, ', '.join(v[:5]) + (' …' if len(v) > 5 else '')) for sev, text, v in by_q.get(qid, [])]
    if q['type'] in ('mc', 'branch', 'checkbox'):
        used = Counter(x for r in rows_for(qid) for x in (lst(r, qid) if q['type'] == 'checkbox' else [val(r, qid)]))
        z = [x for x in labels(q) if not used[x]]
        if z:
            notes.append('خيارات بلا اختيار (مقبول — لا مصدر يحدد نسبتها): ' + '، '.join('«%s»' % x for x in z))
    bad = (not ok) or any(sev == 'مشكلة' for sev, _, _ in by_q.get(qid, []))
    st = '❌ FAIL' if bad else '✅ PASS'
    summary[st] += 1
    path = {'hearing': 'سمعي', 'visual': 'بصري'}.get(SEC[qid].get('group'), 'عام')
    md.append('| %d | %s | %s | %d | %s | %s%s |\n' % (i, q['title'], path, n, d, st, '<br>' + '<br>'.join(notes) if notes else ''))
md.append('\n## 5. الملخص\n- الأسئلة: %d — %s.\n- الفحوصات: %d ناجحة من %d.\n' % (
    len(Q), '، '.join('%s %d' % kv for kv in summary.items()), sum(1 for c in checks if c[2]), len(checks)))
md.append('- الملاحظات «مقبول» أعلاه أنماط ممكنة في الواقع، أُبقيت عمداً ولم تُعدَّل.\n')
open(J('docs', 'CampusBridge_Data_Audit.md'), 'w', encoding='utf-8').write(''.join(md))
for cat, name, ok, det in checks:
    print('PASS' if ok else 'FAIL', '|', cat, '|', name, '|', det)
print('questions:', dict(summary))
for k, v in sorted(issues.items(), key=lambda x: x[0][1]):
    print(k[1], len(v), k[2][:90], v[:4])
