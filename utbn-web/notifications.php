<?php
// utbn-web/notifications.php
//
// Phase 3.11 -- student notifications and project invitations.
// Lists the student's invitations (company, project, fit, role, deadline,
// live status) with a full details view and Accept / Decline, plus every
// notification. All rules are enforced by the backend
// (utbn-backend/lib/phase3_invitations.php); this page only shows the
// backend's answer. Deep links: ?invitation=ID opens one invitation,
// ?tab=all opens the notification list.
require_once __DIR__ . "/../utbn-backend/api/session_bootstrap.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
  header("Location: login.html");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title data-i18n="notifications_page_title">QOYN | Notifications &amp; invitations</title>
  <script src="assets/js/i18n.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root{--navy:#0A2E5D;--yellow:#FFC24A;--yellow-soft:#FFF4DF;--amber-text:#8A5A00;--bg:#F6F7F9;--card:#fff;--text:#0A1938;--muted:#6D7890;--line:#E8ECF3;--danger:#B00020;--ok:#0B6B3A}
    *{box-sizing:border-box}
    body{margin:0;background:var(--bg);color:var(--text);font-family:Poppins,system-ui,sans-serif}
    .nt-main{max-width:1020px;margin:0 auto;padding:28px 18px 60px}
    .nt-hero h1{font-family:Montserrat,sans-serif;color:var(--navy);font-size:clamp(22px,3.2vw,30px);margin:0 0 6px}
    .nt-hero p{margin:0;color:var(--muted);font-size:14px}
    .nt-banner{margin:18px 0 0;padding:14px 16px;border-radius:12px;background:#E8EEFB;color:#1F3A7A;font-size:13.5px;line-height:1.55}
    .nt-banner b{color:var(--navy)}
    .nt-tabs{display:flex;gap:8px;margin:22px 0 14px;border-bottom:1px solid var(--line)}
    .nt-tab{background:none;border:0;border-bottom:3px solid transparent;padding:10px 6px;margin-bottom:-1px;font:600 14px Poppins,sans-serif;color:var(--muted);cursor:pointer}
    .nt-tab[aria-selected="true"]{color:var(--navy);border-bottom-color:var(--yellow)}
    .nt-tab .nt-count{display:inline-block;min-width:20px;padding:0 6px;margin-inline-start:6px;border-radius:10px;background:#D93025;color:#fff;font-size:11px;line-height:20px;text-align:center}
    .nt-tab .nt-count[hidden]{display:none}
    .nt-pane[hidden]{display:none}
    .nt-toolbar{display:flex;justify-content:flex-end;margin-bottom:10px}
    .nt-grid{display:grid;gap:12px}
    .nt-card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px 18px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px 16px;align-items:center}
    .nt-card h3{margin:0;font-size:16px;color:var(--navy)}
    .nt-company{color:var(--muted);font-size:13px;margin-top:2px}
    .nt-facts{display:flex;flex-wrap:wrap;gap:6px 16px;margin-top:10px;font-size:12.5px;color:#33415C}
    .nt-facts span b{color:var(--text);font-weight:600}
    .nt-side{display:flex;flex-direction:column;align-items:flex-end;gap:10px}
    .nt-btn{border:0;border-radius:10px;padding:10px 16px;font:600 13px Poppins,sans-serif;cursor:pointer;white-space:nowrap}
    .nt-btn:disabled{opacity:.55;cursor:not-allowed}
    .nt-btn-primary{background:var(--navy);color:#fff}
    .nt-btn-gold{background:var(--yellow);color:var(--navy)}
    .nt-btn-ghost{background:#fff;color:var(--navy);border:1px solid var(--line)}
    .nt-btn-danger{background:#fff;color:var(--danger);border:1px solid #F3C4C4}
    .nt-link{background:none;border:0;color:var(--navy);font:600 13px Poppins,sans-serif;cursor:pointer;text-decoration:underline}
    .nt-empty{background:var(--card);border:1px dashed var(--line);border-radius:14px;padding:30px 18px;text-align:center;color:var(--muted);font-size:14px}
    .nt-notif{display:block;width:100%;text-align:start;background:var(--card);border:1px solid var(--line);border-radius:12px;padding:13px 16px;font:400 13.5px/1.5 Poppins,sans-serif;color:var(--text);cursor:pointer}
    .nt-notif.unread{background:#FFF9EC;border-color:#FBE2B0}
    .nt-notif.unread::before{content:"";display:inline-block;width:8px;height:8px;border-radius:50%;background:#D93025;margin-inline-end:8px;vertical-align:middle}
    .nt-notif .qn-meta{margin-top:6px}
    .nt-msg{margin-top:12px;font-size:13px;padding:10px 12px;border-radius:10px}
    .nt-msg.err{background:#FDEAEA;color:var(--danger)}
    .nt-msg.ok{background:#E3F6EC;color:var(--ok)}
    .nt-msg[hidden]{display:none}
    /* details dialog */
    .nt-overlay{position:fixed;inset:0;background:rgba(10,25,56,.45);display:flex;align-items:flex-start;justify-content:center;padding:40px 14px;z-index:10050;overflow:auto}
    .nt-overlay[hidden]{display:none}
    .nt-dialog{background:#fff;border-radius:16px;width:100%;max-width:720px;box-shadow:0 24px 60px rgba(10,25,56,.3);overflow:hidden}
    .nt-dhead{padding:20px 22px 14px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;gap:12px}
    .nt-dhead h2{margin:0;color:var(--navy);font-size:20px;font-family:Montserrat,sans-serif}
    .nt-close{background:none;border:0;font-size:24px;line-height:1;color:var(--muted);cursor:pointer;padding:0 4px}
    .nt-dbody{padding:18px 22px;display:grid;gap:16px}
    .nt-kv{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px}
    .nt-kv div{background:var(--bg);border-radius:10px;padding:10px 12px}
    .nt-kv small{display:block;color:var(--muted);font-size:11.5px;margin-bottom:3px}
    .nt-kv b{font-size:14px;color:var(--text);font-weight:600}
    .nt-sec h4{margin:0 0 6px;color:var(--navy);font-size:14px}
    .nt-sec p{margin:0;font-size:13.5px;line-height:1.6;white-space:pre-line}
    .nt-tasks{margin:0;padding:0;list-style:none;display:grid;gap:8px}
    .nt-tasks li{border:1px solid var(--line);border-radius:10px;padding:10px 12px;font-size:13px;line-height:1.5}
    .nt-tasks code{background:var(--yellow-soft);color:var(--amber-text);padding:1px 6px;border-radius:6px;font-size:12px}
    .nt-dfoot{padding:14px 22px 20px;border-top:1px solid var(--line);display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end;align-items:center}
    .nt-note{flex:1 1 260px;font-size:12.5px;color:var(--muted);line-height:1.5}
    .nt-confirm{background:var(--yellow-soft);border-radius:10px;padding:12px 14px;font-size:13px;color:var(--amber-text);line-height:1.5}
    .nt-confirm[hidden]{display:none}
    @media (max-width:640px){
      .nt-card{grid-template-columns:1fr}
      .nt-side{flex-direction:row;align-items:center;justify-content:space-between}
      .nt-overlay{padding:0;align-items:stretch}
      .nt-dialog{border-radius:0;min-height:100%}
      .nt-dfoot .nt-btn{flex:1 1 auto}
    }
  </style>
</head>
<body>
<?php $active_nav = ""; include __DIR__ . "/includes/header.php"; ?>

<main class="nt-main">
  <section class="nt-hero">
    <h1 data-i18n="notifications_heading">Notifications &amp; invitations</h1>
    <p data-i18n="notifications_sub">Project invitations from companies and updates about them. You can hold one active project at a time.</p>
  </section>

  <div class="nt-banner" id="ntActive" hidden></div>

  <div class="nt-tabs" role="tablist">
    <button class="nt-tab" role="tab" id="tabInv" aria-selected="true" aria-controls="paneInv"><span data-i18n="invitations_tab">Invitations</span><span class="nt-count" id="ntPendingCount" hidden></span></button>
    <button class="nt-tab" role="tab" id="tabAll" aria-selected="false" aria-controls="paneAll"><span data-i18n="notifications_tab_all">All notifications</span><span class="nt-count" id="ntUnreadCount" hidden></span></button>
  </div>

  <section class="nt-pane" id="paneInv" role="tabpanel">
    <div class="nt-grid" id="ntInvList"><div class="nt-empty" data-i18n="loading">Loading…</div></div>
  </section>

  <section class="nt-pane" id="paneAll" role="tabpanel" hidden>
    <div class="nt-toolbar"><button class="nt-link" type="button" id="ntMarkAll" data-i18n="notifications_mark_all_read">Mark all as read</button></div>
    <div class="nt-grid" id="ntList"><div class="nt-empty" data-i18n="loading">Loading…</div></div>
  </section>
</main>

<div class="nt-overlay" id="ntOverlay" hidden>
  <div class="nt-dialog" role="dialog" aria-modal="true" aria-labelledby="ntDTitle">
    <div class="nt-dhead">
      <div><h2 id="ntDTitle"></h2><div class="nt-company" id="ntDCompany"></div></div>
      <button class="nt-close" type="button" id="ntClose" aria-label="Close">&times;</button>
    </div>
    <div class="nt-dbody" id="ntDBody"></div>
    <div class="nt-dfoot" id="ntDFoot"></div>
  </div>
</div>

<script>
(function () {
  "use strict";
  const N = () => window.QoynNotify;
  const tr = (k, f, v) => N() ? N().tr(k, f, v) : f;
  const esc = s => N() ? N().esc(s) : String(s);
  let invitations = [], activeProject = null, current = null, busy = false;

  function fitText(v) {
    return (v === null || v === undefined) ? tr("inv_fit_unavailable", "Not available") : `${Number(v).toFixed(Number(v) % 1 ? 1 : 0)}%`;
  }

  function renderActive() {
    const el = document.getElementById("ntActive");
    if (!activeProject) { el.hidden = true; return; }
    el.hidden = false;
    el.innerHTML = tr("inv_active_project_banner",
      "Your active project is <b>{project}</b>. You can accept a new invitation after the company receives the complete project and makes its final evaluation.",
      { project: esc(activeProject.project_title || ("#" + activeProject.project_id)) });
  }

  function renderInvitations() {
    const host = document.getElementById("ntInvList");
    const pending = invitations.filter(i => i.status === "PENDING").length;
    const c = document.getElementById("ntPendingCount");
    c.hidden = pending === 0; c.textContent = pending;
    if (!invitations.length) { host.innerHTML = `<div class="nt-empty">${esc(tr("invitations_empty", "You have no project invitations yet."))}</div>`; return; }
    host.innerHTML = invitations.map(i => `
      <article class="nt-card">
        <div>
          <h3>${esc(i.project_title || "—")}</h3>
          <div class="nt-company">${esc(i.company_name || "")}</div>
          <div class="nt-facts">
            <span>${esc(tr("inv_fit", "Fit"))}: <b>${esc(fitText(i.fit_percent))}</b></span>
            <span>${esc(tr("inv_role", "Role"))}: <b>${esc(i.role_name || "—")}</b></span>
            <span>${esc(tr("inv_response_deadline", "Respond by"))}: <b>${N().fmtDate(i.response_deadline, true)}</b></span>
          </div>
        </div>
        <div class="nt-side">
          ${N().statusChip(i.status)}
          <button class="nt-btn ${i.status === "PENDING" ? "nt-btn-primary" : "nt-btn-ghost"}" type="button" data-open="${i.invitation_id}">${esc(tr("inv_view_details", "View details"))}</button>
        </div>
      </article>`).join("");
  }

  async function loadInvitations() {
    const r = await N().api("phase3/my_invitations.php");
    const host = document.getElementById("ntInvList");
    if (!r.ok) { host.innerHTML = `<div class="nt-empty">${esc(tr("invitations_load_failed", "Invitations could not be loaded."))}</div>`; return; }
    invitations = r.json.invitations || [];
    activeProject = r.json.active_project || null;
    renderActive();
    renderInvitations();
  }

  async function loadNotifications() {
    const r = await N().api("notifications/list.php?limit=100");
    const host = document.getElementById("ntList");
    if (!r.ok) { host.innerHTML = `<div class="nt-empty">${esc(tr("notifications_load_failed", "Notifications could not be loaded."))}</div>`; return; }
    const u = document.getElementById("ntUnreadCount");
    u.hidden = !r.json.unread_count; u.textContent = r.json.unread_count;
    const items = r.json.notifications || [];
    if (!items.length) { host.innerHTML = `<div class="nt-empty">${esc(tr("notifications_empty", "You have no notifications yet."))}</div>`; return; }
    host.innerHTML = items.map(n => `
      <button class="nt-notif${n.is_read ? "" : " unread"}" type="button" data-nid="${n.id}" data-unread="${n.is_read ? 0 : 1}" data-inv="${n.invitation_id || ""}">
        ${N().notificationText(n)}
        <div class="qn-meta"><span>${N().fmtDate(n.created_at, true)}</span>${n.type === "invitation_received" ? N().statusChip(n.invitation_status) : ""}</div>
      </button>`).join("");
  }

  function showTab(which) {
    const inv = which !== "all";
    document.getElementById("tabInv").setAttribute("aria-selected", inv ? "true" : "false");
    document.getElementById("tabAll").setAttribute("aria-selected", inv ? "false" : "true");
    document.getElementById("paneInv").hidden = !inv;
    document.getElementById("paneAll").hidden = inv;
  }

  /* ------------------------------------------------------------ details */
  function renderDetails(msg) {
    const i = current;
    document.getElementById("ntDTitle").textContent = i.project_title || "—";
    document.getElementById("ntDCompany").textContent = i.company_name || "";
    const tasks = (i.tasks || []).map(t => `
      <li><code>${esc(t.task_code)}</code> ${esc(t.description || "")}
      ${(t.deliverables || []).length ? `<div style="margin-top:4px;color:var(--muted)">${esc(tr("inv_deliverables", "Deliverables"))}: ${t.deliverables.map(esc).join(" · ")}</div>` : ""}</li>`).join("");
    document.getElementById("ntDBody").innerHTML = `
      <div>${N().statusChip(i.status)}</div>
      <div class="nt-kv">
        <div><small>${esc(tr("inv_fit", "Fit"))}</small><b>${esc(fitText(i.fit_percent))}</b></div>
        <div><small>${esc(tr("inv_role", "Role"))}</small><b>${esc(i.role_name || "—")}</b></div>
        <div><small>${esc(tr("inv_response_deadline", "Respond by"))}</small><b>${N().fmtDate(i.response_deadline, true)}</b></div>
        <div><small>${esc(tr("inv_start_date", "Project start"))}</small><b>${N().fmtDate(i.start_date)}</b></div>
        <div><small>${esc(tr("inv_delivery_deadline", "Delivery deadline"))}</small><b>${N().fmtDate(i.delivery_deadline)}</b></div>
      </div>
      <div class="nt-sec"><h4>${esc(tr("inv_description", "Project description"))}</h4><p>${esc(i.description || "—")}</p></div>
      <div class="nt-sec"><h4>${esc(tr("inv_tasks", "Your tasks"))} (${(i.tasks || []).length})</h4>${tasks ? `<ul class="nt-tasks">${tasks}</ul>` : `<p>—</p>`}</div>
      <div class="nt-confirm" id="ntConfirm" hidden></div>
      <div class="nt-msg" id="ntDMsg" hidden></div>`;
    renderFoot();
    if (msg) showMsg(msg.text, msg.ok);
  }

  function renderFoot() {
    const i = current, foot = document.getElementById("ntDFoot");
    if (i.status !== "PENDING") {
      foot.innerHTML = `<div class="nt-note">${esc(statusNote(i.status))}</div><button class="nt-btn nt-btn-ghost" type="button" data-close>${esc(tr("close", "Close"))}</button>`;
      return;
    }
    const blocked = !i.can_accept;
    foot.innerHTML = `
      <div class="nt-note">${esc(blocked
        ? tr("inv_accept_blocked", "You already have an active project. You can accept a new invitation after the company's final evaluation of that project.")
        : tr("inv_accept_note", "Accepting makes this your active project and closes your other pending invitations. This is not a refusal of those projects."))}</div>
      <button class="nt-btn nt-btn-danger" type="button" data-act="decline">${esc(tr("inv_decline", "Decline"))}</button>
      <button class="nt-btn nt-btn-gold" type="button" data-act="accept" ${blocked ? "disabled" : ""}>${esc(tr("inv_accept", "Accept"))}</button>`;
  }

  function statusNote(s) {
    switch (s) {
      case "ACCEPTED": return tr("inv_note_accepted", "You accepted this invitation. Your tasks are in Phase 3.");
      case "DECLINED": return tr("inv_note_declined", "You declined this invitation.");
      case "EXPIRED": return tr("inv_note_expired", "This invitation is no longer open.");
      case "CLOSED_ACCEPTED_OTHER": return tr("inv_note_closed", "This invitation was closed automatically because you accepted another project. It is not recorded as a refusal.");
    }
    return "";
  }

  function showMsg(text, ok) {
    const m = document.getElementById("ntDMsg");
    if (!m) return;
    m.hidden = !text; m.textContent = text || ""; m.className = "nt-msg " + (ok ? "ok" : "err");
  }

  function askConfirm(action) {
    const box = document.getElementById("ntConfirm");
    const others = invitations.filter(x => x.status === "PENDING" && x.invitation_id !== current.invitation_id).length;
    box.hidden = false;
    box.innerHTML = `${esc(action === "accept"
        ? tr("inv_confirm_accept", "Accept “{project}”? {n} other pending invitation(s) will be closed with the status “Closed – Student Accepted Another Project”.", { project: current.project_title || "", n: others })
        : tr("inv_confirm_decline", "Decline “{project}”? This cannot be undone.", { project: current.project_title || "" }))}
      <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:10px">
        <button class="nt-btn nt-btn-ghost" type="button" data-cancel>${esc(tr("cancel", "Cancel"))}</button>
        <button class="nt-btn ${action === "accept" ? "nt-btn-gold" : "nt-btn-danger"}" type="button" data-confirm="${action}">${esc(action === "accept" ? tr("inv_confirm_accept_btn", "Yes, accept") : tr("inv_confirm_decline_btn", "Yes, decline"))}</button>
      </div>`;
    box.querySelector("[data-confirm]").focus();
  }

  const ERRORS = {
    ACTIVE_PROJECT_EXISTS: ["inv_err_active", "You already have an active project. You can accept a new invitation after the company's final evaluation of that project."],
    INVITATION_NOT_PENDING: ["inv_err_not_pending", "This invitation is no longer pending."],
    INVITATION_STALE: ["inv_err_stale", "This project changed after the invitation was sent, so it can no longer be accepted."],
    INVITATION_NOT_FOUND: ["inv_err_not_found", "Invitation not found."],
    BUSY: ["inv_err_busy", "Another response is being processed. Please try again."],
    PROJECT_BUSY: ["inv_err_busy", "Another response is being processed. Please try again."],
  };

  async function respond(action) {
    if (busy) return;
    busy = true;
    document.querySelectorAll("#ntDFoot button, #ntConfirm button").forEach(b => b.disabled = true);
    const r = await N().api("phase3/invitation_respond.php", { body: { invitation_id: current.invitation_id, action } });
    busy = false;
    N().announce();
    await loadInvitations();
    await loadNotifications();
    const fresh = invitations.find(x => x.invitation_id === current.invitation_id);
    if (fresh) current = fresh;
    if (r.ok) {
      renderDetails({ ok: true, text: action === "accept"
        ? tr("inv_accepted_msg", "Invitation accepted. This is now your active project; your other pending invitations were closed.")
        : tr("inv_declined_msg", "Invitation declined.") });
    } else {
      const e = ERRORS[r.json.error] || ["inv_err_generic", "The response could not be saved. Please try again."];
      renderDetails({ ok: false, text: tr(e[0], e[1]) });
    }
  }

  async function openInvitation(id) {
    const r = await N().api(`phase3/my_invitations.php?id=${encodeURIComponent(id)}`);
    if (!r.ok) { showTab("inv"); return; }
    current = r.json.invitation;
    activeProject = r.json.active_project || null;
    renderActive();
    renderDetails();
    document.getElementById("ntOverlay").hidden = false;
    document.body.style.overflow = "hidden";
    document.getElementById("ntClose").focus();
    N().announce();
    loadNotifications();
  }

  function closeDialog() {
    document.getElementById("ntOverlay").hidden = true;
    document.body.style.overflow = "";
    current = null;
    const u = new URL(location.href);
    if (u.searchParams.has("invitation")) { u.searchParams.delete("invitation"); history.replaceState(null, "", u); }
  }

  /* ------------------------------------------------------------ events */
  document.getElementById("tabInv").addEventListener("click", () => showTab("inv"));
  document.getElementById("tabAll").addEventListener("click", () => showTab("all"));
  document.getElementById("ntInvList").addEventListener("click", e => {
    const b = e.target.closest("[data-open]");
    if (b) openInvitation(Number(b.dataset.open));
  });
  document.getElementById("ntList").addEventListener("click", async e => {
    const b = e.target.closest(".nt-notif");
    if (!b) return;
    if (b.dataset.unread === "1") { await N().api("notifications/mark_read.php", { body: { notification_id: Number(b.dataset.nid) } }); N().announce(); }
    if (b.dataset.inv) openInvitation(Number(b.dataset.inv)); else loadNotifications();
  });
  document.getElementById("ntMarkAll").addEventListener("click", async () => {
    const r = await N().api("notifications/mark_read.php", { body: { all: 1 } });
    if (r.ok) { N().announce(); loadNotifications(); }
  });
  document.getElementById("ntOverlay").addEventListener("click", e => {
    if (e.target.id === "ntOverlay" || e.target.closest("[data-close]")) return closeDialog();
    const act = e.target.closest("[data-act]");
    if (act && !act.disabled) return askConfirm(act.dataset.act);
    if (e.target.closest("[data-cancel]")) { document.getElementById("ntConfirm").hidden = true; return; }
    const conf = e.target.closest("[data-confirm]");
    if (conf) respond(conf.dataset.confirm);
  });
  document.getElementById("ntClose").addEventListener("click", closeDialog);
  document.addEventListener("keydown", e => { if (e.key === "Escape" && !document.getElementById("ntOverlay").hidden) closeDialog(); });

  // Another tab (or the bell) changed something: reload the lists.
  let reloadTimer = null;
  document.addEventListener("qoyn:notifications-count", () => {
    clearTimeout(reloadTimer);
    reloadTimer = setTimeout(() => { if (!busy) { loadInvitations(); loadNotifications(); } }, 300);
  });
  document.addEventListener("languageChanged", () => { renderActive(); renderInvitations(); loadNotifications(); if (current) renderDetails(); });

  async function start() {
    if (window.qoyneI18nReady) { try { await window.qoyneI18nReady; } catch (e) {} }
    if (!N()) { await new Promise(r => setTimeout(r, 50)); return start(); }
    const q = new URLSearchParams(location.search);
    showTab(q.get("tab") === "all" ? "all" : "inv");
    await Promise.all([loadInvitations(), loadNotifications()]);
    if (q.get("invitation")) openInvitation(Number(q.get("invitation")));
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start); else start();
})();
</script>
</body>
</html>
