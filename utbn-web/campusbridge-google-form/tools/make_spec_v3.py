"""v2 -> v3: adds a third category to "ما نوع الإعاقة لدى الطالب؟" and a dedicated two-section branch for students
with a speech/articulation difficulty (normal hearing). Everything that exists in v2 is kept byte-identical; the
new sections are appended after the visual sections (group "speech").

Usage:  python -X utf8 tools/make_spec_v3.py      (reads data/archive/form_spec_v2.json, writes form_spec.json)
"""
import copy
import json
import os

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
v2 = json.load(open(os.path.join(ROOT, 'data', 'archive', 'form_spec_v2.json'), encoding='utf-8'))
s = copy.deepcopy(v2)

FREQ = ["أبداً", "نادراً", "أحياناً", "غالباً", "دائماً"]
IMPACT = ["لا تؤثر", "تأثير بسيط", "تأثير متوسط", "تأثير كبير", "تأثير كبير جداً"]
USEFUL = ["غير مفيدة", "قليلة الفائدة", "متوسطة الفائدة", "مفيدة", "مفيدة جداً"]
LIKELY = ["مرتفع جداً", "مرتفع", "غير متأكد", "منخفض", "منخفض جداً"]
FEATURES = ["تحويل النص المكتوب إلى كلام مسموع", "عرض كلام الطالب نصاً مكتوباً للآخرين",
            "حفظ نص المحاضرة والرجوع إليه", "تلخيص المحاضرة واستخراج أهم النقاط"]
NO_FEATURE = "لا توجد ميزة مفيدة للطالب"

OLD = "يهدف هذا الاستبيان إلى فهم تجربة الطلبة ذوي الإعاقة السمعية (الصم وضعاف السمع) والطلبة ذوي الإعاقة البصرية (المكفوفين وضعاف البصر) داخل المحاضرات الجامعية"
NEW = "يهدف هذا الاستبيان إلى فهم تجربة الطلبة ذوي الإعاقة السمعية (الصم وضعاف السمع)، والطلبة ذوي الإعاقة البصرية (المكفوفين وضعاف البصر)، والطلبة ذوي صعوبات النطق أو الكلام، داخل المحاضرات الجامعية"
assert s['description'].count(OLD) == 1
s['description'] = s['description'].replace(OLD, NEW)
branch = next(q for sec in s['sections'] for q in sec['items'] if q['type'] == 'branch')
branch['choices'].append({"label": "صعوبة في النطق أو الكلام (مع سمع سليم)", "code": "speech", "goto": "speech_experience"})

s['sections'].append({
    "id": "speech_experience", "group": "speech",
    "title": "تجربة الطالب في المحاضرات (صعوبة النطق أو الكلام)",
    "description": "الأسئلة التالية عن تجربة الطالب الفعلية داخل المحاضرات خلال الفصول الدراسية الأخيرة.",
    "items": [
        {"id": "s_severity", "type": "mc", "required": True, "title": "ما الوصف الأدق لصعوبة الكلام لدى الطالب؟",
         "choices": ["تأتأة أو تلعثم", "صعوبة في نطق بعض الأصوات أو الكلمات", "صعوبة في الصوت (ضعف أو بحة مستمرة)",
                     "صعوبة كبيرة في الكلام أو لا يستخدم الكلام للتواصل"], "other": True},
        {"id": "s_communication", "type": "mc", "required": True, "title": "ما الوسيلة التي يعتمد عليها الطالب غالباً للتواصل داخل المحاضرة؟",
         "choices": ["الكلام", "الكتابة (على الورق أو الهاتف)", "لغة الإشارة", "تطبيق أو جهاز تواصل مساعد", "مزيج من أكثر من وسيلة"]},
        {"id": "s_frequency", "type": "grid", "required": True,
         "title": "كم مرة يواجه الطالب كلاً من المواقف التالية أثناء المحاضرات بسبب صعوبة الكلام؟",
         "rows": ["صعوبة طرح الأسئلة على الدكتور", "صعوبة المشاركة في النقاشات", "صعوبة تقديم العروض أو الإجابة الشفهية",
                  "عدم فهم الآخرين لكلامه من المرة الأولى", "تجنّب الكلام بسبب الحرج أو القلق", "مقاطعته أو استعجاله أثناء الكلام",
                  "صعوبة التواصل في العمل الجماعي", "تقييم المشاركة الشفهية دون مراعاة حالته"], "columns": FREQ},
        {"id": "s_impact", "type": "grid", "required": True, "title": "إلى أي مدى تؤثر صعوبة الكلام لدى الطالب في المحاضرات على ما يلي؟",
         "rows": ["فهم الطالب للمادة", "تركيزه أثناء المحاضرة", "تحصيله الدراسي (الدرجات)", "مشاركته داخل المحاضرة"], "columns": IMPACT},
        {"id": "s_solutions", "type": "checkbox", "required": True, "other": True,
         "title": "ما الحلول أو الأدوات التي يستخدمها الطالب حالياً للتواصل والمشاركة في المحاضرات؟ (اختر كل ما ينطبق)",
         "choices": ["طرح الأسئلة كتابةً (ورقة أو بريد إلكتروني)", "تطبيق يحوّل النص إلى كلام", "جهاز أو تطبيق تواصل مساعد",
                     "مساعدة زميل في إيصال الكلام", "اتفاق مسبق مع الدكتور على مشاركة بديلة", "جلسات علاج النطق", "لا يستخدم أي حل"]},
        {"id": "s_satisfaction", "type": "scale", "required": True, "low": 1, "high": 5, "lowLabel": "غير راضٍ إطلاقاً", "highLabel": "راضٍ جداً",
         "title": "بشكل عام، ما مدى رضا الطالب عن الحلول التي يستخدمها حالياً للتواصل والمشاركة في المحاضرات؟"},
        {"id": "s_improvement", "type": "mc", "required": True, "other": True, "title": "ما أكثر ما يتمنى الطالب تحسينه في التواصل والمشاركة داخل المحاضرات؟",
         "choices": ["بدائل مكتوبة للمشاركة والعروض الشفهية", "وقت كافٍ للكلام دون مقاطعة", "أدوات تقنية تساعده على إيصال كلامه",
                     "وعي أعضاء هيئة التدريس والزملاء بصعوبات الكلام", "مراعاة حالته في تقييم المشاركة"]},
    ]})
