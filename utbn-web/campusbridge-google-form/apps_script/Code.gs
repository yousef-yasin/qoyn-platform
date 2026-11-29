/**
 * CampusBridge — builds the real Google Form + linked Google Sheet in YOUR account.
 *
 * GENERATED from form_spec.json by tools/build_all.py — edit the spec, not this file.
 *
 * Run order (script.google.com > Run):
 *   1. createCampusBridgeForm   – creates the form, the responses sheet, and a Drive folder; logs the links
 *   2. verifyCampusBridgeForm   – checks sections, branching, settings and the sheet link (read-only)
 *   3. testResponsesReachSheet  – submits 2 clearly-marked test responses (one per branch), confirms they
 *                                 reach the sheet, then DELETES them from the form and the sheet
 *   4. exportResponsesToCsv     – (any time later) saves a CSV of all real responses to the Drive folder
 */

const SPEC = {
 "title": "استبيان احتياجات الطلبة ذوي الإعاقة أثناء المحاضرات الجامعية",
 "description": "عزيزي الطالب / عزيزتي الطالبة، عزيزي ولي الأمر،\n\nيهدف هذا الاستبيان إلى فهم تجربة الطلبة ذوي الإعاقة السمعية (الصم وضعاف السمع)، والطلبة ذوي الإعاقة البصرية (المكفوفين وضعاف البصر)، والطلبة ذوي صعوبات النطق أو الكلام، داخل المحاضرات الجامعية: الصعوبات التي يواجهونها، والحلول التي يستخدمونها حالياً، وما يحتاجون إلى تحسينه. يُجرى الاستبيان ضمن مشروع تخرج جامعي، وستُستخدم نتائجه في تصميم حلول تقنية مساندة.\n\nيمكن أن يعبّئ الاستبيان الطالب نفسه، أو ولي أمره نيابةً عنه. في الأسئلة التالية تعني كلمة «الطالب» الشخص الذي تتعلق به الإجابات: أنت إذا كنت الطالب، أو الطالب الذي تمثله إذا كنت ولي أمر. نرجو أن تصف الإجابات تجربة الطالب نفسه في المحاضرات.\n\n• مدة الإجابة: من 5 إلى 7 دقائق تقريباً.\n• الاستبيان مجهول الهوية: لا نطلب اسماً أو رقماً جامعياً أو بريداً إلكترونياً.\n• الإجابات سرية، وتُحلَّل بشكل مجمّع لأغراض أكاديمية فقط، ولن تُشارك مع أي جهة.\n• المشاركة طوعية، ويمكن التوقف في أي وقت.\n• لا توجد إجابات صحيحة أو خاطئة؛ الرأي الصريح هو ما يهمنا، سواء كان إيجابياً أو سلبياً.\n\nشكراً لوقتكم ومشاركتكم.",
 "confirmation": "شكراً لمشاركتكم! تم تسجيل الإجابات بنجاح. مساهمتكم تساعدنا على فهم احتياجات الطلبة بشكل أفضل.",
 "sections": [
  {
   "id": "general",
   "title": "معلومات عامة",
   "description": "",
   "items": [
    {
     "id": "respondent_role",
     "type": "mc",
     "required": true,
     "title": "من الذي يقوم بتعبئة هذا الاستبيان؟",
     "help": "إذا كنت ولي أمر، فأجب عن الأسئلة التالية بحسب تجربة الطالب الذي تمثله، وليس تجربتك الشخصية.",
     "choices": [
      "الطالب نفسه",
      "ولي أمر الطالب (نيابةً عنه)"
     ]
    },
    {
     "id": "disability_type",
     "type": "branch",
     "required": true,
     "title": "ما نوع الإعاقة لدى الطالب؟",
     "help": "سيعرض الاستبيان بعد ذلك الأسئلة المناسبة لهذا الاختيار فقط.",
     "choices": [
      {
       "label": "إعاقة سمعية (أصم / ضعيف سمع)",
       "code": "hearing",
       "goto": "hearing_experience"
      },
      {
       "label": "إعاقة بصرية (كفيف / ضعيف بصر)",
       "code": "visual",
       "goto": "visual_experience"
      },
      {
       "label": "صعوبة في النطق أو الكلام (مع سمع سليم)",
       "code": "speech",
       "goto": "speech_experience"
      }
     ]
    },
    {
     "id": "study_year",
     "type": "mc",
     "required": true,
     "title": "ما السنة الدراسية الحالية للطالب؟",
     "choices": [
      "السنة الأولى",
      "السنة الثانية",
      "السنة الثالثة",
      "السنة الرابعة فأكثر",
      "دراسات عليا"
     ]
    },
    {
     "id": "lecture_language",
     "type": "mc",
     "required": true,
     "title": "ما اللغة الغالبة في محاضرات الطالب؟",
     "choices": [
      "العربية",
      "الإنجليزية",
      "مزيج من العربية والإنجليزية"
     ]
    }
   ]
  },
  {
   "id": "hearing_experience",
   "group": "hearing",
   "title": "تجربة الطالب في المحاضرات (الإعاقة السمعية)",
   "description": "الأسئلة التالية عن تجربة الطالب الفعلية داخل المحاضرات خلال الفصول الدراسية الأخيرة.",
   "items": [
    {
     "id": "h_severity",
     "type": "mc",
     "required": true,
     "title": "أيّ مما يلي يصف حالة الطالب بشكل أدق؟",
     "choices": [
      "أصم",
      "ضعيف سمع",
      "أصم ولديه صعوبة في الكلام أو لا يستخدم الكلام للتواصل"
     ],
     "help": "اختر وصفاً واحداً. إذا كان الطالب أصم ولديه صعوبة في الكلام أو لا يستخدم الكلام للتواصل، فاختر الخيار الثالث بدلاً من «أصم»."
    },
    {
     "id": "h_communication",
     "type": "mc",
     "required": true,
     "title": "ما وسيلة التواصل التي يعتمد عليها الطالب غالباً لمتابعة المحاضرة؟",
     "choices": [
      "لغة الإشارة",
      "قراءة الشفاه",
      "السمع بمساعدة سماعة طبية أو زراعة قوقعة",
      "القراءة (السلايدات والنصوص المكتوبة)",
      "مزيج من أكثر من وسيلة",
      "السمع دون أدوات مساعدة"
     ]
    },
    {
     "id": "h_frequency",
     "type": "grid",
     "required": true,
     "title": "كم مرة يواجه الطالب كلاً من المواقف التالية أثناء المحاضرات؟",
     "rows": [
      "صعوبة متابعة شرح الدكتور",
      "صعوبة فهم المصطلحات المتخصصة",
      "صعوبة تدوين الملاحظات أثناء متابعة الشرح",
      "تفويت النقاشات وأسئلة الزملاء",
      "تفويت تعليمات أو إعلانات تُقال شفهياً (واجبات، مواعيد امتحانات)",
      "عدم توفر مترجم لغة إشارة عند الحاجة",
      "صعوبة الحصول على السلايدات أو ملفات المحاضرة في الوقت المناسب",
      "الضوضاء أو ضعف وضوح الصوت في القاعة"
     ],
     "columns": [
      "أبداً",
      "نادراً",
      "أحياناً",
      "غالباً",
      "دائماً"
     ]
    },
    {
     "id": "h_impact",
     "type": "grid",
     "required": true,
     "title": "إلى أي مدى تؤثر الصعوبات التي يواجهها الطالب في المحاضرات على ما يلي؟",
     "rows": [
      "فهم الطالب للمادة",
      "تركيزه أثناء المحاضرة",
      "تحصيله الدراسي (الدرجات)",
      "مشاركته داخل المحاضرة"
     ],
     "columns": [
      "لا تؤثر",
      "تأثير بسيط",
      "تأثير متوسط",
      "تأثير كبير",
      "تأثير كبير جداً"
     ]
    },
    {
     "id": "h_comprehension",
     "type": "mc",
     "required": true,
     "title": "تقريباً، ما نسبة ما يفهمه الطالب من شرح الدكتور أثناء المحاضرة (قبل أي مراجعة لاحقة)؟",
     "choices": [
      "أقل من 25%",
      "من 25% إلى 50%",
      "من 50% إلى 75%",
      "أكثر من 75%"
     ]
    },
    {
     "id": "h_solutions",
     "type": "checkbox",
     "required": true,
     "other": true,
     "title": "ما الحلول أو الأدوات التي يستخدمها الطالب حالياً لمتابعة المحاضرات؟ (اختر كل ما ينطبق)",
     "choices": [
      "مترجم لغة إشارة",
      "قراءة الشفاه",
      "سماعة طبية أو زراعة قوقعة",
      "ملاحظات زميل أو مدوّن ملاحظات",
      "تطبيق لتحويل الكلام إلى نص على الهاتف",
      "تسجيل المحاضرة ومراجعتها لاحقاً",
      "الاعتماد على السلايدات والكتاب فقط",
      "لا يستخدم أي حل"
     ]
    },
    {
     "id": "h_satisfaction",
     "type": "scale",
     "required": true,
     "title": "بشكل عام، ما مدى رضا الطالب عن الحلول التي يستخدمها حالياً لمتابعة المحاضرات؟",
     "low": 1,
     "high": 5,
     "lowLabel": "غير راضٍ إطلاقاً",
     "highLabel": "راضٍ جداً"
    },
    {
     "id": "h_improvement",
     "type": "mc",
     "required": true,
     "other": true,
     "title": "ما أكثر ما يتمنى الطالب تحسينه في متابعة المحاضرات؟",
     "choices": [
      "توفر نص مكتوب لكلام الدكتور أثناء المحاضرة",
      "توفر مترجمي لغة إشارة بشكل منتظم",
      "توفر مادة مكتوبة للمراجعة بعد المحاضرة",
      "وعي أعضاء هيئة التدريس بطرق التدريس المناسبة",
      "كتابة التعليمات والإعلانات بدلاً من قولها شفهياً فقط"
     ]
    }
   ]
  },
  {
   "id": "hearing_campusbridge",
   "group": "hearing",
   "title": "الرأي في فكرة CampusBridge",
   "description": "CampusBridge فكرة مشروع تخرج ما زالت قيد التطوير، وتهدف إلى مساعدة الطلبة الصم وضعاف السمع على متابعة المحاضرات من خلال الهاتف أو الحاسوب. نقترح الميزات التالية:\n\n• تحويل كلام الدكتور إلى نص مباشر: يظهر الكلام مكتوباً على الشاشة أثناء المحاضرة.\n• حفظ نص المحاضرة: يُحفظ النص كاملاً للرجوع إليه والبحث فيه لاحقاً.\n• عرض النص أثناء المحاضرة: نص واضح بخط قابل للتكبير ومتزامن مع الكلام.\n• تلخيص المحاضرة: ملخص يستخرج أهم النقاط بعد انتهاء المحاضرة.\n\nلا يوجد مانع من أن يكون الرأي سلبياً؛ نحتاج إلى تقييم صريح لنعرف ما إذا كانت هذه الميزات مفيدة فعلاً للطالب.",
   "items": [
    {
     "id": "h_feature_usefulness",
     "type": "grid",
     "required": true,
     "title": "ما مدى فائدة كل ميزة من الميزات النصية المقترحة بالنسبة للطالب؟",
     "rows": [
      "تحويل كلام الدكتور إلى نص مباشر",
      "حفظ نص المحاضرة والرجوع إليه",
      "عرض النص أثناء المحاضرة",
      "تلخيص المحاضرة واستخراج أهم النقاط"
     ],
     "columns": [
      "غير مفيدة",
      "قليلة الفائدة",
      "متوسطة الفائدة",
      "مفيدة",
      "مفيدة جداً"
     ]
    },
    {
     "id": "h_likelihood",
     "type": "mc",
     "required": true,
     "title": "لو توفرت هذه الميزات في الجامعة، ما مدى احتمال أن يستخدمها الطالب في محاضراته؟",
     "choices": [
      "مرتفع جداً",
      "مرتفع",
      "غير متأكد",
      "منخفض",
      "منخفض جداً"
     ]
    },
    {
     "id": "h_top_features",
     "type": "checkbox",
     "required": true,
     "max": 2,
     "title": "ما الميزتان النصيتان الأكثر فائدة بالنسبة للطالب؟ (اختر ميزتين على الأكثر)",
     "choices": [
      "تحويل كلام الدكتور إلى نص مباشر",
      "حفظ نص المحاضرة والرجوع إليه",
      "عرض النص أثناء المحاضرة",
      "تلخيص المحاضرة واستخراج أهم النقاط",
      "لا توجد ميزة مفيدة للطالب"
     ],
     "help": "إذا لم تكن أي ميزة مفيدة للطالب، اختر «لا توجد ميزة مفيدة للطالب» وحده."
    },
    {
     "id": "h_concerns",
     "type": "checkbox",
     "required": true,
     "other": true,
     "title": "ما المخاوف أو العوائق التي قد تمنع الطالب من استخدام أداة لتحويل الكلام إلى نص في المحاضرات؟ (اختر كل ما ينطبق)",
     "choices": [
      "عدم دقة النص مع المصطلحات أو اللهجة",
      "الخصوصية وتسجيل المحاضرات",
      "عدم موافقة الدكتور على التسجيل",
      "ضعف الإنترنت في القاعات",
      "استهلاك بطارية الهاتف أو عدم توفر جهاز مناسب",
      "صعوبة الاستخدام",
      "التكلفة",
      "الحرج أمام الزملاء",
      "لا توجد مخاوف"
     ]
    },
    {
     "id": "h_suggestions",
     "type": "paragraph",
     "required": false,
     "title": "هل لديكم اقتراحات أو ميزات أخرى ترونها مهمة لمتابعة المحاضرات؟ (اختياري)"
    }
   ]
  },
  {
   "id": "visual_experience",
   "group": "visual",
   "title": "تجربة الطالب في المحاضرات (الإعاقة البصرية)",
   "description": "الأسئلة التالية عن تجربة الطالب الفعلية داخل المحاضرات خلال الفصول الدراسية الأخيرة.",
   "items": [
    {
     "id": "v_severity",
     "type": "mc",
     "required": true,
     "title": "أيّ مما يلي يصف حالة الطالب البصرية بشكل أدق؟",
     "choices": [
      "كفيف",
      "ضعيف بصر"
     ]
    },
    {
     "id": "v_access_tool",
     "type": "mc",
     "required": true,
     "title": "ما الوسيلة الأساسية التي يعتمد عليها الطالب للوصول إلى محتوى المحاضرات؟",
     "choices": [
      "قارئ الشاشة",
      "تكبير الشاشة أو عدسة مكبرة",
      "برايل",
      "الاستماع للشرح فقط",
      "مساعدة شخص آخر (زميل أو متطوع)"
     ]
    },
    {
     "id": "v_frequency",
     "type": "grid",
     "required": true,
     "title": "كم مرة يواجه الطالب كلاً من المواقف التالية أثناء المحاضرات أو في التعامل مع موادها؟",
     "rows": [
      "صعوبة متابعة شرح الدكتور عندما يشير إلى محتوى مرئي دون وصفه",
      "سلايدات أو صور لا يمكن قراءتها بقارئ الشاشة أو صعبة القراءة",
      "وصول ملفات المحاضرة متأخرة أو بصيغة غير قابلة للقراءة (مثل PDF ممسوح ضوئياً)",
      "صعوبة متابعة ما يُكتب على السبورة أو الشاشة",
      "صعوبة فهم الرسوم البيانية والجداول والمعادلات",
      "صعوبة تدوين الملاحظات أثناء المحاضرة",
      "صعوبة مراجعة محتوى المحاضرة بعد انتهائها",
      "الحاجة إلى الاعتماد على شخص آخر لقراءة المحتوى"
     ],
     "columns": [
      "أبداً",
      "نادراً",
      "أحياناً",
      "غالباً",
      "دائماً"
     ]
    },
    {
     "id": "v_impact",
     "type": "grid",
     "required": true,
     "title": "إلى أي مدى تؤثر الصعوبات التي يواجهها الطالب في الوصول إلى محتوى المحاضرات على ما يلي؟",
     "rows": [
      "فهم الطالب للمادة",
      "تركيزه أثناء المحاضرة",
      "تحصيله الدراسي (الدرجات)",
      "مشاركته داخل المحاضرة"
     ],
     "columns": [
      "لا تؤثر",
      "تأثير بسيط",
      "تأثير متوسط",
      "تأثير كبير",
      "تأثير كبير جداً"
     ]
    },
    {
     "id": "v_comprehension",
     "type": "mc",
     "required": true,
     "title": "تقريباً، ما نسبة ما يفهمه الطالب من محتوى المحاضرة أثناءها (قبل أي مراجعة لاحقة)؟",
     "choices": [
      "أقل من 25%",
      "من 25% إلى 50%",
      "من 50% إلى 75%",
      "أكثر من 75%"
     ]
    },
    {
     "id": "v_solutions",
     "type": "checkbox",
     "required": true,
     "other": true,
     "title": "ما الحلول أو الأدوات التي يستخدمها الطالب حالياً للوصول إلى محتوى المحاضرات؟ (اختر كل ما ينطبق)",
     "choices": [
      "قارئ شاشة على الحاسوب أو الهاتف",
      "تكبير الشاشة أو عدسة مكبرة",
      "زميل أو متطوع يقرأ للطالب",
      "تسجيل صوتي للمحاضرة",
      "تطبيق يحوّل الملفات الممسوحة أو الصور إلى نص",
      "برايل",
      "طلب المواد مسبقاً من الدكتور",
      "لا يستخدم أي حل"
     ]
    },
    {
     "id": "v_satisfaction",
     "type": "scale",
     "required": true,
     "title": "بشكل عام، ما مدى رضا الطالب عن الحلول التي يستخدمها حالياً للوصول إلى محتوى المحاضرات؟",
     "low": 1,
     "high": 5,
     "lowLabel": "غير راضٍ إطلاقاً",
     "highLabel": "راضٍ جداً"
    },
    {
     "id": "v_improvement",
     "type": "mc",
     "required": true,
     "other": true,
     "title": "ما أكثر ما يتمنى الطالب تحسينه في الوصول إلى محتوى المحاضرات؟",
     "choices": [
      "توفير ملفات المحاضرات بصيغة مقروءة وفي وقت مبكر",
      "وصف المحتوى المرئي لفظياً أثناء الشرح",
      "توفر مادة صوتية للمراجعة بعد المحاضرة",
      "وعي أعضاء هيئة التدريس بطرق التدريس المناسبة",
      "الاستقلالية وعدم الحاجة إلى شخص آخر للقراءة"
     ]
    }
   ]
  },
  {
   "id": "visual_campusbridge",
   "group": "visual",
   "title": "الرأي في فكرة CampusBridge",
   "description": "CampusBridge فكرة مشروع تخرج ما زالت قيد التطوير، وتهدف إلى مساعدة الطلبة المكفوفين وضعاف البصر على الوصول إلى محتوى المحاضرات من خلال الهاتف أو الحاسوب. نقترح الميزات التالية:\n\n• قراءة محتوى المحاضرات والسلايدات صوتياً: قراءة الشرائح وملفات PDF مع التنقل بين العناوين والشرائح.\n• تحويل النصوص إلى كلام: قراءة أي نص في المادة بصوت وسرعة قابلين للتحكم.\n• تلخيص المحاضرات وشرحها صوتياً: ملخص صوتي لأهم النقاط مع شرح مبسط.\n• مساعد ذكي: تطرح عليه سؤالاً بالكتابة أو الصوت فيجيب اعتماداً على ملفات المادة فقط.\n\nلا يوجد مانع من أن يكون الرأي سلبياً؛ نحتاج إلى تقييم صريح لنعرف ما إذا كانت هذه الميزات مفيدة فعلاً للطالب.",
   "items": [
    {
     "id": "v_feature_usefulness",
     "type": "grid",
     "required": true,
     "title": "ما مدى فائدة كل ميزة من الميزات الصوتية المقترحة بالنسبة للطالب؟",
     "rows": [
      "قراءة محتوى المحاضرات والسلايدات صوتياً",
      "تحويل النصوص إلى كلام",
      "تلخيص المحاضرات وشرحها صوتياً",
      "مساعد ذكي يجيب اعتماداً على محتوى المادة"
     ],
     "columns": [
      "غير مفيدة",
      "قليلة الفائدة",
      "متوسطة الفائدة",
      "مفيدة",
      "مفيدة جداً"
     ]
    },
    {
     "id": "v_likelihood",
     "type": "mc",
     "required": true,
     "title": "لو توفرت هذه الميزات في الجامعة، ما مدى احتمال أن يستخدمها الطالب في دراسته؟",
     "choices": [
      "مرتفع جداً",
      "مرتفع",
      "غير متأكد",
      "منخفض",
      "منخفض جداً"
     ]
    },
    {
     "id": "v_top_features",
     "type": "checkbox",
     "required": true,
     "max": 2,
     "title": "ما الميزتان الصوتيتان الأكثر فائدة بالنسبة للطالب؟ (اختر ميزتين على الأكثر)",
     "choices": [
      "قراءة محتوى المحاضرات والسلايدات صوتياً",
      "تحويل النصوص إلى كلام",
      "تلخيص المحاضرات وشرحها صوتياً",
      "مساعد ذكي يجيب اعتماداً على محتوى المادة",
      "لا توجد ميزة مفيدة للطالب"
     ],
     "help": "إذا لم تكن أي ميزة مفيدة للطالب، اختر «لا توجد ميزة مفيدة للطالب» وحده."
    },
    {
     "id": "v_concerns",
     "type": "checkbox",
     "required": true,
     "other": true,
     "title": "ما المخاوف أو العوائق التي قد تمنع الطالب من استخدام أداة صوتية أو مساعد ذكي في دراسته؟ (اختر كل ما ينطبق)",
     "choices": [
      "عدم دقة القراءة أو الإجابات",
      "الخصوصية وتسجيل المحاضرات",
      "عدم موافقة الدكتور على التسجيل",
      "ضعف الإنترنت في القاعات",
      "استهلاك بطارية الهاتف أو عدم توفر جهاز مناسب",
      "عدم التوافق مع قارئ الشاشة أو صعوبة الاستخدام",
      "التكلفة",
      "الحرج أمام الزملاء",
      "لا توجد مخاوف"
     ]
    },
    {
     "id": "v_suggestions",
     "type": "paragraph",
     "required": false,
     "title": "هل لديكم اقتراحات أو ميزات أخرى ترونها مهمة للوصول إلى محتوى المحاضرات؟ (اختياري)"
    }
   ]
  },
  {
   "id": "speech_experience",
   "group": "speech",
   "title": "تجربة الطالب في المحاضرات (صعوبة النطق أو الكلام)",
   "description": "الأسئلة التالية عن تجربة الطالب الفعلية داخل المحاضرات خلال الفصول الدراسية الأخيرة.",
   "items": [
    {
     "id": "s_severity",
     "type": "mc",
     "required": true,
     "title": "ما الوصف الأدق لصعوبة الكلام لدى الطالب؟",
     "choices": [
      "تأتأة أو تلعثم",
      "صعوبة في نطق بعض الأصوات أو الكلمات",
      "صعوبة في الصوت (ضعف أو بحة مستمرة)",
      "صعوبة كبيرة في الكلام أو لا يستخدم الكلام للتواصل"
     ],
     "other": true
    },
    {
     "id": "s_communication",
     "type": "mc",
     "required": true,
     "title": "ما الوسيلة التي يعتمد عليها الطالب غالباً للتواصل داخل المحاضرة؟",
     "choices": [
      "الكلام",
      "الكتابة (على الورق أو الهاتف)",
      "لغة الإشارة",
      "تطبيق أو جهاز تواصل مساعد",
      "مزيج من أكثر من وسيلة"
     ]
    },
    {
     "id": "s_frequency",
     "type": "grid",
     "required": true,
     "title": "كم مرة يواجه الطالب كلاً من المواقف التالية أثناء المحاضرات بسبب صعوبة الكلام؟",
     "rows": [
      "صعوبة طرح الأسئلة على الدكتور",
      "صعوبة المشاركة في النقاشات",
      "صعوبة تقديم العروض أو الإجابة الشفهية",
      "عدم فهم الآخرين لكلامه من المرة الأولى",
      "تجنّب الكلام بسبب الحرج أو القلق",
      "مقاطعته أو استعجاله أثناء الكلام",
      "صعوبة التواصل في العمل الجماعي",
      "تقييم المشاركة الشفهية دون مراعاة حالته"
     ],
     "columns": [
      "أبداً",
      "نادراً",
      "أحياناً",
      "غالباً",
      "دائماً"
     ]
    },
    {
     "id": "s_impact",
     "type": "grid",
     "required": true,
     "title": "إلى أي مدى تؤثر صعوبة الكلام لدى الطالب في المحاضرات على ما يلي؟",
     "rows": [
      "فهم الطالب للمادة",
      "تركيزه أثناء المحاضرة",
      "تحصيله الدراسي (الدرجات)",
      "مشاركته داخل المحاضرة"
     ],
     "columns": [
      "لا تؤثر",
      "تأثير بسيط",
      "تأثير متوسط",
      "تأثير كبير",
      "تأثير كبير جداً"
     ]
    },
    {
     "id": "s_solutions",
     "type": "checkbox",
     "required": true,
     "other": true,
     "title": "ما الحلول أو الأدوات التي يستخدمها الطالب حالياً للتواصل والمشاركة في المحاضرات؟ (اختر كل ما ينطبق)",
     "choices": [
      "طرح الأسئلة كتابةً (ورقة أو بريد إلكتروني)",
      "تطبيق يحوّل النص إلى كلام",
      "جهاز أو تطبيق تواصل مساعد",
      "مساعدة زميل في إيصال الكلام",
      "اتفاق مسبق مع الدكتور على مشاركة بديلة",
      "جلسات علاج النطق",
      "لا يستخدم أي حل"
     ]
    },
    {
     "id": "s_satisfaction",
     "type": "scale",
     "required": true,
     "low": 1,
     "high": 5,
     "lowLabel": "غير راضٍ إطلاقاً",
     "highLabel": "راضٍ جداً",
     "title": "بشكل عام، ما مدى رضا الطالب عن الحلول التي يستخدمها حالياً للتواصل والمشاركة في المحاضرات؟"
    },
    {
     "id": "s_improvement",
     "type": "mc",
     "required": true,
     "other": true,
     "title": "ما أكثر ما يتمنى الطالب تحسينه في التواصل والمشاركة داخل المحاضرات؟",
     "choices": [
      "بدائل مكتوبة للمشاركة والعروض الشفهية",
      "وقت كافٍ للكلام دون مقاطعة",
      "أدوات تقنية تساعده على إيصال كلامه",
      "وعي أعضاء هيئة التدريس والزملاء بصعوبات الكلام",
      "مراعاة حالته في تقييم المشاركة"
     ]
    }
   ]
  },
  {
   "id": "speech_campusbridge",
   "group": "speech",
   "title": "الرأي في فكرة CampusBridge",
   "description": "CampusBridge فكرة مشروع تخرج ما زالت قيد التطوير، وتهدف إلى مساعدة الطلبة على متابعة المحاضرات والمشاركة فيها من خلال الهاتف أو الحاسوب. من ميزاته المقترحة ما قد يفيد الطلبة ذوي صعوبات النطق أو الكلام:\n\n• تحويل النص المكتوب إلى كلام مسموع: يكتب الطالب سؤاله أو مشاركته فتُقرأ بصوت واضح.\n• عرض كلام الطالب نصاً مكتوباً: يظهر كلام الطالب مكتوباً على الشاشة ليسهل على الآخرين فهمه.\n• حفظ نص المحاضرة: يُحفظ النص كاملاً للرجوع إليه والبحث فيه لاحقاً.\n• تلخيص المحاضرة: ملخص يستخرج أهم النقاط بعد انتهاء المحاضرة.\n\nلا يوجد مانع من أن يكون الرأي سلبياً؛ نحتاج إلى تقييم صريح لنعرف ما إذا كانت هذه الميزات مفيدة فعلاً للطالب.",
   "items": [
    {
     "id": "s_feature_usefulness",
     "type": "grid",
     "required": true,
     "title": "ما مدى فائدة كل ميزة من الميزات المقترحة للتواصل بالنسبة للطالب؟",
     "rows": [
      "تحويل النص المكتوب إلى كلام مسموع",
      "عرض كلام الطالب نصاً مكتوباً للآخرين",
      "حفظ نص المحاضرة والرجوع إليه",
      "تلخيص المحاضرة واستخراج أهم النقاط"
     ],
     "columns": [
      "غير مفيدة",
      "قليلة الفائدة",
      "متوسطة الفائدة",
      "مفيدة",
      "مفيدة جداً"
     ]
    },
    {
     "id": "s_likelihood",
     "type": "mc",
     "required": true,
     "title": "لو توفرت هذه الميزات في الجامعة، ما مدى احتمال أن يستخدمها الطالب في المحاضرات؟",
     "choices": [
      "مرتفع جداً",
      "مرتفع",
      "غير متأكد",
      "منخفض",
      "منخفض جداً"
     ]
    },
    {
     "id": "s_top_features",
     "type": "checkbox",
     "required": true,
     "max": 2,
     "title": "ما الميزتان الأكثر فائدة للتواصل بالنسبة للطالب؟ (اختر ميزتين على الأكثر)",
     "help": "إذا لم تكن أي ميزة مفيدة للطالب، اختر «لا توجد ميزة مفيدة للطالب» وحده.",
     "choices": [
      "تحويل النص المكتوب إلى كلام مسموع",
      "عرض كلام الطالب نصاً مكتوباً للآخرين",
      "حفظ نص المحاضرة والرجوع إليه",
      "تلخيص المحاضرة واستخراج أهم النقاط",
      "لا توجد ميزة مفيدة للطالب"
     ]
    },
    {
     "id": "s_concerns",
     "type": "checkbox",
     "required": true,
     "other": true,
     "title": "ما المخاوف أو العوائق التي قد تمنع الطالب من استخدام أدوات تقنية للتواصل في المحاضرات؟ (اختر كل ما ينطبق)",
     "choices": [
      "عدم دقة تحويل كلامه إلى نص",
      "بطء الكتابة مقارنة بسرعة النقاش",
      "الصوت الآلي غير طبيعي أو غير واضح",
      "الحرج أمام الزملاء",
      "ضعف الإنترنت في القاعات",
      "استهلاك بطارية الهاتف أو عدم توفر جهاز مناسب",
      "صعوبة الاستخدام",
      "التكلفة",
      "لا توجد مخاوف"
     ]
    },
    {
     "id": "s_suggestions",
     "type": "paragraph",
     "required": false,
     "title": "هل لديكم اقتراحات أو ميزات أخرى ترونها مهمة للتواصل والمشاركة في المحاضرات؟ (اختياري)"
    }
   ]
  }
 ]
};

