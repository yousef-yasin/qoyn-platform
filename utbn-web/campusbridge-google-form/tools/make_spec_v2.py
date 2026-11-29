"""One-off: turns form_spec v1 (archived in data/archive/form_spec_v1.json) into the v2 form_spec.json.

v2 = respondent-role question (student / parent on the student's behalf), every question worded about
«الطالب» so a parent answers about the student, a separate "deaf with speech difficulty" status (not
assumed for every deaf student), a neutral "none of them" option for the top-features questions, and a
"hearing without aids" communication option. Scope stays hearing + visual disability only.
Item ids, item order and choice order are kept, new choices are appended at the end, so the synthetic
generator (positional) and the migration of the existing form (item-by-item) stay exact.

Usage:  python -X utf8 tools/make_spec_v2.py
"""
import copy
import json
import os

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
V1 = os.path.join(ROOT, 'data', 'archive', 'form_spec_v1.json')
v1 = json.load(open(V1, encoding='utf-8'))
s = copy.deepcopy(v1)

s['description'] = (
    "عزيزي الطالب / عزيزتي الطالبة، عزيزي ولي الأمر،\n\n"
    "يهدف هذا الاستبيان إلى فهم تجربة الطلبة ذوي الإعاقة السمعية (الصم وضعاف السمع) والطلبة ذوي الإعاقة البصرية (المكفوفين وضعاف البصر) "
    "داخل المحاضرات الجامعية: الصعوبات التي يواجهونها، والحلول التي يستخدمونها حالياً، وما يحتاجون إلى تحسينه. "
    "يُجرى الاستبيان ضمن مشروع تخرج جامعي، وستُستخدم نتائجه في تصميم حلول تقنية مساندة.\n\n"
    "يمكن أن يعبّئ الاستبيان الطالب نفسه، أو ولي أمره نيابةً عنه. في الأسئلة التالية تعني كلمة «الطالب» "
    "الشخص الذي تتعلق به الإجابات: أنت إذا كنت الطالب، أو الطالب الذي تمثله إذا كنت ولي أمر. "
    "نرجو أن تصف الإجابات تجربة الطالب نفسه في المحاضرات.\n\n"
    "• مدة الإجابة: من 5 إلى 7 دقائق تقريباً.\n"
    "• الاستبيان مجهول الهوية: لا نطلب اسماً أو رقماً جامعياً أو بريداً إلكترونياً.\n"
    "• الإجابات سرية، وتُحلَّل بشكل مجمّع لأغراض أكاديمية فقط، ولن تُشارك مع أي جهة.\n"
    "• المشاركة طوعية، ويمكن التوقف في أي وقت.\n"
    "• لا توجد إجابات صحيحة أو خاطئة؛ الرأي الصريح هو ما يهمنا، سواء كان إيجابياً أو سلبياً.\n\n"
    "شكراً لوقتكم ومشاركتكم."
)
s['confirmation'] = "شكراً لمشاركتكم! تم تسجيل الإجابات بنجاح. مساهمتكم تساعدنا على فهم احتياجات الطلبة بشكل أفضل."

SEC = {
    'hearing_experience': ("تجربة الطالب في المحاضرات (الإعاقة السمعية)",
                           "الأسئلة التالية عن تجربة الطالب الفعلية داخل المحاضرات خلال الفصول الدراسية الأخيرة."),
    'visual_experience': ("تجربة الطالب في المحاضرات (الإعاقة البصرية)",
                          "الأسئلة التالية عن تجربة الطالب الفعلية داخل المحاضرات خلال الفصول الدراسية الأخيرة."),
}
IMPACT_ROWS = ["فهم الطالب للمادة", "تركيزه أثناء المحاضرة", "تحصيله الدراسي (الدرجات)", "مشاركته داخل المحاضرة"]
NO_FEATURE = "لا توجد ميزة مفيدة للطالب"

