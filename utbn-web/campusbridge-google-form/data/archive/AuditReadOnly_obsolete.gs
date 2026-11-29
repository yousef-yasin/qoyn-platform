/**
 * CampusBridge — READ-ONLY audit of the live form (changes nothing in the form or the sheet).
 * Add as a new file in the SAME Apps Script project (uses PROP and SYN_MARK from the other files),
 * then run  auditLiveFormReadOnly  and copy the Execution log.
 * For every question: answers from SYNTHETIC vs GENUINE responses, option counts (incl. "Other"),
 * grid rows, and whether option totals add up; plus branch leaks and blank answers.
 */
function auditLiveFormReadOnly() {
  const form = FormApp.openById(PROP.getProperty('FORM_ID'));
  const items = form.getItems().filter(function (i) { return i.getType() !== FormApp.ItemType.PAGE_BREAK; });
  const responses = form.getResponses();
  const isSyn = function (r) {
    return r.getItemResponses().some(function (ir) { return String(ir.getResponse()).indexOf(SYN_MARK) > -1; });
  };
  const kinds = responses.map(function (r) { return isSyn(r) ? 'SYN' : 'GEN'; });
  Logger.log('Responses: ' + responses.length + ' (SYNTHETIC ' + kinds.filter(function (k) { return k === 'SYN'; }).length +
    ', GENUINE ' + kinds.filter(function (k) { return k === 'GEN'; }).length + ')');
  responses.forEach(function (r, i) {
    if (kinds[i] === 'GEN') Logger.log('GENUINE response ' + r.getId() + ' answered ' + r.getItemResponses().length + ' questions (content not printed).');
  });
  items.forEach(function (it, n) {
    const t = it.getType();
    const cnt = { SYN: 0, GEN: 0 }, opts = {}, rows = {};
    responses.forEach(function (r, i) {
      const ir = r.getResponseForItem(it);
      if (!ir) return;
      const v = ir.getResponse();
      if (v === '' || (Array.isArray(v) && !v.length)) return;
      cnt[kinds[i]]++;
      if (kinds[i] !== 'SYN') return;                  // option distribution: synthetic only
      if (t === FormApp.ItemType.GRID) v.forEach(function (x, k) { rows[k] = rows[k] || {}; rows[k][x] = (rows[k][x] || 0) + 1; });
      else if (t !== FormApp.ItemType.PARAGRAPH_TEXT) [].concat(v).forEach(function (x) { opts[x] = (opts[x] || 0) + 1; });
    });
    let line = (n + 1) + '. ' + it.getTitle() + ' | answered: SYN ' + cnt.SYN + ' + GEN ' + cnt.GEN + ' = ' + (cnt.SYN + cnt.GEN);
    if (t === FormApp.ItemType.GRID) {
      const g = it.asGridItem();
      g.getRows().forEach(function (rw, k) {
        const o = rows[k] || {};
        const sum = g.getColumns().reduce(function (s, c) { return s + (o[c] || 0); }, 0);
        line += '\n     ' + rw + ': ' + g.getColumns().map(function (c) { return o[c] || 0; }).join('/') + (sum === cnt.SYN ? '' : '  <-- row total ' + sum + ' != ' + cnt.SYN);
      });
    } else if (t !== FormApp.ItemType.PARAGRAPH_TEXT) {
      const sum = Object.keys(opts).reduce(function (s, k) { return s + opts[k]; }, 0);
      line += '\n     SYN options: ' + JSON.stringify(opts) + ' (sum ' + sum + (t === FormApp.ItemType.CHECKBOX ? ', multi-select' : (sum === cnt.SYN ? ', = answered' : ' <-- != answered')) + ')';
    }
    Logger.log(line);
  });
}
