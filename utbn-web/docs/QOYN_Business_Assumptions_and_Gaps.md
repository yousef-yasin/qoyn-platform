# QOYN — Business Assumptions and Gaps

Companion to `QOYN_Complete_Financial_Model.xlsx` and `QOYN_Complete_Business_Financial_Study.pdf` (prepared 13 Nov 2026).

Every value below is read from the workbook's **Assumptions** sheet. Type legend: **Published** = official public price page (date recorded) · **Measured** = taken from QOYN code or development data · **User** = given by the founders · **Estimate** = planning estimate, not a quote · **Recommendation** = proposed price/limit from this study.

> No customers, revenue, conversion rates or AI token usage have been measured in production. All forecast outputs are estimates.

## 1. All assumptions

### 1. Currency & AI provider pricing

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| USD → JOD | 0.709 | 0.709 | 0.709 | JOD per USD | Published | High | Central Bank of Jordan homepage, 12 Nov 2026: 708–710 fils per USD (midpoint) |
| EUR → JOD | 0.786 | 0.786 | 0.786 | JOD per EUR | Published | High | Central Bank of Jordan homepage, 12 Nov 2026: 783.4–788.24 fils per EUR (midpoint) |
| Gemini 3.8 Flash input price | 1.5 | 1.5 | 1.5 | USD / 1M tokens | Published | High | ai.google.dev/gemini-api/docs/pricing (read 12 Nov 2026), Standard paid tier, rate from 1 Jan 2027 ($0.75 until 31 Dec 2026) |
| Gemini 3.8 Flash output price (incl. thinking) | 7.5 | 7.5 | 7.5 | USD / 1M tokens | Published | High | Same page; rate from 1 Jan 2027 ($3.75 until 31 Dec 2026) |

### 2. Recommended prices (used in forecast; prices exclude 16% GST)

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| Single Course price | 15 | 15 | 15 | JOD / purchase | Recommendation | Medium | See Pricing sheet; benchmark Coursera individual course $20/month (≈14 JOD) |
| Career Path — Small (4 courses) price | 49 | 49 | 49 | JOD / path | Recommendation | Medium | See Pricing sheet |
| Career Path — Standard (6 courses) price | 69 | 69 | 69 | JOD / path | Recommendation | Medium | See Pricing sheet |
| Career Path — Large (8 courses) price | 89 | 89 | 89 | JOD / path | Recommendation | Medium | See Pricing sheet |
| Company Starter — annual price | 600 | 600 | 600 | JOD / year | Recommendation | Medium | See Pricing sheet |
| Company Growth — annual price | 1,200 | 1,200 | 1,200 | JOD / year | Recommendation | Medium | See Pricing sheet |
| Company Pro — annual price | 2,400 | 2,400 | 2,400 | JOD / year | Recommendation | Medium | See Pricing sheet |
| Monthly-billing premium over annual/12 | 15.0% | 15.0% | 15.0% | % | Recommendation | Medium | Standard SaaS practice; editable |

### 3. Students & purchases (scenario-specific)

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| New active students in Month 1 | 80 | 150 | 250 | students | Estimate | Low | No traction data exists; ramps linearly to Month 12 |
| New active students in Month 12 | 250 | 500 | 1,000 | students | Estimate | Low | Linear ramp from Month 1 |
| Monthly churn of active students | 15.0% | 10.0% | 8.0% | % / month | Estimate | Low | No retention data |
| Active students buying a Single Course each month | 4.0% | 6.0% | 8.0% | % of active | Estimate | Low | No conversion data; not every student buys |
| Active students buying a Career Path each month | 1.0% | 1.5% | 2.0% | % of active | Estimate | Low | No conversion data |
| Refund rate on student purchases | 7.0% | 5.0% | 4.0% | % of student revenue | Estimate | Low | Allowance; Coursera offers 14-day money-back |
| Career Path mix — Small | 40.0% | 30.0% | 25.0% | % of paths | Estimate | Low |  |
| Career Path mix — Standard | 45.0% | 50.0% | 50.0% | % of paths | Estimate | Low |  |
| Career Path mix — Large (= 1 − Small − Standard) | 15.0% | 20.0% | 25.0% | % of paths | Formula |  |  |
| Courses in a Small path | 4 | 4 | 4 | courses | Measured | Medium | Published paths in DB snapshot have 4, 6, 7, 6 courses (avg 5.75) |
| Courses in a Standard path | 6 | 6 | 6 | courses | Measured | Medium | Same snapshot |
| Courses in a Large path | 8 | 8 | 8 | courses | Estimate | Medium | Upper bound above measured max (7) |

