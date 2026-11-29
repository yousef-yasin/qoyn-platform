/* CampusBridge results dashboard */
(function () {
  'use strict';
  var S = CB.S;
  var GROUPS = ['hearing', 'visual'];
  var GLABEL = { hearing: 'إعاقة سمعية', visual: 'إعاقة بصرية' };
  var SEV = { deaf: 'أصم', hoh: 'ضعيف سمع', blind: 'كفيف', low_vision: 'ضعيف بصر' };
  var COMP_COLORS = ['#104281', '#256abf', '#5598e7', '#9ec5f4']; // ordinal blue ramp: lt25 -> gt75

  var data = { synthetic: (window.CB_SYNTHETIC || []).slice(), real: [], imported: [] };
  var dash = document.getElementById('dash');
  var tip = document.getElementById('tip');

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function split(v) { return v ? String(v).split('|').filter(Boolean) : []; }
  function pct(n, d) { return d ? Math.round((n / d) * 100) : 0; }
  function mean(arr) { return arr.length ? arr.reduce(function (a, b) { return a + b; }, 0) / arr.length : 0; }
  function fmt(x) { return (Math.round(x * 10) / 10).toFixed(1); }

  /* ---------- data loading ---------- */
  function loadReal() {
    var rows = [];
    try {
      (JSON.parse(localStorage.getItem('cb_local_responses_v1')) || []).forEach(function (r) {
        rows.push(CB.flatten(r.answers, { response_id: r.id, submitted_at: r.submitted_at, data_type: 'real' }));
      });
    } catch (e) { /* storage blocked */ }
    if (location.protocol === 'file:') { data.real = rows; return Promise.resolve(); }
    return fetch('api/responses.php', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
      (j.responses || []).forEach(function (r) {
        rows.push(CB.flatten(r.answers, { response_id: r.id, submitted_at: r.submitted_at, data_type: 'real' }));
      });
    }).catch(function () { /* server unavailable: local only */ }).then(function () { data.real = rows; });
  }

  function currentRows() {
    var src = document.getElementById('fSource').value;
    var sev = document.getElementById('fSeverity').value;
    var rows = src === 'synthetic' ? data.synthetic : src === 'real' ? data.real.concat(data.imported) : data.synthetic.concat(data.real, data.imported);
    if (sev !== 'all') rows = rows.filter(function (r) { return r.severity === sev; });
    return rows;
  }

  /* ---------- chart primitives (HTML bars, RTL) ---------- */
  function barList(items, opts) {
    // items: [{label, values:[{v, max, group, text, tip}]}]
    opts = opts || {};
    if (!items.length) return '<div class="empty">لا توجد بيانات</div>';
    return '<div class="bars">' + items.map(function (it) {
      return '<div class="bar-row"><div class="bar-label">' + esc(it.label) + '</div><div class="bar-tracks">' +
        it.values.map(function (v) {
          var w = v.max ? Math.max(0.5, (v.v / v.max) * 100) : 0;
          return '<div class="bar-track bar-hit" data-tip="' + esc(v.tip || '') + '"><div class="bar ' + (v.group || 'single') + '" style="width:calc(' + w + '% - 48px)"></div><span class="bar-val">' + esc(v.text) + '</span></div>';
        }).join('') + '</div></div>';
    }).join('') + '</div>';
  }

  function table(head, rows) {
    return '<details class="table-view"><summary>عرض كجدول</summary><div class="table-scroll"><table><thead><tr>' +
      head.map(function (h) { return '<th>' + esc(h) + '</th>'; }).join('') + '</tr></thead><tbody>' +
      rows.map(function (r) { return '<tr>' + r.map(function (c) { return '<td>' + esc(c) + '</td>'; }).join('') + '</tr>'; }).join('') +
      '</tbody></table></div></details>';
  }

  function legend(groups) {
    return '<div class="legend">' + groups.map(function (g) {
      return '<span><i style="background:var(--' + g + ')"></i>' + GLABEL[g] + '</span>';
    }).join('') + '</div>';
  }

  function card(title, sub, body, cls) {
    return '<section class="chart-card ' + (cls || '') + '"><h2>' + esc(title) + '</h2>' + (sub ? '<p class="sub">' + esc(sub) + '</p>' : '') + body + '</section>';
  }

  /* ---------- aggregations ---------- */
  function byGroup(rows) {
    var o = { hearing: [], visual: [] };
    rows.forEach(function (r) { if (o[r.disability_type]) o[r.disability_type].push(r); });
    return o;
  }

  function countMulti(rows, field, list) {
    return list.map(function (o) {
      var n = rows.filter(function (r) { return split(r[field]).indexOf(o.code) > -1; }).length;
      return { code: o.code, label: o.label, n: n, p: pct(n, rows.length) };
    });
  }

  function problemsCard(g, rows) {
    var list = S.groups[g].problems;
    var c = countMulti(rows, 'problems', list).map(function (x) {
      var imp = rows.map(function (r) { return +r['impact_' + x.code]; }).filter(Boolean);
      var frq = rows.map(function (r) { return +r['freq_' + x.code]; }).filter(Boolean);
      var often = frq.filter(function (f) { return f >= 3; }).length;
      x.impact = mean(imp); x.often = pct(often, frq.length || 1);
      return x;
    }).sort(function (a, b) { return b.n - a.n; });
    var body = barList(c.map(function (x) {
      return { label: x.label, values: [{ v: x.p, max: 100, group: g, text: x.p + '%', tip: x.label + ' — ' + x.n + ' من ' + rows.length + ' (' + x.p + '%) · غالباً/دائماً: ' + x.often + '% · متوسط التأثير ' + fmt(x.impact) + '/5' }] };
    })) + table(['المشكلة', 'العدد', '%', 'غالباً/دائماً %', 'متوسط التأثير (1-5)'], c.map(function (x) {
      return [x.label, x.n, x.p + '%', x.often + '%', fmt(x.impact)];
    }));
    return card('أكثر المشاكل تكراراً — ' + GLABEL[g], 'نسبة من اختار المشكلة من ' + rows.length + ' مستجيباً. مرّر المؤشر لرؤية التكرار والتأثير.', body);
  }

  function featureInterestCard(groups) {
    var items = [], trows = [];
    GROUPS.forEach(function (g) {
      var rows = groups[g];
      if (!rows.length) return;
      S.groups[g].features.forEach(function (f) {
        var v = rows.map(function (r) { return +r['use_' + f.code]; }).filter(Boolean);
        var hi = v.filter(function (x) { return x >= 4; }).length;
        var p = pct(hi, v.length);
        items.push({ label: f.label, values: [{ v: p, max: 100, group: g, text: p + '% · ' + fmt(mean(v)), tip: f.label + ' — مفيدة/مفيدة جداً: ' + p + '% · المتوسط ' + fmt(mean(v)) + '/5 (n=' + v.length + ')' }] });
        trows.push([GLABEL[g], f.label, v.length, p + '%', fmt(mean(v))]);
      });
    });
    return card('نسبة الاهتمام بكل ميزة', 'نسبة من قيّم الميزة 4 أو 5 من 5، ومتوسط التقييم.', legend(GROUPS) + barList(items) +
      table(['الفئة', 'الميزة', 'n', 'مفيدة/مفيدة جداً', 'المتوسط'], trows), 'full');
  }

  function topFeaturesCard(g, rows) {
    var c = countMulti(rows, 'top_features', S.groups[g].features).sort(function (a, b) { return b.n - a.n; });
    return card('أكثر الميزات المطلوبة — ' + GLABEL[g], 'نسبة من اختار الميزة ضمن أهم ميزتين.', barList(c.map(function (x) {
      return { label: x.label, values: [{ v: x.p, max: 100, group: g, text: x.p + '%', tip: x.label + ' — ' + x.n + ' مستجيب' }] };
    })) + table(['الميزة', 'العدد', '%'], c.map(function (x) { return [x.label, x.n, x.p + '%']; })));
  }

  function compareMultiCard(title, sub, field, list, groups) {
    var items = list.map(function (o) {
      return {
        label: o.label, values: GROUPS.filter(function (g) { return groups[g].length; }).map(function (g) {
          var n = groups[g].filter(function (r) { return split(r[field]).indexOf(o.code) > -1; }).length;
          var p = pct(n, groups[g].length);
          return { v: p, max: 100, group: g, text: p + '%', tip: GLABEL[g] + ' — ' + o.label + ': ' + n + ' (' + p + '%)' };
        })
      };
    });
    var trows = list.map(function (o) {
      return [o.label].concat(GROUPS.map(function (g) {
        var n = groups[g].filter(function (r) { return split(r[field]).indexOf(o.code) > -1; }).length;
        return pct(n, groups[g].length) + '%';
      }));
    });
    return card(title, sub, legend(GROUPS) + barList(items) + table(['البند'].concat(GROUPS.map(function (g) { return GLABEL[g]; })), trows));
  }

  function comparisonCard(groups) {
    var cols = GROUPS.filter(function (g) { return groups[g].length; }).map(function (g) {
      var rows = groups[g];
      var sat = mean(rows.map(function (r) { return +r.satisfaction; }).filter(Boolean));
      var will = pct(rows.filter(function (r) { return +r.likelihood >= 4; }).length, rows.length);
      var low = pct(rows.filter(function (r) { return r.comprehension === 'lt25' || r.comprehension === '25_50'; }).length, rows.length);
      var nprob = mean(rows.map(function (r) { return split(r.problems).length; }));
      var comp = S.comprehension.map(function (c, i) {
        var n = rows.filter(function (r) { return r.comprehension === c.code; }).length;
        return '<div style="width:' + pct(n, rows.length) + '%;background:' + COMP_COLORS[i] + '" class="bar-hit" data-tip="' + esc(c.label + ': ' + n + ' (' + pct(n, rows.length) + '%)') + '"></div>';
      }).join('');
      return '<div class="col"><h3><i style="display:inline-block;width:12px;height:12px;border-radius:3px;background:var(--' + g + ');margin-inline-end:6px"></i>' + GLABEL[g] + ' (n=' + rows.length + ')</h3>' +
        '<table><tbody>' +
        '<tr><th>متوسط عدد المشاكل لكل طالب</th><td>' + fmt(nprob) + '</td></tr>' +
        '<tr><th>يفهم 50% أو أقل من المحاضرة</th><td>' + low + '%</td></tr>' +
        '<tr><th>متوسط الرضا عن الحلول الحالية</th><td><bdi dir="ltr">' + fmt(sat) + ' / 5</bdi></td></tr>' +
        '<tr><th>سيستخدم CampusBridge (بالتأكيد/غالباً)</th><td>' + will + '%</td></tr>' +
        '</tbody></table><p class="muted" style="margin:10px 0 4px">نسبة فهم المحاضرة</p><div class="stack" role="img" aria-label="توزيع نسبة الفهم">' + comp + '</div></div>';
    }).join('');
    var lg = '<div class="legend" style="margin-top:10px">' + S.comprehension.map(function (c, i) {
      return '<span><i style="background:' + COMP_COLORS[i] + '"></i>' + esc(c.label) + '</span>';
    }).join('') + '</div>';
    return card('مقارنة بين الفئتين', 'مؤشرات رئيسية جنباً إلى جنب.', '<div class="compare">' + cols + '</div>' + lg, 'full');
  }

  function groupListCard(title, sub, g, rows, field, list, multi) {
    var c = list.map(function (o) {
      var n = rows.filter(function (r) { return multi ? split(r[field]).indexOf(o.code) > -1 : r[field] === o.code; }).length;
      return { label: o.label, n: n, p: pct(n, rows.length) };
    }).sort(function (a, b) { return b.n - a.n; });
    return card(title + ' — ' + GLABEL[g], sub, barList(c.map(function (x) {
      return { label: x.label, values: [{ v: x.p, max: 100, group: g, text: x.p + '%', tip: x.label + ': ' + x.n }] };
    })) + table(['البند', 'العدد', '%'], c.map(function (x) { return [x.label, x.n, x.p + '%']; })));
  }

  function suggestionsCard(rows) {
    var s = rows.filter(function (r) { return r.suggestion; });
    var counts = {};
    s.forEach(function (r) { var k = r.disability_type + '||' + r.suggestion; counts[k] = (counts[k] || 0) + 1; });
    var list = Object.keys(counts).sort(function (a, b) { return counts[b] - counts[a]; }).slice(0, 14);
    return card('الميزات الإضافية المقترحة', s.length + ' مستجيباً كتبوا اقتراحاً (' + pct(s.length, rows.length) + '%). الأكثر تكراراً:',
      list.length ? '<ul style="margin:0;padding-inline-start:18px">' + list.map(function (k) {
        var p = k.split('||');
        return '<li><span style="color:var(--' + p[0] + ')">●</span> ' + esc(p[1]) + ' <span class="muted">(' + counts[k] + ')</span></li>';
      }).join('') + '</ul>' : '<div class="empty">لا توجد اقتراحات</div>', 'full');
  }

  /* ---------- render ---------- */
  function render() {
    var rows = currentRows();
    var groups = byGroup(rows);
    var src = document.getElementById('fSource').value;
    document.getElementById('synthNotice').style.display = src === 'real' ? 'none' : '';
    document.getElementById('srcInfo').textContent = 'اصطناعية: ' + data.synthetic.length + ' · حقيقية: ' + data.real.length +
      (data.imported.length ? ' · مستوردة: ' + data.imported.length : '') + ' — المعروض الآن: ' + rows.length;

    if (!rows.length) {
      dash.innerHTML = '<div class="chart-card empty" style="margin-top:16px">لا توجد استجابات لهذا الاختيار بعد. ' +
        (src === 'real' ? 'أرسل استجابة من <a href="index.html">الاستبيان</a> أو استورد ملف CSV.' : '') + '</div>';
      return;
    }
    var sat = function (g) { return groups[g].length ? fmt(mean(groups[g].map(function (r) { return +r.satisfaction; }))) : '–'; };
    var html = '<div class="kpis">' +
      '<div class="kpi"><div class="v">' + rows.length + '</div><div class="l">إجمالي الاستجابات</div></div>' +
      '<div class="kpi"><div class="v" style="color:var(--hearing)">' + groups.hearing.length + '</div><div class="l">إعاقة سمعية (' + pct(groups.hearing.length, rows.length) + '%)<br>' +
      'أصم ' + groups.hearing.filter(function (r) { return r.severity === 'deaf'; }).length + ' · ضعيف سمع ' + groups.hearing.filter(function (r) { return r.severity === 'hoh'; }).length + '</div></div>' +
      '<div class="kpi"><div class="v" style="color:var(--visual)">' + groups.visual.length + '</div><div class="l">إعاقة بصرية (' + pct(groups.visual.length, rows.length) + '%)<br>' +
      'كفيف ' + groups.visual.filter(function (r) { return r.severity === 'blind'; }).length + ' · ضعيف بصر ' + groups.visual.filter(function (r) { return r.severity === 'low_vision'; }).length + '</div></div>' +
      '<div class="kpi"><div class="v"><span style="color:var(--hearing)">' + sat('hearing') + '</span> <span class="muted">·</span> <span style="color:var(--visual)">' + sat('visual') + '</span></div><div class="l">متوسط الرضا عن الحلول الحالية من 5<br>سمعية · بصرية</div></div>' +
      '</div>';

    html += comparisonCard(groups);
    html += '<div class="grid-2">';
    GROUPS.forEach(function (g) { if (groups[g].length) html += problemsCard(g, groups[g]); });
    html += '</div><div class="grid-2">' + featureInterestCard(groups) + '</div><div class="grid-2">';
    GROUPS.forEach(function (g) { if (groups[g].length) html += topFeaturesCard(g, groups[g]); });
    html += '</div><div class="grid-2">';
    GROUPS.forEach(function (g) { if (groups[g].length) html += groupListCard('الحلول المستخدمة حالياً', 'نسبة من يستخدم كل حل.', g, groups[g], 'current_solutions', S.groups[g].solutions, true); });
    GROUPS.forEach(function (g) { if (groups[g].length) html += groupListCard('أكثر ما يحتاج إلى تحسين', 'اختيار واحد لكل مستجيب.', g, groups[g], 'top_improvement', S.groups[g].improvements, false); });
    html += '</div><div class="grid-2">' +
      compareMultiCard('المخاوف والعوائق', 'نسبة من اختار كل مخاوف، لكل فئة.', 'concerns', S.concerns, groups) +
      compareMultiCard('هل سيستخدم CampusBridge فعلياً؟', 'توزيع الإجابات لكل فئة.', 'likelihood_multi', S.likelihood.map(function (l) { return { code: l.code, label: l.label }; }), (function () {
        var o = {}; GROUPS.forEach(function (g) { o[g] = groups[g].map(function (r) { return { likelihood_multi: r.likelihood }; }); }); return o;
      })()) +
      '</div><div class="grid-2">' + suggestionsCard(rows) + '</div>';
    dash.innerHTML = html;
  }

  /* ---------- tooltip ---------- */
  dash.addEventListener('mousemove', function (e) {
    var t = e.target.closest('[data-tip]');
    if (!t || !t.dataset.tip) { tip.style.display = 'none'; return; }
    tip.textContent = t.dataset.tip;
    tip.style.display = 'block';
    var x = Math.min(e.clientX + 14, window.innerWidth - tip.offsetWidth - 8);
    tip.style.left = Math.max(8, x) + 'px';
    tip.style.top = (e.clientY + 16) + 'px';
  });
  dash.addEventListener('mouseleave', function () { tip.style.display = 'none'; });

  /* ---------- controls ---------- */
  document.getElementById('fSource').addEventListener('change', render);
  document.getElementById('fSeverity').addEventListener('change', render);
  document.getElementById('printBtn').addEventListener('click', function () {
    dash.querySelectorAll('details').forEach(function (d) { d.open = false; });
    window.print();
  });
  document.getElementById('exportCsv').addEventListener('click', function () {
    var src = document.getElementById('fSource').value;
    CB.download('campusbridge_responses_' + src + '.csv', CB.toCSV(currentRows()));
  });
  document.getElementById('fImport').addEventListener('change', function (e) {
    var f = e.target.files[0];
    if (!f) return;
    f.text().then(function (txt) {
      var rows = CB.parseCSV(txt).filter(function (r) { return r.disability_type; });
      // imported synthetic files replace the synthetic set; anything else is treated as collected data
      var synth = rows.filter(function (r) { return r.data_type === 'synthetic'; });
      if (synth.length === rows.length && rows.length) { data.synthetic = rows; document.getElementById('fSource').value = 'synthetic'; }
      else { data.imported = rows; document.getElementById('fSource').value = 'real'; }
      render();
    });
    e.target.value = '';
  });

  loadReal().then(render);
  render();
})();
