/*
 * CampusBridge survey — single source of truth for all questions.
 * Used by: index.html (survey), dashboard.html, tools/generate_synthetic.py,
 * tools/build_docs.py. The object literal below MUST stay valid JSON
 * (the Python tools parse it after stripping the assignment).
 */
window.CB_SURVEY = {
  "version": "1.0",
  "scale5": {"1": "غير مفيدة إطلاقاً", "2": "قليلة الفائدة", "3": "متوسطة", "4": "مفيدة", "5": "مفيدة جداً"},
  "frequency": [
    {"code": "1", "label": "نادراً"},
    {"code": "2", "label": "أحياناً"},
    {"code": "3", "label": "غالباً"},
    {"code": "4", "label": "دائماً"}
  ],
  "impact": [
    {"code": "1", "label": "لا يؤثر"},
    {"code": "2", "label": "تأثير بسيط"},
    {"code": "3", "label": "تأثير متوسط"},
    {"code": "4", "label": "تأثير كبير"},
    {"code": "5", "label": "يمنعني من الفهم"}
  ],
  "groups": {
    "hearing": {
      "label": "إعاقة سمعية",
      "hint": "أصم أو ضعيف سمع",
      "severity": [
        {"code": "deaf", "label": "أصم"},
        {"code": "hoh", "label": "ضعيف سمع"}
      ],
      "problems": [
        {"code": "follow_speech", "label": "صعوبة متابعة كلام الدكتور (سرعة الكلام، عدم مواجهة الطلاب، صعوبة قراءة الشفاه)"},
        {"code": "no_interpreter", "label": "عدم توفر مترجم لغة إشارة أو تغيّبه"},
        {"code": "notes", "label": "صعوبة تدوين الملاحظات أثناء المتابعة البصرية"},
        {"code": "terms", "label": "صعوبة فهم المصطلحات المتخصصة"},
        {"code": "noise", "label": "الضوضاء وسوء الصوتيات في القاعة"},
        {"code": "discussion", "label": "تفويت النقاشات وأسئلة الزملاء"},
        {"code": "no_review", "label": "عدم توفر نص أو تسجيل للمحاضرة للمراجعة"},
        {"code": "announcements", "label": "تعليمات وإعلانات شفهية لا تُكتب (واجبات، مواعيد امتحانات)"}
      ],
      "solutions": [
        {"code": "interpreter", "label": "مترجم لغة إشارة"},
        {"code": "lipreading", "label": "قراءة الشفاه"},
        {"code": "peer_notes", "label": "ملاحظات زميل أو مدوّن ملاحظات"},
        {"code": "stt_app", "label": "تطبيق تحويل الكلام إلى نص على الهاتف"},
        {"code": "recording", "label": "تسجيل المحاضرة ومراجعتها لاحقاً"},
        {"code": "hearing_aid", "label": "سماعة طبية أو زراعة قوقعة"},
        {"code": "slides_only", "label": "الاعتماد على السلايدات والكتاب فقط"},
        {"code": "none", "label": "لا أستخدم أي حل", "exclusive": true}
      ],
      "improvements": [
        {"code": "live_text", "label": "توفر نص مكتوب لكلام الدكتور أثناء المحاضرة"},
        {"code": "interpreters", "label": "توفر مترجمي إشارة بشكل دائم"},
        {"code": "review_material", "label": "مادة مكتوبة للمراجعة بعد المحاضرة"},
        {"code": "faculty_awareness", "label": "وعي أعضاء هيئة التدريس بطرق التدريس المناسبة"},
        {"code": "written_announcements", "label": "كتابة التعليمات والإعلانات"}
      ],
      "features": [
        {"code": "live_captions", "label": "تحويل كلام الدكتور إلى نص مباشر", "desc": "يظهر كلام المحاضر نصاً مكتوباً على هاتفك أو حاسوبك لحظة بلحظة أثناء المحاضرة."},
        {"code": "saved_transcript", "label": "حفظ نص المحاضرة", "desc": "يُحفظ النص الكامل لكل محاضرة لتعود إليه وتبحث فيه لاحقاً."},
        {"code": "synced_display", "label": "عرض واضح ومتزامن", "desc": "نص بخط كبير قابل للتخصيص، متزامن مع الكلام، مع إمكانية الرجوع للخلف دون فقدان المتابعة."},
        {"code": "summary", "label": "تلخيص المحاضرة واستخراج أهم النقاط", "desc": "ملخص تلقائي بعد المحاضرة يتضمن النقاط الرئيسية والمصطلحات والواجبات المذكورة."}
      ]
    },
    "visual": {
      "label": "إعاقة بصرية",
      "hint": "كفيف أو ضعيف بصر",
      "severity": [
        {"code": "blind", "label": "كفيف"},
        {"code": "low_vision", "label": "ضعيف بصر"}
      ],
      "problems": [
        {"code": "slides_inaccessible", "label": "السلايدات والصور غير مقروءة بقارئ الشاشة"},
        {"code": "deictic", "label": "الإشارة إلى المحتوى دون وصفه لفظياً (\"هذا\"، \"هنا\")"},
        {"code": "late_files", "label": "تأخر وصول ملفات المحاضرة أو وصولها بصيغة غير قابلة للقراءة (PDF ممسوح)"},
        {"code": "board", "label": "صعوبة متابعة ما يُكتب على السبورة أو الشاشة"},
        {"code": "notes", "label": "صعوبة تدوين الملاحظات أثناء المحاضرة"},
        {"code": "charts_math", "label": "صعوبة فهم الرسوم البيانية والجداول والمعادلات"},
        {"code": "no_review", "label": "صعوبة مراجعة المحاضرة لاحقاً"},
        {"code": "small_font", "label": "صغر الخط وضعف التباين في المواد"}
      ],
      "solutions": [
        {"code": "screen_reader", "label": "قارئ شاشة على الحاسوب أو الهاتف"},
        {"code": "magnifier", "label": "تكبير الشاشة أو عدسة مكبرة"},
        {"code": "human_reader", "label": "زميل أو متطوع يقرأ لي"},
        {"code": "audio_recording", "label": "تسجيل صوتي للمحاضرة"},
        {"code": "ocr_app", "label": "تطبيق يحوّل الملفات الممسوحة إلى نص"},
        {"code": "braille", "label": "برايل"},
        {"code": "request_early", "label": "طلب المواد مسبقاً من الدكتور"},
        {"code": "none", "label": "لا أستخدم أي حل", "exclusive": true}
      ],
      "improvements": [
        {"code": "accessible_files", "label": "ملفات محاضرات بصيغة مقروءة وفي وقت مبكر"},
        {"code": "verbal_description", "label": "وصف لفظي للمحتوى المرئي أثناء الشرح"},
        {"code": "audio_review", "label": "مادة صوتية للمراجعة بعد المحاضرة"},
        {"code": "faculty_awareness", "label": "وعي أعضاء هيئة التدريس بطرق التدريس المناسبة"},
        {"code": "independence", "label": "الاستقلالية وعدم الاعتماد على الآخرين في القراءة"}
      ],
      "features": [
        {"code": "read_files", "label": "قراءة ملفات المحاضرة والسلايدات صوتياً", "desc": "يقرأ النظام محتوى السلايدات وملفات PDF بصوت واضح، مع التنقل بين الشرائح والعناوين."},
        {"code": "tts", "label": "تحويل النصوص إلى كلام", "desc": "تحويل أي نص في المادة إلى كلام بسرعة وصوت قابلين للتحكم."},
        {"code": "audio_summary", "label": "تلخيص المحاضرة وشرحها صوتياً", "desc": "ملخص صوتي لأهم نقاط المحاضرة مع شرح مبسط للمحتوى."},
        {"code": "ai_assistant", "label": "مساعد ذكي يجيب عن الأسئلة من محتوى المادة", "desc": "تسأله بالكتابة أو الصوت فيجيب اعتماداً على ملفات المادة فقط، مع ذكر مكان المعلومة."}
      ]
    }
  },
  "lecture_language": [
    {"code": "ar", "label": "العربية"},
    {"code": "en", "label": "الإنجليزية"},
    {"code": "mixed", "label": "مزيج من العربية والإنجليزية"}
  ],
  "comprehension": [
    {"code": "lt25", "label": "أقل من 25%"},
    {"code": "25_50", "label": "من 25% إلى 50%"},
    {"code": "50_75", "label": "من 50% إلى 75%"},
    {"code": "gt75", "label": "أكثر من 75%"}
  ],
  "likelihood": [
    {"code": "5", "label": "بالتأكيد سأستخدمه"},
    {"code": "4", "label": "غالباً سأستخدمه"},
    {"code": "3", "label": "غير متأكد"},
    {"code": "2", "label": "غالباً لن أستخدمه"},
    {"code": "1", "label": "لن أستخدمه"}
  ],
  "concerns": [
    {"code": "accuracy", "label": "دقة النص أو الصوت مع المصطلحات واللهجة"},
    {"code": "privacy", "label": "الخصوصية وتسجيل المحاضرات"},
    {"code": "lecturer_consent", "label": "عدم موافقة الدكتور على التسجيل"},
    {"code": "internet", "label": "ضعف الإنترنت في القاعات"},
    {"code": "device", "label": "استهلاك بطارية الهاتف أو عدم توفر جهاز مناسب"},
    {"code": "usability", "label": "صعوبة الاستخدام أو عدم التوافق مع أدوات الوصول"},
    {"code": "cost", "label": "التكلفة"},
    {"code": "stigma", "label": "الحرج أمام الزملاء"},
    {"code": "none", "label": "لا توجد مخاوف", "exclusive": true}
  ],
  "steps": [
    {"id": "disability_type", "section": "about", "type": "group", "required": true,
     "title": "ما نوع الإعاقة؟", "help": "بناءً على اختيارك ستظهر الأسئلة المناسبة لك فقط."},
    {"id": "severity", "section": "about", "type": "single", "required": true, "source": "group.severity",
     "title": "أيّ مما يلي يصف حالتك بشكل أدق؟"},
    {"id": "lecture_language", "section": "about", "type": "single", "required": true, "source": "lecture_language",
     "title": "ما اللغة الغالبة في محاضراتك؟"},
    {"id": "problems", "section": "problems", "type": "multi", "required": true, "source": "group.problems",
     "title": "ما المشاكل التي تواجهها أثناء المحاضرات؟", "help": "اختر كل ما ينطبق."},
    {"id": "problem_rating", "section": "problems", "type": "matrix", "required": true, "rowsFrom": "problems",
     "title": "كم مرة تتكرر كل مشكلة، وما مدى تأثيرها على فهمك للمادة؟"},
    {"id": "comprehension", "section": "problems", "type": "single", "required": true, "source": "comprehension",
     "title": "تقريباً، كم تفهم من محتوى المحاضرة أثناءها دون مراجعة لاحقة؟"},
    {"id": "current_solutions", "section": "current", "type": "multi", "required": true, "source": "group.solutions",
     "title": "ما الحلول التي تستخدمها حالياً؟", "help": "اختر كل ما ينطبق."},
    {"id": "satisfaction", "section": "current", "type": "scale", "required": true,
     "title": "ما مدى رضاك عن الحلول التي تستخدمها حالياً؟",
     "labels": {"1": "غير راضٍ إطلاقاً", "2": "غير راضٍ", "3": "محايد", "4": "راضٍ", "5": "راضٍ جداً"}},
    {"id": "top_improvement", "section": "current", "type": "single", "required": true, "source": "group.improvements",
     "title": "ما أكثر شيء تحتاج إلى تحسينه في تجربتك داخل المحاضرات؟"},
    {"id": "feature_usefulness", "section": "solution", "type": "features", "required": true,
     "title": "ما مدى فائدة كل ميزة من ميزات CampusBridge بالنسبة لك؟",
     "help": "اقرأ وصف كل ميزة ثم قيّمها من 1 (غير مفيدة) إلى 5 (مفيدة جداً)."},
    {"id": "likelihood", "section": "solution", "type": "single", "required": true, "source": "likelihood",
     "title": "لو توفر CampusBridge في جامعتك، هل ستستخدمه فعلياً في محاضراتك؟"},
    {"id": "top_features", "section": "solution", "type": "multi", "required": true, "source": "group.features", "max": 2,
     "title": "ما أهم ميزتين بالنسبة لك؟", "help": "اختر ميزتين على الأكثر."},
    {"id": "concerns", "section": "solution", "type": "multi", "required": true, "source": "concerns",
     "title": "ما المخاوف أو العوائق التي قد تمنعك من استخدامه؟", "help": "اختر كل ما ينطبق."},
    {"id": "suggestion", "section": "solution", "type": "text", "required": false,
     "title": "هل لديك ميزة إضافية تقترحها؟ (اختياري)", "placeholder": "اكتب اقتراحك هنا…"}
  ],
  "sections": {
    "about": "عنك",
    "problems": "المشاكل أثناء المحاضرات",
    "current": "الحلول الحالية",
    "solution": "تقييم CampusBridge"
  }
};