### 4. Free-feature AI usage per student (Gemini)

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| Chat/assistant messages per active student per month | 8 | 8 | 8 | messages | Estimate | Low | QOYNE chat + index assistant are free features |
| Analyze runs per new student | 1.3 | 1.3 | 1.3 | runs | Estimate | Low | Analyze = 2 Gemini calls (student_ai_pipeline.php) |
| Discover Path runs per new student | 1 | 1 | 1 | runs | Estimate | Low | 1 Gemini call (path_discovery.php) |
| Study-plan uploads per new student | 0.2 | 0.2 | 0.2 | uploads | Estimate | Low | Gemini Vision (plan_analyze_gemini.php) |
| Code submissions judged per course enrollment | 15 | 15 | 15 | submissions | Estimate | Low | 1 Gemini judge call each + Judge0 run (student_code_submit.php) |

### 5. Course content & delivery

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| Lecture videos per course | 12 | 12 | 12 | videos | Estimate | Low | Dev DB has 1–5 videos per playlist (test data) |
| Average video size | 60 | 60 | 60 | MB / video | Estimate | Low | Measured dev average 22.1 MB (71 files); production 720p ~10 min assumed larger |
| Views per lecture per enrolled student | 1.5 | 1.5 | 1.5 | × | Estimate | Low | Includes rewatching |
| Video storage price (Bunny Stream) | 0.01 | 0.01 | 0.01 | USD / GB-month | Published | Medium | bunny.net/pricing/stream 'from $0.01/GB' (13 Nov 2026); regional rates not shown |
| Video delivery price (Bunny Stream) | 0.005 | 0.005 | 0.005 | USD / GB | Published | Medium | bunny.net/pricing/stream 'from $0.005/GB'; encoding free |
| Object storage for submissions (Cloudflare R2) | 0.015 | 0.015 | 0.015 | USD / GB-month | Published | High | developers.cloudflare.com/r2/pricing (updated 30 Oct 2026); egress free |
| Storage per Phase 2 submission | 50 | 50 | 50 | MB | Measured | Medium | Dev disk: 53 submissions = 2.64 GB (zip + unzipped) |
| Storage per Phase 3 task submission | 15 | 15 | 15 | MB | Measured | Medium | Dev disk: 24 zips avg 15.1 MB |
| Production cost per new course (one-time) | 250 | 250 | 250 | JOD / course | Estimate | Low | Requires instructor/editor quotes; partner-supplied courses would cost QOYN 0 |
| Courses produced at launch (Month 1) | 10 | 12 | 16 | courses | Estimate | Low | 4 published paths reuse shared courses |
| New courses produced per month | 0.5 | 1 | 2 | courses / month | Estimate | Low |  |
| Course maintenance per year | 10.0% | 10.0% | 10.0% | % of production cost | Estimate | Low | Updates/re-recording |

### 6. Payments, support, refunds

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| Payment gateway fee | 3.0% | 3.0% | 3.0% | % of transaction | Estimate | Low | Jordan rates NOT published by PayTabs/HyperPay — requires quote |
| Payment gateway fixed fee | 0.15 | 0.15 | 0.15 | JOD / transaction | Estimate | Low | Requires quote |
| Support staff cost | 4 | 4 | 4 | JOD / hour | Estimate | Low | Part-time junior support, fully loaded |
| Support tickets per course purchase | 0.08 | 0.08 | 0.08 | tickets | Estimate | Low |  |
| Support tickets per Career Path purchase | 0.3 | 0.3 | 0.3 | tickets | Estimate | Low |  |
| Minutes per support ticket | 20 | 20 | 20 | minutes | Estimate | Low |  |

