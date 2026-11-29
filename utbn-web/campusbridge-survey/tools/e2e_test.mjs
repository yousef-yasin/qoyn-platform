// End-to-end test: drives headless Chrome over the DevTools protocol (no npm deps; Node 22+).
// Usage: start `php -S 127.0.0.1:8099 -t .` in campusbridge-survey, then
//        node tools/e2e_test.mjs [baseUrl] [screenshotDir]
import { spawn } from 'node:child_process';
import { mkdtempSync, writeFileSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const BASE = process.argv[2] || 'http://127.0.0.1:8099/';
const SHOTS = process.argv[3] || null;
const CHROME = ['C:/Program Files/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'].find(existsSync);
const PORT = 9333;

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let failures = 0;
const ok = (cond, msg) => { console.log((cond ? 'PASS ' : 'FAIL ') + msg); if (!cond) failures++; };

const proc = spawn(CHROME, ['--headless=new', '--disable-gpu', `--remote-debugging-port=${PORT}`,
  `--user-data-dir=${mkdtempSync(join(tmpdir(), 'cbtest-'))}`, '--window-size=1280,900', 'about:blank'], { stdio: 'ignore' });

async function connect() {
  for (let i = 0; i < 40; i++) {
    try {
      const list = await (await fetch(`http://127.0.0.1:${PORT}/json`)).json();
      const page = list.find((t) => t.type === 'page');
      if (page) return page.webSocketDebuggerUrl;
    } catch { /* not ready */ }
    await sleep(250);
  }
  throw new Error('chrome did not start');
}

const ws = new WebSocket(await connect());
await new Promise((r) => ws.addEventListener('open', r, { once: true }));
let seq = 0; const pending = new Map(); const errors = [];
ws.addEventListener('message', (ev) => {
  const m = JSON.parse(ev.data);
  if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); }
  if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
  if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') errors.push(m.params.args.map((a) => a.value).join(' '));
});
const send = (method, params = {}) => new Promise((res) => { const id = ++seq; pending.set(id, res); ws.send(JSON.stringify({ id, method, params })); });
const ev = async (expr) => {
  const r = await send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true });
  if (r.result?.exceptionDetails) throw new Error(r.result.exceptionDetails.exception?.description || 'eval error');
  return r.result?.result?.value;
};
const go = async (url) => { await send('Page.navigate', { url }); await sleep(1200); };
const shot = async (name, w = 1280, h = 900, full = true) => {
  if (!SHOTS) return;
  await send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: 1, mobile: w < 600 });
  await sleep(300);
  const r = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: full });
  writeFileSync(join(SHOTS, name + '.png'), Buffer.from(r.result.data, 'base64'));
};

await send('Page.enable'); await send('Runtime.enable');

// helpers executed in page
const H = `
  window.$q = (s) => document.querySelector(s);
  window.$$ = (s) => Array.from(document.querySelectorAll(s));
  window.act = (a) => $q('[data-act="' + a + '"]').click();
  window.title = () => ($q('#screenTitle') || {}).textContent;
  window.pick = (name, values) => values.forEach(v => { const i = $q('input[name="' + name + '"][value="' + v + '"]'); i.click(); });
`;