T = {  # id -> new title (help / choices / rows handled below)
    'disability_type': "ما نوع الإعاقة لدى الطالب؟",
    'study_year': "ما السنة الدراسية الحالية للطالب؟",
    'lecture_language': "ما اللغة الغالبة في محاضرات الطالب؟",
    'h_severity': "أيّ مما يلي يصف حالة الطالب بشكل أدق؟",
    'h_communication': "ما وسيلة التواصل التي يعتمد عليها الطالب غالباً لمتابعة المحاضرة؟",
    'h_frequency': "كم مرة يواجه الطالب كلاً من المواقف التالية أثناء المحاضرات؟",
    'h_impact': "إلى أي مدى تؤثر الصعوبات التي يواجهها الطالب في المحاضرات على ما يلي؟",
    'h_comprehension': "تقريباً، ما نسبة ما يفهمه الطالب من شرح الدكتور أثناء المحاضرة (قبل أي مراجعة لاحقة)؟",
    'h_solutions': "ما الحلول أو الأدوات التي يستخدمها الطالب حالياً لمتابعة المحاضرات؟ (اختر كل ما ينطبق)",
    'h_satisfaction': "بشكل عام، ما مدى رضا الطالب عن الحلول التي يستخدمها حالياً لمتابعة المحاضرات؟",
    'h_improvement': "ما أكثر ما يتمنى الطالب تحسينه في متابعة المحاضرات؟",
    'h_feature_usefulness': "ما مدى فائدة كل ميزة من الميزات النصية المقترحة بالنسبة للطالب؟",
    'h_likelihood': "لو توفرت هذه الميزات في الجامعة، ما مدى احتمال أن يستخدمها الطالب في محاضراته؟",
    'h_top_features': "ما الميزتان النصيتان الأكثر فائدة بالنسبة للطالب؟ (اختر ميزتين على الأكثر)",
    'h_concerns': "ما المخاوف أو العوائق التي قد تمنع الطالب من استخدام أداة لتحويل الكلام إلى نص في المحاضرات؟ (اختر كل ما ينطبق)",
    'h_suggestions': "هل لديكم اقتراحات أو ميزات أخرى ترونها مهمة لمتابعة المحاضرات؟ (اختياري)",
    'v_severity': "أيّ مما يلي يصف حالة الطالب البصرية بشكل أدق؟",
    'v_access_tool': "ما الوسيلة الأساسية التي يعتمد عليها الطالب للوصول إلى محتوى المحاضرات؟",
    'v_frequency': "كم مرة يواجه الطالب كلاً من المواقف التالية أثناء المحاضرات أو في التعامل مع موادها؟",
    'v_impact': "إلى أي مدى تؤثر الصعوبات التي يواجهها الطالب في الوصول إلى محتوى المحاضرات على ما يلي؟",
    'v_comprehension': "تقريباً، ما نسبة ما يفهمه الطالب من محتوى المحاضرة أثناءها (قبل أي مراجعة لاحقة)؟",
    'v_solutions': "ما الحلول أو الأدوات التي يستخدمها الطالب حالياً للوصول إلى محتوى المحاضرات؟ (اختر كل ما ينطبق)",
    'v_satisfaction': "بشكل عام، ما مدى رضا الطالب عن الحلول التي يستخدمها حالياً للوصول إلى محتوى المحاضرات؟",
    'v_improvement': "ما أكثر ما يتمنى الطالب تحسينه في الوصول إلى محتوى المحاضرات؟",
    'v_feature_usefulness': "ما مدى فائدة كل ميزة من الميزات الصوتية المقترحة بالنسبة للطالب؟",
    'v_likelihood': "لو توفرت هذه الميزات في الجامعة، ما مدى احتمال أن يستخدمها الطالب في دراسته؟",
    'v_top_features': "ما الميزتان الصوتيتان الأكثر فائدة بالنسبة للطالب؟ (اختر ميزتين على الأكثر)",
    'v_concerns': "ما المخاوف أو العوائق التي قد تمنع الطالب من استخدام أداة صوتية أو مساعد ذكي في دراسته؟ (اختر كل ما ينطبق)",
    'v_suggestions': "هل لديكم اقتراحات أو ميزات أخرى ترونها مهمة للوصول إلى محتوى المحاضرات؟ (اختياري)",
}

