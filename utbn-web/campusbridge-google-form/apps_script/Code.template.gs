/**
 * CampusBridge — builds the real Google Form + linked Google Sheet in YOUR account.
 *
 * GENERATED from form_spec.json by tools/build_all.py — edit the spec, not this file.
 *
 * Run order (script.google.com > Run):
 *   1. createCampusBridgeForm   – creates the form, the responses sheet, and a Drive folder; logs the links
 *   2. verifyCampusBridgeForm   – checks sections, branching, settings and the sheet link (read-only)
 *   3. testResponsesReachSheet  – submits 2 clearly-marked test responses (one per branch), confirms they
 *                                 reach the sheet, then DELETES them from the form and the sheet
 *   4. exportResponsesToCsv     – (any time later) saves a CSV of all real responses to the Drive folder
 */

const SPEC = __SPEC__;

const PROP = PropertiesService.getScriptProperties();
const TEST_MARK = '[اختبار آلي — سيُحذف تلقائياً]';

function createCampusBridgeForm() {
  if (PROP.getProperty('FORM_ID')) {
    throw new Error('A form was already created by this script (' + PROP.getProperty('FORM_ID') +
      '). Run verifyCampusBridgeForm, or delete the FORM_ID script property to build a new one.');
  }
  const form = FormApp.create(SPEC.title);
  form.setDescription(SPEC.description)
    .setConfirmationMessage(SPEC.confirmation)
    .setCollectEmail(false)
    .setProgressBar(true)
    .setAllowResponseEdits(false)
    .setLimitOneResponsePerUser(false)   // no Google sign-in required to answer
    .setShowLinkToRespondAgain(false)
    .setPublishingSummary(false)
    .setAcceptingResponses(true);
  try { form.setRequireLogin(false); } catch (e) { /* only exists for Workspace accounts */ }

  const pages = {};           // section id -> PageBreakItem
  let branchItem = null, branchSpec = null;

  SPEC.sections.forEach(function (sec, i) {
    if (i > 0) {
      const pb = form.addPageBreakItem().setTitle(sec.title);
      if (sec.description) pb.setHelpText(sec.description);
      pages[sec.id] = pb;
      // the previous section was the last one of the other group -> it must end the form
      const prev = SPEC.sections[i - 1];
      if (prev.group && prev.group !== sec.group) pb.setGoToPage(FormApp.PageNavigationType.SUBMIT);
    }
    sec.items.forEach(function (q) {
      const it = addItem(form, q);
      if (q.type === 'branch') { branchItem = it; branchSpec = q; }
    });
  });

  // branching: needs the page breaks to exist first
  branchItem.setChoices(branchSpec.choices.map(function (c) {
    return branchItem.createChoice(c.label, pages[c.goto]);
  }));

  if (typeof form.setPublished === 'function') form.setPublished(true);

  const ss = SpreadsheetApp.create('ردود استبيان CampusBridge — ردود حقيقية فقط');
  form.setDestination(FormApp.DestinationType.SPREADSHEET, ss.getId());

  const folder = DriveApp.createFolder('CampusBridge — الاستبيان');
  DriveApp.getFileById(form.getId()).moveTo(folder);
  DriveApp.getFileById(ss.getId()).moveTo(folder);

  PROP.setProperties({ FORM_ID: form.getId(), SHEET_ID: ss.getId(), FOLDER_ID: folder.getId() });
  logLinks();
}

