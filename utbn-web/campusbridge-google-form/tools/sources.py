"""Evidence base (sources) for the CampusBridge synthetic dataset.

Every persona lists the source IDs (SOURCES keys) whose findings shaped its
probabilities. Numbers are ASSUMPTIONS informed by the qualitative direction of
those findings - the cited studies do not report these exact percentages.
"""

SOURCES = {
    "S1": {
        "cite": "Percival, K., Ahmed, M., & Khan, N. B. (2025). Adjustment to the learning environment among university students who are deaf or hard of hearing. South African Journal of Communication Disorders, 72(1), a1114.",
        "url": "https://pmc.ncbi.nlm.nih.gov/articles/PMC12505907/",
        "type": "دراسة أكاديمية محكّمة (نوعية، 10 طلاب، جنوب أفريقيا)",
        "finding": "المترجمون عامل تمكين أساسي لكنهم قليلون ومتاحون غالباً في المحاضرات فقط، مع فجوات في المصطلحات التخصصية؛ قراءة الشفاه غير موثوقة بسبب سرعة الكلام والإضاءة وعدم مواجهة المحاضر للطلاب؛ صعوبة تدوين الملاحظات أثناء مراقبة المترجم؛ ضوضاء القاعة وسوء الصوتيات يضعفان الفهم؛ بعض الطلاب اقترحوا التحويل الآلي للكلام إلى نص.",
    },
    "S2": {
        "cite": "Kawas, S., Karalis, G., Wen, T., & Ladner, R. E. (2016). Improving Real-Time Captioning Experiences for Deaf and Hard of Hearing Students. ASSETS '16, ACM, pp. 15-23. doi:10.1145/2982142.2982164",
        "url": "https://doi.org/10.1145/2982142.2982164",
        "type": "دراسة أكاديمية محكّمة (مقابلات ومذكرات وورشة تصميم، جامعة واشنطن)",
        "finding": "الطلاب يقدّرون الترجمة النصية الفورية لكنهم يشتكون من عدم التحكم في حجم الخط وطريقة العرض وعدم القدرة على الرجوع للخلف في النص أثناء المحاضرة؛ تجربة العرض لا تقل أهمية عن الدقة.",
    },
    "S3": {
        "cite": "Butler, J., Trager, B., & Behm, B. (2019). Exploration of Automatic Speech Recognition for Deaf and Hard of Hearing Students in Higher Education Classes. ASSETS '19, ACM, pp. 32-42. doi:10.1145/3308561.3353772",
        "url": "https://doi.org/10.1145/3308561.3353772",
        "type": "دراسة أكاديمية محكّمة (RIT/NTID)",
        "finding": "دقة التعرف الآلي على الكلام في مقررات الأحياء والإحصاء قرابة 85-90%، وهي غير كافية كوسيلة وحيدة؛ الطلاب يتقبلونها كمكمّل؛ النماذج المخصصة لمصطلحات المادة تقلل أخطاء المصطلحات.",
    },
    "S4": {
        "cite": "Kuhn, K., Kersken, V., Reuter, B., Egger, N., & Zimmermann, G. (2023). Measuring the Accuracy of Automatic Speech Recognition Solutions. ACM Transactions on Accessible Computing, 16(4), Article 25.",
        "url": "https://arxiv.org/abs/2408.16287",
        "type": "دراسة أكاديمية محكّمة (تقييم 11 خدمة على محاضرات جامعية)",
        "finding": "تفاوت كبير في الدقة بين الخدمات وبين التسجيلات، وجودة أقل بشكل ملحوظ للتعرف المباشر (Streaming) المستخدم في المحاضرات الحية.",
    },
    "S5": {
        "cite": "Marschark, M., Sapere, P., Convertino, C., Seewagen, R., & Maltzen, H. (2004/2005). Direct and mediated instruction / Access to postsecondary education through sign language interpreting. Journal of Deaf Studies and Deaf Education; وملخصها في Marschark & Hauser (2008).",
        "url": "https://rit.edu/ntid/sites/rit.edu.ntid/files/dhhvac/2008summit/Interpreting_and_text.pdf",
        "type": "دراسات أكاديمية محكّمة (عبر ملخص منشور من RIT/NTID)",
        "finding": "الطلاب الصم يكتسبون من المحاضرات المترجمة أقل من زملائهم السامعين، ولا تتفوق الترجمة الإشارية ولا النص الفوري على الأخرى بشكل عام؛ الأداء في جميع الحالات أقل من الطلاب السامعين.",
    },
    "S6": {
        "cite": "الشرمان، آيات (2021). التسهيلات الجامعية المتوفرة للطلبة الصم في الجامعات الأردنية. مجلة جامعة النجاح للأبحاث (العلوم الإنسانية)، 35(6).",
        "url": "https://journals.najah.edu/media/journals/full_texts/3_LbtHdKb.pdf",
        "type": "دراسة أكاديمية محكّمة (استبانة، 86 طالباً أصم، الأردن)",
        "finding": "الخدمات الأكاديمية والإدارية المقدمة للطلبة الصم في الجامعات الأردنية بدرجة متوسطة؛ التوصية باعتماد أساليب تدريس تناسب احتياجاتهم.",
    },
    "S7": {
        "cite": "دراسات سعودية عن الطلبة الصم وضعاف السمع في التعليم الجامعي (تستشهد بـ Lang, 2002 و Hanafy, 2018)، منشورة في Conscientia Beam ومجلات بنك المعرفة المصري.",
        "url": "https://archive.conscientiabeam.com/index.php/61/article/download/2978/6576",
        "type": "دراسات أكاديمية (السعودية)",
        "finding": "تعدد المهام البصرية في المحاضرة (متابعة المترجم والمحاضر والسبورة معاً) يجعل تدوين الملاحظات صعباً، وصعوبة الكتابة أثناء قراءة الشفاه؛ لذلك تُعد خدمة تدوين الملاحظات دعماً مهماً؛ مستوى رضا متوسط عن البيئة التعليمية.",
    },
    "S8": {
        "cite": "National Deaf Center on Postsecondary Outcomes - استطلاع نشرته Insight Into Diversity (2020).",
        "url": "https://www.insightintodiversity.com/deaf-and-hard-of-hearing-students-struggle-with-accessibility-issues-during-pandemic/",
        "type": "مصدر رسمي/مؤسسي (استطلاع)",
        "finding": "قرابة 75% من الطلبة الصم يرون التعلم عن بعد أصعب؛ بعضهم حُرم من مترجم إشارة بسبب قيود عقود خدمات الترجمة.",
    },
    "S9": {
        "cite": "Anderer, K., Müller, K., Strobel, L., Wölfel, M., Niehues, J., & Gerling, K. (2025). Making Lecture Videos Accessible for Students who are Blind or have Low Vision through AI-Assisted Navigation and Visual Question Answering. ASSETS '25, ACM. doi:10.1145/3663547.3746349",
        "url": "https://doi.org/10.1145/3663547.3746349",
        "type": "دراسة أكاديمية محكّمة (12 مقابلة + تقييم مع 7 طلاب، ألمانيا)",
        "finding": "المواد غير المتاحة تضع الطلاب المكفوفين وضعاف البصر في موقف أضعف؛ حماس لميزة طرح الأسئلة على المحتوى والبحث فيه؛ مطالب بإشعار عند تغيّر الشريحة وملخص قصير لكل شريحة؛ قلق من موثوقية الأوصاف التي يولدها الذكاء الاصطناعي.",
    },
    "S10": {
        "cite": "University of York - Supporting students with blindness / visual impairment (staff guidance).",
        "url": "https://www.york.ac.uk/staff/supporting-students/disability/blindness",
        "type": "مصدر رسمي جامعي (دليل إرشادي)",
        "finding": "صيغ غير قابلة للوصول مثل ملفات PDF الممسوحة والصور وPrezi؛ الصور والرسوم البيانية والرموز الرياضية صعبة الوصول بشكل خاص؛ يُتوقع توفير السلايدات قبل 48 ساعة من المحاضرة.",
    },
    "S11": {
        "cite": "Al-Khaldi (2023). Challenges facing students with visual impairment at Taibah University during COVID-19. International Journal for Research in Education, 47(1), UAEU.",
        "url": "https://scholarworks.uaeu.ac.ae/ijre/vol47/iss1/4",
        "type": "دراسة أكاديمية محكّمة (87 طالباً، السعودية)",
        "finding": "تحديات مالية ونفسية واجتماعية وتحديات التعلم الإلكتروني والتنقل؛ الطلاب المكفوفون كلياً أبلغوا عن صعوبات أكثر من ضعاف البصر.",
    },
    "S12": {
        "cite": "Abed, M. G., Abed, L. G., & Shackelford, T. K. (2024). Toward the Sustainability of a Healthy Citizenry: A Small-Sample, Qualitative, Exploratory Study of the Experiences of Male Students with Visual Impairment in Saudi Arabian Higher Education. Sustainability, 16(19), 8645.",
        "url": "https://www.mdpi.com/2071-1050/16/19/8645",
        "type": "دراسة أكاديمية محكّمة (نوعية، 8 طلاب، السعودية)",
        "finding": "تحديات أكاديمية واجتماعية تؤثر على حياة الطلاب ذوي الإعاقة البصرية الجامعية (استُخدم الاتجاه العام فقط).",
    },
    "S13": {
        "cite": "TEM Journal, 12(1), 406-413 (February 2023) - دراسة عن العوائق الأكاديمية للطلبة ذوي الإعاقات الحسية في الجامعات الأردنية (العنوان والمؤلفون يُؤخذون من الرابط؛ لم يُتح النص الكامل أثناء الإعداد).",
        "url": "https://www.temjournal.com/content/121/TEMJournalFebruary2023_406_413.pdf",
        "type": "دراسة أكاديمية محكّمة (الأردن، إعاقات حسية)",
        "finding": "أبرز العوائق الأكاديمية للطلبة ذوي الإعاقات الحسية في الجامعات الأردنية: مصادر التعليم والتعلم، وممارسات أعضاء هيئة التدريس؛ التوصية بالتقنيات المساندة وخدمات الدعم.",
    },
    "S14": {
        "cite": "The Jordan Times - Graduate students with visual disabilities beating odds as peers 'read to them'.",
        "url": "https://jordantimes.com/news/local/graduate-students-visual-disabilities-beating-odds-peers-read-them%E2%80%99",
        "type": "مصدر صحفي (الأردن)",
        "finding": "طلبة الدراسات العليا ذوو الإعاقة البصرية يحتاجون مساعدة في قراءة المواد ويعتمدون على متطوعين (مبادرة اقرألي)؛ لا توجد إحصاءات رسمية لعددهم في الجامعات الأردنية.",
    },
}

