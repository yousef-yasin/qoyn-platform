# تدقيق الأعمال الشامل لمنصة QOYN

ملحق لملفي `QOYN_Complete_Business_Operations_Financial_Study_AR.pdf` و`QOYN_Complete_Business_Financial_Model.xlsx`. أُعدّ في 13 تشرين الثاني 2026.

> **تنبيه:** لا توجد حتى الآن بيانات فعلية عن العملاء أو الإيرادات أو التحويل أو استهلاك الذكاء الاصطناعي. كل نتيجة مالية هنا توقع مبني على افتراضات معلنة، وليست نتيجة محققة.

## 1. النتائج التقنية (من الكود الفعلي)

| # | النتيجة | الدليل في الكود | الأثر المالي |
|---|---|---|---|
| 1 | **لا يوجد نظام دفع إطلاقًا** | لا يوجد كود لبوابة دفع؛ `subscription_start.php` متاح للمشرف فقط؛ `subscription_status.php` يعيد دائمًا `active=false`؛ لا أعمدة أسعار في قاعدة البيانات | الإيراد صفر حتى يُبنى نظام الدفع |
| 2 | النموذج المضبوط هو `gemini-3.8-flash` | `utbn-backend/.env` و`lib/gemini_client.php` (عند فشله يُختار نموذج آخر تلقائيًا؛ الاحتياطي المخزّن `gemini-2.5-flash`) | التسعير مبني على أسعار هذا النموذج |
| 3 | وكلاء Luma الأحد عشر = 11 استدعاء لكل مشروع | `lib/luma_agents.php`، `lib/luma_orchestrator.php`: 9 موجات اعتماد، والموجتان 5 و7 متوازيتان، واستدعاء إصلاح واحد عند JSON غير صالح، وحفظ المخرجات | ≈ 0.39 دينار للمشروع؛ مفتاح واحد وفاتورة واحدة |
| 4 | لا يُسجَّل استهلاك الـ tokens | لا يُخزَّن `usageMetadata` في أي مكان | كل أحجام الـ tokens تقديرية |
| 5 | الفيديوهات تُخدم من القرص المحلي | `partner_video_upload.php` ← `uploads/`؛ 71 ملفًا بمتوسط 22.1 ميغابايت في بيئة التطوير؛ ويوجد أيضًا تضمين YouTube | يلزم CDN قبل التوسع |
| 6 | الذكاء الاصطناعي المحلي يعمل على CPU | `ai-service/app.py`: `llama3.2:3b` عبر Ollama؛ التقرير النهائي يستغرق نحو 4 دقائق (ملاحظة من التطوير) | يحتاج خادمًا مخصصًا (تكلفة شبه ثابتة) |
| 7 | Judge0 مستضاف ذاتيًا | `lib/service_urls.php` (القيمة الافتراضية `localhost:2358`) | ضمن تكلفة خادم التطبيق |
| 8 | البريد عبر SMTP | `lib/mailer.php` (الإعدادات غير مكتملة) | تكلفة خدمة بريد |
| 9 | ميزات مكتوبة لكنها غير مربوطة | AI Mentor، و`/predict_level` RandomForest، والموصي بلغة Python، ومحلل OpenAI، و`enrich_project` | لا تكلفة اليوم |
| 10 | ميزات جزئية | المساعد العائم بلا مرجعية، وتقييم المرحلة الثانية (OCR غير مثبت)، وتحدي Level 2، وJob Simulator، وQPE، وصفحة quiz.php | جودة المنتج |
| 11 | لا تُطبَّق حدود على الشركات | لا يوجد حد لعدد مشاريع Luma لكل شركة | يجب بناؤه لدعم الباقات |
| 12 | المسارات المنشورة | لقطة قاعدة البيانات `utbn_db (67).sql` (11 نيسان 2026): 4 مسارات منشورة فيها 4 و6 و7 و6 دورات | أساس أحجام المسارات 4/6/8 |
| 13 | أحجام التسليمات | قرص التطوير: المرحلة 2 ≈ 50 ميغابايت (53 تسليمًا = 2.64 غيغابايت)؛ المرحلة 3 ≈ 15 ميغابايت لكل ملف مضغوط | تكلفة تخزين صغيرة لكنها تتراكم |
| 14 | الأمان | CSRF، وتحديد المعدّل، وتأمين الجلسات موجودة؛ النسخ الاحتياطي والمراقبة غير موجودين في الكود | تكلفة أدوات مراقبة ونسخ احتياطي |

## 2. نتائج الأعمال الرئيسية (السنة الأولى، ثلاثة سيناريوهات)