const PROP = PropertiesService.getScriptProperties();
const TEST_MARK = '[اختبار آلي — سيُحذف تلقائياً]';

function createCampusBridgeForm() {
  if (PROP.getProperty('FORM_ID')) {
    throw new Error('A form was already created by this script (' + PROP.getProperty('FORM_ID') +
      '). Run verifyCampusBridgeForm, or delete the FORM_ID script property to build a new one.');
  }
  const form = FormApp.create(SPEC.title);
  form.setDescription(SPEC.description)
    .setConfirmationMessage(SPEC.confirmation)
    .setCollectEmail(false)
    .setProgressBar(true)
    .setAllowResponseEdits(false)
    .setLimitOneResponsePerUser(false)   // no Google sign-in required to answer
    .setShowLinkToRespondAgain(false)
    .setPublishingSummary(false)
    .setAcceptingResponses(true);
  try { form.setRequireLogin(false); } catch (e) { /* only exists for Workspace accounts */ }

  const pages = {};           // section id -> PageBreakItem
  let branchItem = null, branchSpec = null;

  SPEC.sections.forEach(function (sec, i) {
    if (i > 0) {
      const pb = form.addPageBreakItem().setTitle(sec.title);
      if (sec.description) pb.setHelpText(sec.description);
      pages[sec.id] = pb;
      // the previous section was the last one of the other group -> it must end the form
      const prev = SPEC.sections[i - 1];
      if (prev.group && prev.group !== sec.group) pb.setGoToPage(FormApp.PageNavigationType.SUBMIT);
    }
    sec.items.forEach(function (q) {
      const it = addItem(form, q);
      if (q.type === 'branch') { branchItem = it; branchSpec = q; }
    });
  });

  // branching: needs the page breaks to exist first
  branchItem.setChoices(branchSpec.choices.map(function (c) {
    return branchItem.createChoice(c.label, pages[c.goto]);
  }));

  if (typeof form.setPublished === 'function') form.setPublished(true);

  const ss = SpreadsheetApp.create('ردود استبيان CampusBridge — ردود حقيقية فقط');
  form.setDestination(FormApp.DestinationType.SPREADSHEET, ss.getId());

  const folder = DriveApp.createFolder('CampusBridge — الاستبيان');
  DriveApp.getFileById(form.getId()).moveTo(folder);
  DriveApp.getFileById(ss.getId()).moveTo(folder);

  PROP.setProperties({ FORM_ID: form.getId(), SHEET_ID: ss.getId(), FOLDER_ID: folder.getId() });
  logLinks();
}

