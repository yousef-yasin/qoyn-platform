<?php
session_start();
if (!isset($_SESSION["user_id"])) {
  header("Location: login.html");
  exit;
}

$role = strtolower(trim((string)($_SESSION["role"] ?? "")));
if ($role !== "partner" && $role !== "company") {
  header("Location: index.php");
  exit;
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Our Chat - Company</title>
  <link rel="stylesheet" href="assets/css/style.css"/>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800;900&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

  <style>
    :root{--navy:#072b5f;--blue:#2563eb;--bg:#f6f8fc;--text:#081f49;--muted:#7b879a;--line:#e6edf6;--shadow:0 18px 45px rgba(8,31,73,.08);--sidebar-width:405px;}
    *{box-sizing:border-box} html,body{min-height:100%;} body{margin:0;font-family:"Poppins",Arial,sans-serif;background:linear-gradient(180deg,#fbfcff 0%,#f5f7fb 100%);color:var(--text);overflow-x:hidden;} h1,h2,h3,h4,b,strong,.btn,.qoyn-logo,.chat-name,.side-title,.student-name{font-family:"Montserrat",sans-serif;}
    .qoyn-topbar{position:sticky;top:0;z-index:9999;width:100%;padding:0 21px;background:#fff;border-bottom:1px solid rgba(8,31,73,.06)}.qoyn-topbar-inner{width:100%;min-height:96px;margin:0 auto;padding:18px 34px;display:flex;align-items:center;justify-content:space-between;gap:20px;direction:ltr;background:#fff;border-radius:0 0 20px 20px;box-shadow:0 18px 45px rgba(8,31,73,.07)}.qoyn-logo{font-weight:900;font-size:34px;color:var(--navy);letter-spacing:.8px;text-decoration:none;white-space:nowrap;line-height:1}.qoyn-right{display:flex;align-items:center;gap:26px}.qoyn-link{height:58px;min-width:116px;display:inline-flex;align-items:center;justify-content:center;gap:12px;text-decoration:none;color:#0d254b;font-weight:700;font-size:16px;padding:0 26px;border-radius:999px;transition:.2s ease;white-space:nowrap;border:1px solid #d7e1ee;background:#fff;box-shadow:0 10px 25px rgba(8,31,73,.05)}.qoyn-link:hover{transform:translateY(-2px);color:var(--blue);border-color:#c5d5eb}.qoyn-link::before{content:"â";font-size:21px;line-height:1}.topbar-logo{height:58px;width:auto;display:block;flex:0 0 auto}
    .page{width:100%;padding:28px 21px 28px;direction:ltr}.layout{width:100%;display:grid;grid-template-columns:minmax(0,1fr) var(--sidebar-width);grid-template-areas:"chat side";gap:26px;align-items:stretch;direction:ltr}.left-panel{grid-area:side;min-width:0;width:100%;background:#fff;border:1px solid var(--line);border-radius:22px;box-shadow:var(--shadow);padding:28px 18px 22px;display:flex;flex-direction:column;max-height:calc(100vh - 152px);overflow:hidden}.side-title{position:relative;padding:12px 8px 24px 58px;font-size:22px;line-height:1.2;font-weight:900;color:var(--navy);text-align:left}.side-title::before{content:"ð¥";position:absolute;left:0;top:0;width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:14px;background:#eef4ff;color:#2563eb;font-size:22px}.list-wrap{flex:1;min-height:0;overflow:auto;padding:0 0 4px;scrollbar-width:thin}
    .student-item,.thread-item{position:relative;margin:0 0 18px;padding:24px 18px 23px 92px;border:1px solid var(--line);border-radius:18px;background:#fff;box-shadow:0 10px 26px rgba(8,31,73,.035);transition:.2s ease;min-height:150px}.student-item:hover,.thread-item:hover{transform:translateY(-2px);box-shadow:0 18px 36px rgba(8,31,73,.08)}.student-item::before,.thread-item::before{content:"ð¤";position:absolute;left:18px;top:24px;width:62px;height:62px;display:flex;align-items:center;justify-content:center;border-radius:50%;background:#eaf2ff;color:#1d5fd7;font-size:24px}.student-item:nth-child(3n+2)::before,.thread-item:nth-child(3n+2)::before{background:#efe6ff}.student-item:nth-child(3n)::before,.thread-item:nth-child(3n)::before{background:#dffaf3}.student-name,.thread-name{font-size:18px;font-weight:900;margin:0 0 6px;color:var(--navy);line-height:1.25}.student-meta,.thread-meta{font-size:15px;color:#7b879a;line-height:1.55;margin-bottom:2px;word-break:break-word}.student-actions{margin-top:18px;display:flex;gap:8px;flex-wrap:wrap}.btn{border:none;border-radius:10px;padding:13px 22px;font-weight:900;cursor:pointer;transition:.2s ease;font-size:15px}.btn-primary{background:var(--navy);color:#fff;box-shadow:0 12px 24px rgba(7,43,95,.18)}.btn-primary:hover{transform:translateY(-2px);background:#0b3670}.btn-primary::before{content:"â";font-size:13px;margin-right:10px;opacity:.9}.btn-soft{background:#eef4ff;color:var(--navy)}.thread-item{cursor:pointer}.thread-item.active{border-color:#8fb5ff;background:#f6f9ff}.thread-row{display:flex;align-items:center;justify-content:space-between;gap:10px}.badge{min-width:24px;height:24px;padding:0 7px;display:inline-flex;align-items:center;justify-content:center;border-radius:999px;background:#ef4444;color:#fff;font-size:12px;font-weight:800}
    .chat-card{grid-area:chat;position:relative;min-height:calc(100vh - 152px);display:flex;flex-direction:column;overflow:hidden;width:100%;min-width:0;padding:58px 48px 62px;background:linear-gradient(135deg,#f9fbff 0%,#fff 52%,#f5f8ff 100%);border:1px solid #dce6f5;border-radius:22px;box-shadow:var(--shadow)}.chat-card::before{content:"";position:absolute;left:-84px;top:-38px;width:236px;height:236px;border-radius:50%;background:rgba(80,135,255,.10);pointer-events:none}.chat-card::after{content:"";position:absolute;right:-148px;top:210px;width:360px;height:360px;border-radius:50%;border:1px solid rgba(37,99,235,.10);background:rgba(255,255,255,.26);pointer-events:none}.dots{position:absolute;right:66px;top:52px;width:110px;height:110px;opacity:.45;background-image:radial-gradient(#bdd0f5 2px,transparent 2px);background-size:18px 18px;pointer-events:none}.chat-header{position:relative;z-index:1;flex:0 0 auto;text-align:center;width:100%;padding:8px 0 28px}.chat-header::before{content:"â°";width:94px;height:94px;margin:0 auto 22px;display:flex;align-items:center;justify-content:center;border-radius:50%;background:radial-gradient(circle at center,#d9e6ff 0 42%,#eef4ff 43% 62%,rgba(238,244,255,.45) 63% 100%);color:#2f6ee9;font-size:42px;line-height:1;box-shadow:0 10px 28px rgba(37,99,235,.09)}.chat-name{font-size:50px;line-height:1.08;font-weight:900;color:var(--navy);letter-spacing:-.035em;margin:0}.chat-sub{margin-top:22px;color:#7b879a;font-size:18px;line-height:1.7;text-align:center}.messages{position:relative;z-index:1;flex:1;min-height:280px;overflow:auto;padding:12px 8px 26px;background:transparent;width:100%}.empty-chat{height:100%;min-height:250px;display:flex;align-items:center;justify-content:center;text-align:center;color:#7b879a;font-size:22px;line-height:1.8;padding:24px;flex-direction:column}.empty-chat::before{content:"ð¬";font-size:90px;margin-bottom:22px;filter:drop-shadow(0 12px 22px rgba(37,99,235,.12))}.empty-chat::after{content:"Ø§Ø¨Ø¯Ø£ ÙØ­Ø§Ø¯Ø«Ø© Ø¬Ø¯ÙØ¯Ø© Ø£Ù Ø§ÙØªØ­ ÙØ­Ø§Ø¯Ø«Ø© ÙÙØ¬ÙØ¯Ø© ÙÙ Ø§ÙÙØ§Ø¦ÙØ©.";display:block;font-size:18px;color:#8b96a7;margin-top:8px}.msg{width:fit-content;max-width:78%;padding:12px 16px;line-height:1.55;margin-bottom:12px;border-radius:16px;word-wrap:break-word;white-space:pre-wrap;box-shadow:0 7px 18px rgba(0,0,0,.05)}.msg.mine{margin-left:auto;background:var(--navy);color:#fff;border-bottom-right-radius:6px}.msg.other{margin-right:auto;background:#fff;color:#111;border:1px solid var(--line);border-bottom-left-radius:6px}.msg-time{margin-top:6px;font-size:11px;opacity:.75}
    .composer{position:relative;z-index:2;flex:0 0 auto;width:100%;max-width:960px;margin:10px auto 0;background:#fff;border:1px solid #dde7f4;border-radius:20px;box-shadow:0 18px 42px rgba(8,31,73,.08);overflow:hidden}.composer textarea{width:100%;min-height:84px;height:84px;max-height:170px;resize:none;border:none;border-bottom:1px solid #e7edf3;padding:24px 28px 12px;font-size:16px;outline:none;background:#fff;color:#111;line-height:1.5;direction:rtl;text-align:right}.composer textarea::placeholder{color:#9aa5b5}.composer-actions{min-height:74px;padding:14px 24px;display:flex;align-items:center;justify-content:space-between;gap:12px;direction:ltr;background:#fff}.hint{color:#9aa5b5;font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;direction:rtl}.hint::before{content:"Enter";display:inline-flex;padding:4px 8px;border-radius:6px;background:#f0f3f8;color:#8792a5;margin:0 8px;font-size:13px}.send-icon-btn{width:58px;height:58px;border:none;background:linear-gradient(135deg,#2f7cf6,#1d4ed8);display:inline-flex;align-items:center;justify-content:center;border-radius:16px;cursor:pointer;transition:.2s ease;flex:0 0 auto;box-shadow:0 12px 24px rgba(29,78,216,.22)}.send-icon-btn:hover{transform:translateY(-2px)}.send-icon-btn svg{width:26px;height:26px;display:block;stroke:#fff;stroke-width:2.4;fill:none;stroke-linecap:round;stroke-linejoin:round;transform:rotate(180deg)}.muted-box{padding:16px;color:#7b879a;font-size:15px;background:#f8fbff;border:1px solid var(--line);border-radius:14px}.hidden-threads{display:none!important}.view-all{display:block;text-align:center;margin:4px auto 0;padding:16px;color:#1d5fd7;font-size:17px;text-decoration:none;font-weight:500}.view-all::after{content:" â";font-size:22px;vertical-align:-1px;margin-left:10px}
    @media(max-width:1100px){.layout{grid-template-columns:1fr;grid-template-areas:"chat" "side";gap:24px}.left-panel{max-height:none}.chat-card{min-height:650px}}@media(max-width:760px){.qoyn-topbar{padding:0}.qoyn-topbar-inner{min-height:78px;padding:14px 18px;border-radius:0}.qoyn-logo{font-size:27px}.topbar-logo{height:46px}.qoyn-link{height:48px;min-width:94px;padding:0 18px;font-size:14px}.page{padding:18px 12px}.chat-card{padding:36px 16px 28px;min-height:620px}.chat-name{font-size:34px}.chat-sub{font-size:15px}.composer textarea{font-size:14px}.left-panel{padding:20px 12px}.side-title{font-size:19px}.student-item,.thread-item{padding-left:82px}.layout{gap:18px}}
  </style>

</head>
<body>

  <div class="qoyn-topbar">
    <div class="qoyn-topbar-inner">
      <a href="company.php" class="qoyn-logo">QOYN</a>

      <div class="qoyn-right">
        <a href="company.php" class="qoyn-link">Back</a>
        <img src="uploads/MONKEY.png" class="topbar-logo" alt="MONKEY Logo">
      </div>
    </div>
  </div>

  <div class="page">
    
    <div class="layout">
      <div class="left-panel">
        <div class="side-title"> Students who submitted projects
  </div>
        <div class="list-wrap" id="studentsBox">
          <div class="muted-box">Loading...</div>
        </div>
        <a href="#" class="view-all">View all students</a>

        <div id="threadsBox" class="hidden-threads"></div>
      </div>

      <div class="chat-card">
        <div class="dots" aria-hidden="true"></div>
        <div class="chat-header">
          <div class="chat-name" id="chatTitle">Choose a conversation</div>
          <div class="chat-sub" id="chatSub">Start a chat with the student or open an existing conversation.</div>
        </div>

        <div class="messages" id="messagesBox">
          <div class="empty-chat">لا توجد رسائل لعرضها حالياً</div>
        </div>

        <div class="composer">
          <textarea id="messageInput" placeholder="اكتب رسالتك هنا..."></textarea>
          <div class="composer-actions">
            <div class="hint">اضغط على أيقونة الإرسال لإرسال الرسالة</div>
            <button class="send-icon-btn" id="sendBtn" type="button" aria-label="Send">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M5 12h11"></path>
                <path d="M13 6l6 6-6 6"></path>
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
const API = "../utbn-backend/api/chat";

let currentThreadId = 0;
let currentThreadName = "";
let refreshTimer = null;

function esc(str){
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

async function getJSON(url){
  const res = await fetch(url, {
    credentials: "include"
  });
  return await res.json();
}

async function postJSON(url, data){
  const fd = new FormData();
  Object.keys(data).forEach(key => fd.append(key, data[key]));
  const res = await fetch(url, {
    method: "POST",
    body: fd,
    credentials: "include"
  });
  return await res.json();
}

async function loadStudents(){
  const box = document.getElementById("studentsBox");
  box.innerHTML = `<div class="muted-box">Loading...</div>`;

  try{
    const res = await getJSON(`${API}/company_students.php`);

    if(!res.ok){
      box.innerHTML = `<div class="muted-box">فشل تحميل الطلاب</div>`;
      return;
    }

    const items = Array.isArray(res.students) ? res.students : [];

    if(items.length === 0){
      box.innerHTML = `<div class="muted-box">لا يوجد طلاب سلّموا مشاريع بعد</div>`;
      return;
    }

    box.innerHTML = items.map(s => {
      const studentId = Number(s.student_id || 0);
      const sourceType = esc(s.source_type || "mixed");
      const refTitle = esc(s.ref_title || "");
      const studentName = esc(s.student_name || "Student");
      const studentEmail = esc(s.student_email || "");
      return `
        <div class="student-item">
          <div class="student-name">${studentName}</div>
          <div class="student-meta">${studentEmail}</div>
          <div class="student-meta">${refTitle}</div>
          <div class="student-actions">
            <button class="btn btn-primary"
              onclick="startChat(${studentId}, '${sourceType}', '${studentName.replace(/'/g, "\\'")}')">
              Start Chat
            </button>
          </div>
        </div>
      `;
    }).join("");

  }catch(e){
    box.innerHTML = `<div class="muted-box">حدث خطأ أثناء تحميل الطلاب</div>`;
  }
}

async function loadThreads(selectedId = null){
  const box = document.getElementById("threadsBox");

  try{
    const res = await getJSON(`${API}/threads.php`);

    if(!res.ok){
      box.innerHTML = `<div class="muted-box">فشل تحميل المحادثات</div>`;
      return;
    }

    const threads = Array.isArray(res.threads) ? res.threads : [];

    if(threads.length === 0){
      box.innerHTML = `<div class="muted-box">لا توجد محادثات بعد</div>`;
      return;
    }

    box.innerHTML = threads.map(t => {
      const threadId = Number(t.id || 0);
      const active = Number(selectedId || currentThreadId) === threadId ? "active" : "";
      const unread = Number(t.unread_count || 0);
      const name = esc(t.other_name || "Student");
      const email = esc(t.other_email || "");
      const phase = esc(t.phase_source || "");
      const safeNameJs = (t.other_name || "Student").replace(/'/g, "\\'");
      return `
        <div class="thread-item ${active}" onclick="openThread(${threadId}, '${safeNameJs}', '${email.replace(/'/g, "\\'")}')">
          <div class="thread-row">
            <div class="thread-name">${name}</div>
            ${unread > 0 ? `<span class="badge">${unread > 99 ? '99+' : unread}</span>` : ``}
          </div>
          <div class="thread-meta">${email}</div>
          <div class="thread-meta">${phase}</div>
        </div>
      `;
    }).join("");

  }catch(e){
    box.innerHTML = `<div class="muted-box">حدث خطأ أثناء تحميل المحادثات</div>`;
  }
}

async function startChat(studentId, phaseSource = "mixed", studentName = "Student"){
  try{
    const res = await postJSON(`${API}/start_thread.php`, {
      student_id: studentId,
      phase_source: phaseSource,
      phase2_submission_id: 0,
      phase3_project_id: 0,
      phase3_task_id: 0
    });

    if(!res.ok){
      alert("تعذر إنشاء المحادثة");
      return;
    }

    currentThreadId = Number(res.thread_id || 0);
    currentThreadName = studentName;

    await loadThreads(currentThreadId);
    await openThread(currentThreadId, studentName, "");

  }catch(e){
    alert("حدث خطأ أثناء بدء المحادثة");
  }
}

async function openThread(threadId, otherName = "Student", otherEmail = ""){
  currentThreadId = Number(threadId || 0);
  currentThreadName = otherName || "Student";

  document.getElementById("chatTitle").textContent = currentThreadName;
  document.getElementById("chatSub").textContent = otherEmail || "Direct conversation with the student";

  try{
    await postJSON(`${API}/mark_read.php`, { thread_id: currentThreadId });

    const res = await getJSON(`${API}/messages.php?thread_id=${currentThreadId}`);
    const box = document.getElementById("messagesBox");

    if(!res.ok){
      box.innerHTML = `<div class="empty-chat">تعذر تحميل الرسائل</div>`;
      return;
    }

    const msgs = Array.isArray(res.messages) ? res.messages : [];

    if(msgs.length === 0){
      box.innerHTML = `<div class="empty-chat">لا توجد رسائل بعد، ابدأ المحادثة الآن</div>`;
    }else{
      box.innerHTML = msgs.map(m => `
        <div class="msg ${m.sender_role === 'company' ? 'mine' : 'other'}">
          <div>${esc(m.message)}</div>
          <div class="msg-time">${esc(m.created_at)}</div>
        </div>
      `).join("");
    }

    box.scrollTop = box.scrollHeight;
    await loadThreads(currentThreadId);

  }catch(e){
    document.getElementById("messagesBox").innerHTML = `<div class="empty-chat">حدث خطأ أثناء تحميل الرسائل</div>`;
  }
}

async function sendMessage(){
  const input = document.getElementById("messageInput");
  const text = input.value.trim();

  if(!currentThreadId){
    alert("اختر محادثة أولاً");
    return;
  }

  if(!text){
    return;
  }

  try{
    const res = await postJSON(`${API}/send.php`, {
      thread_id: currentThreadId,
      message: text
    });

    if(!res.ok){
      alert("فشل إرسال الرسالة");
      return;
    }

    input.value = "";
    input.style.height = "54px";
    await openThread(currentThreadId, currentThreadName);

  }catch(e){
    alert("حدث خطأ أثناء إرسال الرسالة");
  }
}

document.getElementById("sendBtn").addEventListener("click", sendMessage);

document.getElementById("messageInput").addEventListener("input", function(){
  this.style.height = "54px";
  this.style.height = Math.min(this.scrollHeight, 160) + "px";
});

document.getElementById("messageInput").addEventListener("keydown", function(e){
  if(e.key === "Enter" && !e.shiftKey){
    e.preventDefault();
    sendMessage();
  }
});

async function init(){
  await loadStudents();
  await loadThreads();

  if(refreshTimer) clearInterval(refreshTimer);
  refreshTimer = setInterval(async () => {
    await loadThreads(currentThreadId || null);
    if(currentThreadId){
      await openThread(currentThreadId, currentThreadName);
    }
  }, 10000);
}

init();
</script>
</body>
</html>