| المؤشر | متحفّظ | أساسي | متفائل |
|---|---|---|---|
| الإيرادات المكتسبة | 7,458 | 39,736 | 147,947 |
| النقد المحصّل | 9,893 | 48,163 | 168,321 |
| مجمل الربح | 5,105 | 34,109 | 131,585 |
| الربح التشغيلي EBIT | -29,897 | -17,439 | 50,732 |
| صافي الربح | -29,897 | -17,439 | 40,586 |
| النقد في نهاية السنة | 2,000 | 2,000 | 74,136 |
| التمويل المطلوب | 29,463 | 12,612 | 5,379 |
| شهر التعادل التشغيلي | لا يتحقق | الشهر 11 | الشهر 4 |
| تكلفة اكتساب الطالب | 6.07 | 2.38 | 1.14 |
| تكلفة اكتساب الشركة | 242 | 460 | 390 |
| LTV/CAC للطالب | 1.08 | 6.73 | 24.42 |
| LTV/CAC للشركة | 13.10 | 11.59 | 20.23 |
| طلاب نشطون للتعادل (دون شركات) | 2,856 | 3,207 | 3,364 |
| شركات للتعادل (دون طلاب) | 36 | 58 | 77 |

القيم السالبة تعني خسارة. التفاصيل الكاملة في ورقة Scenarios.

## 3. جميع الافتراضات ومصادرها

مأخوذة حرفيًا من ورقة **Assumptions**. الأعمدة: متحفّظ / أساسي / متفائل.


### 1. Currency & AI provider pricing

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| سعر صرف الدولار بالدينار | USD → JOD | 0.709 | 0.709 | 0.709 | JOD per USD | سعر منشور رسميًا | عالية | Central Bank of Jordan homepage, 12 Nov 2026: 708–710 fils per USD (midpoint) |
| سعر صرف اليورو بالدينار | EUR → JOD | 0.786 | 0.786 | 0.786 | JOD per EUR | سعر منشور رسميًا | عالية | Central Bank of Jordan homepage, 12 Nov 2026: 783.4–788.24 fils per EUR (midpoint) |
| سعر إدخال Gemini 3.8 Flash | Gemini 3.8 Flash input price | 1.5 | 1.5 | 1.5 | USD / 1M tokens | سعر منشور رسميًا | عالية | ai.google.dev/gemini-api/docs/pricing (read 12 Nov 2026), Standard paid tier, from 1 Jan 2027 ($0.75 until 31 Dec 2026) |
| سعر إخراج Gemini 3.8 Flash (يشمل التفكير) | Gemini 3.8 Flash output price (incl. thinking) | 7.5 | 7.5 | 7.5 | USD / 1M tokens | سعر منشور رسميًا | عالية | Same page; from 1 Jan 2027 ($3.75 until 31 Dec 2026) |

### 2. Recommended prices (exclude 16% GST)

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| سعر الدورة المنفردة | Single Course price | 15 | 15 | 15 | JOD / purchase | توصية الدراسة | متوسطة | Pricing sheet; benchmark Coursera single course $20/month ≈ 14 JOD |
| المسار المهني الصغير (4 دورات) | Career Path Small (4 courses) | 49 | 49 | 49 | JOD / path | توصية الدراسة | متوسطة | Pricing sheet |
| المسار المهني القياسي (6 دورات) | Career Path Standard (6 courses) | 69 | 69 | 69 | JOD / path | توصية الدراسة | متوسطة | Pricing sheet |
| المسار المهني الكبير (8 دورات) | Career Path Large (8 courses) | 89 | 89 | 89 | JOD / path | توصية الدراسة | متوسطة | Pricing sheet |
| باقة الشركات Starter سنويًا | Company Starter annual price | 600 | 600 | 600 | JOD / year | توصية الدراسة | متوسطة | Pricing sheet |
| باقة الشركات Growth سنويًا | Company Growth annual price | 1,200 | 1,200 | 1,200 | JOD / year | توصية الدراسة | متوسطة | Pricing sheet |
| باقة الشركات Pro سنويًا | Company Pro annual price | 2,400 | 2,400 | 2,400 | JOD / year | توصية الدراسة | متوسطة | Pricing sheet |
| علاوة الدفع الشهري | Monthly-billing premium | 15% | 15% | 15% | % over annual/12 | توصية الدراسة | متوسطة | SaaS practice |

