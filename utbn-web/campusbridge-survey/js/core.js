/*
 * CampusBridge survey — shared helpers (survey + dashboard).
 * Flat row format MUST match tools/generate_synthetic.py (columns()).
 */
(function () {
  'use strict';
  var S = window.CB_SURVEY;

  function uniq(list) {
    var seen = {}, out = [];
    list.forEach(function (x) { if (!seen[x]) { seen[x] = 1; out.push(x); } });
    return out;
  }

  var problemCodes = uniq(S.groups.hearing.problems.concat(S.groups.visual.problems).map(function (p) { return p.code; }));
  var featureCodes = S.groups.hearing.features.concat(S.groups.visual.features).map(function (f) { return f.code; });

  function columns() {
    var cols = ['response_id', 'submitted_at', 'data_type', 'persona', 'evidence_refs',
      'disability_type', 'severity', 'lecture_language', 'problems'];
    problemCodes.forEach(function (c) { cols.push('freq_' + c, 'impact_' + c); });
    cols.push('comprehension', 'current_solutions', 'satisfaction', 'top_improvement');
    featureCodes.forEach(function (c) { cols.push('use_' + c); });
    cols.push('likelihood', 'top_features', 'concerns', 'suggestion');
    return cols;
  }

  /* answers object (from the survey) -> flat row object */
  function flatten(a, meta) {
    meta = meta || {};
    var row = {};
    columns().forEach(function (c) { row[c] = ''; });
    row.response_id = meta.response_id || '';
    row.submitted_at = meta.submitted_at || '';
    row.data_type = meta.data_type || 'real';
    row.disability_type = a.disability_type || '';
    row.severity = a.severity || '';
    row.lecture_language = a.lecture_language || '';
    row.problems = (a.problems || []).join('|');
    var pr = a.problem_rating || {};
    Object.keys(pr).forEach(function (code) {
      if (pr[code].freq) row['freq_' + code] = String(pr[code].freq);
      if (pr[code].impact) row['impact_' + code] = String(pr[code].impact);
    });
    row.comprehension = a.comprehension || '';
    row.current_solutions = (a.current_solutions || []).join('|');
    row.satisfaction = a.satisfaction ? String(a.satisfaction) : '';
    row.top_improvement = a.top_improvement || '';
    var fu = a.feature_usefulness || {};
    Object.keys(fu).forEach(function (code) { row['use_' + code] = String(fu[code]); });
    row.likelihood = a.likelihood || '';
    row.top_features = (a.top_features || []).join('|');
    row.concerns = (a.concerns || []).join('|');
    row.suggestion = a.suggestion || '';
    return row;
  }

  function csvCell(v) {
    v = v == null ? '' : String(v);
    if (/[",\n\r]/.test(v)) v = '"' + v.replace(/"/g, '""') + '"';
    return v;
  }

  function toCSV(rows) {
    var cols = columns();
    var lines = [cols.join(',')];
    rows.forEach(function (r) { lines.push(cols.map(function (c) { return csvCell(r[c]); }).join(',')); });
    return '﻿' + lines.join('\r\n') + '\r\n';
  }

  /* RFC-4180 parser -> array of objects keyed by header */
  function parseCSV(text) {
    text = text.replace(/^﻿/, '');
    var rows = [], row = [], cell = '', i = 0, q = false;
    while (i < text.length) {
      var ch = text[i];
      if (q) {
        if (ch === '"') {
          if (text[i + 1] === '"') { cell += '"'; i++; } else { q = false; }
        } else { cell += ch; }
      } else if (ch === '"') { q = true; }
      else if (ch === ',') { row.push(cell); cell = ''; }
      else if (ch === '\n' || ch === '\r') {
        if (ch === '\r' && text[i + 1] === '\n') i++;
        row.push(cell); rows.push(row); row = []; cell = '';
      } else { cell += ch; }
      i++;
    }
    if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
    var head = rows.shift() || [];
    return rows.filter(function (r) { return r.length > 1; }).map(function (r) {
      var o = {};
      head.forEach(function (h, k) { o[h] = r[k] == null ? '' : r[k]; });
      return o;
    });
  }

  function download(name, text, mime) {
    var blob = new Blob([text], { type: mime || 'text/csv;charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var link = document.createElement('a');
    link.href = url; link.download = name;
    document.body.appendChild(link); link.click(); link.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }

  /* label lookup: list name -> code -> label, per group */
  function labelOf(group, list, code) {
    var src = (S.groups[group] && S.groups[group][list]) || S[list] || [];
    for (var k = 0; k < src.length; k++) if (src[k].code === String(code)) return src[k].label;
    return code;
  }

  window.CB = {
    S: S, columns: columns, flatten: flatten, toCSV: toCSV, parseCSV: parseCSV,
    download: download, labelOf: labelOf, problemCodes: problemCodes, featureCodes: featureCodes
  };
})();