function addItem(form, q) {
  const t = q.type;
  let it;
  if (t === 'branch' || t === 'mc') {
    it = form.addMultipleChoiceItem().setTitle(q.title);
    if (t === 'mc') it.setChoiceValues(q.choices);
    else it.setChoiceValues(q.choices.map(function (c) { return c.label; }));
    if (q.other) it.showOtherOption(true);
  } else if (t === 'checkbox') {
    it = form.addCheckboxItem().setTitle(q.title).setChoiceValues(q.choices);
    if (q.other) it.showOtherOption(true);
    if (q.max) it.setValidation(FormApp.createCheckboxValidation().requireSelectAtMost(q.max).build());
  } else if (t === 'grid') {
    it = form.addGridItem().setTitle(q.title).setRows(q.rows).setColumns(q.columns);
  } else if (t === 'scale') {
    it = form.addScaleItem().setTitle(q.title).setBounds(q.low, q.high).setLabels(q.lowLabel, q.highLabel);
  } else if (t === 'paragraph') {
    it = form.addParagraphTextItem().setTitle(q.title);
  } else {
    throw new Error('unknown item type ' + t);
  }
  if (q.help) it.setHelpText(q.help);
  it.setRequired(!!q.required);
  return it;
}

function logLinks() {
  const form = FormApp.openById(PROP.getProperty('FORM_ID'));
  const ss = SpreadsheetApp.openById(PROP.getProperty('SHEET_ID'));
  Logger.log('SHARE LINK (send to students): ' + form.getPublishedUrl());
  try { Logger.log('SHORT LINK: ' + form.shortenFormUrl(form.getPublishedUrl())); } catch (e) { /* optional */ }
  Logger.log('EDIT LINK (owner only): ' + form.getEditUrl());
  Logger.log('RESPONSES SHEET: ' + ss.getUrl());
  Logger.log('DRIVE FOLDER: ' + DriveApp.getFolderById(PROP.getProperty('FOLDER_ID')).getUrl());
}

/** Read-only structural checks. */
function verifyCampusBridgeForm() {
  const form = FormApp.openById(PROP.getProperty('FORM_ID'));
  const items = form.getItems();
  let fails = 0;
  const check = function (ok, msg) { Logger.log((ok ? 'PASS ' : 'FAIL ') + msg); if (!ok) fails++; };

  const expectedQuestions = SPEC.sections.reduce(function (n, s) { return n + s.items.length; }, 0);
  const pbs = items.filter(function (i) { return i.getType() === FormApp.ItemType.PAGE_BREAK; });
  check(pbs.length === SPEC.sections.length - 1, 'sections: ' + (pbs.length + 1) + ' (expected ' + SPEC.sections.length + ')');
  check(items.length - pbs.length === expectedQuestions, 'questions: ' + (items.length - pbs.length) + ' (expected ' + expectedQuestions + ')');

  const byTitle = {};
  pbs.forEach(function (p) { byTitle[p.getTitle()] = p.asPageBreakItem(); });
  const secTitle = {};
  SPEC.sections.forEach(function (s) { secTitle[s.id] = s.title; });

  // branching choices
  const branchSpec = SPEC.sections[0].items.filter(function (q) { return q.type === 'branch'; })[0];
  const branch = items.filter(function (i) { return i.getTitle() === branchSpec.title; })[0].asMultipleChoiceItem();
  check(branch.isRequired(), 'branch question is required');
  branch.getChoices().forEach(function (c) {
    const want = branchSpec.choices.filter(function (x) { return x.label === c.getValue(); })[0];
    const page = c.getGotoPage();
    check(!!page && page.getTitle() === secTitle[want.goto], '"' + c.getValue() + '" -> section "' + (page ? page.getTitle() : 'none') + '"');
  });

  // each group's last section ends the form (so a student never sees the other group's questions)
  SPEC.sections.forEach(function (s, i) {
    if (i === 0) return;
    const prev = SPEC.sections[i - 1];
    if (prev.group && prev.group !== s.group) {
      const nav = byTitle[s.title].getPageNavigationType();
      check(nav === FormApp.PageNavigationType.SUBMIT, 'section "' + prev.title + '" ends the form (' + nav + ')');
    }
  });

  check(form.isAcceptingResponses(), 'form is accepting responses');
  if (typeof form.isPublished === 'function') check(form.isPublished(), 'form is published');
  check(!form.collectsEmail(), 'emails are NOT collected (anonymous)');
  check(form.getDestinationType() === FormApp.DestinationType.SPREADSHEET &&
    form.getDestinationId() === PROP.getProperty('SHEET_ID'), 'responses are linked to the Google Sheet');
  Logger.log('Current responses in form: ' + form.getResponses().length);
  logLinks();
  Logger.log(fails ? fails + ' CHECK(S) FAILED' : 'ALL CHECKS PASSED');
}