function addItem(form, q) {
  const t = q.type;
  let it;
  if (t === 'branch' || t === 'mc') {
    it = form.addMultipleChoiceItem().setTitle(q.title);
    if (t === 'mc') it.setChoiceValues(q.choices);
    else it.setChoiceValues(q.choices.map(function (c) { return c.label; }));
    if (q.other) it.showOtherOption(true);
  } else if (t === 'checkbox') {
    it = form.addCheckboxItem().setTitle(q.title).setChoiceValues(q.choices);
    if (q.other) it.showOtherOption(true);
    if (q.max) it.setValidation(FormApp.createCheckboxValidation().requireSelectAtMost(q.max).build());
  } else if (t === 'grid') {
    it = form.addGridItem().setTitle(q.title).setRows(q.rows).setColumns(q.columns);
  } else if (t === 'scale') {
    it = form.addScaleItem().setTitle(q.title).setBounds(q.low, q.high).setLabels(q.lowLabel, q.highLabel);
  } else if (t === 'paragraph') {
    it = form.addParagraphTextItem().setTitle(q.title);
  } else {
    throw new Error('unknown item type ' + t);
  }
  if (q.help) it.setHelpText(q.help);
  it.setRequired(!!q.required);
  return it;
}

function logLinks() {
  const form = FormApp.openById(PROP.getProperty('FORM_ID'));
  const ss = SpreadsheetApp.openById(PROP.getProperty('SHEET_ID'));
  Logger.log('SHARE LINK (send to students): ' + form.getPublishedUrl());
  try { Logger.log('SHORT LINK: ' + form.shortenFormUrl(form.getPublishedUrl())); } catch (e) { /* optional */ }
  Logger.log('EDIT LINK (owner only): ' + form.getEditUrl());
  Logger.log('RESPONSES SHEET: ' + ss.getUrl());
  Logger.log('DRIVE FOLDER: ' + DriveApp.getFolderById(PROP.getProperty('FOLDER_ID')).getUrl());
}

