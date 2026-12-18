<?php
/**
 * Phase 3.11 -- student notifications and project invitations.
 *
 *   C:\xampp\php\php.exe tools\tests\phase3_invitations_test.php
 *
 * Safety (same pattern as tools/tests/phase3_protected_work_test.php):
 *   - NEVER writes to the real database. Creates a throwaway database
 *     (PHASE3_INV_TEST_DB, default utbn_db_invitations_test), copies only table
 *     STRUCTURES, applies db/migrations/2026_phase3_11_invitations_notifications.sql
 *     and 2026_phase3_12_project_timeline.sql
 *     to it, uses synthetic rows only, and drops it at the end. Refuses to run
 *     if that database already exists.
 *   - Endpoints run in child processes whose DB credentials are replaced
 *     (auto_prepend_file) by the throwaway database's; the AI service URL is
 *     a closed local port.
 *   - The real database is only read (CHECKSUM TABLE) before and after, to
 *     prove it did not change.
 */
if (PHP_SAPI !== "cli") { http_response_code(404); exit; }
require_once __DIR__ . "/../../lib/db_credentials.php";
mysqli_report(MYSQLI_REPORT_OFF);

$ROOT = realpath(__DIR__ . "/../..");
// P3INV_CREDS (JSON: host, user, pass, dbname, port) points the suite at a
// separate scratch server instead of the app's own one.
$creds = ($credsEnv = getenv("P3INV_CREDS")) ? json_decode($credsEnv, true) : qoyne_load_db_credentials();
if ($creds === null) { fwrite(STDERR, "DB credentials missing\n"); exit(2); }
$realDb = $creds["dbname"];
$testDb = getenv("PHASE3_INV_TEST_DB") ?: "utbn_db_invitations_test";
if ($testDb === $realDb || !preg_match('/_test$/', $testDb)) { fwrite(STDERR, "Refusing: not a *_test database\n"); exit(2); }

$admin = new mysqli($creds["host"], $creds["user"], $creds["pass"], $realDb, $creds["port"]);
$admin->set_charset("utf8mb4");
if ($admin->query("SHOW DATABASES LIKE '" . $admin->real_escape_string($testDb) . "'")->num_rows) {
  fwrite(STDERR, "Refusing: database {$testDb} already exists\n"); exit(2);
}

$pass = 0; $fail = 0;
function check(string $name, bool $ok, $detail = ""): void {
  global $pass, $fail;
  if (!is_string($detail)) $detail = json_encode($detail, JSON_UNESCAPED_UNICODE);
  if ($ok) { $pass++; echo "  PASS  {$name}\n"; } else { $fail++; echo "  FAIL  {$name}" . ($detail !== "" ? " -- {$detail}" : "") . "\n"; }
}

function live_checksums(mysqli $c): array {
  $out = [];
  $tables = array_column($c->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetch_all(), 0);
  foreach ($tables as $t) $out[$t] = $c->query("CHECKSUM TABLE `{$t}` EXTENDED")->fetch_assoc()["Checksum"];
  return $out;
}
$liveBefore = live_checksums($admin);

// ---------------------------------------------------------------- throwaway DB
if (!$admin->query("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4")) { fwrite(STDERR, "CREATE DATABASE failed\n"); exit(2); }
$TMP = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "p3inv_" . bin2hex(random_bytes(4));
mkdir($TMP . DIRECTORY_SEPARATOR . "sess", 0700, true);
register_shutdown_function(function () use ($admin, $testDb, $TMP) {
  $admin->query("DROP DATABASE IF EXISTS `{$testDb}`");
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($TMP, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
    $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
  }
  @rmdir($TMP);
  echo "\n(dropped throwaway database {$testDb})\n";
});
foreach (array_column($admin->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetch_all(), 0) as $t) {
  if (!$admin->query("CREATE TABLE `{$testDb}`.`{$t}` LIKE `{$realDb}`.`{$t}`")) { fwrite(STDERR, "CREATE TABLE {$t} failed\n"); exit(2); }
}
$conn = new mysqli($creds["host"], $creds["user"], $creds["pass"], $testDb, $creds["port"]);
$conn->set_charset("utf8mb4");
if ($conn->query("SELECT DATABASE()")->fetch_row()[0] !== $testDb) { fwrite(STDERR, "Not on the test DB\n"); exit(2); }
qoyne_align_php_timezone_to_db($conn);

echo "0. Migration\n";
$migration = file_get_contents("{$ROOT}/db/migrations/2026_phase3_11_invitations_notifications.sql");
$okMig = $conn->multi_query($migration);
while ($conn->more_results() && $conn->next_result()) { /* drain */ }
check("migration applies cleanly", $okMig && $conn->errno === 0, $conn->error);
$okMig2 = $conn->multi_query($migration);
while ($conn->more_results() && $conn->next_result()) { /* drain */ }
check("migration is re-runnable", $okMig2 && $conn->errno === 0, $conn->error);
// Phase 3.12: Auto Assign reads the project timeline columns (match.php).
$okMig3 = $conn->multi_query(file_get_contents("{$ROOT}/db/migrations/2026_phase3_12_project_timeline.sql"));
while ($conn->more_results() && $conn->next_result()) { /* drain */ }
check("Phase 3.12 timeline migration applies", $okMig3 && $conn->errno === 0, $conn->error);

require_once "{$ROOT}/lib/phase3_invitations.php";
require_once "{$ROOT}/lib/skill_fit.php";
if (!function_exists("json_out")) { function json_out($a, $c = 200) { throw new RuntimeException("json_out " . json_encode($a)); } }

$q = function (string $sql) use ($conn) { if (!$conn->query($sql)) { fwrite(STDERR, "fixture failed: {$conn->error}\n{$sql}\n"); exit(2); } };