for sec in s['sections']:
    if sec['id'] in SEC:
        sec['title'], sec['description'] = SEC[sec['id']]
    if sec['id'] in ('hearing_campusbridge', 'visual_campusbridge'):
        sec['title'] = "الرأي في فكرة CampusBridge"
        sec['description'] = sec['description'].replace(
            "لا يوجد مانع من أن يكون رأيك سلبياً؛ نحتاج إلى تقييمك الصريح لنعرف ما إذا كانت هذه الميزات مفيدة فعلاً.",
            "لا يوجد مانع من أن يكون الرأي سلبياً؛ نحتاج إلى تقييم صريح لنعرف ما إذا كانت هذه الميزات مفيدة فعلاً للطالب.")
        assert "تقييم صريح" in sec['description']
    for q in sec['items']:
        q['title'] = T[q['id']]
        if q['type'] == 'grid' and q['id'].endswith('_impact'):
            assert len(q['rows']) == 4
            q['rows'] = IMPACT_ROWS
        if q['id'] in ('h_solutions', 'v_solutions'):
            assert q['choices'][-1] == "لا أستخدم أي حل"
            q['choices'][-1] = "لا يستخدم أي حل"
        if q['id'] == 'v_solutions':
            i = q['choices'].index("زميل أو متطوع يقرأ لي")
            q['choices'][i] = "زميل أو متطوع يقرأ للطالب"
        if q['id'] == 'h_severity':
            assert q['choices'] == ["أصم", "ضعيف سمع"]
            q['choices'] += ["أصم ولديه صعوبة في الكلام أو لا يستخدم الكلام للتواصل"]
            q['help'] = ("اختر وصفاً واحداً. إذا كان الطالب أصم ولديه صعوبة في الكلام أو لا يستخدم الكلام للتواصل، "
                         "فاختر الخيار الثالث بدلاً من «أصم».")
        if q['id'] == 'h_communication':
            q['choices'].append("السمع دون أدوات مساعدة")
        if q['id'] in ('h_top_features', 'v_top_features'):
            q['choices'].append(NO_FEATURE)
            q['help'] = "إذا لم تكن أي ميزة مفيدة للطالب، اختر «%s» وحده." % NO_FEATURE
        if q['id'] == 'disability_type':
            q['help'] = "سيعرض الاستبيان بعد ذلك الأسئلة المناسبة لهذا الاختيار فقط."
            q['choices'][0]['label'] = "إعاقة سمعية (أصم / ضعيف سمع)"
            q['choices'][1]['label'] = "إعاقة بصرية (كفيف / ضعيف بصر)"

general = s['sections'][0]
assert general['id'] == 'general'
general['items'].insert(0, {
    "id": "respondent_role", "type": "mc", "required": True,
    "title": "من الذي يقوم بتعبئة هذا الاستبيان؟",
    "help": "إذا كنت ولي أمر، فأجب عن الأسئلة التالية بحسب تجربة الطالب الذي تمثله، وليس تجربتك الشخصية.",
    "choices": ["الطالب نفسه", "ولي أمر الطالب (نيابةً عنه)"],
})

# ---- participant-facing text must not mention synthetic / AI-generated data
facing = [s['title'], s['description'], s['confirmation']]
for sec in s['sections']:
    facing += [sec['title'], sec.get('description', '')]
    for q in sec['items']:
        facing += [q['title'], q.get('help', '')]
        for c in q.get('choices', []) + q.get('rows', []) + q.get('columns', []):
            facing.append(c['label'] if isinstance(c, dict) else c)
bad = [t for t in facing for w in ('SYN', 'Synthetic', 'synthetic', 'AI-generated', 'اصطناعي', 'مولّدة') if w in t]
assert not bad, bad

json.dump(s, open(os.path.join(ROOT, 'form_spec.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
n = sum(len(sec['items']) for sec in s['sections'])
print('form_spec.json v2:', len(s['sections']), 'sections,', n, 'questions; participant-facing text clean')
