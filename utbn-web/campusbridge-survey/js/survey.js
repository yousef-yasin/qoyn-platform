/* CampusBridge survey — branching questionnaire */
(function () {
  'use strict';
  var S = CB.S;
  var STORE_DRAFT = 'cb_survey_draft_v1';
  var STORE_LOCAL = 'cb_local_responses_v1';
  var GROUP_KEYS = ['severity', 'problems', 'problem_rating', 'current_solutions', 'top_improvement',
    'feature_usefulness', 'top_features'];

  var screen = document.getElementById('screen');
  var live = document.getElementById('live');

  /* screen sequence: welcome, every step, a features intro before the solution section, review */
  var flow = [{ kind: 'welcome' }];
  S.steps.forEach(function (st) {
    if (st.id === 'feature_usefulness') flow.push({ kind: 'intro' });
    flow.push({ kind: 'step', step: st });
  });
  flow.push({ kind: 'review' });

  var state = { pos: 0, answers: {}, submitted: null };

  /* ---------- helpers ---------- */
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function store(key, val) { try { localStorage.setItem(key, JSON.stringify(val)); } catch (e) { /* storage blocked */ } }
  function load(key) { try { return JSON.parse(localStorage.getItem(key)); } catch (e) { return null; } }
  function drop(key) { try { localStorage.removeItem(key); } catch (e) { /* ignore */ } }

  function group() { return state.answers.disability_type ? S.groups[state.answers.disability_type] : null; }

  function optionsFor(step) {
    if (!step.source) return [];
    if (step.source.indexOf('group.') === 0) {
      var g = group();
      return g ? g[step.source.slice(6)] : [];
    }
    return S[step.source] || [];
  }

  function stepCount() { return flow.length - 2; } // excludes welcome + review
  function announce(msg) { live.textContent = ''; setTimeout(function () { live.textContent = msg; }, 30); }
  function saveDraft() { if (!state.submitted) store(STORE_DRAFT, { pos: state.pos, answers: state.answers, at: Date.now() }); }

  /* ---------- rendering ---------- */
  function progressHTML() {
    var idx = state.pos; // 1..stepCount for question screens
    var total = stepCount();
    var pct = Math.round((Math.min(idx, total) / total) * 100);
    var cur = flow[state.pos];
    var sec = cur.kind === 'intro' ? 'solution' : cur.step ? cur.step.section : 'solution';
    var keys = Object.keys(S.sections);
    var curI = keys.indexOf(sec);
    return '<div class="progress">' +
      '<div class="progress-top"><span>الخطوة ' + idx + ' من ' + total + '</span><span>' + pct + '%</span></div>' +
      '<div class="progress-track" role="progressbar" aria-label="تقدم الاستبيان" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct + '">' +
      '<div class="progress-fill" style="width:' + pct + '%"></div></div>' +
      '<div class="sections" aria-hidden="true">' + keys.map(function (k, i) {
        return '<span class="' + (i === curI ? 'on' : i < curI ? 'done' : '') + '">' + esc(S.sections[k]) + '</span>';
      }).join('') + '</div></div>';
  }

  function navHTML(nextLabel) {
    return '<p class="error" id="err" role="alert"></p>' +
      '<div class="actions">' +
      '<button type="button" class="btn ghost" data-act="back">→ السابق</button>' +
      '<button type="button" class="btn" data-act="next">' + (nextLabel || 'التالي ←') + '</button>' +
      '</div>';
  }

  function renderWelcome() {
    var draft = load(STORE_DRAFT);
    var resume = draft && draft.answers && draft.answers.disability_type;
    screen.innerHTML =
      '<h1 id="screenTitle">ساعدنا نفهم تجربتك داخل المحاضرات</h1>' +
      '<p class="lead">هذا استبيان قصير لمشروع التخرج <b>CampusBridge</b>، وهو منصة تهدف إلى تسهيل متابعة المحاضرات الجامعية للطلبة الصم وضعاف السمع، والمكفوفين وضعاف البصر.</p>' +
      '<ul class="hero-list">' +
      '<li>نسألك عن المشاكل التي تواجهها أثناء المحاضرات وعن الحلول التي تستخدمها حالياً.</li>' +
      '<li>ثم نعرض عليك ميزات CampusBridge المقترحة لتقيّم مدى فائدتها لك.</li>' +
      '<li>الأسئلة تظهر حسب نوع الإعاقة التي تختارها فقط.</li>' +
      '</ul>' +
      '<div class="meta-row"><span class="chip">مدة الإجابة 4–6 دقائق</span><span class="chip">لا نطلب اسمك أو أي بيانات شخصية</span><span class="chip">متوافق مع قارئ الشاشة</span></div>' +
      '<p class="muted">مشاركتك طوعية، وتُستخدم الإجابات بشكل مجمّع لأغراض أكاديمية فقط. يمكنك التنقل للأمام والخلف وتعديل إجاباتك قبل الإرسال.</p>' +
      '<div class="actions">' +
      (resume ? '<button type="button" class="btn ghost" data-act="restart">بدء من جديد</button><button type="button" class="btn" data-act="resume">متابعة من حيث توقفت ←</button>'
        : '<span></span><button type="button" class="btn" data-act="start">ابدأ الاستبيان ←</button>') +
      '</div>';
  }

  function renderIntro() {
    var g = group();
    screen.innerHTML = progressHTML() +
      '<h2 id="screenTitle">تعرّف على CampusBridge</h2>' +
      '<p class="lead">فيما يلي الميزات المقترحة لـ' + esc(g.label === 'إعاقة سمعية' ? 'الطلبة الصم وضعاف السمع' : 'الطلبة المكفوفين وضعاف البصر') +
      '. في الأسئلة التالية سنطلب رأيك فيها.</p>' +
      '<ul class="intro-features">' + g.features.map(function (f) {
        return '<li><b>' + esc(f.label) + '</b>' + esc(f.desc) + '</li>';
      }).join('') + '</ul>' +
      '<p class="muted" style="margin-top:12px">يعمل CampusBridge على هاتفك أو حاسوبك دون الحاجة إلى كاميرا.</p>' +
      navHTML();
  }

  function choiceHTML(step, opts, type) {
    var a = state.answers[step.id];
    var multi = type === 'multi';
    var maxReached = multi && step.max && (a || []).length >= step.max;
    return '<div class="options">' + opts.map(function (o) {
      var checked = multi ? (a || []).indexOf(o.code) > -1 : a === o.code;
      var dis = multi && maxReached && !checked;
      return '<label class="opt"><input type="' + (multi ? 'checkbox' : 'radio') + '" name="' + step.id + '" value="' + esc(o.code) + '"' +
        (checked ? ' checked' : '') + (dis ? ' disabled' : '') + (o.exclusive ? ' data-exclusive="1"' : '') + '><span>' + esc(o.label) + '</span></label>';
    }).join('') + '</div>';
  }

  function pillGroup(name, list, current, labelId) {
    return '<div class="pills" role="radiogroup" aria-labelledby="' + labelId + '">' + list.map(function (o) {
      return '<label class="pill"><input type="radio" name="' + name + '" value="' + o.code + '"' +
        (String(current) === o.code ? ' checked' : '') + '><span>' + esc(o.label) + '</span></label>';
    }).join('') + '</div>';
  }

  function renderStep(step) {
    var g = group();
    var body = '';
    if (step.type === 'group') {
      body = '<div class="options">' + Object.keys(S.groups).map(function (k) {
        var gg = S.groups[k];
        return '<label class="opt opt-big"><input type="radio" name="disability_type" value="' + k + '"' +
          (state.answers.disability_type === k ? ' checked' : '') + '><span><strong>' + esc(gg.label) + '</strong><span>' + esc(gg.hint) + '</span></span></label>';
      }).join('') + '</div>';
    } else if (step.type === 'single' || step.type === 'multi') {
      body = choiceHTML(step, optionsFor(step), step.type);
    } else if (step.type === 'scale') {
      body = '<div class="scale">' + ['1', '2', '3', '4', '5'].map(function (v) {
        return '<label class="opt"><input type="radio" name="' + step.id + '" value="' + v + '"' +
          (String(state.answers[step.id]) === v ? ' checked' : '') + '><b>' + v + '</b><span>' + esc(step.labels[v]) + '</span></label>';
      }).join('') + '</div>';
    } else if (step.type === 'matrix') {
      var rows = state.answers.problems || [];
      var cur = state.answers.problem_rating || {};
      body = rows.map(function (code, i) {
        var r = cur[code] || {};
        return '<div class="matrix-item" role="group" aria-labelledby="mx' + i + '"><h3 id="mx' + i + '">' + esc(CB.labelOf(state.answers.disability_type, 'problems', code)) + '</h3>' +
          '<div class="matrix-row"><span id="mxf' + i + '">التكرار</span>' + pillGroup('freq__' + code, S.frequency, r.freq, 'mx' + i + ' mxf' + i) + '</div>' +
          '<div class="matrix-row"><span id="mxi' + i + '">التأثير على الفهم</span>' + pillGroup('impact__' + code, S.impact, r.impact, 'mx' + i + ' mxi' + i) + '</div></div>';
      }).join('');
    } else if (step.type === 'features') {
      var fu = state.answers.feature_usefulness || {};
      body = g.features.map(function (f, i) {
        return '<div class="feature-card" role="group" aria-labelledby="ft' + i + '"><h3 id="ft' + i + '">' + esc(f.label) + '</h3><p>' + esc(f.desc) + '</p>' +
          pillGroup('use__' + f.code, ['1', '2', '3', '4', '5'].map(function (v) { return { code: v, label: v + ' · ' + S.scale5[v] }; }), fu[f.code], 'ft' + i) + '</div>';
      }).join('');
    } else if (step.type === 'text') {
      body = '<label class="sr-only" for="txt">' + esc(step.title) + '</label><textarea id="txt" name="suggestion" maxlength="1000" placeholder="' + esc(step.placeholder) + '">' + esc(state.answers.suggestion || '') + '</textarea>';
    }
    var isLast = flow[state.pos + 1] && flow[state.pos + 1].kind === 'review';
    screen.innerHTML = progressHTML() +
      '<fieldset><legend class="q-title" id="screenTitle">' + esc(step.title) + (step.required ? '' : '') + '</legend>' +
      (step.help ? '<p class="q-help">' + esc(step.help) + '</p>' : '<div style="height:12px"></div>') +
      body + '</fieldset>' + navHTML(isLast ? 'مراجعة الإجابات ←' : '');
  }

  function answerText(step) {
    var a = state.answers[step.id];
    var g = state.answers.disability_type;
    if (step.type === 'group') return a ? S.groups[a].label : '';
    if (step.type === 'single') return a ? CB.labelOf(g, step.source.replace('group.', ''), a) : '';
    if (step.type === 'multi') return (a || []).map(function (c) { return CB.labelOf(g, step.source.replace('group.', ''), c); }).join('، ');
    if (step.type === 'scale') return a ? a + ' – ' + step.labels[a] : '';
    if (step.type === 'matrix') {
      return Object.keys(a || {}).map(function (c) {
        return CB.labelOf(g, 'problems', c) + ': ' + CB.labelOf(g, 'frequency', a[c].freq) + '، ' + CB.labelOf(g, 'impact', a[c].impact);
      }).join(' • ');
    }
    if (step.type === 'features') {
      return S.groups[g].features.map(function (f) { return f.label + ': ' + ((a || {})[f.code] || '–') + '/5'; }).join(' • ');
    }
    return a || '— لا يوجد —';
  }

  function renderReview() {
    var done = !!state.submitted;
    screen.innerHTML =
      '<h2 id="screenTitle">' + (done ? 'شكراً لمشاركتك! هذا ملخص إجاباتك' : 'ملخص إجاباتك') + '</h2>' +
      '<p class="muted">' + (done ? 'رقم الاستجابة: <b>' + esc(state.submitted.id) + '</b>' : 'راجع إجاباتك ويمكنك تعديل أي إجابة قبل الإرسال.') + '</p>' +
      '<div class="summary"><dl>' + S.steps.map(function (st) {
        var idx = flow.findIndex(function (f) { return f.step === st; });
        return '<div class="row"><dt>' + esc(st.title) + (done ? '' : '<button type="button" class="edit-link no-print" data-goto="' + idx + '">تعديل</button>') + '</dt><dd>' + esc(answerText(st) || '—') + '</dd></div>';
      }).join('') + '</dl></div>' +
      '<p class="status" id="status" role="status">' + (done ? esc(state.submitted.msg) : '') + '</p>' +
      '<div class="actions">' + (done
        ? '<button type="button" class="btn ghost" data-act="csv">تنزيل إجاباتي CSV</button><button type="button" class="btn ghost" data-act="print">طباعة / حفظ PDF</button><button type="button" class="btn" data-act="new">استجابة جديدة</button>'
        : '<button type="button" class="btn ghost" data-act="back">→ السابق</button><button type="button" class="btn" data-act="submit">إرسال الإجابات</button>') +
      '</div>' + (done ? '<p class="muted no-print" style="margin-top:14px"><a href="dashboard.html">عرض لوحة النتائج ←</a></p>' : '');
  }

  function render(focus) {
    var cur = flow[state.pos];
    if (cur.kind === 'welcome') renderWelcome();
    else if (cur.kind === 'intro') renderIntro();
    else if (cur.kind === 'review') renderReview();
    else renderStep(cur.step);
    if (focus !== false) {
      var t = document.getElementById('screenTitle');
      screen.focus({ preventScroll: true });
      if (t) announce(t.textContent);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

  /* ---------- input handling ---------- */
  function readStep(step) {
    var a = state.answers;
    if (step.type === 'group' || step.type === 'single' || step.type === 'scale') {
      var el = screen.querySelector('input[name="' + step.id + '"]:checked');
      var prev = a[step.id];
      a[step.id] = el ? el.value : undefined;
      if (step.type === 'group' && el) onGroupChange(prev, el.value);
    } else if (step.type === 'multi') {
      a[step.id] = Array.prototype.map.call(screen.querySelectorAll('input[name="' + step.id + '"]:checked'), function (i) { return i.value; });
    } else if (step.type === 'matrix') {
      var out = {};
      (a.problems || []).forEach(function (c) {
        var f = screen.querySelector('input[name="freq__' + c + '"]:checked');
        var im = screen.querySelector('input[name="impact__' + c + '"]:checked');
        out[c] = { freq: f ? f.value : '', impact: im ? im.value : '' };
      });
      a.problem_rating = out;
    } else if (step.type === 'features') {
      var fu = {};
      group().features.forEach(function (f) {
        var el2 = screen.querySelector('input[name="use__' + f.code + '"]:checked');
        if (el2) fu[f.code] = el2.value;
      });
      a.feature_usefulness = fu;
    } else if (step.type === 'text') {
      a.suggestion = screen.querySelector('textarea').value.trim().slice(0, 1000);
    }
  }

  function validate(step) {
    var a = state.answers[step.id];
    if (!step.required) return '';
    if (step.type === 'multi') {
      if (!a || !a.length) return 'يرجى اختيار إجابة واحدة على الأقل.';
      if (step.max && a.length > step.max) return 'يمكنك اختيار ' + step.max + ' كحد أقصى.';
      return '';
    }
    if (step.type === 'matrix') {
      var miss = (state.answers.problems || []).filter(function (c) { return !a[c].freq || !a[c].impact; });
      return miss.length ? 'يرجى تحديد التكرار والتأثير لكل مشكلة (' + miss.length + ' متبقية).' : '';
    }
    if (step.type === 'features') {
      var n = group().features.filter(function (f) { return !(a || {})[f.code]; }).length;
      return n ? 'يرجى تقييم جميع الميزات (' + n + ' متبقية).' : '';
    }
    return a ? '' : 'يرجى اختيار إجابة للمتابعة.';
  }

  function onGroupChange(prev, next) {
    if (prev && prev !== next) {
      GROUP_KEYS.forEach(function (k) { delete state.answers[k]; });
      announce('تم تغيير نوع الإعاقة، وأُعيد ضبط الأسئلة الخاصة بالفئة.');
    }
  }

  function next() {
    var cur = flow[state.pos];
    if (cur.kind === 'step') {
      readStep(cur.step);
      var err = validate(cur.step);
      if (err) {
        var box = document.getElementById('err');
        box.textContent = err;
        var first = screen.querySelector('input:not(:checked):not(:disabled), textarea');
        if (first) first.focus();
        return;
      }
      if (cur.step.id === 'problems') {
        // keep ratings only for still-selected problems
        var pr = state.answers.problem_rating || {};
        Object.keys(pr).forEach(function (k) { if (state.answers.problems.indexOf(k) < 0) delete pr[k]; });
        state.answers.problem_rating = pr;
      }
    }
    state.pos = Math.min(state.pos + 1, flow.length - 1);
    saveDraft();
    render();
  }

  function back() {
    var cur = flow[state.pos];
    if (cur.kind === 'step') readStep(cur.step); // keep partial answers when going back
    state.pos = Math.max(state.pos - 1, 0);
    saveDraft();
    render();
  }

  function submit() {
    var btn = screen.querySelector('[data-act="submit"]');
    if (btn) { btn.disabled = true; btn.textContent = 'جارٍ الإرسال…'; }
    var payload = { answers: state.answers, client_time: new Date().toISOString() };
    var finish = function (id, msg) {
      state.submitted = { id: id, msg: msg, at: new Date().toISOString().slice(0, 16).replace('T', ' ') };
      drop(STORE_DRAFT);
      render();
    };
    var fallback = function () {
      var list = load(STORE_LOCAL) || [];
      var id = 'LOC-' + Date.now().toString(36).toUpperCase();
      list.push({ id: id, submitted_at: new Date().toISOString().slice(0, 16).replace('T', ' '), answers: state.answers });
      store(STORE_LOCAL, list);
      finish(id, 'تعذّر الوصول إلى الخادم، فحُفظت إجاباتك على هذا الجهاز وتظهر في لوحة النتائج على هذا المتصفح.');
    };
    if (location.protocol === 'file:') { fallback(); return; }
    fetch('api/save_response.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
    }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (res.ok && res.j.ok) finish(res.j.id, 'تم إرسال إجاباتك بنجاح.');
        else fallback();
      }).catch(fallback);
  }

  /* exclusive "none" + max selection behaviour, live */
  screen.addEventListener('change', function (e) {
    var t = e.target;
    if (t.type === 'checkbox') {
      var boxes = screen.querySelectorAll('input[name="' + t.name + '"]');
      if (t.checked && t.dataset.exclusive) {
        boxes.forEach(function (b) { if (b !== t) b.checked = false; });
      } else if (t.checked) {
        boxes.forEach(function (b) { if (b.dataset.exclusive) b.checked = false; });
      }
      var cur = flow[state.pos];
      if (cur.step && cur.step.max) {
        var n = screen.querySelectorAll('input[name="' + t.name + '"]:checked').length;
        boxes.forEach(function (b) { if (!b.checked) b.disabled = n >= cur.step.max; });
        if (n >= cur.step.max) announce('وصلت إلى الحد الأقصى (' + cur.step.max + ').');
      }
    }
    var err = document.getElementById('err');
    if (err) err.textContent = '';
  });

  screen.addEventListener('click', function (e) {
    var b = e.target.closest('[data-act],[data-goto]');
    if (!b) return;
    if (b.dataset.goto) { state.pos = +b.dataset.goto; render(); return; }
    var act = b.dataset.act;
    if (act === 'start') { state.pos = 1; render(); }
    else if (act === 'resume') { var d = load(STORE_DRAFT); state.answers = d.answers || {}; state.pos = Math.max(1, d.pos || 1); render(); }
    else if (act === 'restart') { drop(STORE_DRAFT); state.answers = {}; state.pos = 1; render(); }
    else if (act === 'next') next();
    else if (act === 'back') back();
    else if (act === 'submit') submit();
    else if (act === 'print') window.print();
    else if (act === 'csv') {
      var row = CB.flatten(state.answers, { response_id: state.submitted.id, submitted_at: state.submitted.at, data_type: 'real' });
      CB.download('campusbridge_my_response_' + state.submitted.id + '.csv', CB.toCSV([row]));
    }
    else if (act === 'new') { state = { pos: 1, answers: {}, submitted: null }; render(); }
  });

  screen.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); next(); }
  });

  /* ---------- accessibility toolbar ---------- */
  var root = document.documentElement;
  var fs = load('cb_fs') || 17;
  var contrast = load('cb_contrast') === true;
  function applyPrefs() {
    root.style.setProperty('--fs', fs + 'px');
    if (contrast) root.setAttribute('data-contrast', 'high'); else root.removeAttribute('data-contrast');
    document.getElementById('contrast').setAttribute('aria-pressed', String(contrast));
  }
  document.getElementById('fontUp').onclick = function () { fs = Math.min(24, fs + 1); store('cb_fs', fs); applyPrefs(); };
  document.getElementById('fontDown').onclick = function () { fs = Math.max(14, fs - 1); store('cb_fs', fs); applyPrefs(); };
  document.getElementById('contrast').onclick = function () { contrast = !contrast; store('cb_contrast', contrast); applyPrefs(); };
  document.getElementById('readAloud').onclick = function () {
    if (!('speechSynthesis' in window)) { announce('القراءة الصوتية غير مدعومة في هذا المتصفح.'); return; }
    speechSynthesis.cancel();
    var parts = [];
    var t = document.getElementById('screenTitle'); if (t) parts.push(t.textContent);
    screen.querySelectorAll('.q-help, .opt span, .opt strong, .matrix-item h3, .feature-card h3, .intro-features li').forEach(function (n) { parts.push(n.textContent); });
    var u = new SpeechSynthesisUtterance(parts.join('. '));
    u.lang = 'ar';
    var v = speechSynthesis.getVoices().filter(function (x) { return /^ar/i.test(x.lang); })[0];
    if (v) u.voice = v;
    speechSynthesis.speak(u);
  };
  applyPrefs();
  render(false);

  window.__cbSurvey = { get state() { return state; }, flow: flow }; // for automated tests
})();
