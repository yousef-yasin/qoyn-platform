<?php
require_once __DIR__ . "/../utbn-backend/api/session_bootstrap.php";

if (
  !isset($_SESSION["user_id"]) ||
  !isset($_SESSION["role"]) ||
  $_SESSION["role"] !== "student"
) {
  header("Location: login.html");
  exit;
}

$user_id = (int)$_SESSION["user_id"];
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title data-i18n="phase3_my_tasks_page_title">Phase 3 - My Tasks</title>
  <link rel="stylesheet" href="assets/css/style.css"/>
  <script src="assets/js/i18n.js"></script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800;900&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

  <style>
    :root{--navy:#072b61;--yellow:#ffc247;--bg:#f5f7fb;--text:#091d3a;--muted:#64748b;--line:#dfe7f2;--shadow:0 18px 45px rgba(7,43,97,.10);--container:1280px}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font-family:"Poppins",system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;direction:ltr;text-align:left;overflow-x:hidden}h1,h2,h3,h4,b,.btn,.qoyn-logo{font-family:"Montserrat",sans-serif}a{text-decoration:none}
    .qoyn-topbar{position:sticky;top:0;z-index:9999;width:100%;background:#fff;border-bottom:1px solid rgba(7,43,97,.08);box-shadow:0 10px 24px rgba(7,43,97,.06)}.qoyn-topbar-inner{width:100%;min-height:92px;padding:0 34px;display:flex;align-items:center;justify-content:space-between;gap:18px}.qoyn-logo{color:var(--navy);font-size:36px;font-weight:900;letter-spacing:-1px;text-decoration:none;line-height:1}.qoyn-right{display:flex;align-items:center;gap:16px;margin-left:auto}.topbar-logo{height:62px;width:auto;display:block;object-fit:contain}.qoyn-link,.lang-trigger{min-height:46px;display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:0 22px;border-radius:999px;border:1px solid rgba(7,43,97,.12);background:#fff;color:#14213d;font-size:16px;font-weight:600;font-family:"Poppins",sans-serif;box-shadow:0 8px 22px rgba(7,43,97,.05);cursor:pointer;transition:.22s ease;white-space:nowrap}.qoyn-link:hover,.lang-trigger:hover{transform:translateY(-2px);box-shadow:0 14px 28px rgba(7,43,97,.11);color:var(--navy)}.qoyn-link.nav-pill[data-i18n="HOME"]{background:var(--navy);color:#fff;border-color:var(--navy);box-shadow:0 12px 26px rgba(7,43,97,.22)}.qoyn-link.nav-pill[data-i18n="HOME"]::before{content:"⌂";font-size:20px}.qoyn-link[href*="student_chat"]::before{content:"◯";font-size:18px}.qoyn-link[data-i18n="back"]::before{content:"‹";font-size:30px;font-weight:400;line-height:0}.qoyn-link.logout::before{content:"⇱";font-size:19px}.qoyn-link.logout:hover{background:var(--navy);color:#fff;border-color:var(--navy)}.lang-dropdown{position:relative;display:inline-flex;align-items:center}.lang-trigger{border:none;box-shadow:none;padding:0 10px;background:transparent;min-height:40px}.lang-arrow{font-size:10px;transition:.2s ease}.lang-dropdown.open .lang-arrow{transform:rotate(180deg)}.lang-menu{position:absolute;top:calc(100% + 12px);left:0;display:none;min-width:170px;padding:8px;background:#fff;border:1px solid rgba(7,43,97,.08);border-radius:18px;box-shadow:0 20px 40px rgba(7,43,97,.12)}.lang-dropdown.open .lang-menu{display:flex;flex-direction:column;gap:6px}.lang-option{border:0;background:transparent;color:#14213d;font-weight:600;font-size:14px;font-family:"Poppins",sans-serif;padding:10px 14px;border-radius:999px;text-align:left;cursor:pointer;transition:.2s ease}.lang-option:hover,.lang-option.active{background:var(--navy);color:#fff}
    .phase3-hero{position:relative;min-height:720px;background:#fff;overflow:hidden}.phase3-hero::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 6% 14%, rgba(238,244,255,.9) 0 130px, transparent 132px),radial-gradient(circle at 52% 18%, rgba(238,244,255,.75) 0 48px, transparent 50px),radial-gradient(circle at 64% 48%, rgba(7,43,97,.05) 0 180px, transparent 182px);pointer-events:none}.phase3-hero::after{content:"";position:absolute;right:-90px;top:-22px;width:700px;height:565px;background:var(--navy);border-bottom-left-radius:70% 58%;border-top-left-radius:38% 45%;z-index:1}.phase3-hero .container{max-width:var(--container);margin:0 auto;padding:56px 34px 84px;position:relative;z-index:3}.phase3-frame{display:grid;grid-template-columns:1fr 590px;align-items:center;gap:40px;min-height:560px;position:relative}.phase3-center{max-width:610px;position:relative;z-index:4;padding-top:20px}.save-badge{display:inline-flex;align-items:center;gap:8px;height:38px;padding:0 16px;border:1px solid rgba(255,194,71,.65);border-radius:999px;color:#4b6694;background:#fff;font-weight:700;margin-bottom:38px;box-shadow:0 8px 20px rgba(7,43,97,.05)}.save-badge::before{content:"★";color:var(--yellow)}.phase3-title{margin:0 0 28px;font-size:60px;line-height:1.04;letter-spacing:-2px;font-weight:900;color:var(--navy)}.phase3-title .navy{display:block;color:#ffbc29}.phase3-desc{margin:0;max-width:650px;color:#263448;font-size:16px;line-height:1.85;font-weight:500}.title-underline{width:74px;height:6px;border-radius:999px;background:linear-gradient(90deg,var(--yellow) 0 72%, var(--navy) 72% 88%, transparent 88%);margin:-14px 0 28px}.hero-visual{position:relative;min-height:560px;display:flex;align-items:flex-end;justify-content:center;z-index:4}.hero-visual::before{content:"";position:absolute;inset:auto -60px 88px 18px;height:420px;border:2px solid rgba(255,194,71,.78);border-left-color:transparent;border-bottom-color:transparent;border-radius:50%;transform:rotate(-12deg);z-index:2}.hero-visual::after{content:"🚀";position:absolute;right:46px;top:126px;color:#ffc247;font-size:48px;z-index:4}.hero-effects{position:absolute;inset:0;z-index:3;pointer-events:none;background-image:radial-gradient(rgba(255,194,71,.95) 2px, transparent 2px);background-size:34px 34px;background-position:445px 190px;opacity:.75}.hero-effects span{display:none}.hero-image-wrap{position:relative;z-index:5;width:610px;height:570px;display:flex;align-items:flex-end;justify-content:center;margin:0 -20px 0 auto;overflow:visible}.hero-image-wrap img{display:block;width:640px;max-width:none;height:auto;object-fit:contain;filter:drop-shadow(0 22px 34px rgba(0,0,0,.22))}
    .wrap{max-width:var(--container);margin:-40px auto 0;padding:0 34px 64px;position:relative;z-index:6;direction:ltr}.card{background:transparent;border:0;box-shadow:none;border-radius:0;padding:0}.card-intro{display:none}.muted{color:var(--muted)}.small{font-size:13px}.hr{display:none}#tasksBox{min-height:80px}.loading-center,.empty-center{text-align:center;background:#fff;border:1px solid var(--line);border-radius:22px;padding:30px;box-shadow:var(--shadow)}.task{margin:0 0 46px;background:transparent;border:0;padding:0;box-shadow:none}.task-layout{display:grid;grid-template-columns:minmax(420px, 545px) 1fr;gap:24px;align-items:stretch;margin-bottom:52px}.task-panel{background:#fff;border:1px solid rgba(7,43,97,.08);border-radius:22px;box-shadow:0 18px 45px rgba(7,43,97,.10);overflow:hidden;position:relative}.task-panel:first-child{border-left:24px solid var(--navy)}.task-panel-head{padding:36px 34px 16px 92px;color:var(--navy);font-family:"Montserrat",sans-serif;font-weight:800;font-size:22px;line-height:1.3;position:relative;background:#fff}.task-panel-head::before{content:"";position:absolute;left:22px;top:34px;width:58px;height:58px;border-radius:50%;background:var(--navy)}.task-panel-head::after{content:"▦";position:absolute;left:40px;top:47px;color:#ffc247;font-size:27px;z-index:1}.task-panel:nth-child(2) .task-panel-head::after{content:"▥";color:#fff}.task-panel-body{padding:0 34px 34px;background:#fff;display:flex;flex-direction:column;gap:16px;min-height:320px}.task-line{font-size:15px;line-height:1.75;color:#202b3c;word-break:break-word}.task-line b{color:#121c31;font-weight:800}.task-group{display:grid;grid-template-columns:130px 1fr;align-items:start;gap:12px;margin-top:4px}.task-group .small{margin-top:7px;font-size:16px;color:#222;font-weight:700}.pill{display:inline-flex;align-items:center;justify-content:center;padding:8px 17px;margin:0 8px 8px 0;border-radius:999px;border:1px solid #d9e4f5;background:#f2f6ff;color:#2b5caa;font-family:"Montserrat",sans-serif;font-size:13px;font-weight:800}.status-box{margin-top:auto;display:flex;align-items:center;gap:14px;padding:0;border:1px solid #dbe4f2;border-radius:14px;background:#f2f6ff;color:#263448;overflow:hidden;font-weight:500}.status-box::before{content:"✓";width:70px;min-height:68px;background:var(--navy);color:#fff;display:flex;align-items:center;justify-content:center;font-size:27px;border-radius:12px 0 0 12px}.status-box b{color:#2b5caa}details{margin-top:auto;background:#f2f6ff;border:1px solid #dbe4f2;border-radius:14px;padding:16px 20px;text-align:left}details summary{cursor:pointer;color:#2b5caa;font-family:"Montserrat",sans-serif;font-size:18px;font-weight:800}
    .submit-box{position:relative;margin:24px auto 36px;padding:62px 0 0;background:transparent;border:0;box-shadow:none;border-radius:0;max-width:1110px}.submit-box::before{content:"";position:absolute;right:-150px;top:-90px;width:300px;height:280px;border:2px solid rgba(7,43,97,.36);border-left-color:transparent;border-bottom-color:transparent;border-radius:50%;transform:rotate(20deg);pointer-events:none}.submit-box::after{content:"";position:absolute;left:-210px;bottom:-110px;width:310px;height:250px;border:2px solid rgba(7,43,97,.34);border-right-color:transparent;border-top-color:transparent;border-radius:50%;transform:rotate(18deg);pointer-events:none}.submit-title{margin:0 0 44px;color:var(--navy);font-family:"Montserrat",sans-serif;font-size:54px;line-height:1;font-weight:900;letter-spacing:-1.5px;position:relative}.submit-title::after{content:"";display:block;width:110px;height:7px;border-radius:999px;background:linear-gradient(90deg,var(--yellow) 0 82%, transparent 82%);margin-top:24px;box-shadow:18px 0 0 -2px var(--yellow)}.submit-field{position:relative;margin:0 0 42px;padding-left:86px;text-align:left}.submit-field::before{content:"";position:absolute;left:0;top:0;width:58px;height:58px;border-radius:50%;background:#fff;border:1px solid #dde7f5;box-shadow:0 12px 24px rgba(7,43,97,.05)}.submit-field:nth-of-type(1)::after{content:"🔗"}.submit-field:nth-of-type(2)::after{content:"▣"}.submit-field:nth-of-type(3)::after{content:"◯"}.submit-field::after{position:absolute;left:16px;top:14px;color:var(--navy);font-size:25px;line-height:1}.submit-field label{display:block;margin:0 0 12px;color:#17223a;font-family:"Montserrat",sans-serif;font-size:19px;font-weight:800}textarea,input[type="text"],input[type="file"]{width:100%;border:1px solid #d4dce8;background:#fff;border-radius:12px;padding:17px 20px;color:#111827;font-family:"Poppins",sans-serif;font-size:18px;box-shadow:none;transition:.2s ease}textarea{min-height:125px;resize:vertical}input:focus,textarea:focus{outline:0;border-color:#a9c0df;box-shadow:0 0 0 4px rgba(7,43,97,.07)}input[type="file"]{border:2px dashed #b8c8e2;min-height:150px;padding:54px 24px;background:#fff}.submit-note{margin-top:12px;font-size:16px}.submit-actions{display:flex;align-items:center;gap:16px;justify-content:flex-start;margin-top:18px}.row{display:flex;gap:12px;flex-wrap:wrap}.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;border:1px solid #d9e2f0;background:#fff;color:var(--navy);border-radius:12px;min-height:46px;padding:0 24px;font-family:"Montserrat",sans-serif;font-weight:800;font-size:14px;cursor:pointer;transition:.22s ease;box-shadow:0 9px 22px rgba(7,43,97,.06)}.btn:hover{transform:translateY(-2px);box-shadow:0 16px 30px rgba(7,43,97,.13)}.btn.primary{background:var(--navy);border-color:var(--navy);color:#fff;box-shadow:0 14px 28px rgba(7,43,97,.22)}.submit-actions .btn.primary{min-height:62px;font-size:22px;border-radius:14px;padding:0 34px}.submit-actions .btn.primary::before{content:"➤";font-size:20px}.btn.back-main{display:none}
    .section-soft{background:transparent;border-radius:0;padding:0}.section-soft>.row{display:none}.section-soft>.card{margin-top:60px!important}.section-soft .task-layout{grid-template-columns:1fr 1fr}.section-soft .task-panel:first-child{border-left:0}.section-soft .task-panel-head{padding-left:34px}.section-soft .task-panel-head::before,.section-soft .task-panel-head::after{display:none}.section-soft .submit-box{background:#fff;border:1px solid rgba(7,43,97,.08);border-radius:22px;box-shadow:var(--shadow);padding:30px;max-width:none}.section-soft .submit-box::before,.section-soft .submit-box::after{display:none}.section-soft .submit-title{font-size:28px;margin-bottom:18px}.section-soft .submit-title::after{display:none}.section-soft .submit-field{padding-left:0;margin-bottom:18px}.section-soft .submit-field::before,.section-soft .submit-field::after{display:none}.section-soft textarea{font-size:15px}
    @media(max-width:1100px){.phase3-frame{grid-template-columns:1fr}.phase3-hero{min-height:auto}.phase3-hero::after{right:-240px;top:250px}.hero-visual{min-height:480px}.hero-image-wrap{margin:0 auto}.wrap{margin:0 auto}.task-layout{grid-template-columns:1fr}.submit-title{font-size:44px}}@media(max-width:760px){.qoyn-topbar-inner{padding:12px 18px;min-height:auto}.qoyn-logo{font-size:28px}.qoyn-right{gap:8px;flex-wrap:wrap}.qoyn-link{font-size:13px;padding:0 14px}.topbar-logo{height:46px}.phase3-hero .container{padding:34px 20px 40px}.phase3-title{font-size:40px}.hero-image-wrap{width:100%;height:380px}.hero-image-wrap img{width:430px}.wrap{padding:0 18px 42px}.task-panel:first-child{border-left:12px solid var(--navy)}.task-panel-head{padding:26px 22px 12px 78px;font-size:18px}.task-panel-head::before{left:18px;top:24px;width:46px;height:46px}.task-panel-head::after{left:32px;top:35px;font-size:21px}.task-panel-body{padding:0 22px 24px}.task-group{grid-template-columns:1fr}.submit-title{font-size:34px}.submit-field{padding-left:0}.submit-field::before,.submit-field::after{display:none}.submit-actions .btn.primary{width:100%}.section-soft .task-layout{grid-template-columns:1fr}}
  </style>
</head>
<body data-project-id="<?= (int)($_GET['project_id'] ?? 0) ?>" data-team-id="<?= (int)($_GET['team_id'] ?? 0) ?>">
  <div class="qoyn-topbar">
    <div class="qoyn-topbar-inner">
      <a href="index.php" class="qoyn-logo">QOYN</a>

      <div class="qoyn-right">
        <div class="lang-dropdown" id="langDropdown">
          <button class="lang-trigger" id="langTrigger" type="button">
            <span id="currentLangText">English</span>
            <span class="lang-arrow">▼</span>
          </button>

          <div class="lang-menu" id="langMenu">
            <button class="lang-option" data-lang="ar" type="button">العربية</button>
            <button class="lang-option" data-lang="en" type="button">English</button>
          </div>
        </div>

      <a href="student-dashboard.php#home" class="qoyn-link nav-pill" data-i18n="HOME">HOME</a>
<a href="student_chat.php" class="qoyn-link nav-pill">Chat</a>
<a href="index.php" class="qoyn-link nav-pill" data-i18n="back">BACK</a>
<a href="#" id="logoutBtn" class="qoyn-link nav-pill logout" data-i18n="logout">LOGOUT</a>
        <img src="uploads/MONKEY.png" class="topbar-logo" alt="Logo">
      </div>
    </div>
  </div>

  <section class="phase3-hero">
    <div class="container">
      <div class="phase3-frame">
        <div class="phase3-center">
          <h1 class="phase3-title" data-i18n="phase3_hero_title" data-i18n-html="true">
            <span class="navy">Phase3 Unlocked!</span> Time for the Big Project
          </h1>

          <p class="phase3-desc" data-i18n="phase3_hero_desc">
            Congratulations! By collecting 20,000 coins, you've proven your abilities and unlocked Phase Three.
            Now it's time to step into the big project, collaborate with others, and turn your knowledge into real impact.
          </p>
        </div>

        <div class="hero-visual">
          <div class="hero-effects" aria-hidden="true">
            <span class="e1"></span>
            <span class="e2"></span>
            <span class="e3"></span>
            <span class="e4"></span>
            <span class="e5"></span>
          </div>

          <div class="hero-image-wrap">
            <img src="uploads/ph3.png" alt="Phase 3 Visual">
          </div>
        </div>
      </div>
    </div>
  </section>

  <div class="wrap">
    <div class="card">
      <div id="tasksBox" class="muted loading-center" data-i18n="loading">Loading...</div>

      <div class="section-soft">
        <div class="hr"><hr/></div>

        <div class="row">
          <a class="btn primary back-main" href="index.php" data-i18n="back">Back</a>
        </div>

        <div class="card" style="margin-top:28px;">
          <div class="card-intro">
            <h2>AI Tools</h2>
            <p class="muted">Analyze your skill gap, get recommended playlists, and ask the AI mentor about your current task.</p>
          </div>

          <div class="task" style="margin-top:18px;">
            <div class="task-layout">
              <div class="task-panel">
                <div class="task-panel-head">Skill Gap Analyzer</div>
                <div class="task-panel-body">
                  <div class="task-line">See which skills are missing for your selected role.</div>
                  <div class="row">
                    <button id="btnLoadSkillGap" class="btn primary" type="button">Load Skill Gap</button>
                  </div>
                  <div id="skillGapBox" style="margin-top:14px;"></div>
                </div>
              </div>

              <div class="task-panel">
                <div class="task-panel-head">Recommended Playlists</div>
                <div class="task-panel-body">
                  <div class="task-line">Get AI-powered playlist recommendations based on your path and skill gaps.</div>
                  <div class="row">
                    <button id="btnLoadRecommendations" class="btn primary" type="button">Load Recommendations</button>
                  </div>
                  <div id="recommendBox" style="margin-top:14px;"></div>
                </div>
              </div>
            </div>
          </div>

          <div class="submit-box" style="margin-top:24px;">
            <h3 class="submit-title">AI Mentor</h3>

            <div class="submit-field">
              <label for="mentorQuestion">Ask about your current task</label>
              <textarea id="mentorQuestion" rows="4" placeholder="Example: What should I learn first to succeed in my current task?"></textarea>
            </div>

            <div class="submit-actions">
              <button id="btnAskMentor" class="btn primary" type="button">Ask Mentor</button>
            </div>

            <div id="mentorAnswerBox" style="margin-top:14px;"></div>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
const API_BASE = "../utbn-backend/api";

function __t(key, fallback = ""){
  if (typeof MESSAGES !== "undefined" && MESSAGES && MESSAGES[key]) return MESSAGES[key];
  return fallback || key;
}

async function apiGet(path){
  const res = await fetch(`${API_BASE}/${path}`, { credentials:"include" });
  const j = await res.json().catch(()=>({}));
  return { ok:res.ok, status:res.status, json:j };
}

async function apiPostForm(path, formData){
  const res = await fetch(`${API_BASE}/${path}`, {
    method:"POST",
    credentials:"include",
    body: formData
  });
  const text = await res.text();
  let j = {};
  try { j = JSON.parse(text); } catch { j = {_raw:text}; }
  return { ok:res.ok, status:res.status, json:j };
}

function esc(s){
  return (s ?? "").toString()
    .replaceAll("&","&amp;")
    .replaceAll("<","&lt;")
    .replaceAll(">","&gt;")
    .replaceAll('"',"&quot;")
    .replaceAll("'","&#039;");
}

function arrSafe(v){
  if (Array.isArray(v)) return v;
  try {
    const j = JSON.parse(v);
    return Array.isArray(j) ? j : [];
  } catch {
    return [];
  }
}

function pills(items){
  items = items || [];
  if (!items.length) return `<span class="muted small">—</span>`;
  return items.map(x => `<span class="pill">${esc(x)}</span>`).join("");
}

function getStatusText(st){
  st = (st || "ASSIGNED").toUpperCase();

  if (st === "WAITING_COMPANY_REVIEW") return __t("phase3_status_waiting_review", "Submitted and waiting for company review");
  if (st === "REVIEWED") return __t("phase3_status_reviewed", "Your submission has been reviewed");
  if (st === "SELECTED") return __t("phase3_status_selected", "You have been selected in the project");
  if (st === "NOT_SELECTED") return __t("phase3_status_not_selected", "You were not selected");
  return __t("phase3_status_assigned", "Task assigned to you");
}

async function loadTasks(){
  const box = document.getElementById("tasksBox");
  box.classList.add("loading-center");
  box.textContent = __t("loading", "Loading...");

  const r = await apiGet("phase3/my_tasks.php");

  if (!r.ok) {
    box.textContent = __t("failed_label", "Failed") + ": " + (r.json.error || r.status);
    return;
  }

  const tasks = r.json.tasks || [];
  if (!tasks.length) {
    box.classList.remove("loading-center");
    box.classList.add("empty-center");
    box.textContent = __t("phase3_no_assigned_tasks", "No assigned tasks yet.");
    return;
  }

  box.classList.remove("loading-center", "empty-center");

  box.innerHTML = tasks.map(t => {
    const skills = arrSafe(t.skills || t.skills_json);
    const acc    = arrSafe(t.acceptance || t.acceptance_json);
    const deps   = arrSafe(t.dependencies || t.dependencies_json);

    const st = (t.assignment_status || t.status || "ASSIGNED").toUpperCase();
    const statusText = getStatusText(st);

    const taskId = t.task_id || t.id || 0;
    const submitted = !!t.submission_id;
    const canSubmit = !submitted && st === "ASSIGNED";

    return `
      <div class="task">
        <div class="task-layout">
          <div class="task-panel">
            <div class="task-panel-head">${esc(t.task_code || "—")} — ${esc(t.role_name || "—")}</div>

            <div class="task-panel-body">
              <div class="task-line">${esc(t.description || "")}</div>

              <div class="task-line"><b>${esc(__t("task_id", "Task ID"))}:</b> ${esc(taskId)}</div>

              <div class="task-group">
                <div class="small"><b>${esc(__t("skills", "Skills"))}:</b></div>
                <div>${pills(skills)}</div>
              </div>

              <div class="task-group">
                <div class="small"><b>${esc(__t("dependencies", "Dependencies"))}:</b></div>
                <div>${pills(deps)}</div>
              </div>

              <div class="status-box small">
                <b>${esc(__t("status", "Status"))}:</b> ${esc(statusText)}
              </div>
            </div>
          </div>

          <div class="task-panel">
            <div class="task-panel-head">${esc(__t("company", "Company"))}: ${esc(t.company_name || "—")}</div>

            <div class="task-panel-body">
              <div class="task-line"><b>${esc(__t("big_project", "Big Project"))}:</b> ${esc(t.capstone_title || "—")}</div>
              <div class="task-line"><b>${esc(__t("project_description", "Project Description"))}:</b> ${esc(t.capstone_description || "—")}</div>
              <div class="task-line"><b>${esc(__t("team_size", "Team Size"))}:</b> ${esc(t.team_size || "?")} ${esc(__t("students", "Students"))}</div>

              <details>
                <summary><b>${esc(__t("acceptance_criteria", "Acceptance Criteria"))}</b> (${esc(__t("click_to_show_details", "click to show details"))})</summary>
                <div style="margin-top:10px">
                  ${acc.length
                    ? `<ul class="small">${acc.map(x => `<li>${esc(x)}</li>`).join("")}</ul>`
                    : `<div class="muted small">—</div>`
                  }
                </div>
              </details>
            </div>
          </div>
        </div>

        <div class="submit-box">
          <h3 class="submit-title">${esc(__t("submit_the_project", "Submit the Project"))}</h3>

          <div class="submit-field">
            <label for="repo_${taskId}">${esc(__t("repo_url_optional", "Repo URL (optional)"))}</label>
            <input type="text" placeholder="${esc(__t("repo_url_optional", "Repo URL (optional)"))}" id="repo_${taskId}" ${canSubmit ? "" : "disabled"}/>
          </div>

          <div class="submit-field">
            <label for="zip_${taskId}">${esc(__t("zip_file", "ZIP File"))}</label>
            <input type="file" id="zip_${taskId}" ${canSubmit ? "" : "disabled"}/>
            <div class="muted small submit-note">${esc(__t("phase3_zip_note", "Preferably a ZIP containing your part files + a small README."))}</div>
          </div>

          <div class="submit-field">
            <label for="notes_${taskId}">${esc(__t("comment_optional", "Comment / note for reviewer or company (optional)"))}</label>
            <textarea rows="3" placeholder="${esc(__t("comment_optional", "Comment / note for reviewer or company (optional)"))}" id="notes_${taskId}" ${canSubmit ? "" : "disabled"}></textarea>
          </div>

          <div class="submit-actions">
            ${canSubmit
              ? `<button class="btn primary" type="button" onclick="submitTask(${taskId})">${esc(__t("submit_task", "Submit Task"))}</button>`
              : `<span class="muted">${esc(__t("cannot_resubmit_now", "You cannot resubmit now."))}</span>`
            }
            <span class="muted" id="msg_${taskId}"></span>
          </div>

          <div id="ai_${taskId}" style="margin-top:10px"></div>

          ${submitted ? `
            <div class="small muted" style="margin-top:10px">
              <b>${esc(__t("last_submission", "Last Submission"))}:</b> ${esc(t.latest_submitted_at || t.submitted_at || "Saved")}
            </div>
          ` : ``}
        </div>
      </div>
    `;
  }).join("");
}

async function submitTask(taskId){
  const msg = document.getElementById("msg_" + taskId);
  const aiBox = document.getElementById("ai_" + taskId);

  msg.textContent = __t("submitting", "Submitting...");
  aiBox.innerHTML = "";

  const repoEl = document.getElementById("repo_" + taskId);
  const zipEl  = document.getElementById("zip_" + taskId);
  const notesEl = document.getElementById("notes_" + taskId);

  const repo = repoEl ? repoEl.value.trim() : "";
  const file = zipEl && zipEl.files ? zipEl.files[0] : null;
  const notes = notesEl ? notesEl.value.trim() : "";

  const fd = new FormData();
  fd.append("task_id", String(taskId));
  fd.append("repo_url", repo);
  fd.append("notes", notes);
  if (file) fd.append("zip", file);

  const r = await apiPostForm("phase3/task_submit.php", fd);
  if (!r.ok) {
    msg.textContent = __t("failed_label", "Failed") + ": " + (r.json.error || r.status);
    return;
  }

  const g = r.json.grade?.grade || {};
  const score = (g.score ?? r.json.score ?? 0);
  const decision = (g.decision ?? r.json.decision ?? "PENDING");

  msg.textContent = `${__t("done", "Done")} ✔ score=${score} decision=${decision}`;

  const feedback = g.feedback || r.json.grade?.feedback || "";
  const fixes = g.fixes || r.json.grade?.fixes || [];

  if (feedback || (Array.isArray(fixes) && fixes.length)) {
    aiBox.innerHTML = `
      <div style="padding:12px;border:1px dashed rgba(0,0,0,.2);border-radius:12px">
        ${feedback ? `<div class="small"><b>${esc(__t("ai_feedback", "AI Feedback"))}:</b> ${esc(feedback)}</div>` : ``}
        ${Array.isArray(fixes) && fixes.length
          ? `<div class="small" style="margin-top:8px"><b>${esc(__t("suggested_fixes", "Suggested Fixes"))}:</b><ul>${fixes.map(x => `<li>${esc(x)}</li>`).join("")}</ul></div>`
          : ``
        }
      </div>
    `;
  }

  await loadTasks();
}

document.addEventListener("languageChanged", async () => {
  await loadTasks();
});

document.addEventListener("DOMContentLoaded", async () => {
  await loadTasks();
});

document.addEventListener("languageChanged", async () => {
  await loadTasks();
});
</script>
<script src="assets/js/phase3_ai_tools.js"></script>
<script>
document.getElementById("logoutBtn")?.addEventListener("click", async function(e){
  e.preventDefault();

  try {
    await fetch("/utbn-backend/api/logout.php", {
      method: "POST",
      credentials: "include",
      headers: {
        "X-CSRF-Token": localStorage.getItem("csrf_token") || ""
      }
    });
  } catch (err) {}

  localStorage.removeItem("csrf_token");
  window.location.href = "login.html";
});
</script>
</body>
</html>