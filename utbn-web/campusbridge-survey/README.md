# CampusBridge — استبيان احتياجات الطلبة (سمعية / بصرية)

وحدة مستقلة (HTML/JS + PHP بسيط) لا تعتمد على أي جزء آخر من المشروع.

| الملف | الوصف |
|---|---|
| `index.html` | الاستبيان التفاعلي (RTL، تفرع حسب نوع الإعاقة، شريط تقدم، تنقل، ملخص نهائي، تصدير CSV/طباعة PDF) |
| `dashboard.html` | لوحة النتائج (اصطناعية / حقيقية / الكل، فلترة، تصدير واستيراد CSV) |
| `js/questions.js` | **المصدر الوحيد** لكل الأسئلة والخيارات — يستخدمه الاستبيان واللوحة وأدوات Python والـ API |
| `api/save_response.php`, `api/responses.php` | حفظ وقراءة الاستجابات الحقيقية في `storage/responses.jsonl` (محمي بـ `.htaccess`) |
| `data/synthetic_responses.csv` | 200 استجابة **اصطناعية** (ليست بيانات حقيقية) |
| `docs/CampusBridge_Survey_Questions.pdf` | جميع الأسئلة والخيارات مقسمة حسب نوع الإعاقة |
| `docs/CampusBridge_Sources_and_Assumptions.pdf` / `.md` | المصادر، الروابط، الشخصيات، الافتراضات، قاموس الأعمدة |

## التشغيل
- عبر XAMPP: شغّل Apache ثم افتح `http://localhost/utbn-web/campusbridge-survey/`
- أو: `php -S 127.0.0.1:8099 -t .` داخل هذا المجلد.
- بفتح الملف مباشرة (file://) يعمل الاستبيان واللوحة، لكن الإجابات تُحفظ في المتصفح فقط.

## إعادة التوليد والاختبار
```bash
python tools/generate_synthetic.py      # 200 صف، seed=2076 (حتمي)
python tools/build_docs.py              # يبني ملفي PDF عبر Chrome/Edge headless
node tools/e2e_test.mjs http://127.0.0.1:8099/   # اختبار شامل للفرعين واللوحة والـ API
```
بعد تعديل `js/questions.js` أعد تشغيل الأمرين الأولين.
