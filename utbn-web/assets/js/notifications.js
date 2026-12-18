/* utbn-web/assets/js/notifications.js
 *
 * Phase 3.11 -- student notification bell (unread count + latest list) and the
 * shared helpers used by notifications.php. Self-contained: it injects its own
 * bell into the page's first ".nav-right" (shared header, student dashboard,
 * my_capstone) and its own scoped CSS, so no host page duplicates markup.
 *
 * Data: GET  api/notifications/list.php (?count_only=1)
 *       POST api/notifications/mark_read.php
 * Freshness: polled every 45 s, on tab focus, and immediately after any state
 * change in this or another tab (BroadcastChannel / storage event).
 */
(function () {
  "use strict";
  if (window.QoynNotify) return;

  const API = "../utbn-backend/api";
  const POLL_MS = 45000;
  const channel = ("BroadcastChannel" in window) ? new BroadcastChannel("qoyn-notifications") : null;

  /* ---------------------------------------------------------------- i18n */
  function tr(key, fallback, vars) {
    let v = (typeof window.t === "function") ? window.t(key) : key;
    if (!v || v === key) v = fallback;
    if (vars) Object.keys(vars).forEach(k => { v = v.split("{" + k + "}").join(vars[k]); });
    return v;
  }
  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  }
  function lang() { return (localStorage.getItem("lang") === "en") ? "en" : "ar"; }

  const STATUS = {
    PENDING:               ["inv_status_pending", "Pending"],
    ACCEPTED:              ["inv_status_accepted", "Accepted"],
    DECLINED:              ["inv_status_declined", "Declined"],
    EXPIRED:               ["inv_status_expired", "Expired"],
    CLOSED_ACCEPTED_OTHER: ["inv_status_closed_other", "Closed – Student Accepted Another Project"],
  };
  function statusLabel(s) { const x = STATUS[s]; return x ? tr(x[0], x[1]) : (s || ""); }
  function statusChip(s) { return s ? `<span class="qn-chip qn-chip-${esc(String(s).toLowerCase())}">${esc(statusLabel(s))}</span>` : ""; }

  function fmtDate(v, withTime) {
    if (!v) return "—";
    const d = new Date(String(v).replace(" ", "T"));
    if (isNaN(d)) return esc(v);
    const o = withTime ? { dateStyle: "medium", timeStyle: "short" } : { dateStyle: "medium" };
    try { return new Intl.DateTimeFormat(lang() === "ar" ? "ar-JO" : "en-GB", o).format(d); } catch (e) { return d.toLocaleString(); }
  }

  function notificationText(n) {
    const d = n.data || {};
    const vars = { company: esc(d.company_name || tr("notif_a_company", "A company")), project: esc(d.project_title || "") };
    switch (n.type) {
      case "invitation_received":  return tr("notif_invitation_received", "{company} invited you to join “{project}”.", vars);
      case "invitation_accepted":  return tr("notif_invitation_accepted", "You accepted the invitation to “{project}”. It is now your active project.", vars);
      case "invitation_declined":  return tr("notif_invitation_declined", "You declined the invitation to “{project}”.", vars);
      case "invitation_expired":   return tr("notif_invitation_expired", "The invitation to “{project}” is no longer open (expired).", vars);
      case "invitation_closed":    return tr("notif_invitation_closed", "The invitation to “{project}” was closed because you accepted another project.", vars);
      case "project_completed":    return tr("notif_project_completed", "{company} completed its final evaluation of “{project}”. You can now receive new project invitations.", vars);
    }
    return esc(n.type);
  }
  function notificationHref(n) {
    return n.invitation_id ? `notifications.php?invitation=${encodeURIComponent(n.invitation_id)}` : "notifications.php?tab=all";
  }

  /* ---------------------------------------------------------------- API */
  async function api(path, opts) {
    opts = opts || {};
    const init = { credentials: "include", method: opts.method || "GET", headers: {} };
    if (opts.body !== undefined) {
      init.method = "POST";
      init.headers["Content-Type"] = "application/json";
      init.headers["X-CSRF-Token"] = localStorage.getItem("csrf_token") || "";
      init.body = JSON.stringify(opts.body);
    }
    let res, json = null;
    try {
      res = await fetch(`${API}/${path}`, init);
      json = await res.json().catch(() => null);
    } catch (e) {
      return { ok: false, status: 0, json: { ok: false, error: "NETWORK_ERROR" } };
    }
    return { ok: !!(res.ok && json && json.ok), status: res.status, json: json || { ok: false } };
  }

  /* ---------------------------------------------------------------- bell */
  let bell = null, badge = null, panel = null, listEl = null, open = false, lastCount = null;

  function injectCss() {
    if (document.getElementById("qnBellCss")) return;
    const st = document.createElement("style");
    st.id = "qnBellCss";
    st.textContent = `
.qn-wrap{position:relative;display:inline-flex;align-items:center;margin-inline-end:10px}
.qn-bell{position:relative;width:40px;height:40px;border-radius:50%;border:1px solid rgba(10,46,93,.14);background:#fff;color:#0A2E5D;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;padding:0;transition:background .15s,box-shadow .15s}
.qn-bell:hover,.qn-bell[aria-expanded="true"]{background:#FFF4DF;box-shadow:0 4px 14px rgba(10,46,93,.12)}
.qn-bell:focus-visible{outline:2px solid #FFC24A;outline-offset:2px}
.qn-bell svg{width:20px;height:20px}
.qn-badge{position:absolute;top:-3px;inset-inline-end:-3px;min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:#D93025;color:#fff;font:700 11px/18px Poppins,system-ui,sans-serif;text-align:center;box-shadow:0 0 0 2px #fff}
.qn-badge[hidden]{display:none}
.qn-panel{position:absolute;top:calc(100% + 10px);inset-inline-end:0;width:360px;max-width:calc(100vw - 24px);background:#fff;border:1px solid #E8ECF3;border-radius:14px;box-shadow:0 18px 40px rgba(10,25,56,.18);z-index:4000;overflow:hidden;font-family:Poppins,system-ui,sans-serif;text-align:start}
.qn-panel[hidden]{display:none}
.qn-head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 14px;border-bottom:1px solid #E8ECF3}
.qn-head b{color:#0A2E5D;font-size:14px}
.qn-link{background:none;border:0;color:#0A2E5D;font:600 12px Poppins,system-ui,sans-serif;cursor:pointer;text-decoration:underline;padding:0}
.qn-list{max-height:min(420px,60vh);overflow:auto}
.qn-item{display:block;padding:11px 14px;border-bottom:1px solid #F0F2F6;color:#0A1938;text-decoration:none;font-size:12.5px;line-height:1.45}
.qn-item:hover{background:#F6F7F9}
.qn-item.unread{background:#FFF9EC}
.qn-item.unread::before{content:"";display:inline-block;width:7px;height:7px;border-radius:50%;background:#D93025;margin-inline-end:6px;vertical-align:middle}
.qn-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:5px;color:#6D7890;font-size:11px}
.qn-empty{padding:22px 14px;color:#6D7890;font-size:12.5px;text-align:center}
.qn-foot{display:block;padding:11px 14px;text-align:center;font:600 12.5px Poppins,system-ui,sans-serif;color:#0A2E5D;text-decoration:none;background:#F6F7F9}
.qn-chip{display:inline-block;padding:2px 8px;border-radius:999px;font:600 10.5px/1.6 Poppins,system-ui,sans-serif;background:#EEF1F6;color:#33415C;white-space:normal}
.qn-chip-pending{background:#FFF4DF;color:#8A5A00}
.qn-chip-accepted{background:#E3F6EC;color:#0B6B3A}
.qn-chip-declined{background:#FDEAEA;color:#B00020}
.qn-chip-expired{background:#EEF1F6;color:#56607A}
.qn-chip-closed_accepted_other{background:#E8EEFB;color:#1F3A7A}
@media (max-width:640px){.qn-panel{position:fixed;top:64px;inset-inline:12px;width:auto}}
`;
    document.head.appendChild(st);
  }

  function mountBell() {
    const host = document.querySelector(".nav-right");
    if (!host || document.getElementById("qnBell")) return;
    injectCss();
    const wrap = document.createElement("div");
    wrap.className = "qn-wrap";
    wrap.innerHTML = `
      <button class="qn-bell" id="qnBell" type="button" aria-haspopup="true" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        <span class="qn-badge" id="qnBadge" hidden>0</span>
      </button>
      <div class="qn-panel" id="qnPanel" role="dialog" hidden>
        <div class="qn-head"><b id="qnTitle"></b><button class="qn-link" type="button" id="qnMarkAll"></button></div>
        <div class="qn-list" id="qnList"></div>
        <a class="qn-foot" id="qnAll" href="notifications.php"></a>
      </div>`;
    host.insertBefore(wrap, host.firstChild);
    bell = wrap.querySelector("#qnBell");
    badge = wrap.querySelector("#qnBadge");
    panel = wrap.querySelector("#qnPanel");
    listEl = wrap.querySelector("#qnList");
    applyBellTexts();

    bell.addEventListener("click", e => { e.stopPropagation(); setOpen(!open); });
    panel.addEventListener("click", e => e.stopPropagation());
    document.addEventListener("click", () => setOpen(false));
    document.addEventListener("keydown", e => { if (e.key === "Escape") setOpen(false); });
    wrap.querySelector("#qnMarkAll").addEventListener("click", async () => {
      const r = await api("notifications/mark_read.php", { body: { all: 1 } });
      if (r.ok) { setCount(r.json.unread_count); announce(); renderList(); }
    });
    listEl.addEventListener("click", async e => {
      const a = e.target.closest("a.qn-item");
      if (!a) return;
      e.preventDefault();
      if (a.dataset.unread === "1") await api("notifications/mark_read.php", { body: { notification_id: Number(a.dataset.id) } });
      announce();
      window.location.href = a.getAttribute("href");
    });
  }

  function applyBellTexts() {
    if (!bell) return;
    bell.setAttribute("aria-label", tr("notifications_title", "Notifications"));
    bell.title = tr("notifications_title", "Notifications");
    document.getElementById("qnTitle").textContent = tr("notifications_title", "Notifications");
    document.getElementById("qnMarkAll").textContent = tr("notifications_mark_all_read", "Mark all as read");
    document.getElementById("qnAll").textContent = tr("notifications_view_all", "View all notifications and invitations");
  }

  function setCount(n) {
    n = Number(n) || 0;
    lastCount = n;
    if (!badge) return;
    badge.hidden = n <= 0;
    badge.textContent = n > 99 ? "99+" : String(n);
    bell.setAttribute("aria-label", tr("notifications_title", "Notifications") + (n > 0 ? ` (${n})` : ""));
    document.dispatchEvent(new CustomEvent("qoyn:notifications-count", { detail: { unread: n } }));
  }

  async function setOpen(v) {
    if (!panel) return;
    open = v;
    panel.hidden = !v;
    bell.setAttribute("aria-expanded", v ? "true" : "false");
    if (v) await renderList();
  }

  async function renderList() {
    if (!listEl) return;
    const r = await api("notifications/list.php?limit=8");
    if (!r.ok) { listEl.innerHTML = `<div class="qn-empty">${esc(tr("notifications_load_failed", "Notifications could not be loaded."))}</div>`; return; }
    setCount(r.json.unread_count);
    const items = r.json.notifications || [];
    if (!items.length) { listEl.innerHTML = `<div class="qn-empty">${esc(tr("notifications_empty", "You have no notifications yet."))}</div>`; return; }
    listEl.innerHTML = items.map(n => `
      <a class="qn-item${n.is_read ? "" : " unread"}" href="${esc(notificationHref(n))}" data-id="${n.id}" data-unread="${n.is_read ? 0 : 1}">
        ${notificationText(n)}
        <div class="qn-meta"><span>${esc(fmtDate(n.created_at, true))}</span>${n.type === "invitation_received" ? statusChip(n.invitation_status) : ""}</div>
      </a>`).join("");
  }

  async function refresh() {
    if (!bell) return;
    const r = await api("notifications/list.php?count_only=1");
    if (r.ok) setCount(r.json.unread_count);
    if (open) await renderList();
  }

  /** Tell this and every other open tab that notification state changed. */
  function announce() {
    try { channel && channel.postMessage({ type: "changed", at: Date.now() }); } catch (e) {}
    try { localStorage.setItem("qoyn_notifications_changed", String(Date.now())); } catch (e) {}
    document.dispatchEvent(new CustomEvent("qoyn:notifications-changed"));
  }

  if (channel) channel.onmessage = () => refresh();
  window.addEventListener("storage", e => { if (e.key === "qoyn_notifications_changed") refresh(); });
  document.addEventListener("qoyn:notifications-changed", () => refresh());
  document.addEventListener("visibilitychange", () => { if (!document.hidden) refresh(); });
  document.addEventListener("languageChanged", () => { applyBellTexts(); if (lastCount !== null) setCount(lastCount); if (open) renderList(); });

  function start() {
    mountBell();
    if (!bell) return;
    const ready = window.qoyneI18nReady && typeof window.qoyneI18nReady.then === "function" ? window.qoyneI18nReady : Promise.resolve();
    ready.then(() => { applyBellTexts(); refresh(); });
    setInterval(() => { if (!document.hidden) refresh(); }, POLL_MS);
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start); else start();

  window.QoynNotify = { api, tr, esc, fmtDate, statusLabel, statusChip, notificationText, notificationHref, refresh, announce };
})();