### 3. Student acquisition funnel (scenario)

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| ميزانية تسويق الطلاب — الشهر 1 | Student marketing budget — Month 1 | 200 | 300 | 500 | JOD / month | تقدير | منخفضة | Paid social, content, campus activity |
| ميزانية تسويق الطلاب — الشهر 12 | Student marketing budget — Month 12 | 500 | 900 | 1,200 | JOD / month | تقدير | منخفضة | Linear ramp |
| تكلفة العميل المحتمل (طالب) | Cost per student lead | 1.5 | 1 | 0.7 | JOD / lead | تقدير | منخفضة | No Jordan ad data — measure in first campaigns |
| تحويل العميل المحتمل إلى طالب مسجل | Lead → registered student | 25% | 35% | 45% | % | تقدير | منخفضة | No funnel data |
| التسجيل العضوي والإحالات (% من المدفوع) | Organic & referral sign-ups (as % of paid) | 20% | 40% | 60% | % | تقدير | منخفضة | Word of mouth, universities, SEO |
| الشراكات والعروض الترويجية | Partnerships & promotions (universities, events) | 75 | 100 | 150 | JOD / month | تقدير | منخفضة | Counted in student CAC |
| معدل تسرب الطلاب الشهري | Monthly churn of active students | 15% | 10% | 8% | % / month | تقدير | منخفضة | No retention data |
| نسبة الطلاب النشطين الذين يشترون دورة شهريًا | Active students buying a course / month | 4% | 6% | 8% | % of active | تقدير | منخفضة | No conversion data |
| نسبة الطلاب النشطين الذين يشترون مسارًا شهريًا | Active students buying a Career Path / month | 1% | 1.5% | 2% | % of active | تقدير | منخفضة | No conversion data |
| نسبة الاسترداد | Refund rate (student purchases) | 7% | 5% | 4% | % of revenue | تقدير | منخفضة | Allowance |
| توزيع المسارات — صغير | Career Path mix — Small | 40% | 30% | 25% | % | تقدير | منخفضة |  |
| توزيع المسارات — قياسي | Career Path mix — Standard | 45% | 50% | 50% | % | تقدير | منخفضة |  |
| توزيع المسارات — كبير (الباقي) | Career Path mix — Large (remainder) | 15% | 20% | 25% | % | معادلة |  |  |
| دورات المسار الصغير | Courses in Small path | 4 | 4 | 4 | courses | مقيس من الكود/بيانات التطوير | متوسطة | Published paths in DB snapshot: 4, 6, 7, 6 courses |
| دورات المسار القياسي | Courses in Standard path | 6 | 6 | 6 | courses | مقيس من الكود/بيانات التطوير | متوسطة | Same |
| دورات المسار الكبير | Courses in Large path | 8 | 8 | 8 | courses | تقدير | متوسطة | Above measured max (7) |

### 4. Company acquisition funnel (scenario)

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| ميزانية تسويق الشركات | Company marketing budget (events, LinkedIn, collateral) | 150 | 250 | 400 | JOD / month | تقدير | منخفضة |  |
| تكلفة العميل المحتمل (شركة) | Cost per qualified company lead (paid) | 40 | 25 | 20 | JOD / lead | تقدير | منخفضة | No B2B data |
| عملاء محتملون من شبكة المؤسسين | Founder-sourced company leads | 4 | 6 | 8 | leads / month | تقدير | منخفضة | Outreach & network (time cost, no cash) |
| نسبة إغلاق الصفقات | Lead → signed company | 8% | 12% | 15% | % | تقدير | منخفضة | No sales data |
| الشركات التي تختار الدفع الشهري | Companies choosing monthly billing | 30% | 30% | 30% | % of signings | تقدير | منخفضة |  |
| تسرب الشركات ذات الدفع الشهري | Monthly churn — monthly-billing companies | 7% | 5% | 4% | % / month | تقدير | منخفضة |  |
| نسبة التجديد السنوي | Annual renewal rate | 70% | 80% | 85% | % | تقدير | منخفضة | Used for company LTV |
| توزيع الشركات — Starter | Company tier mix — Starter | 50% | 40% | 30% | % | تقدير | منخفضة |  |
| توزيع الشركات — Growth | Company tier mix — Growth | 40% | 45% | 50% | % | تقدير | منخفضة |  |
| توزيع الشركات — Pro (الباقي) | Company tier mix — Pro (remainder) | 10% | 15% | 20% | % | معادلة |  |  |
| عمولة المبيعات على قيمة عقد السنة الأولى | Sales commission on first-year contract value | 8% | 8% | 8% | % | تقدير | منخفضة | Paid once a sales rep is hired |

### 5. Company usage (tier limits)

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| مشاريع Luma سنويًا — Starter | Luma projects / year — Starter | 2 | 2 | 2 | projects | توصية الدراسة | متوسطة | Tier limit |
| مشاريع Luma سنويًا — Growth | Luma projects / year — Growth | 6 | 6 | 6 | projects | توصية الدراسة | متوسطة |  |
| مشاريع Luma سنويًا — Pro | Luma projects / year — Pro | 12 | 12 | 12 | projects | توصية الدراسة | متوسطة |  |
| نسبة الاستخدام الفعلي من الحد | Share of tier limit used | 60% | 75% | 90% | % | تقدير | منخفضة |  |
| إعادة تشغيل Luma لكل مشروع | Luma re-runs per project | 0.5 | 0.5 | 0.5 | runs | تقدير | منخفضة | Full 11-agent run each |
| مهام المرحلة 3 لكل مشروع | Phase 3 tasks per project | 20 | 20 | 20 | tasks | مقيس من الكود/بيانات التطوير | متوسطة | Dev DB: 20 phase3_tasks for 1 team |
| تسليمات لكل مهمة | Submissions per task | 1.5 | 1.5 | 1.5 | submissions | تقدير | منخفضة |  |
| ساعات الدعم شهريًا — Starter | Support hours / month — Starter | 0.5 | 0.5 | 0.5 | hours | تقدير | منخفضة |  |
| ساعات الدعم شهريًا — Growth | Support hours / month — Growth | 1 | 1 | 1 | hours | تقدير | منخفضة |  |
| ساعات الدعم شهريًا — Pro | Support hours / month — Pro | 2 | 2 | 2 | hours | تقدير | منخفضة |  |
| ساعات تهيئة الشركة الجديدة | Onboarding hours per new company | 3 | 3 | 3 | hours | تقدير | منخفضة |  |