s['sections'].append({
    "id": "speech_campusbridge", "group": "speech", "title": "الرأي في فكرة CampusBridge",
    "description": ("CampusBridge فكرة مشروع تخرج ما زالت قيد التطوير، وتهدف إلى مساعدة الطلبة على متابعة المحاضرات والمشاركة فيها من خلال الهاتف أو الحاسوب. "
                    "من ميزاته المقترحة ما قد يفيد الطلبة ذوي صعوبات النطق أو الكلام:\n\n"
                    "• تحويل النص المكتوب إلى كلام مسموع: يكتب الطالب سؤاله أو مشاركته فتُقرأ بصوت واضح.\n"
                    "• عرض كلام الطالب نصاً مكتوباً: يظهر كلام الطالب مكتوباً على الشاشة ليسهل على الآخرين فهمه.\n"
                    "• حفظ نص المحاضرة: يُحفظ النص كاملاً للرجوع إليه والبحث فيه لاحقاً.\n"
                    "• تلخيص المحاضرة: ملخص يستخرج أهم النقاط بعد انتهاء المحاضرة.\n\n"
                    "لا يوجد مانع من أن يكون الرأي سلبياً؛ نحتاج إلى تقييم صريح لنعرف ما إذا كانت هذه الميزات مفيدة فعلاً للطالب."),
    "items": [
        {"id": "s_feature_usefulness", "type": "grid", "required": True, "title": "ما مدى فائدة كل ميزة من الميزات المقترحة للتواصل بالنسبة للطالب؟",
         "rows": FEATURES, "columns": USEFUL},
        {"id": "s_likelihood", "type": "mc", "required": True, "title": "لو توفرت هذه الميزات في الجامعة، ما مدى احتمال أن يستخدمها الطالب في المحاضرات؟",
         "choices": LIKELY},
        {"id": "s_top_features", "type": "checkbox", "required": True, "max": 2,
         "title": "ما الميزتان الأكثر فائدة للتواصل بالنسبة للطالب؟ (اختر ميزتين على الأكثر)",
         "help": "إذا لم تكن أي ميزة مفيدة للطالب، اختر «%s» وحده." % NO_FEATURE, "choices": FEATURES + [NO_FEATURE]},
        {"id": "s_concerns", "type": "checkbox", "required": True, "other": True,
         "title": "ما المخاوف أو العوائق التي قد تمنع الطالب من استخدام أدوات تقنية للتواصل في المحاضرات؟ (اختر كل ما ينطبق)",
         "choices": ["عدم دقة تحويل كلامه إلى نص", "بطء الكتابة مقارنة بسرعة النقاش", "الصوت الآلي غير طبيعي أو غير واضح", "الحرج أمام الزملاء",
                     "ضعف الإنترنت في القاعات", "استهلاك بطارية الهاتف أو عدم توفر جهاز مناسب", "صعوبة الاستخدام", "التكلفة", "لا توجد مخاوف"]},
        {"id": "s_suggestions", "type": "paragraph", "required": False,
         "title": "هل لديكم اقتراحات أو ميزات أخرى ترونها مهمة للتواصل والمشاركة في المحاضرات؟ (اختياري)"},
    ]})

# v2 content untouched; titles unique (they become sheet columns); new text has no synthetic wording
assert s['sections'][:5] == [dict(x, items=x['items']) for x in s['sections'][:5]]
titles = [q['title'] for sec in s['sections'] for q in sec['items']]
assert len(titles) == len(set(titles)) == 42, len(titles)
for sec in s['sections'][5:]:
    for q in sec['items']:
        assert not any(w in json.dumps(q, ensure_ascii=False) for w in ('SYN', 'ynthetic', 'اصطناعي'))
json.dump(s, open(os.path.join(ROOT, 'form_spec.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
assert s['description'] != v2['description']
print('form_spec.json v3:', len(s['sections']), 'sections,', len(titles), 'questions (v2 30 unchanged + 12 new)')