/** Read-only structural checks. */
function verifyCampusBridgeForm() {
  const form = FormApp.openById(PROP.getProperty('FORM_ID'));
  const items = form.getItems();
  let fails = 0;
  const check = function (ok, msg) { Logger.log((ok ? 'PASS ' : 'FAIL ') + msg); if (!ok) fails++; };

  const expectedQuestions = SPEC.sections.reduce(function (n, s) { return n + s.items.length; }, 0);
  const pbs = items.filter(function (i) { return i.getType() === FormApp.ItemType.PAGE_BREAK; });
  check(pbs.length === SPEC.sections.length - 1, 'sections: ' + (pbs.length + 1) + ' (expected ' + SPEC.sections.length + ')');
  check(items.length - pbs.length === expectedQuestions, 'questions: ' + (items.length - pbs.length) + ' (expected ' + expectedQuestions + ')');

  const byTitle = {};
  pbs.forEach(function (p) { byTitle[p.getTitle()] = p.asPageBreakItem(); });
  const secTitle = {};
  SPEC.sections.forEach(function (s) { secTitle[s.id] = s.title; });

  // branching choices
  const branchSpec = SPEC.sections[0].items.filter(function (q) { return q.type === 'branch'; })[0];
  const branch = items.filter(function (i) { return i.getTitle() === branchSpec.title; })[0].asMultipleChoiceItem();
  check(branch.isRequired(), 'branch question is required');
  branch.getChoices().forEach(function (c) {
    const want = branchSpec.choices.filter(function (x) { return x.label === c.getValue(); })[0];
    const page = c.getGotoPage();
    check(!!page && page.getTitle() === secTitle[want.goto], '"' + c.getValue() + '" -> section "' + (page ? page.getTitle() : 'none') + '"');
  });

  // each group's last section ends the form (so a student never sees the other group's questions)
  SPEC.sections.forEach(function (s, i) {
    if (i === 0) return;
    const prev = SPEC.sections[i - 1];
    if (prev.group && prev.group !== s.group) {
      const nav = byTitle[s.title].getPageNavigationType();
      check(nav === FormApp.PageNavigationType.SUBMIT, 'section "' + prev.title + '" ends the form (' + nav + ')');
    }
  });

  check(form.isAcceptingResponses(), 'form is accepting responses');
  if (typeof form.isPublished === 'function') check(form.isPublished(), 'form is published');
  check(!form.collectsEmail(), 'emails are NOT collected (anonymous)');
  check(form.getDestinationType() === FormApp.DestinationType.SPREADSHEET &&
    form.getDestinationId() === PROP.getProperty('SHEET_ID'), 'responses are linked to the Google Sheet');
  Logger.log('Current responses in form: ' + form.getResponses().length);
  logLinks();
  Logger.log(fails ? fails + ' CHECK(S) FAILED' : 'ALL CHECKS PASSED');
}