### 7. Companies (scenario-specific)

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| Company tier mix — Starter | 50.0% | 40.0% | 30.0% | % of signings | Estimate | Low |  |
| Company tier mix — Growth | 40.0% | 45.0% | 50.0% | % of signings | Estimate | Low |  |
| Company tier mix — Pro (= 1 − Starter − Growth) | 10.0% | 15.0% | 20.0% | % of signings | Formula |  |  |
| Companies choosing monthly billing | 30.0% | 30.0% | 30.0% | % of signings | Estimate | Low | Rest prepay annually |
| Monthly churn — monthly-billing companies | 7.0% | 5.0% | 4.0% | % / month | Estimate | Low | Annual prepaid companies cannot churn within the year |
| Annual renewal rate (Year 2, informational) | 70.0% | 80.0% | 85.0% | % | Estimate | Low | Affects Year 2 only |
| Luma projects per year — Starter (limit) | 2 | 2 | 2 | projects | Recommendation | Medium | Usage limit per tier |
| Luma projects per year — Growth (limit) | 6 | 6 | 6 | projects | Recommendation | Medium |  |
| Luma projects per year — Pro (limit) | 12 | 12 | 12 | projects | Recommendation | Medium |  |
| Share of tier limit actually used | 60.0% | 75.0% | 90.0% | % | Estimate | Low |  |
| Luma re-runs (revisions) per project | 0.5 | 0.5 | 0.5 | runs | Estimate | Low | Each re-run = full 11-agent run |
| Phase 3 tasks per project | 20 | 20 | 20 | tasks | Measured | Medium | Dev DB: 20 phase3_tasks for 1 team |
| Submissions per task (incl. resubmits) | 1.5 | 1.5 | 1.5 | submissions | Estimate | Low |  |
| Support hours / month — Starter | 0.5 | 0.5 | 0.5 | hours | Estimate | Low |  |
| Support hours / month — Growth | 1 | 1 | 1 | hours | Estimate | Low |  |
| Support hours / month — Pro | 2 | 2 | 2 | hours | Estimate | Low |  |
| Onboarding hours per new company | 3 | 3 | 3 | hours | Estimate | Low | One-time per company |

### 8. Infrastructure & local AI

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| App server (PHP, MySQL, Judge0, workers) | 30.49 | 59.49 | 59.49 | EUR / month | Published | Medium | Hetzner CPX42 8 vCPU/16 GB HEL1 (Cons: CPX32 4 vCPU/8 GB EUR 30.49); page shows 'currently unavailable' |
| Local AI server (Ollama, SBERT, spaCy, ChromaDB) | 117.99 | 117.99 | 117.99 | EUR / month | Published | Medium | Hetzner CCX33 dedicated 8 vCPU/32 GB HEL1 |
| Server backups | 20.0% | 20.0% | 20.0% | % of server price | Estimate | Medium | Hetzner backup % not shown on page ('from EUR 1.098') — verify |
| Usable AI-server utilisation | 40.0% | 40.0% | 40.0% | % of month | Estimate | Low | Headroom for peaks; CPU inference of llama3.2:3b |
| Ollama minutes — Phase 2 project generation | 3 | 3 | 3 | minutes / job | Estimate | Low | CPU llama3.2:3b, format=json |
| Ollama minutes — Phase 2 grading (+lint/semgrep/sandbox) | 4 | 4 | 4 | minutes / job | Estimate | Low |  |
| Phase 2 submissions per path student | 2 | 2 | 2 | submissions | Estimate | Low |  |
| Ollama minutes — Level 2 RAG (generate + submit) | 6 | 6 | 6 | minutes / student | Estimate | Low | nomic-embed-text + ChromaDB + Ollama |
| Ollama minutes — Phase 3 task grading | 3 | 3 | 3 | minutes / submission | Estimate | Low |  |
| Ollama minutes — Phase 3 final report | 4 | 4 | 4 | minutes / project | Measured | Medium | Observed ~4 min synchronous call in development |