### 6. Free-feature AI usage (Gemini)

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| رسائل المحادثة لكل طالب نشط شهريًا | Chat messages per active student / month | 8 | 8 | 8 | messages | تقدير | منخفضة | QOYNE chat + assistant |
| تشغيلات Analyze لكل طالب جديد | Analyze runs per new student | 1.3 | 1.3 | 1.3 | runs | تقدير | منخفضة | 2 Gemini calls per run |
| تشغيلات Discover Path لكل طالب جديد | Discover Path runs per new student | 1 | 1 | 1 | runs | تقدير | منخفضة | 1 call |
| رفع الخطة الدراسية لكل طالب جديد | Study-plan uploads per new student | 0.2 | 0.2 | 0.2 | uploads | تقدير | منخفضة | Vision call |
| تسليمات الكود لكل تسجيل في دورة | Code submissions per course enrolment | 15 | 15 | 15 | submissions | تقدير | منخفضة | Gemini judge + Judge0 |

### 7. Course content & delivery

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| عدد الفيديوهات في الدورة | Videos per course | 12 | 12 | 12 | videos | تقدير | منخفضة | Dev DB: 1–5 videos per playlist (test data) |
| متوسط حجم الفيديو | Average video size | 60 | 60 | 60 | MB | تقدير | منخفضة | Dev average 22.1 MB (71 files) |
| مرات المشاهدة لكل فيديو | Views per video per enrolled student | 1.5 | 1.5 | 1.5 | × | تقدير | منخفضة |  |
| تخزين الفيديو | Video storage (Bunny Stream) | 0.01 | 0.01 | 0.01 | USD / GB-month | سعر منشور رسميًا | متوسطة | bunny.net/pricing/stream 'from' price, 13 Nov 2026 |
| بث الفيديو (CDN) | Video delivery (Bunny Stream) | 0.005 | 0.005 | 0.005 | USD / GB | سعر منشور رسميًا | متوسطة | Same |
| تخزين التسليمات | Submission storage (Cloudflare R2) | 0.015 | 0.015 | 0.015 | USD / GB-month | سعر منشور رسميًا | عالية | developers.cloudflare.com/r2/pricing (30 Oct 2026) |
| مساحة تسليم المرحلة 2 | Storage per Phase 2 submission | 50 | 50 | 50 | MB | مقيس من الكود/بيانات التطوير | متوسطة | Dev disk: 2.64 GB / 53 |
| مساحة تسليم مهمة المرحلة 3 | Storage per Phase 3 task submission | 15 | 15 | 15 | MB | مقيس من الكود/بيانات التطوير | متوسطة | Dev disk: 24 zips avg 15.1 MB |
| تكلفة إنتاج الدورة الجديدة | Production cost per new course | 250 | 250 | 250 | JOD / course | تقدير | منخفضة | Needs instructor/editor quotes |
| الدورات المنتجة عند الإطلاق | Courses produced at launch | 10 | 12 | 16 | courses | تقدير | منخفضة |  |
| دورات جديدة شهريًا | New courses per month | 0.5 | 1 | 2 | courses / month | تقدير | منخفضة |  |
| صيانة الدورات سنويًا | Course maintenance per year | 10% | 10% | 10% | % of production | تقدير | منخفضة |  |

### 8. Payments & taxes

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| عمولة بوابة الدفع | Payment gateway fee | 3% | 3% | 3% | % of transaction | تقدير | منخفضة | Jordan rates not published (PayTabs/HyperPay) — quote needed |
| رسم ثابت لكل عملية دفع | Payment gateway fixed fee | 0.15 | 0.15 | 0.15 | JOD / transaction | تقدير | منخفضة | Quote needed |
| نسبة ضريبة الدخل (تقديرية) | Income tax rate (indicative) | 20% | 20% | 20% | % of profit | تقدير | منخفضة | Verify with a Jordanian accountant |
| ضريبة المبيعات العامة (تُحصّل وتورَّد) | General sales tax (pass-through, informational) | 16% | 16% | 16% | % | تقدير | متوسطة | Prices exclude GST; collected and remitted |