/** Submits one marked test response per branch, confirms they reach the sheet, then deletes them everywhere. */
function testResponsesReachSheet() {
  const form = FormApp.openById(PROP.getProperty('FORM_ID'));
  const sheet = SpreadsheetApp.openById(PROP.getProperty('SHEET_ID')).getSheets()[0];
  const before = sheet.getLastRow();
  const items = form.getItems();
  const find = function (title) { return items.filter(function (i) { return i.getTitle() === title; })[0]; };
  const submitted = [];

  ['hearing', 'visual'].forEach(function (group) {
    const r = form.createResponse();
    SPEC.sections.forEach(function (sec) {
      if (sec.group && sec.group !== group) return;
      sec.items.forEach(function (q) {
        const it = find(q.title);
        let ir;
        if (q.type === 'branch') ir = it.asMultipleChoiceItem().createResponse(q.choices.filter(function (c) { return c.code === group; })[0].label);
        else if (q.type === 'mc') ir = it.asMultipleChoiceItem().createResponse(q.choices[0]);
        else if (q.type === 'checkbox') ir = it.asCheckboxItem().createResponse([q.choices[0]]);
        else if (q.type === 'grid') ir = it.asGridItem().createResponse(q.rows.map(function () { return q.columns[2]; }));
        else if (q.type === 'scale') ir = it.asScaleItem().createResponse(3);
        else if (q.type === 'paragraph') ir = it.asParagraphTextItem().createResponse(TEST_MARK + ' ' + group);
        r.withItemResponse(ir);
      });
    });
    submitted.push(r.submit().getId());
  });
  Logger.log('Submitted ' + submitted.length + ' marked test responses.');

  let rows = [];
  for (let k = 0; k < 20 && rows.length < 2; k++) {
    Utilities.sleep(2000);
    SpreadsheetApp.flush();
    const values = sheet.getDataRange().getDisplayValues();
    rows = [];
    values.forEach(function (row, idx) { if (row.join('|').indexOf(TEST_MARK) > -1) rows.push(idx + 1); });
  }
  Logger.log((rows.length === 2 ? 'PASS ' : 'FAIL ') + 'test responses reached the sheet: ' + rows.length + '/2 (sheet rows ' + rows.join(', ') + ')');

  // clean up: form responses + sheet rows (bottom-up)
  submitted.forEach(function (id) { form.deleteResponse(id); });
  rows.sort(function (a, b) { return b - a; }).forEach(function (r) { sheet.deleteRow(r); });
  Logger.log('Cleanup: deleted ' + submitted.length + ' form responses and ' + rows.length + ' sheet rows. ' +
    'Form responses now: ' + form.getResponses().length + ', sheet data rows now: ' + Math.max(0, sheet.getLastRow() - 1) +
    ' (before test: ' + Math.max(0, before - 1) + ').');
}

/** Saves all real responses as a UTF-8 CSV (opens correctly in Excel) into the Drive folder. */
function exportResponsesToCsv() {
  const sheet = SpreadsheetApp.openById(PROP.getProperty('SHEET_ID')).getSheets()[0];
  const values = sheet.getDataRange().getDisplayValues();
  const csv = '﻿' + values.map(function (row) {
    return row.map(function (v) {
      v = String(v);
      return /[",\n\r]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v;
    }).join(',');
  }).join('\r\n');
  const name = 'CampusBridge_real_responses_' + Utilities.formatDate(new Date(), Session.getScriptTimeZone(), 'yyyy-MM-dd_HHmm') + '.csv';
  const file = DriveApp.getFolderById(PROP.getProperty('FOLDER_ID')).createFile(name, csv, MimeType.CSV);
  Logger.log('Exported ' + Math.max(0, values.length - 1) + ' responses -> ' + file.getUrl());
}