### 9. Operating expenses (monthly unless stated)

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| Marketing & customer acquisition | 300 | 500 | 900 | JOD / month | Estimate | Low |  |
| Legal, accounting & administration | 150 | 150 | 150 | JOD / month | Estimate | Low | Requires accountant quote |
| Domain name | 15 | 15 | 15 | JOD / year | Estimate | Medium | SSL via Let's Encrypt = 0 |
| E-mail / SMTP service | 5 | 5 | 5 | JOD / month | Estimate | Low | lib/mailer.php uses SMTP (provider not configured) |
| Monitoring & logging | 10 | 10 | 10 | JOD / month | Estimate | Low | None found in code |
| Software subscriptions | 15 | 15 | 15 | JOD / month | Estimate | Low | GitHub org assumed free tier — verify |
| Technical maintenance (contractor time) | 50 | 50 | 50 | JOD / month | Estimate | Low |  |
| Founder / team salaries | 0 | 0 | 0 | JOD / month | User | High | Founders unpaid during launch (founders' assumption) |
| Paid team cost for sustainability test (not in forecast) | 2,400 | 2,400 | 2,400 | JOD / month | Estimate | Low | e.g. 3 people × 800 JOD |
| One-time: company registration & legal setup | 500 | 500 | 500 | JOD | Estimate | Low | Requires quote |
| One-time: payment-gateway onboarding & checkout build | 300 | 300 | 300 | JOD | Estimate | Low | No checkout exists in code today |
| Income tax on annual profit (indicative) | 20.0% | 20.0% | 20.0% | % | Estimate | Low | Verify with a Jordanian accountant; GST (16%) is pass-through and excluded |
| Opening cash | 0 | 0 | 0 | JOD | Estimate | Medium | No funding assumed |
| Fixed-cost allocation — Courses | 35.0% | 35.0% | 35.0% | % | Estimate | Low | For fully-loaded pricing only |
| Fixed-cost allocation — Career Paths | 25.0% | 25.0% | 25.0% | % | Estimate | Low |  |
| Fixed-cost allocation — Companies (= remainder) | 40.0% | 40.0% | 40.0% |  |  |  |  |

### 10. Luma token model (per project; code-derived + estimates)

| Assumption | Conservative | Base | Optimistic | Unit | Type | Confidence | Source / method |
|---|---|---|---|---|---|---|---|
| Fixed prompt characters, all 11 agents | 43,617 | 43,617 | 43,617 | chars | Measured | High | qoyneP3_luma_build_agent_prompt() with empty brief, summed |
| Dependency embeds per run | 33 | 33 | 33 | embeds | Measured | High | qoyneP3_luma_agent_context_deps() |
| Company source text per prompt | 12,000 | 12,000 | 12,000 | chars | Measured cap | Medium | Truncated at 12,000 chars in code |
| Characters per token | 4 | 4 | 4 | chars | Estimate | Medium |  |
| Visible output tokens per agent | 2,500 | 2,500 | 2,500 | tokens | Estimate | Low | No token logging |
| Thinking tokens per agent | 1,500 | 1,500 | 1,500 | tokens | Estimate | Low | No thinkingConfig in code |
| Share of envelope embedded as context | 85.0% | 85.0% | 85.0% | % | Estimate | Medium |  |
| Repair / billable retry overhead | 10.0% | 10.0% | 10.0% | % | Estimate | Low |  |

### Company signings schedule (new companies per month)

| Scenario | M1 | M2 | M3 | M4 | M5 | M6 | M7 | M8 | M9 | M10 | M11 | M12 | Total |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Conservative | 0 | 1 | 0 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 10 |
| Base | 1 | 1 | 1 | 1 | 2 | 2 | 2 | 2 | 2 | 2 | 2 | 2 | 20 |
| Optimistic | 2 | 2 | 2 | 2 | 3 | 3 | 3 | 3 | 3 | 3 | 3 | 3 | 32 |

### Modelling conventions

- Prices exclude Jordan's 16% general sales tax (pass-through). Income tax is applied only to positive annual profit, at an indicative rate.
- Annual company subscriptions: cash is collected 100% at signing and recognised 1/12 per month from the signing month. The unearned part is **deferred revenue** (a liability).
- Single Courses and Career Paths are recognised at purchase; refunds reduce revenue and cash, and payment fees are not returned.
- Phase 3 task grading and final reports are charged to the **company** (project owner), not to the Career Path, so they are not double counted.
- Course production is expensed when produced (launch catalogue in Month 1). For fully-loaded pricing it is amortised over Year-1 enrolments.
- AI servers are a semi-fixed cost: servers needed = MAX(1, ROUNDUP(Ollama minutes ÷ usable minutes per server)).
- Forecast volumes are expected values (fractions allowed). There is no price elasticity: changing a price does not change volumes.
- Sensitivity impacts are exact for this linear model; the combined downside is the sum of the individual effects.

## 2. Missing data

| Missing data | Why it matters | Current treatment |
|---|---|---|
| Real student traffic, sign-ups, active users, churn | Drives all student revenue (≈72% of Base revenue) | Scenario estimates |
| Purchase conversion rates (course, path) | Largest profit sensitivity (−50% purchases removes ≈75% of Base profit) | Scenario estimates |
| Willingness to pay / price elasticity in Jordan | Determines whether 15 / 69 JOD maximise profit | Volumes held constant across price options |
| Company pipeline, close rates, tier mix, renewal | Company revenue and deferred cash | Scenario estimates; renewal only informational |
| Gemini token usage per call | AI cost accuracy | Estimated from code-derived prompt sizes |
| Ollama job durations in production | AI server count | Estimates (final report ~4 min observed in dev) |
| Production video sizes and durations | CDN and storage | 60 MB per lecture (dev files average 22.1 MB; `duration_seconds` mostly empty) |
| Support ticket volume and handling time | Support cost | Estimates |
| Refund rate | Revenue and cash | 4–7% allowance |
| Actual content strategy (in-house vs partner vs YouTube) | Course production cost (≈26% of Base Year-1 costs) | 250 JOD per course estimate |
| Live database figures | Current catalogue and usage | Used the latest SQL dump (`utbn_db (67).sql`, generated 11 Apr 2026); live MySQL was not running |

## 3. Estimates that need vendor quotes

| Item | Value used | What to obtain |
|---|---|---|
| Payment gateway (Jordan) | 3% + 0.15 JOD per transaction; 300 JOD onboarding | Written quotes from PayTabs, HyperPay and local acquirers (published pages show no Jordan rates) |
| Hetzner servers | CPX42 EUR 59.49, CCX33 EUR 117.99 (HEL1) | Confirm availability (page showed "currently unavailable") and the backup price (% not shown) |
| Bunny Stream | $0.01/GB storage, $0.005/GB delivery ("from" prices) | Middle East delivery rates and volume tiers |
| Course production | 250 JOD per course | Instructor, editor and studio quotes per course format |
| Legal, accounting, registration | 150 JOD/month; 500 JOD one-time | Accountant and lawyer quotes; confirm income-tax rate and GST registration |
| E-mail / SMTP, monitoring, software | 5 / 10 / 15 JOD per month | Provider plans (transactional e-mail, uptime/error monitoring) |
| GitHub organisation plan | Assumed free | Confirm plan limits for the GitHub App with private student repos |
| Marketing | 300 / 500 / 900 JOD per month | Channel plan with cost-per-lead benchmarks |

## 4. Technical features that could not be fully verified

- **Which Gemini model actually answers.** `.env` forces `gemini-3.8-flash`, but `gemini_client.php` falls back to auto-discovery on model errors (the cached fallback seen is `gemini-2.5-flash`). Only request logs can confirm it.
- **The study-plan analyser** is hard-coded to `gemini-2.5-flash`. Google's page says requests to that model are rerouted from 1 Dec 2026 (target model not verified). It is priced at the 3.8 Flash rate.
- **Ollama models pulled** on the production machine, CPU vs GPU, and real job durations.
- **Judge0 availability.** It defaults to `http://localhost:2358` (`JUDGE0_URL` is not set in `.env`); a Docker deployment is assumed.
- **SMTP provider.** `lib/mailer.php` needs the SMTP_* settings filled in; deliverability is untested.
- **Backups and monitoring.** No code found; the infrastructure level could not be inspected.
- **OCR evidence in Phase 2 grading** is inactive (playwright, pytesseract and Pillow are missing in `ai-service/.venv`).
- **Not connected to any page:** AI Mentor, `/predict_level` RandomForest, the Python skill-gap/recommender (also needs `pymysql`), the OpenAI plan analyser and `/phase3/enrich_project`. They cost nothing today, but would add cost if connected.
- **Video hosting.** Uploaded partner videos are served from local `uploads/`, with no CDN or transcoding; YouTube-embedded content costs nothing to host.
- **Monetisation.** There is no payment, price, entitlement, purchase-record or refund code. `subscription_start.php` is admin-only and `subscription_status.php` always returns `active=false`.
- **Company usage limits** (Luma projects per tier) are not enforced anywhere in code.

## 5. Recommended measurements to add to the platform

1. **AI token ledger.** For every Gemini call, store `usageMetadata` (prompt, candidates and thinking token counts) with the feature, user or company, model and latency.
2. **Local AI job log.** Record Ollama job type, duration, queue wait, failures and server, to size AI servers from real demand.
3. **Commerce events.** Record checkout started, payment succeeded or failed, gateway fee, refund and invoice number (GST).
4. **Funnel and retention.** Track visits → sign-ups → Analyze → first purchase → path purchase, plus monthly active students and cohort churn.
5. **Company usage metering.** Count Luma runs, re-runs, repair calls, projects, tasks graded and support hours per company, against the tier limit.
6. **Content metrics.** Track video duration, file size, CDN bandwidth per course and completion rate.
7. **Support desk.** Record tickets per customer type and handling time.
8. **Monthly model refresh.** Replace the estimates in the Assumptions sheet with measured values every month.
