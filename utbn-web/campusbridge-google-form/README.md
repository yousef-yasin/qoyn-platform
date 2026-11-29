# CampusBridge — استبيان Google Forms (النسخة النهائية)

النموذج الحقيقي مخصص **لردود الطلاب الحقيقية فقط** (30 سؤالاً، 5 أقسام، تفرع سمعي/بصري، سؤال «من الذي يقوم بتعبئة هذا الاستبيان؟»).
البيانات الاصطناعية (57) موجودة **فقط** في مجموعة الاختبار المنفصلة `testing_dataset/` ولا تُرفع إلى النموذج.

## خطوة Google الوحيدة المتبقية — تنظيف النموذج من الردود الاصطناعية القديمة
1. افتح مشروع Apps Script الخاص بالنموذج (الذي فيه `Code.gs`).
2. افتح ملف `SyntheticImport` ← احذف كل محتواه ← الصق كامل `apps_script/CleanupLiveForm.gs` ← احفظ (Ctrl+S). اترك `Code.gs` كما هو. احذف ملف `AuditReadOnly` إن كان موجوداً.
3. اختر الدالة `cleanupLiveFormSyntheticResponses` ← **Run** ← وافق على الصلاحيات إن طُلبت.
4. إن ظهر «run again» شغّلها مرة أخرى. النجاح = `ALL CHECKS PASSED` في آخر السجل.

ما تفعله: تتحقق أن النموذج مطابق للنسخة النهائية ← تتأكد من وجود 57 رداً اصطناعياً بالضبط (SYN-0001…SYN-0057) في النموذج والجدول وإلا تتوقف دون أي تغيير ←
نسخة احتياطية كاملة في Drive ← تحذف هذه الـ57 فقط (والصفوف المطابقة) ← تحذف تبويب SYNTHETIC الفارغ ← تتحقق أن الردود الحقيقية مطابقة بايتاً ببايت (SHA-256).
لا تعدّل أي سؤال أو خيار أو قسم أو تفرع أو إعداد، ولا ترفع أي بيانات.

بعدها: `verifyGenuineOnlyLiveForm` (فحص للقراءة فقط) و `exportGenuineResponsesCsv` (تصدير CSV للردود الحقيقية إلى مجلد Drive).
**لا تشغّل** `createCampusBridgeForm` ولا `testResponsesReachSheet` (يرسل ردّي اختبار).

## إضافة مسار «صعوبة في النطق أو الكلام» إلى النموذج الحالي (نفس النموذج، نفس الردود)
في مشروع Apps Script الحالي للنموذج: **+ ← Script** ← سمّه AddSpeechBranch ← الصق `apps_script/AddSpeechBranch.gs` ← احفظ ← شغّل `addSpeechBranchToLiveForm`.
يضيف خياراً ثالثاً لسؤال نوع الإعاقة وقسمين (12 سؤالاً) في آخر النموذج، ويجعل المسار البصري ينتهي قبلهما. لا يغيّر أي سؤال قائم ولا أي رد ولا الجدول (يتحقق بـ SHA-256)، ونسخة احتياطية أولاً.
فحص لاحق: `verifySpeechBranchLiveForm`. المواصفات: form_spec.json (v3، 42 سؤالاً، 7 أقسام)؛ v2 في data/archive/.
البيانات الاصطناعية (testing_dataset/) تغطي المسارين السمعي والبصري فقط ولم تُعدَّل.

## إنشاء نموذج جديد فارغ (بدون أي ردود) — مستقل عن النموذج الحالي
1. افتح https://script.google.com ← **New project** (مشروع جديد، وليس مشروع النموذج الحالي).
2. الصق كامل `apps_script/CreateNewForm.gs` ← احفظ.
3. شغّل `createNewCampusBridgeForm` مرة واحدة ← وافق على الصلاحيات (Forms, Sheets, Drive).
4. النجاح = `ALL CHECKS PASSED`؛ الروابط والمعرفات في آخر السجل. فحص لاحق للقراءة فقط: `verifyNewCampusBridgeForm`.

ينشئ نموذجاً جديداً وجدول ردود جديداً في مجلد `CampusBridge — النموذج الجديد`، بنفس الأسئلة الـ30 والأقسام الخمسة والتفرع حرفياً (من form_spec.json)،
بلا أي ردود. لا يفتح النموذج القديم ولا جدوله، ولا يرسل أو يستورد أي بيانات. إعادة التشغيل لا تنشئ نموذجاً ثانياً.

## مجموعة الاختبار الاصطناعية (منفصلة)
| الملف | الوصف |
|---|---|
| `data/CampusBridge_synthetic_responses_57.csv` | المصدر: 57 رداً اصطناعياً مصححاً (30 سمعي + 27 بصري)، SYN-0001…SYN-0057، data_type = SYNTHETIC |
| `testing_dataset/CampusBridge_TESTING_synthetic_57.csv` | نسخة مطابقة للمصدر |
| `testing_dataset/CampusBridge_TESTING_synthetic_57.xlsx` | README + Data + Stats (صيغ COUNTIF)؛ يُستورد إلى Google Sheets كجدول **منفصل** |
| `testing_dataset/CampusBridge_TESTING_charts.pdf` / `.html` | رسم لكل سؤال مع شريط «بيانات اصطناعية» |
| `docs/CampusBridge_Data_Audit.md` | تدقيق الـ57 (17/17 فحصاً ناجحاً) |
| `docs/CampusBridge_Form_Questions.pdf`، `docs/CampusBridge_Sources_and_Assumptions.pdf` | الأسئلة، والمصادر والافتراضات |
| `data/archive/` | النسخ السابقة، سجل التصحيح، والسكربتات القديمة (لا تُستخدم) |

## إعادة البناء
```bash
python -X utf8 tools/build_all.py              # Code.gs، الـ CSV، ملفات PDF للأسئلة والمصادر
python -X utf8 tools/audit_synthetic.py        # تقرير التدقيق
python -X utf8 tools/build_testing_dataset.py  # ملفات testing_dataset/
python -X utf8 tools/build_cleanup_script.py   # apps_script/CleanupLiveForm.gs
python -X utf8 tools/build_new_form_script.py  # apps_script/CreateNewForm.gs
```