async function runBranch(group) {
  await go(BASE + 'index.html');
  await ev(`localStorage.clear(); location.reload()`); await sleep(1200);
  await ev(H);
  ok((await ev('title()')).includes('ساعدنا'), `[${group}] welcome screen shown`);
  if (group === 'hearing') await shot('01_welcome');
  await ev(`act('start')`);
  ok((await ev('title()')) === 'ما نوع الإعاقة؟', `[${group}] first question is disability type`);
  await ev(`act('next')`);
  ok((await ev(`$q('#err').textContent`)).length > 0, `[${group}] required validation blocks empty answer`);
  await ev(`pick('disability_type', ['${group}']); act('next')`);
  const sev = await ev(`$$('input[name="severity"]').map(i => i.value).join(',')`);
  ok(sev === (group === 'hearing' ? 'deaf,hoh' : 'blind,low_vision'), `[${group}] severity options match branch (${sev})`);
  await ev(`pick('severity', [$$('input[name="severity"]')[0].value]); act('next')`);
  await ev(`pick('lecture_language', ['mixed']); act('next')`);
  const probs = await ev(`$$('input[name="problems"]').map(i => i.value)`);
  const other = group === 'hearing' ? 'slides_inaccessible' : 'no_interpreter';
  ok(!probs.includes(other), `[${group}] other group's problems are hidden`);
  if (group === 'hearing') await shot('03_problems');
  await ev(`pick('problems', ${JSON.stringify(probs.slice(0, 3))}); act('next')`);
  const mrows = await ev(`$$('.matrix-item').length`);
  ok(mrows === 3, `[${group}] matrix shows only the 3 selected problems (${mrows})`);
  await ev(`act('next')`);
  ok((await ev(`$q('#err').textContent`)).includes('3'), `[${group}] matrix validation reports 3 missing`);
  await ev(`$$('.matrix-item').forEach((m, k) => { m.querySelectorAll('input[name^="freq__"]')[k % 4].click(); m.querySelectorAll('input[name^="impact__"]')[(k + 2) % 5].click(); })`);
  if (group === 'hearing') await shot('04_matrix');
  // go back, deselect one problem, return: matrix should shrink and keep others' ratings
  await ev(`act('back')`); await ev(`pick('problems', ['${probs[2]}']); act('next')`);
  ok((await ev(`$$('.matrix-item').length`)) === 2, `[${group}] back-navigation: matrix updates after deselecting a problem`);
  ok((await ev(`$$('.matrix-item input:checked').length`)) === 4, `[${group}] back-navigation: earlier ratings preserved`);
  await ev(`act('next')`);
  await ev(`pick('comprehension', ['25_50']); act('next')`);
  // exclusive "none"
  await ev(`pick('current_solutions', [$$('input[name="current_solutions"]')[0].value, $$('input[name="current_solutions"]')[1].value, 'none'])`);
  ok((await ev(`$$('input[name="current_solutions"]:checked').map(i=>i.value).join()`)) === 'none', `[${group}] "none" is exclusive`);
  await ev(`pick('current_solutions', [$$('input[name="current_solutions"]')[0].value])`);
  ok(!(await ev(`$q('input[name="current_solutions"][value="none"]').checked`)), `[${group}] selecting an option clears "none"`);
  await ev(`act('next')`);
  await ev(`pick('satisfaction', ['2']); act('next')`);
  await ev(`pick('top_improvement', [$$('input[name="top_improvement"]')[0].value]); act('next')`);
  ok((await ev('title()')) === 'تعرّف على CampusBridge', `[${group}] features intro screen shown`);
  const intro = await ev(`$$('.intro-features li b').map(b => b.textContent).join(' | ')`);
  ok(group === 'hearing' ? intro.includes('نص مباشر') : intro.includes('مساعد ذكي'), `[${group}] intro lists this group's features`);
  if (group === 'visual') await shot('05_intro_visual');
  await ev(`act('next')`);
  const fcount = await ev(`$$('.feature-card').length`);
  ok(fcount === 4, `[${group}] 4 features to rate`);
  await ev(`$$('.feature-card').forEach((c, k) => c.querySelectorAll('input')[[4,3,2,4][k]].click())`);
  if (group === 'hearing') await shot('06_features');
  await ev(`act('next')`);
  await ev(`pick('likelihood', ['4']); act('next')`);
  await ev(`pick('top_features', $$('input[name="top_features"]').slice(0,2).map(i=>i.value))`);
  ok((await ev(`$$('input[name="top_features"]:disabled').length`)) === 2, `[${group}] max-2 selection disables the rest`);
  await ev(`act('next')`);
  await ev(`pick('concerns', ['accuracy','internet']); act('next')`);
  await ev(`$q('textarea').value = 'اختبار اقتراح ${group}'; act('next')`);
  ok((await ev('title()')) === 'ملخص إجاباتك', `[${group}] review screen shown`);
  ok((await ev(`$$('.summary .row').length`)) === 14, `[${group}] summary lists all 14 answers`);
  await ev(`act('submit')`); await sleep(1200);
  const st = await ev(`$q('#status').textContent`);
  ok(st.includes('بنجاح'), `[${group}] submitted to server: ${st}`);
  const rid = await ev(`window.__cbSurvey.state.submitted.id`);
  ok(/^R-[0-9A-F]{8}$/.test(rid), `[${group}] server returned id ${rid}`);
  if (group === 'visual') await shot('07_summary_visual');
  return rid;
}