### 9. Infrastructure & local AI

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| خادم التطبيق | App server (PHP, MySQL, Judge0, workers) | 30.49 | 59.49 | 59.49 | EUR / month | سعر منشور رسميًا | متوسطة | Hetzner CPX42 8 vCPU/16 GB HEL1 (13 Nov 2026; page flagged 'currently unavailable') |
| طلاب نشطون لكل خادم تطبيق | Active students per app server | 5,000 | 5,000 | 5,000 | students | تقدير | منخفضة | Load test needed |
| خادم الذكاء الاصطناعي المحلي | Local AI server (Ollama, SBERT, ChromaDB) | 117.99 | 117.99 | 117.99 | EUR / month | سعر منشور رسميًا | متوسطة | Hetzner CCX33 8 dedicated vCPU/32 GB HEL1 |
| النسخ الاحتياطي | Server backups | 20% | 20% | 20% | % of server price | تقدير | متوسطة | Backup % not shown on Hetzner page — verify |
| نسبة الاستغلال المتاحة لخادم AI | Usable AI-server utilisation | 40% | 40% | 40% | % | تقدير | منخفضة |  |
| دقائق Ollama — توليد مشروع المرحلة 2 | Ollama minutes — Phase 2 generation | 3 | 3 | 3 | min / job | تقدير | منخفضة |  |
| دقائق Ollama — تقييم المرحلة 2 | Ollama minutes — Phase 2 grading | 4 | 4 | 4 | min / job | تقدير | منخفضة |  |
| تسليمات المرحلة 2 لكل طالب مسار | Phase 2 submissions per path student | 2 | 2 | 2 | submissions | تقدير | منخفضة |  |
| دقائق Ollama — تحدي Level 2 | Ollama minutes — Level 2 RAG | 6 | 6 | 6 | min / student | تقدير | منخفضة |  |
| دقائق Ollama — تقييم مهمة المرحلة 3 | Ollama minutes — Phase 3 task grading | 3 | 3 | 3 | min / submission | تقدير | منخفضة |  |
| دقائق Ollama — التقرير النهائي | Ollama minutes — Phase 3 final report | 4 | 4 | 4 | min / project | مقيس من الكود/بيانات التطوير | متوسطة | Observed ~4 min in development |

### 10. People & staffing

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| عدد المؤسسين على الرواتب | Founders on payroll | 2 | 2 | 2 | people | من المؤسسين | متوسطة | Founding team |
| راتب المؤسس (مخفّض، إجمالي) | Founder salary (reduced, gross) | 700 | 700 | 700 | JOD / month | تقدير | منخفضة | Not a market quote; founders not unpaid forever |
| مساهمة صاحب العمل في الضمان الاجتماعي | Employer social-security contribution | 14.25% | 14.25% | 14.25% | % of salary | تقدير | متوسطة | Jordan SSC employer share — verify current rate |
| التأمين الصحي والمزايا لكل موظف | Health insurance & benefits per person | 25 | 25 | 25 | JOD / month | تقدير | منخفضة |  |
| راتب موظف الدعم (دوام كامل) | Support agent salary (full-time) | 450 | 450 | 450 | JOD / month | تقدير | منخفضة | Market estimate — verify |
| ساعات العمل المنتجة لكل موظف | Productive hours per FTE | 160 | 160 | 160 | hours / month | تقدير | متوسطة |  |
| ساعات الدعم التي يغطيها المؤسسون | Support hours covered by founders | 40 | 40 | 40 | hours / month | تقدير | منخفضة | Before hiring support |
| تذاكر الدعم لكل دورة مباعة | Support tickets per course purchase | 0.08 | 0.08 | 0.08 | tickets | تقدير | منخفضة |  |
| تذاكر الدعم لكل مسار مباع | Support tickets per Career Path purchase | 0.3 | 0.3 | 0.3 | tickets | تقدير | منخفضة |  |
| تذاكر عامة لكل طالب نشط شهريًا | General tickets per active student / month | 0.01 | 0.01 | 0.01 | tickets | تقدير | منخفضة |  |
| دقائق لكل تذكرة | Minutes per ticket | 20 | 20 | 20 | minutes | تقدير | منخفضة |  |
| راتب مطوّر مبتدئ | Junior developer salary | 900 | 900 | 900 | JOD / month | تقدير | منخفضة | Market estimate — verify |
| توظيف أول مطوّر عند عدد طلاب نشطين | Hire first developer at active students | 3,000 | 3,000 | 3,000 | students | تقدير | منخفضة | Or at company threshold below |
| …أو عند عدد شركات نشطة | …or at active companies | 25 | 25 | 25 | companies | تقدير | منخفضة |  |
| مطوّر إضافي لكل طلاب إضافيين | Extra developer per additional active students | 5,000 | 5,000 | 5,000 | students | تقدير | منخفضة |  |
| راتب مندوب المبيعات | Sales / BD representative salary | 650 | 650 | 650 | JOD / month | تقدير | منخفضة | Plus commission |
| توظيف مندوب مبيعات عند عدد شركات | Hire sales rep at active companies | 8 | 8 | 8 | companies | تقدير | منخفضة | Founder-led sales before that |
| شركات لكل مندوب مبيعات | Companies per sales rep | 40 | 40 | 40 | companies | تقدير | منخفضة |  |
| راتب أخصائي التسويق | Marketing specialist salary | 600 | 600 | 600 | JOD / month | تقدير | منخفضة |  |
| توظيف أخصائي تسويق عند ميزانية شهرية | Hire marketing specialist at monthly marketing budget | 1,000 | 1,000 | 1,000 | JOD / month | تقدير | منخفضة |  |
| معدات لكل موظف جديد (نفقات رأسمالية) | Equipment per new employee (capex) | 600 | 600 | 600 | JOD | تقدير | منخفضة | Laptop etc.; founders use own |
| فترة الاستهلاك | Depreciation period | 36 | 36 | 36 | months | تقدير | متوسطة | Straight-line |