/** Submits one marked test response per branch, confirms they reach the sheet, then deletes them everywhere. */
function testResponsesReachSheet() {
  const form = FormApp.openById(PROP.getProperty('FORM_ID'));
  const sheet = SpreadsheetApp.openById(PROP.getProperty('SHEET_ID')).getSheets()[0];
  const before = sheet.getLastRow();
  const items = form.getItems();
  const find = function (title) { return items.filter(function (i) { return i.getTitle() === title; })[0]; };
  const submitted = [];

  ['hearing', 'visual'].forEach(function (group) {
    const r = form.createResponse();
    SPEC.sections.forEach(function (sec) {
      if (sec.group && sec.group !== group) return;
      sec.items.forEach(function (q) {
        const it = find(q.title);
        let ir;
        if (q.type === 'branch') ir = it.asMultipleChoiceItem().createResponse(q.choices.filter(function (c) { return c.code === group; })[0].label);
        else if (q.type === 'mc') ir = it.asMultipleChoiceItem().createResponse(q.choices[0]);
        else if (q.type === 'checkbox') ir = it.asCheckboxItem().createResponse([q.choices[0]]);
        else if (q.type === 'grid') ir = it.asGridItem().createResponse(q.rows.map(function () { return q.columns[2]; }));
        else if (q.type === 'scale') ir = it.asScaleItem().createResponse(3);
        else if (q.type === 'paragraph') ir = it.asParagraphTextItem().createResponse(TEST_MARK + ' ' + group);
        r.withItemResponse(ir);
      });
    });
    submitted.push(r.submit().getId());
  });
  Logger.log('Submitted ' + submitted.length + ' marked test responses.');

  let rows = [];
  for (let k = 0; k < 20 && rows.length < 2; k++) {
    Utilities.sleep(2000);
    SpreadsheetApp.flush();
    const values = sheet.getDataRange().getDisplayValues();
    rows = [];
    values.forEach(function (row, idx) { if (row.join('|').indexOf(TEST_MARK) > -1) rows.push(idx + 1); });
  }
  Logger.log((rows.length === 2 ? 'PASS ' : 'FAIL ') + 'test responses reached the sheet: ' + rows.length + '/2 (sheet rows ' + rows.join(', ') + ')');

  // clean up: form responses + sheet rows (bottom-up)
  submitted.forEach(function (id) { form.deleteResponse(id); });
  rows.sort(function (a, b) { return b - a; }).forEach(function (r) { sheet.deleteRow(r); });
  Logger.log('Cleanup: deleted ' + submitted.length + ' form responses and ' + rows.length + ' sheet rows. ' +
    'Form responses now: ' + form.getResponses().length + ', sheet data rows now: ' + Math.max(0, sheet.getLastRow() - 1) +
    ' (before test: ' + Math.max(0, before - 1) + ').');
}

/** Saves all real responses as a UTF-8 CSV (opens correctly in Excel) into the Drive folder. */
function exportResponsesToCsv() {
  const sheet = SpreadsheetApp.openById(PROP.getProperty('SHEET_ID')).getSheets()[0];
  const values = sheet.getDataRange().getDisplayValues();
  const csv = '﻿' + values.map(function (row) {
    return row.map(function (v) {
      v = String(v);
      return /[",\n\r]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v;
    }).join(',');
  }).join('\r\n');
  const name = 'CampusBridge_real_responses_' + Utilities.formatDate(new Date(), Session.getScriptTimeZone(), 'yyyy-MM-dd_HHmm') + '.csv';
  const file = DriveApp.getFolderById(PROP.getProperty('FOLDER_ID')).createFile(name, csv, MimeType.CSV);
  Logger.log('Exported ' + Math.max(0, values.length - 1) + ' responses -> ' + file.getUrl());
}
