# دليل QOYN الكامل للذكاء الاصطناعي — من الصفر للاحتراف

> **لمين هاد الملف؟** إلك كمؤسس. بشرحلك كل قطعة ذكاء اصطناعي موجودة فعلياً بكود QOYN: شو هي، ليش موجودة، كيف بتشتغل من جوا، وين مكانها بالكود، شو بيدخلها وشو بيطلع منها، ووين نقاط ضعفها.
>
> **القاعدة الذهبية لهاد الملف:** كل إشي مكتوب هون مبني على قراءة الكود الحقيقي بتاريخ 2026-11-14. ما في ولا ميزة موصوفة إنها "شغالة" بدون دليل من الكود. لما يكون في فرق بين التوثيق القديم والكود، بنعتمد الكود ومنذكر الفرق.
>
> **النطاق:** `utbn-backend` + `utbn-web` فقط. تم تجاهل الكورسات ونماذج العمل والأسعار والتحليل المالي حسب الطلب.
>
> **الأسرار:** ما في ولا مفتاح أو كلمة سر مطبوعة هون. منذكر بس **مكان** المفاتيح وأسماءها.

---

## فهرس سريع

1. [نظرة عامة على نظام الذكاء الاصطناعي](#1-نظرة-عامة-على-نظام-الذكاء-الاصطناعي)
2. [كل موديل مستخدم](#2-كل-موديل-مستخدم)
3. [معمارية الذكاء الاصطناعي ودورة الطلب](#3-معمارية-الذكاء-الاصطناعي-ودورة-الطلب)
4. [QPE](#4-qpe--qoyn-potential-engine)
5. [Luma والـ AI Agents](#5-luma-والـ-ai-agents)
6. [أساسيات الـ LLM مربوطة بكود QOYN](#6-أساسيات-الـ-llm-مربوطة-بكود-qoyn)
7. [RAG وأنظمة المعرفة](#7-rag-وأنظمة-المعرفة)
8. [التقييم والذكاء: كيف QOYN بيقيّم](#8-التقييم-والذكاء-كيف-qoyn-بيقيّم)
9. [هندسة الـ Prompts](#9-هندسة-الـ-prompts)
10. [مخططات تدفق البيانات](#10-مخططات-تدفق-البيانات)
11. [التكلفة والأداء](#11-التكلفة-والأداء)
12. [الأمان والموثوقية](#12-الأمان-والموثوقية)
13. [مشاكل المعمارية مرتبة حسب الخطورة](#13-مشاكل-المعمارية-مرتبة-حسب-الخطورة)
14. [ليش بنيناها هيك؟](#14-ليش-بنيناها-هيك)
15. [خارطة التحسين](#15-خارطة-التحسين)
16. [دليل التعلّم للمؤسس + قاموس المصطلحات](#16-دليل-التعلّم-للمؤسس)
17. [التحقق النهائي: شو تأكدنا منه وشو ما قدرنا نتأكد منه](#17-التحقق-النهائي)

### مفتاح الحالات المستخدم بكل الملف

| الرمز | المعنى |
|---|---|
| ✅ **شغّال** | في كود كامل، وفي واجهة أو عملية فعلية بتستدعيه |
| 🟡 **جزئي** | موجود بس ناقص، أو شغّال مع ثغرة جوهرية |
| ⚪ **موجود بس مش مستخدم** | الكود موجود لكن ما في شي حي بيستدعيه (أو بيرجع `DEPRECATED`) |
| 🔴 **مخطط أو ناقص** | مصمم أو مذكور بالتوثيق، بس مش منفّذ |

---

## 1. نظرة عامة على نظام الذكاء الاصطناعي

### 1.1 الصورة الكبيرة بجملة وحدة

QOYN **مش** "موديل ذكاء اصطناعي واحد". هو **مجموعة خدمات** بتشتغل مع بعض:

- **موديل لغوي محلي** (`Ollama` + `llama3.2:3b`) شغّال على نفس السيرفر. هاد بيعمل توليد مشاريع Phase 2 و Phase 3 وتصحيحها.
- **موديل لغوي سحابي** (`Google Gemini`). هاد بيشغّل **Luma** (الـ 11 agent)، والمساعد **QOYNE**، وتحليل الطالب والشركة.
- **OpenAI** بأماكن محدودة: تحليل صورة الخطة الدراسية وتحويل صوت الفيديو لنص.
- **موديلات صغيرة محلية** لأشياء محددة: تشابه نصوص (`all-MiniLM-L6-v2`)، `embeddings` (`nomic-embed-text`)، استخراج مهارات من CV (`spaCy`)، وموديلين `scikit-learn`.
- **كود حتمي كثير (`deterministic`)**، يعني قواعد ومعادلات بدون ذكاء اصطناعي. وهون السر: معظم **القرارات** بـ QOYN (العلامات، المطابقة، ترتيب المسارات) بتنحسب بكود عادي، والـ LLM غالباً **بيكتب الشرح** أو **بيقترح**، مش هو اللي بيقرر.

### 1.2 مخطط المعمارية

```mermaid
flowchart TB
    subgraph WEB["utbn-web (الواجهة - PHP/JS)"]
        UI1["صفحات الطالب<br/>my_project.php, my_capstone.php,<br/>index.php, qpe.php, job_simulator"]
        UI2["صفحات الشركة<br/>company_phase3.php, company_dashboard.php"]
        CHAT["QOYNE Chat<br/>utbn-web/api/qoyne_chat.php"]
        L2["Level 2<br/>utbn-web/api/phase3_level2/*"]
    end

    subgraph BE["utbn-backend (PHP API + lib)"]
        API["api/*.php"]
        LIB["lib/*.php<br/>(pipelines, Luma, matching)"]
        GC["lib/gemini_client.php<br/>(Gemini wrapper المشترك)"]
        DB[("MySQL<br/>utbn_db")]
    end

    subgraph PY["ai-service (Python FastAPI) - 127.0.0.1:5006"]
        APP["app.py<br/>(كل الـ endpoints)"]
        GR["grader_v2.py<br/>(php -l, semgrep, php -S, OCR)"]
        SV["services/*<br/>(matching, mentor, cv, skill gap)"]
        VS["vector_store.py<br/>(ChromaDB)"]
        ML["model.joblib<br/>readiness_model.joblib"]
    end

    OLL["Ollama محلي<br/>llama3.2:3b<br/>nomic-embed-text"]
    GEM["Google Gemini API<br/>(سحابي)"]
    OAI["OpenAI API<br/>(سحابي)"]
    J0["Judge0<br/>(تشغيل كود معزول)"]

    UI1 --> API
    UI2 --> API
    CHAT --> GC
    L2 --> APP
    API --> LIB
    LIB --> GC
    API --> APP
    LIB --> APP
    API --> DB
    LIB --> DB
    GC --> GEM
    API -->|plan_analyze, quiz_get| OAI
    API -->|student_code_submit, assistant_chat,<br/>plan_analyze_gemini| GEM
    API --> J0
    APP --> OLL
    APP --> GR
    APP --> SV
    APP --> VS
    VS --> OLL
    APP --> ML
    SV --> DB
```

### 1.3 جدول الميزات الذكية كلها (الخريطة الأساسية)

| الميزة | وين بالكود | المزوّد/الموديل | الحالة |
|---|---|---|---|
| توليد مشروع Phase 2 مخصص | `utbn-backend/api/phase2_get_or_create_project.php` ← `ai-service/app.py::phase2_generate` | Ollama `llama3.2:3b` | ✅ |
| تصحيح مشروع Phase 2 | `api/phase2_submit_project.php` ← `app.py::phase2_grade_project_v2` + `grader_v2.py` | Ollama + أدلة حتمية | ✅ |
| Luma (11 agent) لتحليل مشروع الشركة | `lib/luma_agents.php`, `lib/luma_orchestrator.php` | Gemini | ✅ |
| AI Architect القديم (Phase 3) | `api/phase3/architect.php` ← `/phase3/roles` ← `/phase3/architect` ← `/phase3/task_relevance` | Ollama | ✅ (مسار موازي لـ Luma) |
| تكوين الفرق (Matching) | `api/phase3/match.php` ← `services/matching_engine.py::assign_students_to_tasks` | بدون LLM (حتمي) | ✅ |
| تصحيح مهام Phase 3 (قراءة أولية) | `lib/phase3_grade_pipeline.php` ← `/phase3/grade_task` | Ollama + أدلة | ✅ (استشاري فقط) |
| التقرير النهائي Phase 3 | `api/phase3/finalize.php` ← `lib/phase3_report_pipeline.php` ← `/phase3/final_report` | Ollama | ✅ |
| Level 2 (تحدي فردي بعد التسليم) | `utbn-web/api/phase3_level2/*` ← `/phase3/level2/*` | Ollama + ChromaDB | 🟡 (ثغرة عزل بيانات) |
| المساعد QOYNE | `utbn-web/api/qoyne_chat.php` | Gemini + بحث كلمات | ✅ |
| المساعد القديم بالصفحة الرئيسية | `api/assistant_chat.php` (من `assets/js/assistant.js`) | Gemini (client منفصل) | ✅ (مكرر) |
| Mentor Chat | `api/mentor_chat.php` ← `services/mentor_engine.py` | Ollama + MiniLM | ⚪ (ما في واجهة بتستدعيه) |
| تحليل الطالب (Analyze) | `api/student_recommendations_analyze.php` ← `lib/student_ai_pipeline.php` | Gemini + كود حتمي | ✅ |
| اكتشاف المسار | `api/discover_best_path.php` ← `lib/path_discovery.php` | Gemini | ✅ |
| QPE | `api/qpe_analyze.php` | **بدون أي موديل**، معادلة | ✅ (بس اسمه بيوحي بأكثر) |
| مستوى الطالب (predict_level) | `api/ai_predict_level.php` ← `/predict_level` | RandomForest مدرّب على بيانات **مصطنعة** | 🟡 |
| Job Simulator | `api/job_simulator_analyze.php` ← `/job_simulator/analyze` | spaCy + MiniLM + RandomForest (بيانات مصطنعة) | 🟡 |
| تقييم حلول الكود (coins) | `api/student_code_submit.php` | Gemini + Judge0 | ✅ |
| تحليل الخطة الدراسية من صورة | `api/ai/plan_analyze_gemini.php` و `api/ai/plan_analyze.php` | Gemini Vision و OpenAI `gpt-4o-mini` | ✅ (مساران مكرران) |
| كويز من فيديو | `api/quiz_get.php` | OpenAI `whisper-1` | 🔴 (التوليد stub، بيرجع صفر أسئلة) |
| تحليل الشركة واستخراج بروفايلها | `lib/company_ai_pipeline.php`, `lib/company_profile_ai_extraction.php`, `lib/company_profile_pdf_extraction.php`, `lib/company_opportunity_ai_analysis.php` | Gemini | ✅ |
| مطابقة شركة↔مسار و شركة↔طالب بالـ AI | `lib/company_ai_pipeline.php::qoyne_run_company_path_match/_student_match` | — | ⚪ (بترجع `410 DEPRECATED`) |
| Rubric Engine (تقييم بمعايير) | `utbn-backend/rubric-engine/*` | ما في provider | 🔴 (مكتبة مصممة، مش موصولة) |
| تدريب QPE بشبكة عصبية | `api/qpe_train_deep_model.py`, `api/qpe_train_neural_model.py` | PyTorch | ⚪ (ما حدا بيستدعيها) |

---

## 2. كل موديل مستخدم

### 2.1 `llama3.2:3b` عبر Ollama (محلي) — ✅

| البند | التفاصيل |
|---|---|
| **الاسم والمزوّد** | `llama3.2:3b` من Meta، بيشتغل عبر **Ollama** |
| **محلي أو سحابي** | محلي، `http://127.0.0.1:11434/api/generate` |
| **وين معرّف** | `ai-service/app.py` سطر 303-304 (`OLLAMA_URL`, `OLLAMA_MODEL`) **ثابت بالكود**؛ وبـ `services/mentor_engine.py` سطر 32-33 بيقرأ من `OLLAMA_URL`/`OLLAMA_MODEL` env مع نفس القيم الافتراضية |
| **دالة الاستدعاء** | `app.py::call_ollama_json(prompt, timeout=300)` و `mentor_engine.py::call_ollama_text(prompt)` |
| **الإعدادات** | `format: "json"` (تقييد الإخراج لـ JSON)، `temperature: 0`، `top_p: 0.9`، `stream: false`. للـ mentor: `temperature: 0.3` بدون JSON |
| **مهلة الانتظار** | 300 ثانية افتراضياً، 900 لـ `/phase3/architect` (سطر 1256)، 500 لـ `/phase3/task_relevance` و `/phase3/enrich_project`، 180 للـ mentor |
| **شو بيعمل** | توليد مشروع Phase 2، تصحيح Phase 2 و Phase 3، توليد أدوار ومعمارية ومهام Phase 3 (المسار القديم)، التقرير النهائي، تحديات Level 2 وتقييمها، الـ mentor |
| **الدخل** | نص `prompt` فيه بيانات المشروع/الطالب/الأدلة كـ JSON |
| **الخرج** | JSON بيتحول لـ `dict`؛ إذا فشل التحويل بيصير `HTTPException 500` |
| **التكلفة** | ما في فاتورة لكل طلب. التكلفة هي **جهاز السيرفر** (CPU/GPU/RAM) والكهرباء، وكمان **الوقت**: طلبات بتطوّل دقائق |
| **القيود** | موديل صغير (3 مليار parameter). ضعيف نسبياً بالتفكير المعقد وبالعربي وبالمخرجات الطويلة جداً. والخدمة لازم تكون شغالة يدوياً على المنفذ 5006 |

> **ملاحظة مهمة:** الـ docstring تبع `/phase3/submission_gate` (`app.py` سطر 1871) بيقول "via Ollama"، بس الكود نفسه (سطر 1875-1885) واضح إنه **ما بيستدعي أي LLM**. هو فحص ملفات بس. الكود هو الصح.

### 2.2 Google Gemini (سحابي) — ✅

| البند | التفاصيل |
|---|---|
| **المزوّد** | Google Generative Language API (`generativelanguage.googleapis.com`) |
| **الـ wrapper المشترك** | `utbn-backend/lib/gemini_client.php`، أهم دواله: `qoyne_gemini_ask()`، `qoyne_gemini_ask_many()`، `qoyne_gemini_classify_failure()` |
| **كيف بيختار الموديل** | `qoyne_gemini_resolve_model()`: (1) إذا `GEMINI_MODEL` موجود بالـ `.env` بيستخدمه مباشرة. (2) غير هيك بيقرأ cache من `utbn-backend/cache/gemini_model.json` (صالح ساعة). (3) غير هيك بيسأل `ListModels` وبيختار حسب ترتيب تفضيل `gemini-3` ثم `gemini-2.5`... (`qoyne_gemini_pick_best_model`). (4) الاحتياط الأخير `models/gemini-2.5-flash` |
| **⚠️ اسم الموديل الفعلي** | **ما قدرت أتأكد منه** من الكود، لأنه بيعتمد على قيمة `GEMINI_MODEL` بالـ `.env` (ما طبعنا قيمها) أو على نتيجة `ListModels` وقت التشغيل |
| **الإعدادات** | `temperature: 0.2` فقط (`qoyne_gemini_request`). **ما في** `maxOutputTokens`، **وما في** وضع JSON (`responseMimeType`) |
| **المهلة** | 30 ثانية افتراضياً، 240 ثانية لـ Luma (`QOYNE_LUMA_GEMINI_TIMEOUT_SECONDS`) |
| **المحادثات المتعددة** | `qoyne_gemini_contents()` بيحوّل `priorTurns` لأدوار `user`/`model` حقيقية |
| **التوازي** | `qoyne_gemini_ask_many()` بيبعث عدة طلبات مع بعض عبر `curl_multi` (بتستخدمه Luma) |
| **مين بيستخدمه** | Luma، QOYNE Chat، تحليل الطالب (3 مراحل)، اكتشاف المسار، تحليل الشركة، استخراج بروفايل الشركة (نص و PDF)، تحليل الفرصة |
| **التكلفة** | بالـ `tokens`. حسب الخطة (مجانية بحدود يومية أو مدفوعة). الكود بيعرف يتعامل مع `quota_exhausted` اليومي (`PerDay`) |
| **القيود** | بيانات بتطلع لطرف ثالث، حدود معدّل (rate limits)، أعطال 503 من Google |

**تنفيذات Gemini منفصلة (مش عبر الـ wrapper المشترك):**

| الملف | الدالة | ملاحظة |
|---|---|---|
| `api/assistant_chat.php` | `gemini_generate()` | النسخة الأصلية اللي اتنسخ منها الـ wrapper. فيها اختيار موديل خاص فيها، واحتياطها `models/gemini-1.5-flash` |
| `api/student_code_submit.php` | `gemini_score()`, `pick_model_for_generate()` | `temperature 0.2`، `maxOutputTokens 1024`، احتياط `models/gemini-1.5-flash-latest` |
| `api/ai/plan_analyze_gemini.php` | استدعاء مباشر | الموديل **ثابت** `gemini-2.5-flash` على `v1beta`، بيبعث **صورة** الخطة |
| `api/gemini_list_models.php` | أداة | بتعرض الموديلات المتاحة فقط |

### 2.3 OpenAI (سحابي) — 🟡

| الاستخدام | الملف | الموديل | الحالة |
|---|---|---|---|
| تحليل صورة/ملف الخطة الدراسية (Vision) | `api/ai/plan_analyze.php` (Responses API، `input_image`/`input_file`) | `OPENAI_MODEL` أو افتراضياً `gpt-4o-mini` | ✅ (من `assets/js/ai_plan.js`, `assets/js/home.js`) |
| تحليل الخطة (نسخة أقدم) | `api/analyze_plan.php` | `OPENAI_MODEL` من `config/openai.php` = `gpt-4o-mini` | ⚪ (ما لقيت واجهة بتستدعيه) |
| تحويل صوت فيديو يوتيوب لنص | `api/quiz_get.php::transcribe_with_openai()` | `whisper-1` | 🔴 (شوف القسم 13) |

### 2.4 `all-MiniLM-L6-v2` عبر `sentence-transformers` (محلي) — ✅

- **شو هو:** موديل صغير بيحوّل الجملة لـ **متّجه أرقام** (`embedding`) عشان نقيس التشابه بالمعنى.
- **وين:** `ai-service/services/semantic_matching_engine.py` (بيتحمّل لحظة استيراد الملف، سطر 3) و `services/mentor_engine.py::get_embed_model()` (تحميل كسول).
- **شو بيعمل:**
  - `semantic_skill_match()`: بيقارن مهارات الطالب بمهارات الدور. التطابق إذا `cosine similarity ≥ 0.60` (بيستخدمه Job Simulator).
  - `phase3_dedupe_requirements()` و `phase3_link_requirements_semantic()`: بيشيل المتطلبات المكررة وبيربط المتطلبات بالمهام بمسار الـ Architect القديم.
  - `mentor_engine.semantic_rank()`: ترتيب مستندات السياق للـ mentor.
- **التكلفة:** مجاني، بس بياكل RAM وبيبطّئ تشغيل الخدمة أول مرة.
- **قيد مهم:** `ROLE_REQUIREMENTS` بـ `semantic_matching_engine.py` **مكتوبة يدوياً**: 4 أدوار بس، وكل دور 3-5 مهارات. هاد مختلف عن جدول `role_skills` بالـ DB اللي بيستخدمه تحليل فجوة المهارات.

### 2.5 `nomic-embed-text` + ChromaDB (محلي) — 🟡

- **وين:** `ai-service/vector_store.py`. الـ embeddings من Ollama `/api/embeddings`، والتخزين بـ `chromadb.PersistentClient(path="./chroma_db")` بمجموعة اسمها `phase3_level2`.
- **شو بيعمل:** RAG لـ Level 2 بس (`upsert_document`, `query_similar`).
- **قيود مهمة:**
  - المسار `./chroma_db` **نسبي**، يعني بيعتمد على المجلد اللي انشغلت منه الخدمة.
  - `query_similar()` **ما فيها أي فلتر** (`where`) حسب `project_id` أو `student_id`. هاد معناه إنها ممكن ترجّع تسليمات طلاب أو مشاريع **ثانية** كسياق (شوف القسم 12).

### 2.6 `spaCy en_core_web_sm` (محلي) — ✅

- **وين:** `ai-service/services/cv_engine.py` (`nlp = spacy.load("en_core_web_sm")`، `extract_skills_spacy()`).
- **شو بيعمل:** بيستخرج مهارات من نص الـ CV: قائمة `KNOWN_SKILLS` ثابتة + تحليل spaCy. النص نفسه بيطلع عبر `PyMuPDF` (`fitz`) للـ PDF و `python-docx` للـ DOCX.
- **مين بيستخدمه:** Job Simulator، واستخراج نص PDF للشركة و Luma (`extract_text_from_file`).

### 2.7 موديلات `scikit-learn` (محلية) — 🟡 تحذير مهم

| الملف | النوع | بيانات التدريب | مين بيستخدمه |
|---|---|---|---|
| `ai-service/model.joblib` | `RandomForestClassifier` (`train_model.py`) | بيقرأ أولاً `data/synthetic_dataset.csv` المولّد من `generate_synthetic_data.py` | `/predict_level` ← `api/ai_predict_level.php` |
| `ai-service/readiness_model.joblib` | `RandomForestRegressor` (`train_readiness_model.py`) | `readiness_dataset.csv` من `generate_readiness_dataset.py`: **5000 صف أرقامها عشوائية** (`random.randint`)، والهدف **معادلة ثابتة** (`cv*0.20 + project*0.25 + skill*0.30 + ...`) | `services/readiness_engine.py::compute_readiness` ← Job Simulator |

> **شو يعني هاد ببساطة؟** الموديل الثاني "تعلّم" معادلة إحنا كاتبينها بإيدنا. فهو عملياً **معادلة متنكرة كموديل ذكاء اصطناعي**، وبيضيف غموض بدون ما يضيف معلومة حقيقية. وموجود ملف `export_train_from_db.py` لتصدير بيانات حقيقية، بس ما في دليل إنه انستخدم للموديل الحالي.
>
> وكمان `/predict_level` حتى لما يكون الموديل موجود، الجاهزية `phase2_ready`/`phase3_ready` بتنحسب بقواعد ثابتة (`avg >= 75 and avg_watch >= 0.85`). الموديل بيحدد **المستوى** بس.

### 2.8 أدوات مساعدة مش "ذكاء اصطناعي" بس جزء من التقييم

| الأداة | وين | الدور |
|---|---|---|
| `php -l` | `grader_v2.py::php_lint` | فحص أخطاء syntax |
| `semgrep` | `grader_v2.py::semgrep_scan` | تحليل كود ثابت (أمان/جودة) |
| `php -S` | `grader_v2.py::start_php_server` + `smoke_http` | تشغيل مشروع الطالب وفحص الصفحات |
| `Playwright` + `Tesseract OCR` | `grader_v2.py::take_screenshots_and_ocr` | صور شاشة لمشروع الطالب وقراءة كلمات `fatal/error/warning` منها. **اختياري**، لو المكتبات مش منصّبة بيتخطاه |
| `Judge0` | `api/judge0_run.php`, `api/student_code_submit.php::judge0_code_runs` | تشغيل كود الطالب بمكان معزول |
| GitHub API | `services/project_engine.py` (`api.github.com/repos/...`) | قراءة معلومات الريبو والـ README لـ Job Simulator |

---

## 3. معمارية الذكاء الاصطناعي ودورة الطلب

### 3.1 الطبقات

1. **المتصفح** (`utbn-web`): صفحات PHP + JavaScript. **عمرها ما بتحكي مع أي AI مباشرة**. دايماً بتمر على PHP.
2. **PHP API** (`utbn-backend/api/*.php` و بعضها بـ `utbn-web/api/*`): تسجيل الدخول، CSRF، قراءة الـ DB، بناء البيانات.
3. **PHP lib** (`utbn-backend/lib/*.php`): منطق الـ pipelines (Luma، تحليل الطالب، المطابقة).
4. **خدمة Python** (`ai-service/app.py`، FastAPI على `127.0.0.1:5006`): كل شي فيه Ollama، والـ embeddings، والتقييم بالأدلة.
5. **المزوّدين:** Ollama محلي، Gemini و OpenAI سحابي، Judge0.
6. **قاعدة البيانات:** MySQL. كل النتائج بتنحفظ فيها (مثلاً `student_ai_analysis`، `phase3_luma_agent_runs`، `phase3_luma_blueprints`، `qpe_snapshots`).

### 3.2 كيف PHP بيحكي مع Python

- **العنوان:** `lib/service_urls.php::qoyne_ai_base_url()` من `AI_SERVICE_URL` بالـ `.env`.
- **المصادقة:** كل endpoint ما عدا `/health` بيطلب **HTTP Basic Auth**، وكلمة السر هي `INTERNAL_API_TOKEN` (`app.py::_require_internal_token`، سطر 71-98). إذا التوكن مش معرّف، الخدمة **بتسكّر** وبترجع `503` (fail closed).
- **الأداة:** `ai_post_json($url, $payload, $timeout)`، معرّفة بـ `api/_phase3_bootstrap.php` ومكررة بحماية `function_exists` بـ `lib/phase3_grade_pipeline.php`.

### 3.3 دورة حياة طلب نموذجي (مثال: توليد مشروع Phase 2)

```mermaid
sequenceDiagram
    participant B as المتصفح (my_project.php)
    participant P as api/phase2_get_or_create_project.php
    participant C as lib/phase2_student_context.php
    participant DB as MySQL
    participant A as ai-service /phase2/generate
    participant O as Ollama llama3.2:3b

    B->>P: طلب المشروع
    P->>DB: في مشروع محفوظ لنفس السياق؟ (context_hash)
    alt موجود
        DB-->>P: المشروع
    else مش موجود
        P->>C: ابنِ سياق الطالب الحقيقي
        C->>DB: تقدم المسار، المهارات، الأهداف، المشاريع، الخبرة
        P->>A: role_key + playlists + student_context
        A->>O: prompt (format=json, temperature=0)
        O-->>A: JSON المشروع
        A-->>P: project + تحذير لو مجموع الـ coins غلط
        P->>DB: حفظ
    end
    P-->>B: المشروع
```

### 3.4 نمطين للتشغيل: متزامن وغير متزامن

| النمط | أمثلة | ليش |
|---|---|---|
| **متزامن** (المستخدم بيستنى) | توليد Phase 2، QOYNE Chat، Analyze، `finalize.php` (التقرير النهائي) | نتيجة فورية |
| **خطوة خطوة بالـ polling** | Luma: كل `POST` لـ `company_project_luma_run.php` بينفّذ خطوة وحدة | تقدم مرئي بدون job queue |
| **خلفية عبر worker** | `api/phase3_grade_worker.php` (تصحيح Phase 3)، `api/student_refresh_worker.php`، `api/company_refresh_worker.php`، `tools/luma_worker.php` | شغل بطوّل دقائق |

---

## 4. QPE — QOYN Potential Engine

### 4.1 الحقيقة بجملة

**QPE ما بيستخدم أي موديل ذكاء اصطناعي.** هو **معادلة موزونة قابلة للشرح** مكتوبة بـ PHP بملف واحد: `utbn-backend/api/qpe_analyze.php` (398 سطر، `model_version: "QPE-Adaptive-Intelligence-v4"`). الواجهة: `utbn-web/qpe.php`.

### 4.2 شو بيدخله

بيانات الطالب الحقيقية من الـ DB: نتائج الكويزات، الفيديوهات المشاهدة، تسليمات Phase 2/3، مكافآت الكود، المهارات، الشهادات، Job Simulator، ونشاط آخر 30 يوم. كل استعلام محمي بـ `qpe_table_exists`/`qpe_col_exists`، فإذا جدول مش موجود بيرجع صفر بدل ما يوقع.

### 4.3 كيف بيحسب (الخطوات الحقيقية)

1. **7 عوامل** كل واحد من 0 لـ 100 مع وزن (سطر ~168-174):

| العامل | الوزن |
|---|---|
| Projects Quality | 24 |
| Skills & Knowledge | 20 |
| Learning Velocity | 15 |
| Consistency | 13 |
| Problem Solving | 12 |
| Interview / CV Readiness | 11 |
| Market Match | 5 |

2. **`rule_score`** = مجموع (العامل × الوزن ÷ 100).
3. **`adaptive_score`** = `rule_score` + تعديلات صغيرة محدودة: `trend_bonus` (بين -8 و +10)، `consistency_bonus`، `market_bonus`، `evidence_bonus`.
4. **النتيجة النهائية:** `qpe = rule_score × 0.78 + adaptive_score × 0.22`.
5. **"التنبؤ":** `expected_30` و `expected_90` **معادلات ثابتة** مبنية على `velocity` و `consistency`، مش موديل إحصائي متدرّب.
6. **"Learning Velocity":** ميل خط الانحدار البسيط لنتائج الكويزات (`qpe_slope_score`). هاد أقرب إشي لـ "إحصاء" بالملف.
7. **مسارات مقترحة:** 4 مسارات ثابتة بالاسم (AI Engineer، Backend AI Developer، Data Scientist، LLM App Developer) بأوزان ثابتة، وبيرجّع أعلى 3.
8. **الخطوة الجاية:** نص عربي ثابت حسب أضعف عامل.
9. **الحفظ:** `qpe_snapshots` (و `deep_score`/`neural_score` بينحفظوا **صفر دايماً**).

### 4.4 علاقته بباقي النظام

- تحليل الطالب (`lib/student_ai_pipeline.php::qoyne_build_student_ai_profile`) بيقرأ آخر QPE وبيحطه بالـ prompt لـ Gemini كـ "Potential score".
- ما في أي قرار مطابقة أو علامة بيعتمد عليه مباشرة.

### 4.5 تناقضات لازم تعرفها

- `api/qpe_train_deep_model.py` بيقول بالـ docstring إن "الـ endpoint الحي فيه MLP خفيف مدمج". **هاد مش صحيح** بالنسخة v4. الكود نفسه بيقول "No fake deep-learning score is used".
- ملفين التدريب (`qpe_train_deep_model.py`, `qpe_train_neural_model.py`) **ما حدا بيستدعيهم** ⚪.
- الاسم "Adaptive Intelligence" ممكن يوحي بموديل متعلّم. الصح إنه **خوارزمية قواعد قابلة للشرح**، وهاد بحد ذاته **ميزة** (شفافية) إذا قدّمناه بصدق.

---

## 5. Luma والـ AI Agents

### 5.1 شو يعني AI Agent؟ (من الصفر)

- **تعريف بسيط:** "Agent" هو LLM بنعطيه **دور محدد** ("إنت مهندس أمان")، **وتعليمات ثابتة**، و **شكل إخراج محدد**، وأحياناً **أدوات** يقدر يستدعيها (بحث، تشغيل كود...) و **ذاكرة**.
- **بـ QOYN تحديداً:** كل agent بـ Luma هو **استدعاء Gemini واحد** بـ prompt متخصص. **ما في أدوات (`tools`/`function calling`)، وما في agent بيقرر لحاله شو الخطوة الجاية.** الترتيب كله محدد مسبقاً بكود PHP. يعني هي **"pipeline من LLM calls متخصصة"** أكثر من "agents مستقلة"، وهاد اختيار **صحي** للموثوقية.

### 5.2 الملفات

| الملف | الدور |
|---|---|
| `lib/luma_agents.php` | تعريف الـ 11 agent: الترتيب، الأسماء، الاعتماديات، شكل الإخراج، بناء الـ prompt، prompt الإصلاح |
| `lib/luma_orchestrator.php` | دورة حياة الـ run، القفل، التشغيل المتوازي، التحقق، إعادة المحاولة، الإيقاف والاستئناف |
| `lib/luma_blueprint_compiler.php` | **بدون AI**: بيوحّد مخرجات الـ 11 agent بـ Blueprint واحد متسق، وبيصلّح التضارب بشكل حتمي |
| `lib/luma_convert.php` | "Convert to QOYN": بيحوّل الـ Blueprint لمهام ومتطلبات فعلية بجداول Phase 3 |
| `api/phase3/company_project_luma_run.php` | الـ endpoint: كل `POST` = خطوة وحدة |
| `api/phase3/company_project_source_upload.php` | رفع ملفات الشركة (PDF/DOCX/TXT) واستخراج نصها |
| `tools/luma_worker.php` | worker بيقدر يكمّل الـ runs بدون متصفح |
| `tools/tests/luma_retry_test.php` | اختبار سياسة إعادة المحاولة بـ Gemini وهمي |
| UI | `utbn-web/company_phase3.php` |

### 5.3 جدول الـ Agents كلها

| # | `agent_id` | الدور | بياخد مخرجات مين | أهم مخرجاته |
|---|---|---|---|---|
| 1 | `agent_01_product` | Product & Problem Analyst | — | `problem_statement`, `objectives`, `kpis`, `in_scope`/`out_of_scope`, `root_problem` |
| 2 | `agent_02_requirements` | Requirements Engineer | 01 | `requirements[]` (FR/NFR، أولوية، `acceptance_criteria`، `source`) |
| 3 | `agent_03_domain` | Domain, Actors & User Journeys | 01, 02 | `actors`, `personas`, `user_journeys`, `use_cases` |
| 4 | `agent_04_architecture` | Solution Architect | 01, 02, 03 | `components`, `layers`, `data_flow`, `deployment_topology`, التقنيات المطلوبة مقابل المقترحة |
| 5 | `agent_05_data` | Data & Database Architect | 02, 04 | `entities` (حقول، PK/FK، قيود)، `erd_mermaid` |
| 6 | `agent_06_api` | API & Integration Engineer | 02, 04, 05 | `endpoints` مربوطة بـ `requirement_ids` و `related_entities` |
| 7 | `agent_07_ux` | UX/UI & Frontend Architect | 02, 03, 06 | `screens` بكل حالاتها (loading/empty/error/success)، `forms` |
| 8 | `agent_08_security` | Security & Privacy Engineer | 02, 04, 06 | `threats`, المصادقة، الصلاحيات، CSRF، الأسرار |
| 9 | `agent_09_ai` | AI/Data Intelligence Engineer | 01, 02, 04 | `applicable` (ممكن يقول "المشروع ما بحتاج AI")، حالات الاستخدام |
| 10 | `agent_10_testing` | Testing & Quality Engineer | 02, 06, 08 | اختبارات بكل الأنواع + `acceptance_tests` مربوطة بالمتطلبات |
| 11 | `agent_11_delivery` | Delivery & Project Manager | **كل** الـ 10 | `milestones`, `tasks` (لكل مهمة `role_key` من 4 أدوار بس)، `team_roles`, `risks` |

المصدر: `qoyneP3_luma_agent_order()`، `qoyneP3_luma_agent_titles()`، `qoyneP3_luma_agent_context_deps()`، `qoyneP3_luma_agent_output_schema()` بـ `lib/luma_agents.php`.

### 5.4 التنسيق وترتيب التنفيذ (Orchestration)

**الفكرة:** كل agent بيشتغل أول ما **كل اعتمادياته تخلص**، وكل الجاهزين بنفس اللحظة بيشتغلوا **مع بعض** (`qoyneP3_luma_ready_agents` + `qoyne_gemini_ask_many`).

من جدول الاعتماديات، الموجات الفعلية:

```
الخطوة 1: 01
الخطوة 2: 02
الخطوة 3: 03
الخطوة 4: 04
الخطوة 5: 05 + 09   (مع بعض)
الخطوة 6: 06
الخطوة 7: 07 + 08   (مع بعض)
الخطوة 8: 10
الخطوة 9: 11
```

يعني **9 خطوات على الأقل** و **11 استدعاء Gemini على الأقل** لكل run ناجح (بدون إعادة محاولات أو إصلاح).

### 5.5 السياق المشترك (Shared Context)

- **مادة الشركة** (`qoyneP3_luma_build_project_context`): العنوان، الوصف، و`luma_brief_json` (الهدف التجاري، المستخدمين، القيود، الأنظمة الحالية، التقنيات المفضلة، الموعد)، ونص الملفات المرفوعة من `phase3_luma_sources` (بس اللي `extraction_status = 'DONE'`).
- **نص الملفات بيتقص لـ 12,000 حرف** (`mb_substr($sourceText, 0, 12000)`) و **بيتكرر بكل prompt من الـ 11**.
- **مخرجات الـ agents السابقة:** بس الـ `output` تبع الاعتماديات المحددة، كـ JSON (`qoyneP3_luma_format_prior_context`)، ومكتوب معها "اعتبرها ثابتة، وأي تناقض سجّله بـ `conflicts`".
- **الحفظ:** كل agent بينحفظ لحظة ما يخلص بـ `phase3_luma_agent_runs.output_json`، فلو agent ثاني فشل ما بنخسر الناجح.

### 5.6 "الغلاف" الموحد (Envelope) لكل agent

كل agent لازم يرجّع:

```json
{
  "agent_id": "...", "schema_version": "1.0", "status": "completed",
  "confidence": 0.0-1.0,
  "source_facts": [], "derived_recommendations": [],
  "unknowns": [], "conflicts": [],
  "output": { ... }
}
```

ليش هاد ذكي؟ لأنه بيجبر الموديل **يفصل** بين اللي مكتوب فعلاً بمادة الشركة (`source_facts`) واللي هو استنتجه (`derived_recommendations`) واللي ناقص (`unknowns`). هاد من أقوى أدوات تقليل الـ hallucination بالنظام.

### 5.7 التحقق ومعالجة الأخطاء وإعادة المحاولة

```mermaid
flowchart TD
    A[استدعاء Gemini] --> B{نجح HTTP؟}
    B -- لا --> C[qoyne_gemini_classify_failure]
    C --> T{نوع الفشل}
    T -- transient / rate_limited --> R["retry_wait<br/>جدول 5,10,15,20,30 ثانية + jitter<br/>(أقصى 5 مرات)"]
    R -- خلصت المحاولات --> PU["run = paused_unavailable<br/>استئناف تلقائي بعد 15 دقيقة"]
    T -- quota_exhausted --> PQ["run = paused_due_to_quota<br/>استئناف بعد Retry-After أو منتصف ليل كاليفورنيا"]
    T -- permanent --> F["run = failed<br/>(Resume يدوي)"]
    B -- نعم --> D["strip JSON fences + json_decode"]
    D --> V{qoyneP3_luma_validate_envelope}
    V -- صالح --> S["normalize + حفظ completed"]
    V -- غير صالح --> RP["prompt إصلاح لمرة وحدة<br/>qoyneP3_luma_build_repair_prompt"]
    RP --> V2{صالح؟}
    V2 -- نعم --> S
    V2 -- لا --> R
```

**حمايات إضافية:**

- **قفل منع التكرار:** `phase3_luma_active_run` بمفتاح `PRIMARY KEY(project_id)`، فما بيصير في run ثاني لنفس المشروع.
- **قفل الـ worker:** `GET_LOCK("qoyne_luma_run_<id>")` بـ MySQL. لو فاتح تابين أو ضغطت مرتين، ما بيصير استدعاءين لنفس الـ agent.
- **السبب موثّق بالكود:** تعليق بـ `luma_orchestrator.php` بيذكر إنه مرة عطل 503 من Gemini **عمل 238 استدعاء لـ agent واحد** قبل ما تنعمل سياسة الانتظار.
- **الـ agents الناجحة ما بتنعاد** عند الاستئناف (`qoyneP3_luma_resume_run`).
- **سجل تدقيق:** `phase3_luma_audit_log` (`luma_run_start`, `luma_run_resume`).

### 5.8 بعد ما يخلصوا الـ 11

1. **`qoyneP3_luma_compile_blueprint()` (بدون AI):** بيشيل المفاتيح المكررة، بيحذف المراجع لعناصر مش موجودة، بيكسر الحلقات بالاعتماديات (`qoyneP3_luma_topo_sort`)، بيجبر أي `role_key` غريب على دور QOYN حقيقي، و **بيسجّل كل تصليح كـ conflict** بدل ما يخبّيه.
2. **الحفظ:** `phase3_luma_blueprints` (رقم نسخة، JSON، و Markdown من `qoyneP3_luma_render_markdown`). والمشروع بيصير `luma_status = 'blueprint_ready'`.
3. **Convert to QOYN** (`lib/luma_convert.php`): بيكتب المهام والمتطلبات بنفس شكل الـ Architect القديم. **idempotent** بـ `sha256(project_id:blueprint_id:version)`، فالضغط مرتين ما بيمسح شغل فريق قائم.
4. **المطابقة** بعدها (`api/phase3/match.php` ← `matching_engine.py`) **حتمية بالكامل**.

### 5.9 ليش 11 agent بدل استدعاء LLM واحد؟

| مع agents متعددة | مع استدعاء واحد |
|---|---|
| كل prompt مركّز على موضوع واحد، فالجودة أعلى | prompt ضخم بيشتّت الموديل |
| مخرجات أصغر، فاحتمال انقطاع الـ JSON أقل | مخرج ضخم ممكن ينقطع أو يخرب |
| فشل agent واحد ما بيضيّع الباقي | فشل واحد = كل شي من جديد |
| ربط متتبع (المتطلبات ← API ← الاختبارات ← المهام) | الربط غالباً أضعف |
| **السلبيات:** على الأقل 11 استدعاء، تكرار نص الشركة 11 مرة، وأبطأ | أرخص وأسرع |

**الحكم:** مناسب لهدف Luma (وثيقة بمستوى SRS). بس **لازم يتراقب الاستهلاك**، لأنه حالياً ما في أي تسجيل للـ tokens (شوف القسم 11).

### 5.10 "Agents" ثانية بالنظام، وحقيقتها

- `ai-service/agents.py` فيه `context_agent`, `retrieval_agent`, `challenge_generator_agent`, `evaluation_agent`. **ثلاثة منهم بس بيرجعوا `dict` فيه نفس المدخلات**. الوحيد اللي بيعمل شغل هو `retrieval_agent` (استعلام ChromaDB). يعني هي **أسماء تنظيمية مش agents**.
- **المسار القديم** `api/phase3/architect.php` هو كمان pipeline من 3 مراحل على Ollama: `/phase3/roles` ← `/phase3/architect` ← `/phase3/task_relevance`. الاثنين (Luma والقديم) **موجودين بنفس الصفحة** `company_phase3.php`.

---

## 6. أساسيات الـ LLM مربوطة بكود QOYN

| المفهوم | شرح بسيط | وين بتشوفه بـ QOYN |
|---|---|---|
| **LLM** | برنامج تدرّب على نصوص ضخمة، ومهمته يتوقع الكلمة الجاية. من هون بيقدر يكتب، يلخص، ويحلل | `llama3.2:3b` محلياً، Gemini سحابياً |
| **Token** | قطعة نص (تقريباً ¾ كلمة إنجليزية؛ والعربي غالباً بياكل tokens أكثر). التكلفة والحدود بتنحسب فيها | ما في أي تسجيل للـ tokens بالكود. ولو بدك تقدّر: نص الشركة 12,000 حرف بينبعث بكل agent من الـ 11 |
| **Context Window** | أقصى كمية نص الموديل بيقدر "يشوفها" مرة وحدة (المدخل + المخرج) | `agent_11_delivery` بياخد مخرجات 10 agents. لهيك رفعوا المهلة لـ 240 ثانية. و`llama3.2:3b` نافذته أصغر بكثير من Gemini |
| **System Prompt / User Prompt** | تعليمات الدور والقواعد مقابل السؤال نفسه | QOYN **ما بيستخدم حقل `system` منفصل**. القواعد والسؤال بنص واحد (`qoyneP3_luma_shared_rules()` + المادة + دور الـ agent). بـ QOYNE Chat القواعد بتنعاد بكل دور |
| **Temperature** | قديش الموديل "مبدع/عشوائي". 0 = أكثر ثبات | Ollama JSON: `0`؛ mentor: `0.3`؛ Gemini: `0.2`. اختيار منطقي للتقييم والتوليد المنظّم |
| **Structured Output / JSON** | نجبر الموديل يرجّع بيانات منظمة بدل كلام حر | Ollama: `format: "json"` (تقييد فعلي). Gemini: **بالكلام بس** ("Return ONLY a single valid JSON") + `qoyne_pipeline_strip_json_fences` + تحقق بالمفاتيح + إصلاح بـ Luma |
| **Function / Tool Calling** | الموديل بيطلب ينفّذ أداة (بحث، DB...) | 🔴 **غير مستخدم إطلاقاً**. كل الأدوات بيشغلها الكود قبل أو بعد الموديل (مثلاً `grader_v2` بيبني الأدلة وبعدين بيعطيها للموديل) |
| **Hallucination** | الموديل بيخترع معلومة بثقة | الحمايات: "never invent" بكل prompt، `source_facts` مقابل `derived_recommendations`، و`qoyne_pipeline_prompt_field` بيكتب `"not provided"` بدل الفراغ، وتقييد الإجابة بالمستندات بـ QOYNE، و **أدلة حتمية بتسقّف العلامة** |
| **Model Selection** | اختيار الموديل حسب المهمة/التكلفة/الخصوصية | محلي للتقييم والتوليد الكثيف (موثّق بـ `docs/architecture/ai-architecture.md`)، وسحابي للتحليل والمحادثة. Gemini بيختار نسخته تلقائياً (`qoyne_gemini_pick_best_model`) |
| **Inference & Latency** | تشغيل الموديل لإنتاج جواب، والوقت اللي بياخده | Architect: مهلة لحد 900 ثانية. Luma: 240 ثانية لكل استدعاء. `finalize.php` استدعاء متزامن طويل، والواجهة فيها modal تقدم لهالسبب |

---

## 7. RAG وأنظمة المعرفة

### 7.1 شو هو RAG ببساطة؟

**Retrieval-Augmented Generation:** قبل ما نسأل الموديل، **بنجيب** المعلومات المناسبة من مصدرنا، **وبنحطها** بالـ prompt، **وبنطلب** منه يجاوب منها بس. الهدف: إجابات مبنية على بياناتنا مش على "ذاكرة" الموديل.

### 7.2 الأنظمة الموجودة فعلياً بـ QOYN

| النظام | التجزئة (Chunking) | التمثيل | التخزين | الاسترجاع | التوليد | الحالة |
|---|---|---|---|---|---|---|
| **QOYNE Chat** (`utbn-web/api/qoyne_chat.php`) | **ما في**: كل ملف `.md` = وحدة كاملة | **كلمات مفتاحية + مرادفات** (`qoyne_synonym_map`) بدون embeddings | 19 ملف بـ `utbn-backend/knowledge/*.md` | `qoyne_retrieve_docs`: أعلى 5، `min score 3`، وإزالة تكرار حسب الموضوع + مستند `overview` كخلفية | Gemini + آخر 10 رسائل من الجلسة | ✅ |
| **Level 2 RAG** (`ai-service/vector_store.py`) | **ما في**: مستند = وصف المشروع أو نص تسليم كامل | `nomic-embed-text` (Ollama) | ChromaDB `./chroma_db`, مجموعة `phase3_level2` | `query_similar` أعلى 3، **بدون فلتر** | Ollama | 🟡 |
| **Mentor** (`services/mentor_engine.py`) | مستندات مبنية وقت الطلب من الـ DB (البروفايل، المشروع، المهام، شات الفريق، فجوة المهارات، التوصيات) | MiniLM مع cosine، واحتياط كلمات مشتركة | ما في تخزين، بتنحسب كل مرة | `semantic_rank` أعلى 5 | Ollama `temperature 0.3` | ⚪ (ما في واجهة) |

### 7.3 شو ناقص (بصراحة)

- 🔴 **ما في chunking** بأي نظام. المستندات الطويلة بتدخل كاملة أو بتتقص بالطول.
- 🔴 **ما في تقييم لجودة الاسترجاع** (ما في مجموعة أسئلة اختبار ولا قياس دقة).
- 🔴 **ما في embeddings لـ QOYNE Chat**. التعليق بالكود بيسميها "semantic search"، بس فعلياً هي **بحث كلمات مع مرادفات**. هاد مش غلط لـ 19 ملف، بس لازم نسميها باسمها.
- 🟡 **Level 2 ما فيه عزل**: بدون `where={"project_id": ...}` ممكن يرجّع تسليم طالب ثاني كسياق.
- 🟡 **ذاكرة QOYNE مؤقتة**: `$_SESSION['qoyne_history']` (آخر 10 رسائل). بتروح مع الجلسة، وما في ذاكرة طويلة المدى.
- ✅ **Grounded generation** بـ QOYNE قوي: الـ prompt بيمنع الإجابة من المعرفة العامة، وبيمنع ادعاء معرفة بيانات الطالب الشخصية.

---

## 8. التقييم والذكاء: كيف QOYN بيقيّم

### 8.1 المبدأ الحاكم

من `docs/architecture/ai-architecture.md` وبيطابق الكود: **"Evidence caps the score down — LLM opinion never raises it"**، يعني الأدلة الحتمية بتقدر **تنزّل** علامة الموديل بس ما بتقدر ترفعها. والقرار النهائي بمعظم الأماكن **بشري**.

### 8.2 جدول: مين بيقرر شو

| المجال | الجزء الحتمي (قواعد) | الجزء بالـ LLM | مين صاحب القرار النهائي |
|---|---|---|---|
| **مشروع Phase 2** | `grader_v2.build_evidence`: `php -l`, `semgrep`, تشغيل `php -S` وفحص HTTP، OCR اختياري. + سقوف بـ `api/phase2_submit_project.php`: بدون README ≤ 60، ZIP مش منفك ≤ 40، بدون entrypoint ≤ 55، أقل من 5 ملفات ≤ 35، خطأ lint ≤ 20، HTTP 500 ≤ 15، فشل تشغيل ≤ 25 | Ollama بيعطي `score/decision/feedback/issues/fixes` (`phase2_grade_project_v2`) + سقف إضافي بـ Python (≤ 40 لو الأدلة بتقول مكسور) | **الشركة**: الحالة بتصير `awaiting_company`، والـ coins = 0 بمرحلة الـ AI |
| **مهمة Phase 3** | `submission_gate` (نوع المشروع يطابق الدور؟ بدون LLM) + `phase3_gates` + الأدلة | Ollama (`/phase3/grade_task`) | **إنسان**: `partner_review_save.php`. نتيجة الـ AI بتنحفظ بـ `ai_grade_json` بس (`lib/phase3_grade_pipeline.php`) |
| **التقرير النهائي** | `phase3_enforce_no_submission_tasks()` بـ `lib/phase3_report_pipeline.php`: أي مهمة ما إلها تسليم بتنجبر على `NO_SUBMISSION` وعلامة `null`، وبينمسح أي تعليق اخترعه الموديل عنها | Ollama يكتب التقرير | الشركة بتستلمه |
| **Level 2** | أرضيات: لو في نص وعلامة الموديل 0، بتصير 45؛ ولو المخرج ناقص، 55 افتراضي | Ollama + RAG | الكود بيرجّع النتيجة؛ ما في مراجعة بشرية واضحة بالـ endpoint |
| **حلول الكود (coins)** | Judge0: إذا الكود **ما بيشتغل**، العلامة = 0. **ما في test cases**، بس "بيشتغل أو لا" | Gemini بيقارن بالحل المرجعي ويعطي 0..1 | **الكود مباشرة**: `coins = max_coin × score`، مرة وحدة لكل مسألة |
| **فجوة المهارات** | `role_skills` مقابل `user_skills`، حتمي 100% | Gemini بيكتب الشرح بس | الكود |
| **ترشيح المسارات المهنية** | RRF (`lib/rank_aggregation.php`) على 4 قوائم ترتيب حقيقية | Gemini بيكتب `reason` بس، وممنوع يغيّر الأرقام | الكود |
| **مطابقة الفرص** | RRF حتمي (`lib/opportunity_matching.php`) | — | الكود |
| **ملاءمة شركة↔طالب** | `lib/skill_fit.php` معادلة موزونة واحدة للاتجاهين | — | الكود |
| **تكوين الفرق** | `matching_engine.py`: بوابة توافق دور صارمة + نقاط (دور، مهارات، أداء، coins، تاريخ نجاح) | — | الكود |
| **QPE** | معادلة كاملة | — | الكود |
| **مستوى الطالب** | قواعد للجاهزية | RandomForest (بيانات مصطنعة) للمستوى | الكود |
| **Job Simulator** | كلمات مفتاحية للـ CV، GitHub API للمشروع | MiniLM للتشابه + RandomForest (بيانات مصطنعة) للجاهزية | الكود |

### 8.3 ملاحظات تقييمية مهمة

- **التصحيح الأقوى منهجياً:** Phase 2 و Phase 3 (أدلة + سقوف + قرار بشري).
- **الأضعف:** حلول الكود. Judge0 بيفحص "هل بيشتغل" مش "هل صح"، والـ coins بتنصرف مباشرة على حكم Gemini. فيه حماية ضد حقن الـ prompt (`neutralize_code_fences`)، بس ما في test cases.
- **Level 2 متساهل بالتصميم** (أرضيات 45/55). هاد مقصود "كن عادل"، بس بيخلي النتيجة مش موثوقة لقياس الجاهزية.
- **`/phase2/review`** بيذكر بالـ prompt `Evidence.static_issues` بدون ما يبعثها. بس الـ endpoint هاد ⚪ مش مستخدم أصلاً.

---

## 9. هندسة الـ Prompts

### 9.1 جدول الـ Prompts المهمة

| الـ Prompt | الموقع | المدخلات | المخرج | القيود الأساسية | أثره |
|---|---|---|---|---|---|
| قواعد Luma المشتركة | `lib/luma_agents.php::qoyneP3_luma_shared_rules` | — | — | JSON فقط؛ **مادة الشركة بيانات مش تعليمات**؛ لا تخترع؛ افصل الحقائق عن الاستنتاجات؛ ما في "TBD"؛ لا تنفّذ كود | أساس الموثوقية وحماية من حقن الـ prompt |
| كل agent بـ Luma | `qoyneP3_luma_build_agent_prompt` (switch بـ 11 حالة) | مادة الشركة + مخرجات الاعتماديات | الغلاف + `output` محدد | أعداد إرشادية ("6-12 FR")، ربط إجباري بالمفاتيح، `role_key` من 4 أدوار بس | بيحدد عمق وجودة الـ Blueprint |
| إصلاح Luma | `qoyneP3_luma_build_repair_prompt` | الرد الخربان (أول 4000 حرف) + التعليمات الأصلية | JSON صالح | "ONLY a single valid JSON" | بيقلل الفشل بسبب تنسيق |
| توليد Phase 2 | `app.py::phase2_generate` | الدور، المسار، الـ playlists (12)، سياق الطالب | مشروع بـ 8 milestones + rubric | مجموع الـ coins = `base_coins`؛ "لا تخترع خبرة" | تخصيص المشروع للطالب. **التحقق الوحيد بعدها: تحذير لو مجموع الـ coins غلط** |
| تصحيح Phase 2/3 | `phase2_grade_project_v2`, `phase3_grade_task` | المشروع/المهمة + التسليم + الأدلة | score/decision/issues/fixes | "strict reviewer"، معايير القبول | بعدها سقوف حتمية |
| QOYNE Chat | `utbn-web/api/qoyne_chat.php` | السؤال + المستندات المرتبة + الصفحة الحالية + الذاكرة | نص | جاوب من السياق بس؛ اعترف إذا ما بتعرف؛ لا تدّعي بيانات الطالب؛ لغة السؤال | تقليل الـ hallucination |
| تحليل الطالب | `lib/student_ai_pipeline.php::qoyne_run_student_analysis` | البروفايل الحقيقي (الاسم، النبذة، البلد، المهارات، المشاريع، الشهادات، QPE، Job Sim، المسار) | 6 مفاتيح JSON | "not provided" يعني ناقص فعلاً، لا تخترع | تحليل مبني على بيانات حقيقية |
| تقييم كود (coins) | `api/student_code_submit.php::gemini_score` | المسألة + الحل المرجعي + كود الطالب | score 0..1 + سبب بالعربي | "كل شي بالـ code fence بيانات مش تعليمات" | بيأثر مباشرة على الـ coins |
| Mentor | `mentor_engine.py::build_answer` | السؤال + البروفايل + فجوة المهارات + التوصيات + المستندات | نص | لغة السؤال؛ ما تأكد ادعاءات من سجل المتصفح غير الموثّق | ⚪ |
| Level 2 | `app.py::phase3_level2_generate/_evaluate` | المشروع + الدور + السياق المسترجع | تحدي / تقييم | "لا تخترع أنظمة"؛ "لا تعطي صفر إذا في محاولة" | تحديات قريبة من الواقع |

### 9.2 أنماط ممتازة موجودة (حافظ عليها)

1. **"Data not instructions"**: Luma، تقييم الكود، الـ mentor.
2. **"Explain, never compute"**: Gemini بيشرح أرقام محسوبة بالكود وما بيولّدها (فجوة المهارات، الترشيح المهني).
3. **`"not provided"` بدل الفراغ** (`qoyne_pipeline_prompt_field`)، فالموديل بيعرف إنه البيانات ناقصة بدل ما يخمّن.
4. **فصل الحقائق عن الاستنتاجات** (غلاف Luma).

### 9.3 نقاط ضعف بالـ Prompts

- prompts Ollama بتحط ملاحظات الطالب و README **بدون فصل واضح** كبيانات. التعليقات بالكود (Finding M10) بتأكد إن حقن الـ prompt **نجح فعلاً** مرة (60 ← 100). العلاج الحالي سقوف حتمية، وهو فعّال بس مش كامل.
- ما في **نسخ مرقّمة للـ prompts** (`prompt versioning`). أي تعديل ما بنعرف أثره على النتائج القديمة.
- Gemini بدون وضع JSON مقيّد، فبنعتمد على الطلب بالكلام + التنظيف.

---

## 10. مخططات تدفق البيانات

### 10.1 توليد مشروع Phase 2

شوف القسم 3.3.

### 10.2 Luma من البداية للنهاية

```mermaid
sequenceDiagram
    participant UI as company_phase3.php
    participant RUN as company_project_luma_run.php
    participant ORC as luma_orchestrator.php
    participant G as Gemini
    participant DB as MySQL
    participant CMP as luma_blueprint_compiler.php
    participant CNV as luma_convert.php

    UI->>RUN: POST project_id (أول مرة)
    RUN->>ORC: start_or_get_run (قفل + 11 صف pending)
    loop كل poll من الواجهة (أو tools/luma_worker.php)
        UI->>RUN: POST project_id
        RUN->>ORC: step (GET_LOCK)
        ORC->>DB: مين جاهز؟ (الاعتماديات مكتملة)
        ORC->>G: prompts الجاهزين مع بعض (curl_multi)
        G-->>ORC: ردود
        ORC->>ORC: تحقق → إصلاح مرة؟ → تصنيف الفشل
        ORC->>DB: completed / retry_wait / paused / failed
        ORC-->>UI: حالة كل agent
    end
    ORC->>CMP: كل الـ 11 خلصوا: compile (بدون AI)
    CMP->>DB: phase3_luma_blueprints (version, json, markdown)
    UI->>CNV: Convert to QOYN
    CNV->>DB: phase3_tasks, requirements, milestones (idempotent)
```

### 10.3 تقييم مشروع Phase 2

```mermaid
flowchart LR
    S["الطالب يرفع ZIP/Repo<br/>my_project.php"] --> P["phase2_submit_project.php<br/>فحوصات ملفات (checks)"]
    P --> A["ai-service /phase2/grade_project_v2"]
    A --> E["grader_v2.build_evidence<br/>php -l · semgrep · php -S · OCR"]
    E --> L["Ollama: score/decision"]
    L --> C1["سقف Python ≤40<br/>إذا الأدلة بتقول مكسور"]
    C1 --> C2["سقوف PHP<br/>README/ZIP/entrypoint/lint/500"]
    C2 --> DB[("حفظ: awaiting_company<br/>coins = 0")]
    DB --> H["مراجعة الشركة (إنسان)"]
```

### 10.4 تقييم مهمة Phase 3

```mermaid
flowchart LR
    T["task_submit.php"] --> G["/phase3/submission_gate<br/>(بدون LLM)"]
    G -- رفض --> X["رسالة فورية للطالب"]
    G -- قبول --> Q[("ai_grade_status = PENDING")]
    Q --> W["phase3_grade_worker.php (خلفية)"]
    W --> GT["/phase3/grade_task<br/>gates + evidence + Ollama"]
    GT --> AJ[("ai_grade_json فقط")]
    AJ --> HR["partner_review_save.php<br/>القرار البشري النهائي"]
```

### 10.5 تحليل الطالب (Analyze)

```mermaid
flowchart TD
    B["index.php: Analyze My Profile"] --> R["student_recommendations_analyze.php"]
    R --> S1["Stage 1: qoyne_run_student_analysis<br/>Gemini + retry قصير للأعطال المؤقتة"]
    S1 --> S2["Stage 2: Skill Gap<br/>حتمي + Gemini للشرح (اختياري)"]
    S2 --> S3["Stage 3: Career Recommendation<br/>RRF حتمي + Gemini للسبب"]
    S3 --> AUTO["اختيار تلقائي لأعلى مسار<br/>INSERT IGNORE user_selected_path"]
```

---

## 11. التكلفة والأداء

> **قاعدة:** ما في أي قياس فعلي للـ tokens أو التكلفة بالكود، فما رح نخترع أرقام.

### 11.1 شو بنقيس حالياً؟

| البند | موجود؟ |
|---|---|
| تسجيل عدد الـ tokens (`usageMetadata` من Gemini أو `eval_count` من Ollama) | 🔴 **لا**. بحثت بكل `api`، `lib`، `ai-service` وما لقيت شي |
| تسجيل الموديل المستخدم | ✅ جزئياً: `student_ai_analysis.ai_model`، و `"model"` برد Ollama |
| زمن كل استدعاء | 🟡 Luma بيحفظ `started_at`/`completed_at` لكل agent. الباقي لا |
| عدد المحاولات | ✅ Luma: `attempt`, `retry_count` |

### 11.2 العمليات المكلفة (مرتبة تقريبياً)

| العملية | ليش مكلفة | ملاحظة |
|---|---|---|
| **Luma run** | 11 استدعاء على الأقل + إصلاحات + إعادة محاولات. ونص الشركة (حتى 12,000 حرف) **بيتكرر 11 مرة**، و `agent_11` بياخد مخرجات الـ 10 | أكبر مستهلك لـ Gemini |
| **Architect القديم** | 3 استدعاءات Ollama، وواحد منهم مهلته 900 ثانية | بيحجز السيرفر دقائق |
| **grade_task / grade_project_v2** | `semgrep` (مهلة 240 ث)، تشغيل سيرفر، Playwright، OCR | لهيك Phase 3 بالخلفية |
| **finalize.php** | استدعاء Ollama متزامن طويل | الواجهة فيها modal تقدم |
| **quiz_get.php** | ممكن يحمّل صوت ويدفع Whisper، **وبعدين التوليد stub** | **تكلفة بدون فائدة** |
| **تحميل MiniLM** | بيتحمّل لحظة استيراد `semantic_matching_engine.py` | تشغيل الخدمة أبطأ |

### 11.3 استدعاءات ممكن تكون مكررة

- **تحليل الطالب** بينعاد من الـ refresh worker عند كل تغيير "مهم" (`qoyne_student_profile_changed_meaningfully`)، وكمان من زر Analyze.
- **مساران لتحليل الخطة** (OpenAI و Gemini) لنفس الهدف.
- **مساران لتوليد Phase 3** (Architect القديم و Luma) بنفس الصفحة.
- **Gemini ListModels**: بينطلب لما يخلص الـ cache (ساعة) إذا `GEMINI_MODEL` مش محدد.

### 11.4 تقليل التكلفة بدون ما تنزل الجودة

1. **سجّل الـ tokens أولاً** (من `usageMetadata` بـ `qoyne_gemini_result_from_response`). بدون قياس، أي تحسين تخمين.
2. **Luma:** اعطِ الـ agents اللي ما بتحتاج نص الملفات الخام **ملخص** من `agent_01` بدل الـ 12,000 حرف، أو استخدم `context caching` إذا متاح بخطة Gemini.
3. **احذف أو صلّح `quiz_get.php`** قبل ما يصرف على Whisper.
4. **وحّد تحليل الخطة** على مزوّد واحد.
5. **cache لنتائج الـ Analyze** إذا البروفايل ما تغيّر (في `context_hash` لـ Phase 2 أصلاً، فنفس الفكرة).

---

## 12. الأمان والموثوقية

### 12.1 المفاتيح والأسرار (بدون قيم)

| المفتاح | مكانه | مين بيقرأه |
|---|---|---|
| `GEMINI_API_KEY`, `GEMINI_MODEL` | `utbn-backend/.env` | `lib/gemini_client.php::qoyne_gemini_parsed_env` + النسخ المنفصلة |
| `OPENAI_API_KEY` | `utbn-backend/.env` | `config/openai.php`, `api/ai/plan_analyze.php`, `api/quiz_get.php` |
| `INTERNAL_API_TOKEN` | `utbn-backend/.env` | `ai-service/app.py` (بيقرأ `../.env`) و PHP |
| `AI_SERVICE_URL`, `JUDGE0_URL`, `YOUTUBE_API_KEY`, مفاتيح GitHub App | `utbn-backend/.env` | `lib/service_urls.php` وغيرها |
| ملف احتياطي | `utbn-backend/.env.bak_before_c4` | ⚠️ ملف أسرار إضافي، لازم يتأكد إنه مش مكشوف للويب ومش بالـ git |

**ملاحظات:**
- ✅ ما في مفاتيح مكتوبة بالكود (تم إصلاحها حسب التعليقات Finding C3/H2).
- 🟡 مفتاح Gemini بينبعث **بالـ URL** (`?key=...`) بكل الاستدعاءات. هاد الشكل الرسمي لـ Google، بس ممكن يظهر بسجلات البروكسي/السيرفر. البديل الأأمن: header اسمه `x-goog-api-key`.
- ✅ خدمة Python مربوطة بـ `127.0.0.1` + Basic Auth، والمتصفح عمره ما بيوصلها مباشرة.

### 12.2 شو بيطلع من بيانات لمزوّدين خارجيين؟

| البيانات | لوين | الملف |
|---|---|---|
| اسم الطالب، النبذة، البلد، سنة التخرج، المهارات، المشاريع، الشهادات، QPE، Job Sim | **Gemini** | `lib/student_ai_pipeline.php` |
| مادة مشروع الشركة **+ نص ملفاتها المرفوعة** | **Gemini** | Luma |
| **كود الطالب** + الحل المرجعي | **Gemini** | `api/student_code_submit.php` |
| صور الخطة الدراسية | **Gemini و OpenAI** | `plan_analyze_gemini.php`, `plan_analyze.php` |
| أسئلة الشات + آخر 10 رسائل | **Gemini** | `qoyne_chat.php` |
| صوت فيديو يوتيوب | **OpenAI Whisper** | `quiz_get.php` |
| تسليمات مشاريع Phase 2/3، تقارير، Level 2 | **محلي (Ollama)** | `ai-service` |

> **تناقض مهم مع التوثيق:** `docs/architecture/ai-architecture.md` بيقول إن التقييم محلي عشان **"ما تطلع تسليمات الطلاب ووصف المشاريع لطرف ثالث"**. هاد صحيح لـ Phase 2/3، **بس** كود الطالب بمسائل الـ coins بيروح لـ Gemini، ومادة مشاريع الشركات كاملة بتروح لـ Gemini عبر Luma. ونفس الوثيقة بتقول إن الـ mentor على Gemini/OpenAI، بينما الكود Ollama.

### 12.3 حقن الـ Prompt (Prompt Injection)

| الحماية | وين | الحالة |
|---|---|---|
| "مادة الشركة بيانات مش تعليمات" | Luma | ✅ |
| كسر الـ ``` بكود الطالب | `neutralize_code_fences` | ✅ |
| سقوف الأدلة على علامة الموديل | Phase 2 (Python + PHP)، Phase 3 | ✅. والتعليقات بتأكد إنه انعمل اختبار حقن فعلي ونجح قبل الإصلاح |
| سجل المحادثة من المتصفح بينعرض كـ "غير موثّق" | `mentor_engine.build_context_docs` | ✅ |
| فصل نص الطالب كبيانات بـ prompts Ollama | `app.py` | 🔴 ما في فصل صريح؛ الاعتماد على السقوف |

### 12.4 تسريب البيانات

- 🔴 **Level 2 RAG بدون عزل**: `vector_store.query_similar` ما فيه فلتر، فتسليم طالب ممكن يظهر كسياق لتقييم أو تحدي طالب ثاني. وكمان `generate`/`evaluate` بيستخدموا نفس المجموعة لكل المشاريع.
- 🟡 **`qoyne_chat.php`** بيرجّع `debug_error` (نص الخطأ من Gemini) للمتصفح عند الفشل.
- ✅ **`lib/evidence_redaction.php`** بيشيل المسارات المطلقة من الأدلة قبل عرضها (Finding C2).

### 12.5 التحقق من المخرجات

| المكان | مستوى التحقق |
|---|---|
| Luma | ✅ قوي: مفاتيح الغلاف + مفاتيح `output` لكل agent + إصلاح + compiler حتمي |
| تحليل الطالب/الشركة | ✅ مفاتيح مطلوبة، والخطأ `ANALYSIS_INVALID_JSON` |
| `/phase2/generate` | 🟡 بس تحذير مجموع الـ coins. ما في فحص لعدد الـ milestones (لازم 8) |
| `/phase3/grade_task` | ✅ لو ناقص `score`/`decision` بيرجع لـ `fallback_grade` |
| Level 2 | 🟡 fallback ثابت |
| `quiz_get` | 🔴 لازم 8 أسئلة، بس التوليد بيرجّع صفر |

### 12.6 حدود المعدّل والأعطال

- 🔴 **ما في rate limiting على endpoints الذكاء الاصطناعي** (`lib/rate_limit.php` مستخدم بالدخول والتسجيل وكلمات السر بس، و`quiz_get.php` عنده حد خاص فيه 25/دقيقة لكل IP). يعني مستخدم مسجّل بيقدر يضغط Analyze أو الشات بلا حدود، وهاد بيصرف Gemini.
- ✅ **أعطال Gemini:** تصنيف مشترك (`qoyne_gemini_classify_failure`)، و Luma عندها سياسة كاملة، وStage 1 بتحليل الطالب فيه retry قصير.
- 🟡 **أعطال Ollama:** ما في retry. فيه `fallback_grade` بالتصحيح، وباقي الـ endpoints بترجع 500.
- 🟡 **خدمة Python** لازم تنشغّل يدوياً، وما في مراقبة غير `/health`.

### 12.7 محلي مقابل سحابي (الخصوصية)

| | محلي (Ollama) | سحابي (Gemini/OpenAI) |
|---|---|---|
| البيانات بتطلع من السيرفر؟ | لا | نعم |
| تكلفة لكل طلب | لا (بس جهاز) | نعم |
| جودة | أقل (3B) | أعلى |
| حدود يومية | لا | نعم |
| الاعتمادية | بتعتمد على سيرفرك | بتعتمد على Google/OpenAI |

---

## 13. مشاكل المعمارية مرتبة حسب الخطورة

### 🔴 حرجة

| # | المشكلة | الأثر | الدليل |
|---|---|---|---|
| C1 | **Level 2 RAG بدون عزل بين المشاريع والطلاب** | تسريب تسليمات لطالب ثاني، وتقييم مبني على سياق غلط | `ai-service/vector_store.py::query_similar` بدون `where` |
| C2 | **`quiz_get.php`: التوليد stub + Whisper مدفوع + بدون `require_login`** | صرف مال بدون نتيجة، `shell_exec` لـ `yt-dlp` بدون تسجيل دخول (محدود بـ 25/دقيقة لكل IP)، وكويزات فاضية بتنحفظ بالـ cache. و `quiz.php` بيبعث `quiz_id` بينما الملف بيطلب `video_id` | `api/quiz_get.php::generate_questions_en` (TODO)، و `utbn-web/quiz.php:62` |
| C3 | **ما في تسجيل للـ tokens أو التكلفة** | ما بتقدر تعرف قديش بتصرف ولا مين بيصرف | ما في `usageMetadata` بأي ملف |
| C4 | **ما في rate limit على endpoints الـ AI** | استهلاك غير محدود لـ Gemini من مستخدم واحد | `lib/rate_limit.php` مش مستدعى بملفات الـ AI |

### 🟠 عالية

| # | المشكلة | الأثر |
|---|---|---|
| H1 | **موديلين scikit-learn مدرّبين على بيانات مصطنعة** (`generate_synthetic_data.py`, `generate_readiness_dataset.py`) | أرقام بتبين "ذكاء اصطناعي" وهي معادلة متنكرة. خطر مصداقية لو انسأل "على شو دربتوه؟" |
| H2 | **4 تنفيذات Gemini منفصلة** (`gemini_client.php`, `assistant_chat.php`, `student_code_submit.php`, `plan_analyze_gemini.php`) | إعدادات مختلفة (موديل ثابت `gemini-2.5-flash` بمكان، احتياط `1.5` بمكان ثاني)، وإصلاحات retry/التصنيف ما بتوصل للكل |
| H3 | **مساران لتوليد Phase 3** (Architect/Ollama و Luma/Gemini) | صيانة مضاعفة، ونتائج مختلفة لنفس المشروع حسب أي زر انضغط |
| H4 | **تناقض الخصوصية مع التوثيق** | كود الطلاب ومادة الشركات بتروح لـ Gemini رغم إن التوثيق بيقول التقييم محلي |
| H5 | **coins حلول الكود على حكم LLM** و Judge0 بيفحص التشغيل بس | ممكن حل غلط بيشتغل ياخد coins |

### 🟡 متوسطة

| # | المشكلة |
|---|---|
| M1 | `llama3.2:3b` صغير على مهام ثقيلة (معمارية كاملة بمهلة 900 ث، تقارير، تقييم) |
| M2 | Gemini بدون وضع JSON (`responseMimeType`) وبدون `maxOutputTokens` |
| M3 | `ROLE_REQUIREMENTS` ثابتة بـ `semantic_matching_engine.py` (4 أدوار) مقابل `role_skills` بالـ DB |
| M4 | QPE: حقول `deep_score`/`neural_score` دايماً 0، وdocstring المدرّب بيقول شي مش صحيح |
| M5 | `agents.py` اسمها agents وهي wrappers |
| M6 | مسار ChromaDB نسبي (`./chroma_db`) |
| M7 | Level 2 أرضيات متساهلة (0 بتصير 45) |
| M8 | ما في نسخ مرقّمة للـ prompts ولا مجموعة اختبار لجودة المخرجات |
| M9 | مفتاح Gemini بالـ URL |

### ⚪ منخفضة (ديون تقنية وتوثيق)

| # | المشكلة |
|---|---|
| L1 | endpoints مش مستخدمة: `/phase2/grade_project`، `/phase2/review` (و prompt فيه مراجع لأدلة مش مبعوثة)، `/phase3/enrich_project` (migration بس)، `/phase2/grade` (المستدعي `phase2_submit.php` بدون واجهة)، `api/analyze_plan.php` |
| L2 | Mentor Chat كامل بس بدون واجهة |
| L3 | Rubric Engine (`rubric-engine/`) مصمم بإتقان بس **مش موصول** بأي API، وما في `AIProvider` منفذ (`UnavailableAIEvaluator`) |
| L4 | كود ميت بعد `return 410` بـ `company_ai_pipeline.php` |
| L5 | تعليقات مش مطابقة للكود: جدول إعادة المحاولة (التعليق 5→120ث، الكود `[5,10,15,20,30]`)، مهلة Luma (التعليق 120ث، الكود 240ث)، docstring `submission_gate` |
| L6 | `qoyne_chat.php` بيرجّع `debug_error` للمتصفح |
| L7 | ملف `.env.bak_before_c4` إضافي فيه أسرار |

---

## 14. ليش بنيناها هيك؟

> **"موثّق"** = مكتوب صراحة بالتوثيق أو بتعليقات الكود. **"مستنتج"** = تحليلي من شكل الكود.

| القرار | السبب | الإيجابيات | السلبيات | البدائل | مناسب؟ |
|---|---|---|---|---|---|
| **Ollama محلي للتوليد والتقييم** | **موثّق** (`ai-architecture.md`): خصوصية التسليمات + بدون تكلفة/حدود لكل طلب | خصوصية، تكلفة ثابتة | جودة 3B محدودة، بطء، وتشغيل يدوي | موديل محلي أكبر (7-8B)، أو سحابي مع اتفاقية بيانات | ✅ كمبدأ، 🟡 كحجم موديل |
| **Gemini لـ Luma والتحليلات** | **مستنتج**: جودة أعلى لمهام طويلة ومعقدة، وفي خطة مجانية | جودة، سياق كبير | خصوصية، حدود يومية، اعتماد على Google | Ollama بموديل أكبر لـ Luma | ✅ مع تسجيل الاستهلاك |
| **LLM بيشرح، الكود بيحسب** | **موثّق** بتعليقات `student_ai_pipeline.php` و `rank_aggregation.php` و D9 | قابل للتفسير، ثابت، ما بيخترع أرقام | أقل "سحر" بالعرض | ترك الـ LLM يقرر | ✅ **أفضل قرار بالنظام** |
| **RRF بدل أوزان مخترعة** | **موثّق**: ما في بيانات تاريخية تبرر الأوزان | صادق رياضياً | ما بيتعلم من النتائج | `learning-to-rank` لما تتوفر بيانات | ✅ |
| **11 agent بالترتيب بدل استدعاء واحد** | **موثّق** (Luma spec بالتعليقات) | جودة وتتبّع ومرونة بالفشل | تكلفة وبطء | 3-4 agents مدمجة | ✅ مع مراقبة |
| **Polling خطوة خطوة بدل job queue** | **موثّق** بـ `company_project_luma_run.php` | بسيط، تقدم مرئي، بدون بنية إضافية | بيعتمد على بقاء الصفحة مفتوحة (أو `luma_worker.php`) | Queue حقيقي (Redis/cron) | ✅ لحجم QOYN الحالي |
| **أدلة حتمية تسقّف علامة الموديل** | **موثّق** (Finding M10 + ai-architecture) | مقاومة للحقن والهلوسة | الأدلة نفسها سطحية (lint/HTTP) | test suites لكل مشروع | ✅ |
| **QOYNE: بحث كلمات بدل embeddings** | **موثّق** بـ `qoyne_retrieval.php` (كان شغال قبل) | بسيط، سريع، بدون خدمة إضافية | بيفشل بأسئلة بمعنى مختلف عن الكلمات | embeddings لما تكبر المعرفة | ✅ لـ 19 ملف |
| **QPE كمعادلة** | **مستنتج + موثّق بالكود** ("No fake deep-learning") | شفاف | الاسم بيوحي بأكثر | موديل متدرب على نتائج حقيقية | ✅ بشرط تسميته بصدق |
| **موديلات RandomForest على بيانات مصطنعة** | **مستنتج**: ما كان في بيانات حقيقية | — | بتقلّد معادلة، بتعطي ثقة زائفة | المعادلة مباشرة لحد ما تتجمع بيانات | 🔴 |
| **نسخ منفصلة من Gemini client** | **مستنتج**: ميزات انبنت بأوقات مختلفة (`gemini_client.php` بيقول إنه منسوخ من `assistant_chat.php`) | — | تكرار وتضارب | client واحد | 🔴 |

---

## 15. خارطة التحسين

### المرحلة 1 — إصلاحات حرجة (قبل أي ميزة جديدة)

1. **عزل Level 2 RAG**: أضف `where={"project_id": ...}` بـ `query_similar` (ومرّر المعرّف من `retrieval_agent`)، وثبّت مسار ChromaDB بمسار مطلق.
2. **`quiz_get.php`**: إما تنفّذ التوليد فعلاً عبر `qoyne_gemini_ask` مع تحقق من 8 أسئلة، أو توقف المسار. وأضف `require_login()`، ووحّد `video_id`/`quiz_id` مع `quiz.php`، وما تخزّن كويز فاضي بالـ cache.
3. **تسجيل الاستهلاك**: جدول `ai_usage_log` (الميزة، المزوّد، الموديل، tokens داخل/خارج، الزمن، النجاح، المستخدم). مصدره `usageMetadata` من Gemini و `prompt_eval_count`/`eval_count` من Ollama.
4. **Rate limit** على endpoints الـ AI عبر `lib/rate_limit.php` الموجود (Analyze، الشات، Discover، Luma run).
5. **صحّح الوصف**: سمِّ موديلات scikit-learn وQPE بأسمائها الحقيقية بالواجهة والعروض، أو استبدل موديلات البيانات المصطنعة بالمعادلة مباشرة.

### المرحلة 2 — تحسينات النسخة الجاية

1. **وحّد Gemini** على `lib/gemini_client.php` (انقل `assistant_chat.php`, `student_code_submit.php`, `plan_analyze_gemini.php`).
2. **اختر مسار Phase 3 واحد** (Luma على الأغلب) وخلّي القديم احتياطي أو احذفه.
3. **فعّل وضع JSON** بـ Gemini (`responseMimeType: application/json`) وحط `maxOutputTokens` لكل نوع استدعاء.
4. **Test cases حقيقية لمسائل الكود** عبر Judge0 (مقارنة `stdout` مع المتوقع) قبل ما ينصرف أي coin.
5. **قرّر بموضوع الخصوصية**: إما توثّق بصراحة إن كود الطلاب ومادة الشركات بتروح لـ Gemini، أو تنقل `student_code_submit` لـ Ollama.
6. **وصّل Mentor Chat بواجهة** أو احذفه.
7. **مجموعة تقييم صغيرة (golden set)**: 10-20 مشروع/تسليم بنتائج معروفة. شغّلها عند تغيير أي prompt أو موديل.
8. **مرحلة الـ README** بـ Phase 2: افصل نص الطالب بوسوم واضحة (`<student_notes>...</student_notes>`) مع تعليمات "بيانات فقط".

### المرحلة 3 — قدرات متقدمة (بس لما تتجمع بيانات حقيقية)

1. **تدريب QPE والجاهزية على نتائج حقيقية** (مثلاً: هل الطالب نجح بـ Phase 3؟ انتوظّف؟) بدل البيانات المصطنعة.
2. **embeddings لـ QOYNE** إذا كبرت قاعدة المعرفة فوق ~50 مستند أو بلّش البحث بالكلمات يفشل.
3. **موديل محلي أكبر** للتقييم إذا السيرفر بيسمح (مثلاً عائلة 7-8B)، مع مقارنة على الـ golden set قبل التبديل.
4. **تفعيل Rubric Engine** كبديل منظم للتقييم الحر، مع `AIProvider` حقيقي.

> **ما ننصح فيه:** إضافة agents جديدة أو frameworks مثل LangChain أو vector DB منفصلة بس عشان "تبيّن أقوى". المعمارية الحالية بسيطة ومفهومة، والمشاكل الحقيقية هي **القياس، والعزل، والتوحيد**.

---

## 16. دليل التعلّم للمؤسس

### 16.1 المستوى 1 — المفاهيم الأساسية

| المفهوم | ببساطة | تقنياً | مثال من QOYN | ليش مهم | شو لازم تفهم كمؤسس |
|---|---|---|---|---|---|
| **الذكاء الاصطناعي ≠ LLM** | الـ AI مظلة كبيرة، والـ LLM نوع واحد منه | ML كلاسيكي (RandomForest)، NLP (spaCy)، embeddings، LLMs | QOYN فيه الأربعة | عشان تحكي بدقة بالعروض | مش كل "AI" بـ QOYN هو ChatGPT-style |
| **حتمي مقابل احتمالي** | الحتمي نفس الدخل بيعطي نفس النتيجة دايماً؛ الـ LLM ممكن يختلف | `deterministic` vs `stochastic` | RRF حتمي، Gemini احتمالي | العلامات والفلوس لازم تكون حتمية قد ما فينا | **أقوى نقطة بيع**: "الـ AI بيشرح، القواعد بتقرر" |
| **Prompt** | الرسالة اللي بتعطيها للموديل | نص تعليمات + بيانات + شكل الإخراج | `qoyneP3_luma_build_agent_prompt` | جودة الـ prompt = جودة النتيجة | الـ prompts هي "كود" ولازم تنحفظ وتتراجع |
| **Hallucination** | الموديل بيخترع بثقة | توليد احتمالي بدون تثبيت بمصدر | "never invent" + `source_facts` | خطر على السمعة | أي رقم بيأثر على طالب لازم يجي من الكود |

### 16.2 المستوى 2 — كيف QOYN بيستخدم الـ AI

| المفهوم | ببساطة | تقنياً | مثال | ليش مهم | للمؤسس |
|---|---|---|---|---|---|
| **محلي مقابل سحابي** | على جهازنا أو عند شركة ثانية | Ollama vs Gemini API | التقييم محلي، Luma سحابي | خصوصية وتكلفة وجودة | لازم تعرف شو بيطلع من بيانات (القسم 12.2) |
| **Agent** | LLM بدور محدد | prompt متخصص + سياق محدد + مخرج منظم | 11 agent بـ Luma | بيفسّر جودة الـ Blueprint | Luma = تسلسل مدروس، مش agents بتفكر لحالها |
| **Orchestration** | مين بيشتغل إمتى | اعتماديات + توازي + أقفال | `qoyneP3_luma_ready_agents` | بيمنع الفوضى والتكرار | قصة الـ 238 استدعاء بتورجيك ليش مهم |
| **Structured Output** | نخلي الموديل يرجّع بيانات مرتبة | JSON + تحقق مفاتيح | الغلاف الموحد | بدونه ما بنقدر نحفظ أو نعرض | لو الـ JSON خرب، Luma بتصلّح مرة |
| **RAG** | نجيب معلومات ونحطها بالسؤال | retrieval + context injection | QOYNE Chat | بيقلل الاختراع | QOYNE بيجاوب من الـ 19 ملف بس، فحدّثها |

### 16.3 المستوى 3 — متقدم

| المفهوم | ببساطة | تقنياً | مثال | ليش مهم | للمؤسس |
|---|---|---|---|---|---|
| **Embeddings** | تحويل النص لأرقام بتمثل معناه | متّجه أبعاده ثابتة، والتشابه بـ cosine | MiniLM، nomic-embed-text | بحث بالمعنى | مفيد، بس بدون عزل بيسرّب (Level 2) |
| **Evidence-capped grading** | الأدلة بتسقّف رأي الموديل | `min(llm_score, caps)` | `phase2_submit_project.php` | مقاومة الغش | ميزة تنافسية حقيقية، احكي عنها |
| **Prompt Injection** | الطالب بيكتب تعليمات للموديل جوا تسليمه | تعليمات بالبيانات | تعليقات Finding M10 و H3 | ممكن يغيّر العلامة | اتصلّح بالسقوف، وما زال في مجال |
| **Retry & Backoff** | استنى وحاول مرة ثانية بذكاء | تصنيف الفشل + جدول انتظار + jitter | Luma | بيوفّر الحصة والفلوس | quota اليومي بيوقف Luma لحد ما يتجدد |
| **Model Drift / Versioning** | الموديل أو الـ prompt بيتغير فالنتائج بتتغير | تسجيل النسخ + golden set | غير موجود حالياً | ثبات العلامات عبر الزمن | لازم يتبنى قبل ما يكبر عدد المستخدمين |
| **Synthetic Data** | بيانات مصنوعة مش حقيقية | توليد عشوائي + label بمعادلة | `generate_readiness_dataset.py` | بيعطي ثقة زائفة | ما تعرضه كـ "ML متدرّب على طلاب" |

### 16.4 قاموس المصطلحات

| المصطلح | الشرح |
|---|---|
| `LLM` | Large Language Model: موديل لغوي كبير بيتوقع النص التالي |
| `Token` | وحدة النص اللي الموديل بيقرأها وبيدفع عليها |
| `Context Window` | أقصى عدد tokens الموديل بيشوفه مرة وحدة |
| `Prompt` | التعليمات والبيانات اللي بنبعثها للموديل |
| `System Prompt` | تعليمات الدور الثابتة (QOYN بيدمجها بنفس النص) |
| `Temperature` | درجة العشوائية بالإجابة |
| `top_p` | طريقة ثانية لتقليل العشوائية (QOYN: 0.9 بـ Ollama) |
| `Inference` | تشغيل الموديل لإنتاج جواب |
| `Latency` | الوقت لحد ما يوصل الجواب |
| `Structured Output` | إخراج منظم (JSON) |
| `JSON Mode` / `format: json` | تقييد الموديل يطلّع JSON صالح |
| `Function / Tool Calling` | الموديل بيطلب تشغيل أداة (غير مستخدم بـ QOYN) |
| `Agent` | LLM بدور ومهمة وشكل إخراج محدد |
| `Orchestrator` | الكود اللي بينظم تشغيل الـ agents |
| `Envelope` | الغلاف الموحد لمخرجات Luma |
| `Hallucination` | اختراع معلومة غير صحيحة |
| `Grounding` | ربط الإجابة بمصدر حقيقي |
| `RAG` | جلب معلومات وإضافتها للسؤال قبل التوليد |
| `Retrieval` | خطوة جلب المستندات المناسبة |
| `Chunking` | تقسيم المستندات لقطع (غير مطبق بـ QOYN) |
| `Embedding` | تمثيل رقمي لمعنى النص |
| `Vector Database` | قاعدة بيانات للـ embeddings (ChromaDB بـ QOYN) |
| `Cosine Similarity` | مقياس التشابه بين متّجهين (0 لـ 1 تقريباً) |
| `Similarity Search` | البحث عن الأقرب بالمعنى |
| `Ollama` | برنامج لتشغيل موديلات LLM محلياً |
| `Gemini` | موديلات Google السحابية |
| `Whisper` | موديل OpenAI لتحويل الصوت لنص |
| `spaCy` | مكتبة معالجة لغة طبيعية |
| `sentence-transformers` | مكتبة لتوليد embeddings للجمل |
| `RandomForest` | خوارزمية ML كلاسيكية من أشجار قرار |
| `Synthetic Data` | بيانات مصنوعة مش حقيقية |
| `RRF` | Reciprocal Rank Fusion: دمج عدة ترتيبات بترتيب واحد بدون أوزان |
| `Deterministic` | حتمي، نفس الدخل بيعطي نفس الخرج |
| `Evidence` | أدلة حقيقية من تشغيل وفحص الكود |
| `Static Analysis` | فحص الكود بدون تشغيله (`php -l`, `semgrep`) |
| `Smoke Test` | تشغيل سريع للتأكد إنه التطبيق بيقوم |
| `OCR` | قراءة نص من صورة |
| `Judge0` | خدمة لتشغيل الكود بأمان |
| `Prompt Injection` | محاولة التلاعب بالموديل عبر نص بالبيانات |
| `Rate Limit` | حد لعدد الطلبات |
| `Quota` | الحصة المسموحة (يومية/دقيقة) |
| `Backoff` / `Jitter` | الانتظار قبل إعادة المحاولة + عشوائية بسيطة عشان ما تتزامن الطلبات |
| `Idempotent` | تنفيذ نفس العملية مرتين ما بيغيّر شي إضافي |
| `Golden Set` | مجموعة اختبار بنتائج معروفة لقياس الجودة |
| `Fallback` | خطة بديلة لما الموديل يفشل |

---

## 17. التحقق النهائي

### 17.1 شو تأكدنا منه مباشرة من الكود

- ✅ كل الموديلات بالقسم 2: أسماءها وإعداداتها من سطور الكود المذكورة.
- ✅ أسماء الـ 11 agent واعتمادياتها ومفاتيح مخرجاتها من `lib/luma_agents.php`.
- ✅ سياسة إعادة المحاولة وثوابتها من `lib/luma_orchestrator.php`.
- ✅ مستدعيات كل endpoint بخدمة Python. انعمل بحث عن مسارات `"/phase2/..."` و `"/phase3/..."` بكل `api` و `lib` و `utbn-web/api`.
- ✅ ربط الواجهة بالـ endpoints. انعمل بحث بملفات `utbn-web` (`.php`, `.js`, `.html`) باستثناء `uploads/`.
- ✅ QPE: ما فيه أي استدعاء موديل، و `deep_score`/`neural_score` = 0.
- ✅ بيانات تدريب موديلات scikit-learn مصطنعة (من سكربتات التوليد والتدريب).
- ✅ `quiz_get.php`: `generate_questions_en` بيرجّع `questions: []`، وما في `require_login`.
- ✅ `vector_store.query_similar` بدون فلتر.
- ✅ ما في تسجيل tokens، وما في rate limiting على endpoints الـ AI.

### 17.2 شو ما قدرنا نتأكد منه

| البند | السبب |
|---|---|
| **اسم موديل Gemini الفعلي** | بيعتمد على `GEMINI_MODEL` بالـ `.env` (ما طبعنا قيمها) أو `ListModels` وقت التشغيل |
| هل `llama3.2:3b` و `nomic-embed-text` منزّلين فعلاً على Ollama | ما شغّلنا الخدمات (توثيق فقط) |
| هل Playwright و Tesseract و semgrep منصّبين بالسيرفر | `grader_v2.py` بيتخطاهم بصمت لو مش موجودين |
| حدود خطة Gemini الحالية (مجانية/مدفوعة) | مش بالكود |
| زمن وتكلفة فعلية لأي استدعاء | ما في قياس بالنظام |
| تفاصيل prompts `/phase3/roles` و `/phase3/architect` و `/phase3/task_relevance` و `/phase3/final_report` و `path_discovery` و تحليل الشركة سطر بسطر | تم التأكد من وجودها ومزوّدها ومستدعيها وإعداداتها، بس ما انعرض نصها كامل هون لأنه طويل جداً. هي بنفس أنماط القسم 9 |
| ملفات `utbn-backend/uploads/` و `utbn-web/uploads/` | فيها نسخ قديمة من ملفات (مثلاً `assistant_chat.php` داخل تسليمات طلاب). تم استبعادها لأنها مش كود التطبيق الحي |
| هل `phase2_submit.php` أو `mentor_chat.php` بتنستدعى من أداة خارجية أو تطبيق موبايل | ما لقينا مستدعي بـ `utbn-web`، فاعتبرناهم ⚪ |

### 17.3 الملفات الأساسية اللي انفحصت

`utbn-backend/lib/`: `gemini_client.php`, `luma_agents.php`, `luma_orchestrator.php`, `luma_blueprint_compiler.php`, `luma_convert.php`, `student_ai_pipeline.php`, `ai_pipeline_helpers.php`, `company_ai_pipeline.php`, `company_opportunity_ai_analysis.php`, `company_profile_ai_extraction.php`, `company_profile_pdf_extraction.php`, `path_discovery.php`, `rank_aggregation.php`, `skill_fit.php`, `company_student_fit.php`, `student_company_fit.php`, `opportunity_matching.php`, `evidence_redaction.php`, `phase3_grade_pipeline.php`, `phase3_report_pipeline.php`, `qoyne_retrieval.php`, `qoyne_knowledge.php`, `service_urls.php`, `rate_limit.php`, `phase3_role_keys.php`

`utbn-backend/api/`: `qpe_analyze.php`, `qpe_train_*.py`, `quiz_get.php`, `assistant_chat.php`, `student_code_submit.php`, `judge0_run.php`, `ai/plan_analyze.php`, `ai/plan_analyze_gemini.php`, `analyze_plan.php`, `student_recommendations_analyze.php`, `phase2_submit_project.php`, `company_refresh_worker.php`, `company_career_path_match.php`, `phase3/company_project_luma_run.php`, `phase3/company_project_source_upload.php`, `phase3/architect.php`, `phase3/finalize.php`, `phase3/task_submit.php`, `phase3/match.php`، وغيرها (بالبحث)

`utbn-backend/ai-service/`: `app.py` (كل الـ endpoints)، `agents.py`, `vector_store.py`, `grader_v2.py`, `train_model.py`, `train_readiness_model.py`, `generate_readiness_dataset.py`, `generate_synthetic_data.py`, `services/{mentor_engine, semantic_matching_engine, matching_engine, cv_engine, project_engine, readiness_engine, skill_gap_engine, recommender_engine}.py`

`utbn-backend/`: `config/openai.php`, `.env` (أسماء المفاتيح فقط)، `rubric-engine/` (البنية + `UnavailableAIEvaluator.php`)، `docs/architecture/ai-architecture.md`، `knowledge/` (19 ملف)

`utbn-web/`: `api/qoyne_chat.php`, `api/phase3_level2/{generate,submit}.php`, `company_phase3.php`, `my_project.php`, `my_capstone.php`, `qpe.php`, `quiz.php`, `dashboard.js`, `upload_plan.php`, `assets/js/{assistant, qoyne-chat, ai_plan, home, job_simulator, phase3_ai_tools}.js`

---

*انكتب هاد الدليل كتوثيق فقط، وما انعدّل أي كود بالتطبيق.*