### 11. Other operating costs

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| القانونية والمحاسبة والإدارة | Legal, accounting & administration | 150 | 150 | 150 | JOD / month | تقدير | منخفضة | Accountant quote needed |
| اسم النطاق | Domain name | 15 | 15 | 15 | JOD / year | تقدير | متوسطة | SSL free (Let's Encrypt) |
| خدمة البريد الإلكتروني | E-mail / SMTP service | 5 | 5 | 5 | JOD / month | تقدير | منخفضة | lib/mailer.php uses SMTP |
| المراقبة والسجلات وأدوات الأمان | Monitoring, logging & security tools | 10 | 10 | 10 | JOD / month | تقدير | منخفضة | None in code today |
| اشتراكات البرمجيات | Company software subscriptions | 15 | 15 | 15 | JOD / month | تقدير | منخفضة | GitHub org assumed free — verify |
| برمجيات لكل موظف | Software per employee | 10 | 10 | 10 | JOD / month | تقدير | منخفضة |  |
| مقاول صيانة تقنية (حتى توظيف مطوّر) | Technical maintenance contractor (until a developer is hired) | 50 | 50 | 50 | JOD / month | تقدير | منخفضة |  |
| لمرة واحدة: تسجيل الشركة والإعداد القانوني | One-time: company registration & legal setup | 500 | 500 | 500 | JOD | تقدير | منخفضة | Quote needed |
| لمرة واحدة: بوابة الدفع وبناء الشراء | One-time: payment gateway & checkout build | 300 | 300 | 300 | JOD | تقدير | منخفضة | No checkout in code today |
| لمرة واحدة: الهوية والموقع والشروط | One-time: brand, website copy & terms | 300 | 300 | 300 | JOD | تقدير | منخفضة |  |
| النقد الافتتاحي (قبل التمويل) | Opening cash (before funding) | 0 | 0 | 0 | JOD | تقدير | متوسطة |  |
| الحد الأدنى للنقد الاحتياطي | Minimum cash buffer to keep | 2,000 | 2,000 | 2,000 | JOD | تقدير | متوسطة | Funding sized to keep cash ≥ buffer |

### 12. Luma token model (code-derived + estimates)

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| أحرف التعليمات الثابتة للوكلاء الـ11 | Fixed prompt characters, 11 agents | 43,617 | 43,617 | 43,617 | chars | مقيس من الكود/بيانات التطوير | عالية | qoyneP3_luma_build_agent_prompt() summed |
| عدد تضمينات الاعتماد لكل تشغيل | Dependency embeds per run | 33 | 33 | 33 | embeds | مقيس من الكود/بيانات التطوير | عالية | qoyneP3_luma_agent_context_deps() |
| نص مصدر الشركة لكل prompt | Company source text per prompt | 12,000 | 12,000 | 12,000 | chars | حد مقيس من الكود | متوسطة | Truncated at 12,000 chars |
| أحرف لكل token | Characters per token | 4 | 4 | 4 | chars | تقدير | متوسطة |  |
| tokens الإخراج لكل وكيل | Visible output tokens per agent | 2,500 | 2,500 | 2,500 | tokens | تقدير | منخفضة | No token logging |
| tokens التفكير لكل وكيل | Thinking tokens per agent | 1,500 | 1,500 | 1,500 | tokens | تقدير | منخفضة |  |
| نسبة المخرجات المضمّنة كسياق | Share of envelope embedded | 85% | 85% | 85% | % | تقدير | متوسطة |  |
| هامش الإصلاح وإعادة المحاولة | Repair / retry overhead | 10% | 10% | 10% | % | تقدير | منخفضة |  |

### 13. Derived helpers (formulas)

| الافتراض | English | متحفّظ | أساسي | متفائل | الوحدة | النوع | الثقة | المصدر / الطريقة |
|---|---|---|---|---|---|---|---|---|
| متوسط الدورات لكل مسار | Weighted courses per path | 5.5 | 5.8 | 6 | courses | معادلة |  |  |
| متوسط سعر المسار | Weighted path price | 64 | 67 | 69 | JOD | معادلة |  |  |
| متوسط مشاريع Luma لكل شركة سنويًا | Weighted Luma projects used / company / year | 2.76 | 3.975 | 5.4 | projects | معادلة |  |  |
| متوسط سعر الشركة السنوي | Weighted company annual price | 1,020 | 1,140 | 1,260 | JOD | معادلة |  |  |
| متوسط ساعات دعم الشركة شهريًا | Weighted support hours / company / month | 0.85 | 0.95 | 1.05 | hours | معادلة |  |  |
| تكلفة ساعة الدعم | Support cost per hour (loaded) | 3.3695 | 3.3695 | 3.3695 | JOD / hour | معادلة |  |  |

### مصادر الأسعار المنشورة التي تم التحقق منها

| المصدر | الرابط | تاريخ القراءة | ما أُخذ منه |
|---|---|---|---|
| Google Gemini API pricing | ai.google.dev/gemini-api/docs/pricing | 12 تشرين الثاني 2026 | gemini-3.8-flash: 0.75/3.75 دولار حتى 31 كانون الأول 2026، ثم 1.50/7.50 دولار لكل مليون token (الفئة القياسية المدفوعة) |
| البنك المركزي الأردني | cbj.gov.jo | 12 تشرين الثاني 2026 | الدولار 708–710 فلسًا، واليورو 783.4–788.24 فلسًا |
| Hetzner Cloud | hetzner.com/cloud | 13 تشرين الثاني 2026 | CPX42 بسعر 59.49 يورو، وCCX33 بسعر 117.99 يورو (HEL1)؛ الصفحة أظهرت "غير متاح حاليًا" |
| Bunny Stream | bunny.net/pricing/stream | 13 تشرين الثاني 2026 | تخزين من 0.01 دولار/غيغابايت، وبث من 0.005 دولار/غيغابايت، وترميز مجاني |
| Cloudflare R2 | developers.cloudflare.com/r2/pricing | 13 تشرين الثاني 2026 (الصفحة محدّثة 30 تشرين الأول 2026) | 0.015 دولار/غيغابايت شهريًا، والخروج مجاني |
| DigitalOcean Managed MySQL | digitalocean.com/pricing/managed-databases | 13 تشرين الثاني 2026 | من 15.15 دولارًا شهريًا (اختياري، غير مستخدم) |
| Coursera Plus | coursera.org/courseraplus | 13 تشرين الثاني 2026 | 160 دولارًا سنويًا، أو 24 دولارًا شهريًا، أو 20 دولارًا شهريًا للدورة المنفردة (مرجع للمقارنة) |

## 4. المعلومات المفقودة

| المعلومة | لماذا تهم | كيف عالجناها |
|---|---|---|
| أعداد الطلاب الفعلية، والتحويل، والتسرب | تحدد كل إيراد الطلاب | ثلاثة سيناريوهات |
| تكلفة المهتم الفعلية لكل قناة إعلانية في الأردن | تحدد CAC | سيناريوهات 0.7–1.5 دينار |
| خط مبيعات الشركات، ونسبة الإغلاق، والتجديد | إيراد الشركات وتدفقها النقدي | سيناريوهات |
| مرونة الطلب على الأسعار | هل 15 و69 دينارًا هي الأسعار المثلى؟ | ثبات الكميات في مقارنة الأسعار |
| استهلاك الـ tokens الفعلي | دقة تكلفة الذكاء الاصطناعي | تقدير من أحجام التعليمات في الكود |
| مدد معالجة Ollama في الإنتاج | عدد خوادم AI | تقديرات |
| أحجام ومدد الفيديو الإنتاجية | البث والتخزين | 60 ميغابايت للفيديو |
| حجم تذاكر الدعم ووقتها | تكلفة الدعم | تقديرات |
| رواتب السوق الأردنية الموثقة | أكبر بند تكلفة | تقديرات تحتاج تحققًا |
| بيانات قاعدة البيانات الحية | الكتالوج والاستخدام الحاليان | استُخدمت آخر لقطة SQL، لأن MySQL لم يكن يعمل |

## 5. تكاليف تحتاج عروض أسعار (غير موثّقة)

| البند | القيمة المستخدمة | المطلوب |
|---|---|---|
| بوابة الدفع (الأردن) | 3% + 0.15 دينار لكل عملية، و300 دينار للإعداد | عروض مكتوبة من PayTabs وHyperPay والبنوك المحلية (الأسعار غير منشورة) |
| إنتاج الدورات | 250 دينارًا للدورة | عروض مدرّبين ومحرّرين |
| التسجيل والقانونية والمحاسبة | 500 دينار مرة واحدة، و150 دينارًا شهريًا | عروض محاسب ومحامٍ؛ تأكيد نسبة ضريبة الدخل والتسجيل في ضريبة المبيعات |
| نسبة الضمان الاجتماعي لصاحب العمل | 14.25% | تأكيد النسبة الحالية من مؤسسة الضمان الاجتماعي |
| الرواتب | المؤسس 700، والدعم 450، والمطوّر 900، والمبيعات 650، والتسويق 600 دينار | مسح رواتب أو عروض توظيف |
| النسخ الاحتياطي في Hetzner | 20% من سعر الخادم | النسبة غير ظاهرة في الصفحة |
| البريد والمراقبة والبرمجيات | 5 / 10 / 15 دينارًا شهريًا | خطط المزودين |
| خطة GitHub للمؤسسة | مجانية (افتراض) | التحقق من حدود تطبيق GitHub مع المستودعات الخاصة |

## 6. ميزات تقنية لم يمكن التحقق منها بالكامل

- النموذج الذي يجيب فعليًا في الإنتاج: الإعداد يفرض `gemini-3.8-flash`، لكن الكود يتحول تلقائيًا إلى نموذج آخر عند الخطأ.
- محلل الخطة الدراسية مضبوط على `gemini-2.5-flash`، وGoogle تعلن إعادة توجيه هذا النموذج اعتبارًا من 1 كانون الأول 2026.
- نماذج Ollama المثبتة فعلًا، والعمل على CPU أو GPU، ومدد التنفيذ.
- تشغيل Judge0 (Docker) وsemgrep على الخادم.
- تسليم البريد عبر SMTP.
- النسخ الاحتياطي والمراقبة على مستوى البنية التحتية.
- سعة خادم التطبيق (5,000 طالب نشط لكل خادم تقدير يحتاج اختبار حمل).

## 7. المخاطر

1. **غياب نظام الدفع**: لا إيراد ممكن اليوم.
2. **الطلب غير مُثبت**: السيناريو المتحفّظ يخسر 29,897 دينارًا في السنة الأولى، وLTV/CAC للطالب فيه 1.1 فقط.
3. **الرواتب أكبر بند تكلفة**: زيادتها 25% تزيد خسارة الأساسي 7,084 دينارًا.
4. **التمويل**: الأساسي يحتاج 12,612 دينارًا، والمتحفّظ 29,463، والتراجع المجمّع 35,866.
5. **تكلفة الاكتساب**: زيادة تكلفة المهتم 50% تزيد الخسارة 8,926 دينارًا.
6. **المحتوى**: تكلفة الإنتاج غير موثقة، والكتالوج الحالي بيانات تجريبية.
7. **أسعار خارجية**: يتضاعف سعر Gemini في كانون الثاني 2027 (مضمّن في النموذج)، والحصة المجانية لا تكفي للإنتاج.
8. **السعة**: تقييم Ollama على CPU يستغرق دقائق، ويحتاج خوادم إضافية عند الذروة.

## 8. التوصيات

1. بناء الدفع أولًا: بوابة أردنية، وصفحة شراء، وأسعار، وصلاحيات، وسجل مشتريات، واسترداد، وفواتير ضريبة المبيعات، وتفعيل حالة الاشتراك.
2. اعتماد الأسعار: الدورة 15، والمسارات 49/69/89، والشركات 600/1,200/2,400 دينار سنويًا (الدفع الشهري +15%)، مع تطبيق حدود Luma لكل باقة.
3. تأمين تمويل لا يقل عن 16,000 دينار، وخطة طوارئ حتى 29,000 دينار.
4. البدء بالشركات عبر شبكة المؤسسين، ثم شراكات الجامعات لخفض تكلفة اكتساب الطلاب.
5. استخدام محتوى الشركاء وYouTube، وإنتاج الدورات التي تحتاجها المسارات فقط.
6. ضبط تكلفة الذكاء الاصطناعي المجاني (حد للرسائل) وقصر المرحلتين 2 و3 على المشتركين.
7. إضافة القياسات التالية: سجل tokens لكل استدعاء Gemini، وسجل مدد Ollama، وأحداث الدفع والاسترداد، ومسار التحويل، والطلاب النشطون شهريًا والتسرب، واستخدام Luma لكل شركة، وتذاكر الدعم، وبيانات الفيديو.
8. تحديث ورقة الافتراضات شهريًا بالأرقام الفعلية.

## 9. التحقق من صحة النموذج

- أكثر من 20,000 معادلة أُعيد حسابها في Excel دون أي خطأ.
- 13 نسخة توقع (3 سيناريوهات و10 صدمات حساسية)، وجميع فحوصها الداخلية سليمة: تطابق التدفق النقدي، وتوازن الميزانية كل شهر، وتطابق التمويل والنقد، وتسلسل مجمل الربح ← EBIT.
- أُعيد بناء التوقع بشكل مستقل في Python للسيناريوهات الثلاثة وثلاث صدمات، وتطابقت النتائج حتى الفلس (الإيراد، والنقد، وCOGS، وOPEX، وEBIT، والضريبة، والصافي، والتدفقات، والتمويل، والنقد النهائي، وعدد الموظفين).
- كل رقم في التقرير العربي مقروء مباشرة من ملف Excel.