// ---------------------------------------------------------------- fixtures
// Company 900 owns projects 501, 502, 503; company 901 owns project 504.
$q("INSERT INTO partners (id, company_name, email, partner_type, password_hash) VALUES (900, 'Alpha Co', 'alpha@test.invalid', 'company', 'x'), (901, 'Beta Co', 'beta@test.invalid', 'company', 'x')");
foreach ([501 => 900, 502 => 900, 503 => 900, 504 => 901] as $pid => $cid) {
  $q("INSERT INTO partner_phase3_projects (id, partner_user_id, company_id, capstone_title, capstone_description, status, approved_at)
      VALUES ({$pid}, {$cid}, {$cid}, 'Project {$pid}', 'Description of project {$pid}', 'MATCHED', NOW())");
  $team = 7000 + $pid;
  $q("INSERT INTO phase3_teams (id, project_id, team_no, team_name, required_members, actual_members, status) VALUES ({$team}, {$pid}, 1, 'T', 2, 0, 'ACTIVE')");
  foreach ([1, 2, 3] as $k) {
    $tid = $pid * 10 + $k;
    $q("INSERT INTO phase3_tasks (id, project_id, team_id, task_code, task_order, role_key, role_name, description, skills_json, status)
        VALUES ({$tid}, {$pid}, {$team}, 'T{$pid}_{$k}', {$k}, 'ml_engineer', 'ML Engineer', 'Task {$k} of {$pid}', '[\"python\"]', 'OPEN')");
  }
}
foreach ([11, 12, 13, 14, 15, 16] as $sid) {
  $q("INSERT INTO users (id, full_name, email, password_hash, role) VALUES ({$sid}, 'Student {$sid}', 's{$sid}@test.invalid', 'x', 'student')");
}
$future = date("Y-m-d H:i:s", time() + 3 * 86400);
$start = date("Y-m-d", time() + 5 * 86400);
$deliv = date("Y-m-d", time() + 40 * 86400);
$mk = function (int $pid, int $sid, array $tasks, ?float $fit = 72.5) use ($conn, $future, $start, $deliv) {
  return qoyne_inv_create($conn, [
    "project_id" => $pid, "team_id" => 7000 + $pid, "company_id" => $pid === 504 ? 901 : 900, "student_id" => $sid,
    "role_key" => "ml_engineer", "role_name" => "ML Engineer", "task_ids" => $tasks, "fit_percent" => $fit,
    "match_score" => 0.81, "match_reason" => "test", "response_deadline" => $future,
    "start_date" => $start, "delivery_deadline" => $deliv,
  ]);
};
$status = fn(int $id) => (string)$conn->query("SELECT status FROM phase3_invitations WHERE id={$id}")->fetch_row()[0];
$count = fn(string $sql) => (int)$conn->query($sql)->fetch_row()[0];

// ---------------------------------------------------------------- 1. dates
echo "\n1. Company-entered dates (backend validation)\n";
$now = new DateTimeImmutable("2026-12-17 10:00:00");
$v = fn($r, $s, $d) => qoyne_inv_validate_dates($r, $s, $d, $now);
check("missing dates -> DATES_REQUIRED", $v("", "2026-12-20", "2027-01-20")["error"] === "DATES_REQUIRED");
check("unparseable date -> INVALID_DATES", $v("2026-13-01 10:00", "2026-12-20", "2027-01-20")["error"] === "INVALID_DATES");
check("response deadline in the past -> INVALID_DATES", $v("2026-12-16 10:00", "2026-12-20", "2027-01-20")["error"] === "INVALID_DATES");
check("start before response deadline -> INVALID_DATES", $v("2026-12-21 10:00", "2026-12-20", "2027-01-20")["error"] === "INVALID_DATES");
check("delivery not after start -> INVALID_DATES", $v("2026-12-18 10:00", "2026-12-20", "2026-12-20")["error"] === "INVALID_DATES");
$ok = $v("2026-12-18T17:30", "2026-12-20", "2027-01-20");
check("valid dates accepted and normalised", $ok["ok"] && $ok["response_deadline"] === "2026-12-18 17:30:00" && $ok["start_date"] === "2026-12-20", $ok);

// ---------------------------------------------------------------- 2. creation + notifications
echo "\n2. Invitations from several companies and their notifications\n";
$a = $mk(501, 11, [5011, 5012]);
$b = $mk(502, 11, [5021]);
$d = $mk(504, 11, [5041]);
check("student 11 invited by two companies (3 invitations)", $a["ok"] && $b["ok"] && $d["ok"], [$a, $b, $d]);
check("duplicate invitation to the same team refused", $mk(501, 11, [5013])["error"] === "ALREADY_INVITED");
check("3 unread invitation notifications", qoyne_notifications_unread_count($conn, 11) === 3);
$list = qoyne_notifications_list($conn, 11);
check("notification carries company, project and live status", $list[0]["type"] === "invitation_received"
      && $list[0]["data"]["company_name"] === "Beta Co" && $list[0]["invitation_status"] === "PENDING", $list[0]);
$det = qoyne_inv_details($conn, qoyne_inv_load($conn, $a["invitation_id"]));
check("details: company, title, description, fit, role, tasks, 3 dates", $det["company_name"] === "Alpha Co"
      && $det["project_title"] === "Project 501" && $det["description"] === "Description of project 501"
      && $det["fit_percent"] === 72.5 && $det["role_name"] === "ML Engineer" && count($det["tasks"]) === 2
      && $det["response_deadline"] === $future && $det["start_date"] === $start && $det["delivery_deadline"] === $deliv, $det);
$noFit = $mk(503, 12, [5031], null);
check("missing fit is stored as unknown (null), never invented",
      qoyne_inv_details($conn, qoyne_inv_load($conn, $noFit["invitation_id"]))["fit_percent"] === null);

// ---------------------------------------------------------------- 3. accept
echo "\n3. Accept: one active project, other invitations closed (not refused)\n";
[$code, $body] = qoyne_inv_accept($conn, 11, $a["invitation_id"]);
check("accept -> 200 ACCEPTED", $code === 200 && $status($a["invitation_id"]) === "ACCEPTED", $body);
check("student joined the team as ACTIVE member", $count("SELECT COUNT(*) FROM phase3_team_members WHERE team_id=7501 AND student_id=11 AND member_status='ACTIVE'") === 1);
check("assignments created for exactly the invited tasks", $count("SELECT COUNT(*) FROM phase3_task_assignments WHERE project_id=501 AND student_id=11 AND task_id IN (5011,5012)") === 2
      && $count("SELECT COUNT(*) FROM phase3_task_assignments WHERE student_id=11") === 2);
check("team actual_members refreshed", $count("SELECT actual_members FROM phase3_teams WHERE id=7501") === 1);
check("other pending invitations -> CLOSED_ACCEPTED_OTHER", $status($b["invitation_id"]) === "CLOSED_ACCEPTED_OTHER" && $status($d["invitation_id"]) === "CLOSED_ACCEPTED_OTHER");
check("closure records the accepted invitation and is not a decline",
      $count("SELECT COUNT(*) FROM phase3_invitations WHERE student_id=11 AND closed_by_invitation_id={$a["invitation_id"]} AND responded_at IS NULL") === 2);
check("closure label is exact", qoyne_inv_status_label("CLOSED_ACCEPTED_OTHER") === "Closed – Student Accepted Another Project");
check("closed + accepted notifications sent", $count("SELECT COUNT(*) FROM student_notifications WHERE student_id=11 AND type='invitation_closed'") === 2
      && $count("SELECT COUNT(*) FROM student_notifications WHERE student_id=11 AND type='invitation_accepted'") === 1);
check("existing notification now shows the new status", qoyne_notifications_list($conn, 11, 100)[5]["invitation_status"] === "CLOSED_ACCEPTED_OTHER"
      || in_array("CLOSED_ACCEPTED_OTHER", array_column(array_filter(qoyne_notifications_list($conn, 11, 100), fn($n) => $n["type"] === "invitation_received"), "invitation_status"), true));
check("seat of a closed invitation is returned (team UNFILLED)", $count("SELECT COUNT(*) FROM phase3_teams WHERE id IN (7502,7504) AND status='UNFILLED'") === 2);
[$code, $body] = qoyne_inv_accept($conn, 11, $b["invitation_id"]);
check("accepting a closed invitation -> 409 INVITATION_NOT_PENDING", $code === 409 && $body["error"] === "INVITATION_NOT_PENDING", $body);
check("new invitation blocked while the student has an active project", $mk(503, 11, [5032])["error"] === "STUDENT_HAS_ACTIVE_PROJECT");
check("active-project SQL excludes the student", $count("SELECT COUNT(*) FROM users u WHERE u.id=11 AND NOT " . qoyne_student_has_active_project_sql("u.id")) === 0);

// another student with an existing active membership cannot accept
$q("INSERT INTO phase3_team_members (team_id, project_id, student_id, role_key, role_name, member_status) VALUES (7503, 503, 13, 'ml_engineer', 'ML Engineer', 'ACTIVE')");
$q("INSERT INTO phase3_invitations (project_id, team_id, company_id, student_id, role_key, role_name, task_ids_json, status, response_deadline, start_date, delivery_deadline)
    VALUES (504, 7504, 901, 13, 'ml_engineer', 'ML Engineer', '[5042]', 'PENDING', '{$future}', '{$start}', '{$deliv}')");
$inv13 = (int)$conn->insert_id;
[$code, $body] = qoyne_inv_accept($conn, 13, $inv13);
check("accept refused while another project is active -> 409 ACTIVE_PROJECT_EXISTS", $code === 409 && $body["error"] === "ACTIVE_PROJECT_EXISTS" && $status($inv13) === "PENDING", $body);
[$code, $body] = qoyne_inv_accept($conn, 12, $inv13);
check("student cannot act on another student's invitation -> 404", $code === 404 && $status($inv13) === "PENDING");

// ---------------------------------------------------------------- 4. decline + expire
echo "\n4. Decline and expiry\n";
$e = $mk(504, 14, [5043]);
[$code, $body] = qoyne_inv_decline($conn, 14, $e["invitation_id"]);
check("decline -> 200 DECLINED, notification sent", $code === 200 && $status($e["invitation_id"]) === "DECLINED"
      && $count("SELECT COUNT(*) FROM student_notifications WHERE student_id=14 AND type='invitation_declined'") === 1, $body);
[$code, $body] = qoyne_inv_decline($conn, 14, $e["invitation_id"]);
check("second decline -> 409 INVITATION_NOT_PENDING", $code === 409 && $body["error"] === "INVITATION_NOT_PENDING");
check("declining creates no membership", $count("SELECT COUNT(*) FROM phase3_team_members WHERE student_id=14") === 0);
$past = date("Y-m-d H:i:s", time() - 60);
$q("INSERT INTO phase3_invitations (project_id, team_id, company_id, student_id, role_key, role_name, task_ids_json, status, response_deadline, start_date, delivery_deadline)
    VALUES (502, 7502, 900, 15, 'ml_engineer', 'ML Engineer', '[5022]', 'PENDING', '{$past}', '{$start}', '{$deliv}')");
$inv15 = (int)$conn->insert_id;
[$code, $body] = qoyne_inv_accept($conn, 15, $inv15);
check("accepting after the response deadline -> EXPIRED, refused", $code === 409 && $body["error"] === "INVITATION_NOT_PENDING" && $status($inv15) === "EXPIRED", $body);
check("expiry notifies the student", $count("SELECT COUNT(*) FROM student_notifications WHERE student_id=15 AND type='invitation_expired'") === 1);
check("expiry runs once (no duplicate notification)", qoyne_inv_expire_due($conn, 15) === 0);

// ---------------------------------------------------------------- 5. completion
echo "\n5. Eligibility returns only after the company's final evaluation\n";
[$code, $body] = qoyne_project_complete($conn, 501, 900, 900);
check("complete with work not submitted -> 409 WORK_NOT_SUBMITTED", $code === 409 && $body["error"] === "WORK_NOT_SUBMITTED", $body);
foreach ([5011, 5012] as $tid) {
  $q("INSERT INTO phase3_task_submissions (project_id, team_id, task_id, student_id, selection_status, submitted_at, decision) VALUES (501, 7501, {$tid}, 11, 'PENDING', NOW(), 'PENDING')");
}
phase3_archive_team_chat_if_completed($conn, 501, 7501);
check("all work submitted -> team SUBMITTED, member still ACTIVE", $count("SELECT COUNT(*) FROM phase3_teams WHERE id=7501 AND status='SUBMITTED'") === 1
      && $count("SELECT COUNT(*) FROM phase3_team_members WHERE team_id=7501 AND student_id=11 AND member_status='ACTIVE'") === 1);
check("submitting all work does NOT restore eligibility", $mk(503, 11, [5033])["error"] === "STUDENT_HAS_ACTIVE_PROJECT");
[$code, $body] = qoyne_project_complete($conn, 501, 900, 900);
check("complete before company review -> 409 EVALUATION_PENDING", $code === 409 && $body["error"] === "EVALUATION_PENDING", $body);
[$code, $body] = qoyne_project_complete($conn, 501, 901, 901);
check("another company cannot complete the project -> 404", $code === 404);
$q("UPDATE phase3_task_submissions SET partner_reviewed_at=NOW(), decision='PASS', score=90, partner_rating=5 WHERE project_id=501");
[$code, $body] = qoyne_project_complete($conn, 501, 900, 900);
check("company final evaluation -> 200, team COMPLETED, member COMPLETED", $code === 200
      && $count("SELECT COUNT(*) FROM phase3_teams WHERE id=7501 AND status='COMPLETED' AND completed_at IS NOT NULL AND completed_by=900") === 1
      && $count("SELECT COUNT(*) FROM phase3_team_members WHERE team_id=7501 AND member_status='COMPLETED'") === 1, $body);
check("team review recorded", $count("SELECT COUNT(*) FROM phase3_team_reviews WHERE project_id=501 AND team_id=7501") === 1);
check("student notified of completion", $count("SELECT COUNT(*) FROM student_notifications WHERE student_id=11 AND type='project_completed'") === 1);
$again = $mk(503, 11, [5033]);
check("after final evaluation the student can be invited again", $again["ok"], $again);
[$code, $body] = qoyne_project_complete($conn, 501, 900, 900);
check("second completion -> 409 ALREADY_COMPLETED", $code === 409 && $body["error"] === "ALREADY_COMPLETED");

// ---------------------------------------------------------------- 5b. legacy teams (completed before completed_at existed)
echo "\n5b. Legacy teams: status COMPLETED with completed_at NULL; unfinished legacy teams keep their protections\n";
// 506: like live project 11 -- team COMPLETED by the old flow, no completed_at, member COMPLETED, work submitted + reviewed.
// 507: like live project 12 -- team UNFILLED, two ACTIVE members, one submitted + reviewed, the other not.
// 508: like live project 57 -- team 'active' (lower case), ACTIVE member, nothing submitted.
foreach ([506 => "COMPLETED", 507 => "UNFILLED", 508 => "active"] as $pid => $teamStatus) {
  $q("INSERT INTO partner_phase3_projects (id, partner_user_id, company_id, capstone_title, capstone_description, status, approved_at)
      VALUES ({$pid}, 900, 900, 'Project {$pid}', 'Legacy project {$pid}', 'PUBLISHED', NOW())");
  $q("INSERT INTO phase3_teams (id, project_id, team_no, team_name, required_members, actual_members, status) VALUES (7000 + {$pid}, {$pid}, 1, 'T', 2, 1, '{$teamStatus}')");
}
$legacyMember = function (int $pid, int $sid, int $tid, string $memberStatus, bool $submitted, bool $reviewed) use ($q) {
  $team = 7000 + $pid;
  $q("INSERT INTO users (id, full_name, email, password_hash, role) VALUES ({$sid}, 'Student {$sid}', 's{$sid}@test.invalid', 'x', 'student')");
  $q("INSERT INTO phase3_tasks (id, project_id, team_id, task_code, task_order, role_key, role_name, description, skills_json, status)
      VALUES ({$tid}, {$pid}, {$team}, 'L{$tid}', 1, 'ml_engineer', 'ML Engineer', 'Legacy task', '[\"python\"]', 'ASSIGNED')");
  $q("INSERT INTO phase3_team_members (team_id, project_id, student_id, role_key, role_name, member_status) VALUES ({$team}, {$pid}, {$sid}, 'ml_engineer', 'ML Engineer', '{$memberStatus}')");
  $q("INSERT INTO phase3_task_assignments (project_id, task_id, task_code, student_id, match_score, reason, status) VALUES ({$pid}, {$tid}, 'L{$tid}', {$sid}, 0.5, 'legacy', 'ASSIGNED')");
  if ($submitted) $q("INSERT INTO phase3_task_submissions (project_id, team_id, task_id, student_id, selection_status, submitted_at, decision, partner_reviewed_at)
      VALUES ({$pid}, {$team}, {$tid}, {$sid}, 'PENDING', NOW(), 'PENDING', " . ($reviewed ? "NOW()" : "NULL") . ")");
};
$legacyMember(506, 31, 50601, "COMPLETED", true, true);
$legacyMember(507, 32, 50701, "ACTIVE", true, true);
$legacyMember(507, 33, 50702, "ACTIVE", false, false);
$legacyMember(508, 34, 50801, "ACTIVE", false, false);
$legacyState = fn() => json_encode([
  $conn->query("SELECT * FROM phase3_teams WHERE project_id IN (506,507,508) ORDER BY id")->fetch_all(MYSQLI_ASSOC),
  $conn->query("SELECT * FROM phase3_team_members WHERE project_id IN (506,507,508) ORDER BY id")->fetch_all(MYSQLI_ASSOC),
  $count("SELECT COUNT(*) FROM phase3_team_reviews WHERE project_id IN (506,507,508)"),
  $count("SELECT COUNT(*) FROM student_notifications WHERE project_id IN (506,507,508)"),
  $count("SELECT COUNT(*) FROM phase3_invitations WHERE project_id IN (506,507,508)")]);
$legacyBefore = $legacyState();

$st = qoyne_project_completion_status($conn, 506);
check("legacy COMPLETED team without completed_at -> ALREADY_COMPLETED (not NO_ACTIVE_MEMBERS)", $st["reason"] === "ALREADY_COMPLETED" && $st["ready"] === false, $st);
check("no completion date is invented (completed_at still NULL)", $st["completed_at"] === null
      && $count("SELECT COUNT(*) FROM phase3_teams WHERE id=7506 AND completed_at IS NULL AND completed_by IS NULL") === 1);
$q("UPDATE phase3_teams SET status='completed' WHERE id=7506");
check("status compared case-insensitively ('completed')", qoyne_project_completion_status($conn, 506)["reason"] === "ALREADY_COMPLETED");
$q("UPDATE phase3_teams SET status='COMPLETED' WHERE id=7506");
[$code, $body] = qoyne_project_complete($conn, 506, 900, 900);
check("completing a legacy completed project -> 409 ALREADY_COMPLETED", $code === 409 && ($body["error"] ?? "") === "ALREADY_COMPLETED", $body);
check("the legacy member is not active: can be invited", $mk(503, 31, [5033])["ok"] === true);
$q("DELETE FROM student_notifications WHERE student_id=31");
$q("DELETE FROM phase3_invitations WHERE student_id=31");

$st = qoyne_project_completion_status($conn, 507);
check("legacy UNFILLED team with missing work -> WORK_NOT_SUBMITTED (protection kept)", $st["reason"] === "WORK_NOT_SUBMITTED" && $st["not_submitted"] === ["L50702"] && $st["members"] === 2, $st);
[$code, $body] = qoyne_project_complete($conn, 507, 900, 900);
check("completing it is refused -> 409 WORK_NOT_SUBMITTED", $code === 409 && ($body["error"] ?? "") === "WORK_NOT_SUBMITTED", $body);
$st = qoyne_project_completion_status($conn, 508);
check("legacy 'active' (lower case) team, nothing submitted -> WORK_NOT_SUBMITTED", $st["reason"] === "WORK_NOT_SUBMITTED" && $st["not_submitted"] === ["L50801"], $st);
[$code, $body] = qoyne_project_complete($conn, 508, 900, 900);
check("completing it is refused -> 409 WORK_NOT_SUBMITTED", $code === 409 && ($body["error"] ?? "") === "WORK_NOT_SUBMITTED", $body);
check("their ACTIVE members still block new invitations", $mk(503, 33, [5033])["error"] === "STUDENT_HAS_ACTIVE_PROJECT" && $mk(503, 34, [5033])["error"] === "STUDENT_HAS_ACTIVE_PROJECT");
check("legacy projects unchanged by every refused call (teams, members, reviews, notifications, invitations)", $legacyState() === $legacyBefore);

// ---------------------------------------------------------------- 6. endpoints
echo "\n6. Endpoints (child processes)\n";
$prepend = $TMP . DIRECTORY_SEPARATOR . "prepend.php";
file_put_contents($prepend, '<?php
function qoyne_load_db_credentials(): ?array { return json_decode((string)getenv("P3T_CREDS"), true); }
if (!function_exists("getallheaders")) { function getallheaders() { return []; } }
$__s = getenv("P3T_SESSION");
if ($__s) {
  session_save_path((string)getenv("P3T_SESSDIR"));
  session_id("p3i" . getmypid());
  session_start();
  $_SESSION = json_decode($__s, true);
  $__p = getenv("P3T_POST");
  $_POST = $__p ? (json_decode($__p, true) ?: []) : [];
  $_GET = json_decode((string)getenv("P3T_GET"), true) ?: [];
  $_SERVER["REQUEST_METHOD"] = $__p ? "POST" : "GET";
}
');
$childEnv = array_merge(getenv(), [
  "P3T_CREDS" => json_encode(array_merge($creds, ["dbname" => $testDb])),
  "P3T_SESSDIR" => $TMP . DIRECTORY_SEPARATOR . "sess",
  "AI_SERVICE_URL" => "http://127.0.0.1:9",
]);
function child(string $script, array $session, ?array $post, array $get = []): array {
  global $prepend, $childEnv;
  $e = $childEnv;
  $e["P3T_SESSION"] = json_encode($session);
  $e["P3T_GET"] = json_encode($get);
  if ($post !== null) $e["P3T_POST"] = json_encode($post);
  return [PHP_BINARY, "-d", "auto_prepend_file=" . $prepend, "-d", "display_errors=stderr", $script, $e];
}
function run_child(array $c): array {
  $e = array_pop($c);
  $p = proc_open($c, [1 => ["pipe", "w"], 2 => ["pipe", "w"]], $pipes, null, $e);
  $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
  fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
  return ["out" => $out, "err" => $err, "json" => json_decode($out, true)];
}
$stu = fn(int $id) => ["user_id" => $id, "role" => "student", "email" => "s{$id}@test.invalid", "csrf_token" => "tok"];
$partner = ["user_id" => 900, "role" => "partner", "email" => "alpha@test.invalid", "csrf_token" => "tok"];

$r = run_child(child("{$ROOT}/api/notifications/list.php", $stu(14), null, ["count_only" => "1"]));
check("notifications/list count_only -> unread_count", ($r["json"]["ok"] ?? false) && $r["json"]["unread_count"] === 2, $r["out"] . $r["err"]);
$r = run_child(child("{$ROOT}/api/notifications/list.php", $partner, null));
check("notifications/list refuses a company session (403)", ($r["json"]["error"] ?? "") === "FORBIDDEN", $r["out"]);
$firstId = (int)$conn->query("SELECT id FROM student_notifications WHERE student_id=14 ORDER BY id LIMIT 1")->fetch_row()[0];
$r = run_child(child("{$ROOT}/api/notifications/mark_read.php", $stu(14), ["notification_id" => $firstId]));
check("mark_read without CSRF token -> INVALID_CSRF", ($r["json"]["error"] ?? "") === "INVALID_CSRF", $r["out"]);
$r = run_child(child("{$ROOT}/api/notifications/mark_read.php", $stu(14), ["notification_id" => $firstId, "csrf_token" => "tok"]));
check("mark_read one -> unread 1", ($r["json"]["unread_count"] ?? null) === 1, $r["out"] . $r["err"]);
$r = run_child(child("{$ROOT}/api/notifications/mark_read.php", $stu(13), ["notification_id" => $firstId, "csrf_token" => "tok"]));
check("another student cannot mark it", ($r["json"]["changed"] ?? null) === 0);
$r = run_child(child("{$ROOT}/api/notifications/mark_read.php", $stu(14), ["all" => 1, "csrf_token" => "tok"]));
check("mark_read all -> unread 0", ($r["json"]["unread_count"] ?? null) === 0);

$r = run_child(child("{$ROOT}/api/phase3/my_invitations.php", $stu(11), null));
$invs = $r["json"]["invitations"] ?? [];
check("my_invitations lists the student's invitations with labels", count($invs) === 4 && in_array("Closed – Student Accepted Another Project", array_column($invs, "status_label"), true), $r["out"] . $r["err"]);
check("my_invitations reports no active project after completion", array_key_exists("active_project", $r["json"]) && $r["json"]["active_project"] === null);
$r = run_child(child("{$ROOT}/api/phase3/my_invitations.php", $stu(12), null, ["id" => (string)$again["invitation_id"]]));
check("my_invitations ?id of another student's invitation -> 404", ($r["json"]["error"] ?? "") === "INVITATION_NOT_FOUND", $r["out"]);
$r = run_child(child("{$ROOT}/api/phase3/my_invitations.php", $stu(11), null, ["id" => (string)$again["invitation_id"]]));
check("my_invitations ?id returns details and can_accept", ($r["json"]["invitation"]["can_accept"] ?? false) === true
      && $r["json"]["invitation"]["company_name"] === "Alpha Co", $r["out"] . $r["err"]);
check("opening an invitation marks its notification read",
      $count("SELECT COUNT(*) FROM student_notifications WHERE student_id=11 AND invitation_id={$again["invitation_id"]} AND is_read=0") === 0);

$r = run_child(child("{$ROOT}/api/phase3/invitation_respond.php", $stu(11), ["invitation_id" => $again["invitation_id"], "action" => "accept"]));
check("invitation_respond without CSRF -> INVALID_CSRF, nothing changed", ($r["json"]["error"] ?? "") === "INVALID_CSRF" && $status($again["invitation_id"]) === "PENDING");
$r = run_child(child("{$ROOT}/api/phase3/invitation_respond.php", $partner, ["invitation_id" => $again["invitation_id"], "action" => "accept", "csrf_token" => "tok"]));
check("invitation_respond refuses a company session", ($r["json"]["error"] ?? "") === "FORBIDDEN");
$r = run_child(child("{$ROOT}/api/phase3/invitation_respond.php", $stu(11), ["invitation_id" => $again["invitation_id"], "action" => "maybe", "csrf_token" => "tok"]));
check("invitation_respond rejects an unknown action", ($r["json"]["error"] ?? "") === "MISSING_FIELDS");

// Race: two accepts of the same student for two different projects at the same time.
$x = $mk(502, 16, [5023]); $y = $mk(504, 16, [5044]);
$procs = [];
foreach ([$x, $y] as $inv) {
  $c = child("{$ROOT}/api/phase3/invitation_respond.php", $stu(16), ["invitation_id" => $inv["invitation_id"], "action" => "accept", "csrf_token" => "tok"]);
  $e = array_pop($c);
  $procs[] = [proc_open($c, [1 => ["pipe", "w"], 2 => ["pipe", "w"]], $pp, null, $e), $pp];
}
$results = [];
foreach ($procs as [$p, $pp]) { $results[] = json_decode(stream_get_contents($pp[1]), true); stream_get_contents($pp[2]); fclose($pp[1]); fclose($pp[2]); proc_close($p); }
$acceptedCount = $count("SELECT COUNT(*) FROM phase3_invitations WHERE student_id=16 AND status='ACCEPTED'");
check("parallel accepts: exactly one ACCEPTED, the other CLOSED_ACCEPTED_OTHER", $acceptedCount === 1
      && $count("SELECT COUNT(*) FROM phase3_invitations WHERE student_id=16 AND status='CLOSED_ACCEPTED_OTHER'") === 1
      && $count("SELECT COUNT(*) FROM phase3_team_members WHERE student_id=16 AND member_status='ACTIVE'") === 1, $results);

$r = run_child(child("{$ROOT}/api/phase3/project_invitations.php", $partner, null, ["project_id" => "502"]));
check("company project_invitations lists invitations + completion", is_array($r["json"]["invitations"] ?? null) && isset($r["json"]["completion"]), $r["out"] . $r["err"]);
$r = run_child(child("{$ROOT}/api/phase3/project_invitations.php", $partner, null, ["project_id" => "504"]));
check("company cannot read another company's invitations -> 404", ($r["json"]["error"] ?? "") === "PROJECT_NOT_FOUND");
$r = run_child(child("{$ROOT}/api/phase3/project_complete.php", $partner, ["project_id" => 502]));
check("project_complete without CSRF -> INVALID_CSRF", ($r["json"]["error"] ?? "") === "INVALID_CSRF");
$before502 = json_encode($conn->query("SELECT * FROM phase3_teams WHERE project_id=502")->fetch_all(MYSQLI_ASSOC));
$r = run_child(child("{$ROOT}/api/phase3/project_complete.php", $partner, null, ["project_id" => "502"]));
check("project_complete via GET -> 405 METHOD_NOT_ALLOWED, nothing changed", ($r["json"]["error"] ?? "") === "METHOD_NOT_ALLOWED"
      && json_encode($conn->query("SELECT * FROM phase3_teams WHERE project_id=502")->fetch_all(MYSQLI_ASSOC)) === $before502, $r["out"] . $r["err"]);
check("project_complete.php rejects non-POST before reading input", strpos(file_get_contents("{$ROOT}/api/phase3/project_complete.php"),
      'if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") json_out(["ok" => false, "error" => "METHOD_NOT_ALLOWED"], 405);') !== false);

// ---------------------------------------------------------------- 7. Auto Assign guards
echo "\n7. Auto Assign (match.php)\n";
$snap = fn() => $count("SELECT COUNT(*) FROM phase3_invitations") . "/" . $count("SELECT COUNT(*) FROM phase3_team_members") . "/" . $count("SELECT COUNT(*) FROM phase3_teams");
$before = $snap();
$r = run_child(child("{$ROOT}/api/phase3/match.php", $partner, ["project_id" => 503, "csrf_token" => "tok",
  "response_deadline" => date("Y-m-d H:i", time() + 86400), "start_date" => $start, "delivery_deadline" => $deliv]));
check("Auto Assign while invitations await responses -> 409 INVITATIONS_AWAITING_RESPONSE", ($r["json"]["error"] ?? "") === "INVITATIONS_AWAITING_RESPONSE" && $snap() === $before, $r["out"] . $r["err"]);
$r = run_child(child("{$ROOT}/api/phase3/match.php", $partner, ["project_id" => 502, "csrf_token" => "tok",
  "response_deadline" => date("Y-m-d H:i", time() + 86400), "start_date" => $start, "delivery_deadline" => $deliv]));
check("Auto Assign after students accepted -> 409 INVITATIONS_ACCEPTED", in_array($r["json"]["error"] ?? "", ["INVITATIONS_ACCEPTED"], true) && $snap() === $before, $r["out"] . $r["err"]);
$src = file_get_contents("{$ROOT}/api/phase3/match.php");
check("match.php no longer writes memberships or assignments itself",
      strpos($src, "phase3_add_team_member(") === false && strpos($src, "INSERT INTO phase3_task_assignments") === false && strpos($src, "qoyne_inv_create(") !== false);
check("match.php fit comes from qoyne_compute_student_project_match()", strpos($src, "qoyne_compute_student_project_match(\$conn, (int)\$sid, \$project_id)") !== false);
check("match.php pool excludes active-project and declined students",
      strpos($src, 'qoyne_student_has_active_project_sql("u.id", true)') !== false && strpos($src, "di.status = 'DECLINED'") !== false);

// ---------------------------------------------------------------- 7b. Auto Assign happy path (fake matching service)
echo "\n7b. Auto Assign sends invitations (local fake matching service)\n";
$router = $TMP . DIRECTORY_SEPARATOR . "fake_ai.php";
$seen = $TMP . DIRECTORY_SEPARATOR . "fake_ai_students.json";
file_put_contents($router, '<?php
$in = json_decode(file_get_contents("php://input"), true) ?: [];
$ids = array_map(fn($s) => (int)$s["id"], $in["students"] ?? []);
sort($ids);
file_put_contents(' . var_export($seen, true) . ', json_encode($ids));
$used = []; $out = [];
foreach ($in["tasks"] ?? [] as $t) {
  $pick = 0;
  foreach ($ids as $id) { if (!isset($used[$id])) { $pick = $id; $used[$id] = true; break; } }
  $out[] = ["task_code" => $t["task_code"], "assigned_student_id" => $pick, "assigned_score" => $pick ? 0.75 : 0, "top_candidates" => []];
}
header("Content-Type: application/json");
echo json_encode(["ok" => true, "assignments" => $out]);
');
$port = 18000 + random_int(0, 999);
$srv = proc_open([PHP_BINARY, "-S", "127.0.0.1:{$port}", $router], [1 => ["file", $TMP . DIRECTORY_SEPARATOR . "srv.out", "w"], 2 => ["file", $TMP . DIRECTORY_SEPARATOR . "srv.err", "w"]], $sp);
usleep(700000);
$q("INSERT INTO partner_phase3_projects (id, partner_user_id, company_id, capstone_title, capstone_description, status, approved_at)
    VALUES (505, 900, 900, 'Project 505', 'Description of project 505', 'PROJECT_READY_FOR_STUDENTS', NOW())");
foreach ([1, 2, 3] as $k) {
  $q("INSERT INTO phase3_tasks (id, project_id, task_code, task_order, role_key, role_name, description, skills_json, dependencies_json, status)
      VALUES (505{$k}, 505, 'T505_{$k}', {$k}, 'ml_engineer', 'ML Engineer', 'Task {$k}', '[\"python\"]', '[]', 'OPEN')");
}
// 21 free; 22 active elsewhere; 23 declined 505 before; 24 pending invitation elsewhere; 25 completed elsewhere.
foreach ([21, 22, 23, 24, 25] as $sid) {
  $q("INSERT INTO users (id, full_name, email, password_hash, role) VALUES ({$sid}, 'Student {$sid}', 's{$sid}@test.invalid', 'x', 'student')");
  $q("INSERT INTO user_selected_path (user_id, path_id) VALUES ({$sid}, 1)");
  $q("INSERT INTO user_skills (user_id, skill_id) VALUES ({$sid}, 1)");
}
$q("INSERT INTO phase3_team_members (team_id, project_id, student_id, role_key, role_name, member_status) VALUES (7503, 503, 22, 'ml_engineer', 'ML Engineer', 'ACTIVE')");
$q("INSERT INTO phase3_invitations (project_id, team_id, company_id, student_id, task_ids_json, status, response_deadline, start_date, delivery_deadline)
    VALUES (505, 99999, 900, 23, '[5051]', 'DECLINED', '{$future}', '{$start}', '{$deliv}')");
$q("INSERT INTO phase3_invitations (project_id, team_id, company_id, student_id, task_ids_json, status, response_deadline, start_date, delivery_deadline)
    VALUES (504, 7504, 901, 24, '[5041]', 'PENDING', '{$future}', '{$start}', '{$deliv}')");
$q("INSERT INTO phase3_team_members (team_id, project_id, student_id, role_key, role_name, member_status) VALUES (7501, 501, 25, 'ml_engineer', 'ML Engineer', 'COMPLETED')");

// Dates are checked after the protection/invitation guards: 505 passes those, so a run without dates stops here.
$before = $snap();
$r = run_child(child("{$ROOT}/api/phase3/match.php", $partner, ["project_id" => 505, "csrf_token" => "tok"]));
check("Auto Assign without dates -> 400 DATES_REQUIRED, nothing changed", ($r["json"]["error"] ?? "") === "DATES_REQUIRED" && $snap() === $before, $r["out"] . $r["err"]);
$c = child("{$ROOT}/api/phase3/match.php", $partner, ["project_id" => 505, "csrf_token" => "tok",
  "response_deadline" => date("Y-m-d H:i", time() + 2 * 86400), "start_date" => $start, "delivery_deadline" => $deliv]);
$c[count($c) - 1]["AI_SERVICE_URL"] = "http://127.0.0.1:{$port}";
$r = run_child($c);
proc_terminate($srv); proc_close($srv);
$pool = json_decode((string)@file_get_contents($seen), true);
check("Auto Assign succeeds with company dates", ($r["json"]["ok"] ?? false) === true, substr($r["out"] . $r["err"], 0, 400));
check("pool excludes the active-project and the declined student, keeps pending-elsewhere and completed", $pool === [21, 24, 25], $pool);
$rows = $conn->query("SELECT student_id, status, task_ids_json, fit_percent, response_deadline, start_date, delivery_deadline FROM phase3_invitations WHERE project_id=505 AND status='PENDING' ORDER BY student_id")->fetch_all(MYSQLI_ASSOC);
check("two PENDING invitations created (role capacity 2)", array_map("intval", array_column($rows, "student_id")) === [21, 24], $rows);
$allTasks = [];
foreach ($rows as $row) $allTasks = array_merge($allTasks, json_decode($row["task_ids_json"], true));
sort($allTasks);
check("the invitations cover every task of the role exactly once", $allTasks === [5051, 5052, 5053], $allTasks);
check("invitations carry the company's dates", $rows && $rows[0]["start_date"] === $start && $rows[0]["delivery_deadline"] === $deliv);
$expectFit = qoyne_compute_student_project_match($conn, 21, 505)["fit_percent"];
check("fit_percent is qoyne_compute_student_project_match()'s value", (float)$rows[0]["fit_percent"] === (float)$expectFit, [$rows[0]["fit_percent"], $expectFit]);
check("no membership or assignment before acceptance", $count("SELECT COUNT(*) FROM phase3_team_members WHERE project_id=505") === 0
      && $count("SELECT COUNT(*) FROM phase3_task_assignments WHERE project_id=505") === 0);
check("tasks linked to the team but OPEN until accepted", $count("SELECT COUNT(*) FROM phase3_tasks WHERE project_id=505 AND team_id IS NOT NULL AND status='OPEN'") === 3);
check("invited students notified", $count("SELECT COUNT(*) FROM student_notifications WHERE project_id=505 AND type='invitation_received' AND student_id IN (21,24)") === 2);
check("response lists the invitations", ($r["json"]["invitations_created"] ?? 0) === 2);
$inv21 = (int)$conn->query("SELECT id FROM phase3_invitations WHERE project_id=505 AND student_id=21")->fetch_row()[0];
[$code, $body] = qoyne_inv_accept($conn, 21, $inv21);
check("accepting the Auto Assign invitation creates membership + assignments", $code === 200
      && $count("SELECT COUNT(*) FROM phase3_task_assignments WHERE project_id=505 AND student_id=21") >= 1
      && $count("SELECT COUNT(*) FROM phase3_team_members WHERE project_id=505 AND student_id=21 AND member_status='ACTIVE'") === 1, $body);

// ---------------------------------------------------------------- 7c. accept rolls back without a membership
echo "\n7c. Accept: a membership that cannot be written rolls the whole acceptance back\n";
foreach ([509 => 900, 510 => 901] as $pid => $cid) {
  $q("INSERT INTO partner_phase3_projects (id, partner_user_id, company_id, capstone_title, capstone_description, status, approved_at)
      VALUES ({$pid}, {$cid}, {$cid}, 'Project {$pid}', 'Description of project {$pid}', 'MATCHED', NOW())");
  $q("INSERT INTO phase3_teams (id, project_id, team_no, team_name, required_members, actual_members, status) VALUES (9000 + {$pid}, {$pid}, 1, 'T', 1, 0, 'ACTIVE')");
  $q("INSERT INTO phase3_tasks (id, project_id, team_id, task_code, task_order, role_key, role_name, description, skills_json, status)
      VALUES ({$pid}1, {$pid}, 9000 + {$pid}, 'T{$pid}_1', 1, 'ml_engineer', 'ML Engineer', 'Task 1 of {$pid}', '[\"python\"]', 'OPEN')");
}
$q("INSERT INTO users (id, full_name, email, password_hash, role) VALUES (35, 'Student 35', 's35@test.invalid', 'x', 'student')");
$mk35 = fn(int $pid) => qoyne_inv_create($conn, ["project_id" => $pid, "team_id" => 9000 + $pid, "company_id" => $pid === 510 ? 901 : 900,
  "student_id" => 35, "role_key" => "ml_engineer", "role_name" => "ML Engineer", "task_ids" => [$pid * 10 + 1], "fit_percent" => 70.0,
  "match_score" => 0.7, "match_reason" => "test", "response_deadline" => $future, "start_date" => $start, "delivery_deadline" => $deliv]);
$i509 = $mk35(509)["invitation_id"]; $i510 = $mk35(510)["invitation_id"];
$state35 = fn() => json_encode([
  $conn->query("SELECT id, status, responded_at, closed_at, closed_by_invitation_id FROM phase3_invitations WHERE student_id=35 ORDER BY id")->fetch_all(MYSQLI_ASSOC),
  $count("SELECT COUNT(*) FROM phase3_team_members WHERE student_id=35"),
  $count("SELECT COUNT(*) FROM phase3_task_assignments WHERE student_id=35"),
  $conn->query("SELECT id, status, team_id FROM phase3_tasks WHERE project_id IN (509,510) ORDER BY id")->fetch_all(MYSQLI_ASSOC),
  $conn->query("SELECT id, status, actual_members FROM phase3_teams WHERE project_id IN (509,510) ORDER BY id")->fetch_all(MYSQLI_ASSOC),
  $conn->query("SELECT type, is_read FROM student_notifications WHERE student_id=35 ORDER BY id")->fetch_all(MYSQLI_ASSOC)]);
$before35 = $state35();
// Test-only trigger: the membership row of student 35 cannot be written.
$trig = $conn->query("CREATE TRIGGER p311_fail_member BEFORE INSERT ON phase3_team_members FOR EACH ROW
  BEGIN IF NEW.student_id = 35 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'simulated membership failure'; END IF; END");
check("setup: test trigger blocks student 35's membership insert", $trig === true, $conn->error);
[$code, $body] = qoyne_inv_accept($conn, 35, $i509);
check("accept without a membership -> 500 ACCEPT_FAILED", $code === 500 && ($body["error"] ?? "") === "ACCEPT_FAILED", $body);
check("full rollback: invitations, tasks, team, assignments, memberships and notifications unchanged", $state35() === $before35, [$before35, $state35()]);
check("both invitations still PENDING (competing one not closed)", $status($i509) === "PENDING" && $status($i510) === "PENDING");
check("student still has no active project", qoyne_student_active_project($conn, 35) === null);
check("no lock left behind", (int)$conn->query("SELECT IS_FREE_LOCK('qoyne_student_inv_35')")->fetch_row()[0] === 1
      && (int)$conn->query("SELECT IS_FREE_LOCK('" . phase3_project_lock_name(509) . "')")->fetch_row()[0] === 1);
$conn->query("DROP TRIGGER IF EXISTS p311_fail_member");
[$code, $body] = qoyne_inv_accept($conn, 35, $i509);
check("once the membership can be written, the same acceptance succeeds", $code === 200
      && $count("SELECT COUNT(*) FROM phase3_team_members WHERE student_id=35 AND project_id=509 AND member_status='ACTIVE'") === 1
      && $count("SELECT COUNT(*) FROM phase3_task_assignments WHERE student_id=35 AND project_id=509") === 1
      && $status($i510) === "CLOSED_ACCEPTED_OTHER", $body);

// ---------------------------------------------------------------- live DB untouched
echo "\n8. Real database\n";
check("real database unchanged (CHECKSUM TABLE)", live_checksums($admin) === $liveBefore);

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail ? 1 : 0);