try {
  const r1 = await runBranch('hearing');
  const r2 = await runBranch('visual');

  // group switch resets group-specific answers
  await go(BASE + 'index.html'); await ev(`localStorage.clear(); location.reload()`); await sleep(1200); await ev(H);
  await ev(`act('start'); pick('disability_type',['hearing']); act('next'); pick('severity',['deaf']); act('next'); act('back'); act('back')`);
  await ev(`pick('disability_type',['visual']); act('next')`);
  ok((await ev(`$$('input[name="severity"]:checked').length`)) === 0 && (await ev(`window.__cbSurvey.state.answers.severity`)) === undefined, '[switch] changing disability type clears branch answers');

  // API stored both
  const api = await (await fetch(BASE + 'api/responses.php')).json();
  ok(api.responses.some((r) => r.id === r1) && api.responses.some((r) => r.id === r2), `[api] both responses stored (total ${api.count})`);

  // dashboard
  await go(BASE + 'dashboard.html'); await sleep(800);
  const kpi = await ev(`Array.from(document.querySelectorAll('.kpi .v')).map(e=>e.textContent)`);
  ok(kpi[0] === '200', `[dash] synthetic total = 200 (kpis: ${kpi.join(' / ')})`);
  ok(+kpi[1] + +kpi[2] === 200, '[dash] hearing + visual = 200');
  ok((await ev(`document.querySelectorAll('.chart-card').length`)) >= 10, '[dash] all chart cards rendered');
  await shot('08_dashboard');
  await ev(`document.getElementById('fSource').value='real'; document.getElementById('fSource').dispatchEvent(new Event('change'))`);
  const realTotal = await ev(`document.querySelector('.kpi .v').textContent`);
  ok(+realTotal === api.count, `[dash] real-data view shows ${realTotal} collected responses`);
  await ev(`document.getElementById('fSource').value='synthetic'; document.getElementById('fSource').dispatchEvent(new Event('change'))`);
  await ev(`document.getElementById('fSeverity').value='blind'; document.getElementById('fSeverity').dispatchEvent(new Event('change'))`);
  ok((await ev(`document.querySelector('.kpi .v').textContent`)) === '50', '[dash] severity filter (blind) = 50');
  // CSV export round-trip
  const csvOk = await ev(`(() => { const rows = CB.parseCSV(CB.toCSV(window.CB_SYNTHETIC)); return rows.length === 200 && rows[17].suggestion === window.CB_SYNTHETIC[17].suggestion; })()`);
  ok(csvOk, '[dash] CSV export/parse round-trip preserves 200 rows');
  await ev(`document.getElementById('fSeverity').value='all'; document.getElementById('fSeverity').dispatchEvent(new Event('change'))`);
  await shot('09_dashboard_mobile', 390, 844);
  await go(BASE + 'index.html'); await ev(`localStorage.clear(); location.reload()`); await sleep(1000);
  await shot('02_welcome_mobile', 390, 844, false);

  ok(errors.length === 0, 'no JS errors in console' + (errors.length ? ': ' + errors.join(' | ') : ''));
} catch (e) {
  console.log('FAIL exception: ' + e.message); failures++;
} finally {
  ws.close(); proc.kill();
}
console.log(failures ? `\n${failures} FAILED` : '\nALL PASSED');
process.exit(failures ? 1 : 0);
