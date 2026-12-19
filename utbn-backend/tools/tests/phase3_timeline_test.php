<?php
/**
 * Phase 3.12 -- the project timeline the company saves before Auto Assign.
 *
 *   C:\xampp\php\php.exe tools\tests\phase3_timeline_test.php
 *
 * Safety (same pattern as tools/tests/phase3_invitations_test.php):
 *   - NEVER writes to the real database. Creates a throwaway database
 *     (PHASE3_TL_TEST_DB, default utbn_db_timeline_test), copies only table
 *     STRUCTURES, applies the Phase 3.11 and 3.12 migrations to it, uses
 *     synthetic rows only, and drops it at the end. Refuses to run if that
 *     database already exists.
 *   - Endpoints run in child processes whose DB credentials are replaced
 *     (auto_prepend_file) by the throwaway database's; Auto Assign talks to a
 *     local fake matching service that can only pick the synthetic students.
 *   - The real database is only read (CHECKSUM TABLE) before and after.
 */
if (PHP_SAPI !== "cli") { http_response_code(404); exit; }
require_once __DIR__ . "/../../lib/db_credentials.php";
mysqli_report(MYSQLI_REPORT_OFF);

$ROOT = realpath(__DIR__ . "/../..");
$creds = ($credsEnv = getenv("P3INV_CREDS")) ? json_decode($credsEnv, true) : qoyne_load_db_credentials();
if ($creds === null) { fwrite(STDERR, "DB credentials missing\n"); exit(2); }
$realDb = $creds["dbname"];
$testDb = getenv("PHASE3_TL_TEST_DB") ?: "utbn_db_timeline_test";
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
$TMP = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "p3tl_" . bin2hex(random_bytes(4));
mkdir($TMP . DIRECTORY_SEPARATOR . "sess", 0700, true);
$srv = null;
register_shutdown_function(function () use ($admin, $testDb, $TMP, &$srv) {
  if (is_resource($srv)) { proc_terminate($srv); proc_close($srv); }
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

$runSql = function (string $file) use ($conn): bool {
  $ok = $conn->multi_query(file_get_contents($file));
  while ($conn->more_results() && $conn->next_result()) { /* drain */ }
  return $ok && $conn->errno === 0;
};

echo "0. Migration\n";
check("Phase 3.11 migration applies", $runSql("{$ROOT}/db/migrations/2026_phase3_11_invitations_notifications.sql"), $conn->error);
$mig = "{$ROOT}/db/migrations/2026_phase3_12_project_timeline.sql";
check("Phase 3.12 migration applies", $runSql($mig), $conn->error);
check("Phase 3.12 migration is re-runnable", $runSql($mig), $conn->error);
$cols = [];
foreach ($conn->query("SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner_phase3_projects'
                       AND COLUMN_NAME IN ('invitation_response_deadline','timeline_start_date','timeline_end_date','timeline_updated_at')")->fetch_all(MYSQLI_ASSOC) as $c) {
  $cols[$c["COLUMN_NAME"]] = $c["COLUMN_TYPE"] . "/" . $c["IS_NULLABLE"];
}
ksort($cols);
check("four nullable columns with the expected types", $cols === ["invitation_response_deadline" => "datetime/YES", "timeline_end_date" => "date/YES",
      "timeline_start_date" => "date/YES", "timeline_updated_at" => "datetime/YES"], $cols);

require_once "{$ROOT}/lib/phase3_invitations.php";
if (!function_exists("json_out")) { function json_out($a, $c = 200) { throw new RuntimeException("json_out " . json_encode($a)); } }
$q = function (string $sql) use ($conn) { if (!$conn->query($sql)) { fwrite(STDERR, "fixture failed: {$conn->error}\n{$sql}\n"); exit(2); } };
$one = fn(string $sql) => $conn->query($sql)->fetch_row()[0] ?? null;

// ---------------------------------------------------------------- 1. validation rules
echo "\n1. Date rules (qoyne_inv_validate_dates, shared by the timeline and Auto Assign)\n";
$now = new DateTimeImmutable("2026-12-17 10:00:00");
$v = fn($r, $s, $e) => qoyne_inv_validate_dates($r, $s, $e, $now);
$reason = fn($r, $s, $e) => $v($r, $s, $e)["reason"] ?? "OK";
check("missing start date -> DATES_REQUIRED", $reason("2026-12-18 10:00", "", "2027-01-20") === "DATES_REQUIRED");
check("missing end date -> DATES_REQUIRED", $reason("2026-12-18 10:00", "2026-12-20", "") === "DATES_REQUIRED");
check("missing deadline -> DATES_REQUIRED", $reason("", "2026-12-20", "2027-01-20") === "DATES_REQUIRED");
check("whitespace-only date counts as missing", $reason("2026-12-18 10:00", "   ", "2027-01-20") === "DATES_REQUIRED");
check("31 February -> DATE_FORMAT", $reason("2026-12-18 10:00", "2027-02-30", "2027-03-20") === "DATE_FORMAT");
check("29 February in a non-leap year (2027) -> DATE_FORMAT", $reason("2026-12-18 10:00", "2027-02-29", "2027-03-20") === "DATE_FORMAT");
check("29 February in a leap year (2028) is accepted", $reason("2026-12-18 10:00", "2028-02-29", "2028-03-01") === "OK");
check("a time on a date-only field -> DATE_FORMAT", $reason("2026-12-18 10:00", "2026-12-20 09:00", "2027-01-20") === "DATE_FORMAT");
check("a deadline without a time -> DATE_FORMAT", $reason("2026-12-18", "2026-12-20", "2027-01-20") === "DATE_FORMAT");
check("hour 24 -> DATE_FORMAT", $reason("2026-12-18 24:00", "2026-12-20", "2027-01-20") === "DATE_FORMAT");
check("deadline exactly now -> DEADLINE_PAST", $reason("2026-12-17 10:00", "2026-12-20", "2027-01-20") === "DEADLINE_PAST");
check("deadline one minute from now is accepted", $reason("2026-12-17 10:01", "2026-12-20", "2027-01-20") === "OK");
check("start on the deadline's own day is accepted (boundary)", $reason("2026-12-20 23:59", "2026-12-20", "2027-01-20") === "OK");
check("start the day before the deadline -> START_BEFORE_DEADLINE", $reason("2026-12-21 00:00", "2026-12-20", "2027-01-20") === "START_BEFORE_DEADLINE");
check("end equal to start -> END_NOT_AFTER_START", $reason("2026-12-18 10:00", "2026-12-20", "2026-12-20") === "END_NOT_AFTER_START");
check("start after end -> END_NOT_AFTER_START", $reason("2026-12-18 10:00", "2027-02-01", "2027-01-20") === "END_NOT_AFTER_START");
check("end one day after start is accepted (boundary)", $reason("2026-12-18 10:00", "2026-12-20", "2026-12-21") === "OK");
$x = $v("2026-12-31T23:30", "2027-01-01", "2027-01-31");
check("year boundary: 31 Dec 23:30 deadline, 1 Jan start, 'T' separator normalised", $x["ok"] && $x["response_deadline"] === "2026-12-31 23:30:00"
      && $x["start_date"] === "2027-01-01" && $x["delivery_deadline"] === "2027-01-31", $x);
check("every refusal keeps the Phase 3.11 error codes", $v("", "", "")["error"] === "DATES_REQUIRED" && $v("2026-12-18 10:00", "2026-12-20", "2026-12-20")["error"] === "INVALID_DATES");

// ---------------------------------------------------------------- fixtures
// Company 900 owns 601..606; company 901 owns 607. 606 is not approved yet.
$q("INSERT INTO partners (id, company_name, email, partner_type, password_hash) VALUES (900, 'Alpha Co', 'alpha@test.invalid', 'company', 'x'), (901, 'Beta Co', 'beta@test.invalid', 'company', 'x')");
foreach ([601 => 900, 602 => 900, 603 => 900, 604 => 900, 605 => 900, 606 => 900, 607 => 901] as $pid => $cid) {
  $approved = $pid === 606 ? "NULL" : "NOW()";
  $q("INSERT INTO partner_phase3_projects (id, partner_user_id, company_id, capstone_title, capstone_description, status, approved_at)
      VALUES ({$pid}, {$cid}, {$cid}, 'Project {$pid}', 'Description {$pid}', 'PROJECT_READY_FOR_STUDENTS', {$approved})");
  $q("INSERT INTO phase3_tasks (id, project_id, task_code, task_order, role_key, role_name, description, skills_json, dependencies_json, status)
      VALUES ({$pid}1, {$pid}, 'T{$pid}_1', 1, 'ml_engineer', 'ML Engineer', 'Task 1', '[\"python\"]', '[]', 'OPEN')");
}
foreach ([41, 42, 43] as $sid) {
  $q("INSERT INTO users (id, full_name, email, password_hash, role) VALUES ({$sid}, 'Student {$sid}', 's{$sid}@test.invalid', 'x', 'student')");
  $q("INSERT INTO user_selected_path (user_id, path_id) VALUES ({$sid}, 1)");
  $q("INSERT INTO user_skills (user_id, skill_id) VALUES ({$sid}, 1)");
}

// ---------------------------------------------------------------- child processes
$prepend = $TMP . DIRECTORY_SEPARATOR . "prepend.php";
file_put_contents($prepend, '<?php
function qoyne_load_db_credentials(): ?array { return json_decode((string)getenv("P3T_CREDS"), true); }
if (!function_exists("getallheaders")) { function getallheaders() { return []; } }
$__s = getenv("P3T_SESSION");
if ($__s) {
  session_save_path((string)getenv("P3T_SESSDIR"));
  session_id("p3t" . getmypid());
  session_start();
  $_SESSION = json_decode($__s, true);
  $__p = getenv("P3T_POST");
  $_POST = $__p ? (json_decode($__p, true) ?: []) : [];
  $_GET = json_decode((string)getenv("P3T_GET"), true) ?: [];
  $_SERVER["REQUEST_METHOD"] = getenv("P3T_METHOD") ?: ($__p ? "POST" : "GET");
}
');
$childEnv = array_merge(getenv(), [
  "P3T_CREDS" => json_encode(array_merge($creds, ["dbname" => $testDb])),
  "P3T_SESSDIR" => $TMP . DIRECTORY_SEPARATOR . "sess",
  "AI_SERVICE_URL" => "http://127.0.0.1:9",
  "BACKEND_INTERNAL_URL" => "http://127.0.0.1:9",
]);
function child(string $script, array $session, ?array $post, array $get = [], array $env = []): array {
  global $prepend, $childEnv;
  $e = array_merge($childEnv, $env);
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
$partner = ["user_id" => 900, "role" => "partner", "email" => "alpha@test.invalid", "csrf_token" => "tok"];
$student = ["user_id" => 41, "role" => "student", "email" => "s41@test.invalid", "csrf_token" => "tok"];
$TL = "{$ROOT}/api/phase3/project_timeline.php";
$MATCH = "{$ROOT}/api/phase3/match.php";
$saved = fn(int $pid) => $conn->query("SELECT invitation_response_deadline, timeline_start_date, timeline_end_date FROM partner_phase3_projects WHERE id={$pid}")->fetch_row();

$dl = date("Y-m-d H:i", time() + 2 * 86400);           // future deadline, minute precision like the date picker
$sd = date("Y-m-d", time() + 4 * 86400);
$ed = date("Y-m-d", time() + 45 * 86400);

// ---------------------------------------------------------------- 2. the timeline endpoint
echo "\n2. Saving and reading the timeline (api/phase3/project_timeline.php)\n";
$r = run_child(child($TL, $partner, null, ["project_id" => 601]));
$j = $r["json"] ?? [];
check("GET on a new project: no dates, editable, specification approved", ($j["ok"] ?? false) === true && $j["timeline"]["complete"] === false
      && $j["timeline"]["start_date"] === null && $j["editable"] === true && $j["spec_approved"] === true, $r["out"] . $r["err"]);
check("GET returns the platform clock as 'Y-m-d H:i:s' and the zone", (bool)preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string)($j["server_now"] ?? ""))
      && (string)($j["timezone"] ?? "") !== "", $j);
$drift = $j["server_now"] ?? null ? (int)$one("SELECT ABS(TIMESTAMPDIFF(SECOND, '" . $conn->real_escape_string($j["server_now"]) . "', NOW()))") : 999;
check("the platform clock matches the database clock (no time zone offset)", $drift <= 5, "drift {$drift}s");
$r = run_child(child($TL, $partner, null, ["project_id" => 606]));
check("GET reports a project whose specification is not approved", ($r["json"]["spec_approved"] ?? null) === false, $r["out"]);

$post = fn(int $pid, $d, $s, $e, array $extra = []) => run_child(child($TL, $partner,
  array_merge(["project_id" => $pid, "csrf_token" => "tok", "response_deadline" => $d, "start_date" => $s, "end_date" => $e], $extra)));
$r = $post(601, "", "", "");
check("POST with no dates -> 400 DATES_REQUIRED, nothing saved", ($r["json"]["reason"] ?? "") === "DATES_REQUIRED" && $saved(601) === [null, null, null], $r["out"]);
$r = $post(601, $dl, $sd, "");
check("POST without an end date -> 400 DATES_REQUIRED, nothing saved", ($r["json"]["reason"] ?? "") === "DATES_REQUIRED" && $saved(601) === [null, null, null], $r["out"]);
$r = $post(601, $dl, $ed, $sd);
check("POST with the start after the end -> 400 END_NOT_AFTER_START, nothing saved", ($r["json"]["reason"] ?? "") === "END_NOT_AFTER_START" && $saved(601) === [null, null, null], $r["out"]);
$r = $post(601, date("Y-m-d H:i", time() - 3600), $sd, $ed);
check("POST with a past deadline -> 400 DEADLINE_PAST, nothing saved", ($r["json"]["reason"] ?? "") === "DEADLINE_PAST" && $saved(601) === [null, null, null], $r["out"]);
$r = $post(601, date("Y-m-d H:i", strtotime($sd) + 86400 + 3600), $sd, $ed);
check("POST with the start before the deadline -> 400 START_BEFORE_DEADLINE", ($r["json"]["reason"] ?? "") === "START_BEFORE_DEADLINE" && $saved(601) === [null, null, null], $r["out"]);
$r = $post(601, $dl, "2027-02-30", $ed);
check("POST with an impossible date -> 400 DATE_FORMAT", ($r["json"]["reason"] ?? "") === "DATE_FORMAT", $r["out"]);
$r = run_child(child($TL, $partner, ["project_id" => 601, "response_deadline" => $dl, "start_date" => $sd, "end_date" => $ed]));
check("POST without the CSRF token is refused, nothing saved", ($r["json"]["ok"] ?? true) === false && $saved(601) === [null, null, null], $r["out"]);
$r = $post(607, $dl, $sd, $ed);
check("another company's project -> 404, nothing saved", ($r["json"]["error"] ?? "") === "PROJECT_NOT_FOUND" && $saved(607) === [null, null, null], $r["out"]);
$r = run_child(child($TL, $student, ["project_id" => 601, "csrf_token" => "tok", "response_deadline" => $dl, "start_date" => $sd, "end_date" => $ed]));
check("a student session is refused", ($r["json"]["ok"] ?? true) === false && $saved(601) === [null, null, null], $r["out"]);
$r = run_child(child($TL, $partner, null, ["project_id" => 601], ["P3T_METHOD" => "PUT"]));
check("other HTTP methods -> 405", ($r["json"]["error"] ?? "") === "METHOD_NOT_ALLOWED", $r["out"]);

$r = $post(601, str_replace(" ", "T", $dl), $sd, $ed);
check("POST with valid dates -> 200 and the saved timeline", ($r["json"]["ok"] ?? false) === true && ($r["json"]["timeline"]["complete"] ?? false) === true, $r["out"] . $r["err"]);
check("stored exactly as entered (no time zone shift)", $saved(601) === ["{$dl}:00", $sd, $ed], $saved(601));
$r = run_child(child($TL, $partner, null, ["project_id" => 601]));
$t = $r["json"]["timeline"] ?? [];
check("after a refresh the saved dates come back unchanged", $t["response_deadline"] === "{$dl}:00" && $t["start_date"] === $sd && $t["end_date"] === $ed
      && $t["updated_at"] !== null && $r["json"]["editable"] === true, $r["json"]);
$r = $post(601, $dl, $sd, $ed);
check("saving the same dates again straight away succeeds", ($r["json"]["ok"] ?? false) === true, $r["out"]);
$sd2 = date("Y-m-d", strtotime($sd) + 86400);
$r = $post(601, $dl, $sd2, $ed);
check("the company can update the timeline while nothing was sent", ($r["json"]["ok"] ?? false) === true && $saved(601)[1] === $sd2, $r["out"]);
$r = $post(601, $dl, $sd, $ed);
$prevTz = date_default_timezone_get();
date_default_timezone_set("Pacific/Kiritimati");   // UTC+14: a PHP zone change must not move stored dates
$tz = qoyne_project_timeline_get($conn, 601);
date_default_timezone_set($prevTz);
check("reading under a different PHP time zone returns the same strings", $tz["response_deadline"] === "{$dl}:00" && $tz["start_date"] === $sd && $tz["end_date"] === $ed, $tz);

// ---------------------------------------------------------------- 3. Auto Assign uses the saved timeline
echo "\n3. Auto Assign (api/phase3/match.php)\n";
$router = $TMP . DIRECTORY_SEPARATOR . "fake_ai.php";
file_put_contents($router, '<?php
$in = json_decode(file_get_contents("php://input"), true) ?: [];
$ids = array_values(array_intersect([41, 42, 43], array_map(fn($s) => (int)$s["id"], $in["students"] ?? [])));
$used = []; $out = [];
foreach ($in["tasks"] ?? [] as $t) {
  $pick = 0;
  foreach ($ids as $id) { if (!isset($used[$id])) { $pick = $id; $used[$id] = true; break; } }
  $out[] = ["task_code" => $t["task_code"], "assigned_student_id" => $pick, "assigned_score" => $pick ? 0.7 : 0, "top_candidates" => []];
}
header("Content-Type: application/json");
echo json_encode(["ok" => true, "assignments" => $out]);
');
$port = 18000 + random_int(0, 999);
$srv = proc_open([PHP_BINARY, "-S", "127.0.0.1:{$port}", $router], [1 => ["file", $TMP . DIRECTORY_SEPARATOR . "srv.out", "w"], 2 => ["file", $TMP . DIRECTORY_SEPARATOR . "srv.err", "w"]], $sp);
usleep(700000);
$ai = ["AI_SERVICE_URL" => "http://127.0.0.1:{$port}"];
$invs = fn(int $pid) => $conn->query("SELECT student_id, status, response_deadline, start_date, delivery_deadline FROM phase3_invitations WHERE project_id={$pid} ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$state = fn() => $one("SELECT COUNT(*) FROM phase3_invitations") . "/" . $one("SELECT COUNT(*) FROM phase3_teams") . "/" . $one("SELECT COUNT(*) FROM student_notifications");

$before = $state();
$r = run_child(child($MATCH, $partner, ["project_id" => 602, "csrf_token" => "tok"], [], $ai));
check("no saved timeline -> 400 DATES_REQUIRED, nothing changed", ($r["json"]["error"] ?? "") === "DATES_REQUIRED" && ($r["json"]["reason"] ?? "") === "DATES_REQUIRED"
      && str_contains((string)($r["json"]["message"] ?? ""), "Save the project timeline") && $state() === $before, $r["out"] . $r["err"]);
$q("UPDATE partner_phase3_projects SET invitation_response_deadline=NOW() - INTERVAL 1 HOUR, timeline_start_date='{$sd}', timeline_end_date='{$ed}' WHERE id=603");
$r = run_child(child($MATCH, $partner, ["project_id" => 603, "csrf_token" => "tok"], [], $ai));
check("saved deadline already passed -> 400 DEADLINE_PAST asking to update the timeline, nothing changed", ($r["json"]["reason"] ?? "") === "DEADLINE_PAST"
      && str_contains((string)($r["json"]["message"] ?? ""), "Update the project timeline") && $state() === $before, $r["out"]);
$r = run_child(child($MATCH, $partner, ["project_id" => 602, "csrf_token" => "tok",
  "response_deadline" => $dl, "start_date" => $ed, "delivery_deadline" => $sd], [], $ai));
check("posted dates are validated by the same rules (start after end -> 400), nothing saved", ($r["json"]["reason"] ?? "") === "END_NOT_AFTER_START"
      && $saved(602) === [null, null, null] && $state() === $before, $r["out"]);

$r = run_child(child($MATCH, $partner, ["project_id" => 601, "csrf_token" => "tok"], [], $ai));
$rows = $invs(601);
check("saved timeline -> Auto Assign succeeds without posting dates", ($r["json"]["ok"] ?? false) === true && count($rows) === 1, substr($r["out"] . $r["err"], 0, 400));
check("the invitation carries exactly the saved dates", $rows && $rows[0]["response_deadline"] === "{$dl}:00" && $rows[0]["start_date"] === $sd
      && $rows[0]["delivery_deadline"] === $ed, $rows);
check("the stored match record reports the dates that were sent", ($r["json"]["match"]["invitation_dates"] ?? null) === ["response_deadline" => "{$dl}:00", "start_date" => $sd, "delivery_deadline" => $ed], $r["json"]["match"]["invitation_dates"] ?? null);
$sid = (int)($rows[0]["student_id"] ?? 0);
$invId = (int)$one("SELECT id FROM phase3_invitations WHERE project_id=601");
$det = qoyne_inv_details($conn, qoyne_inv_load($conn, $invId));
check("the student's invitation details show the same dates", $det["response_deadline"] === "{$dl}:00" && $det["start_date"] === $sd && $det["delivery_deadline"] === $ed, $det);
$r = run_child(child("{$ROOT}/api/phase3/my_invitations.php", ["user_id" => $sid, "role" => "student", "email" => "s{$sid}@test.invalid", "csrf_token" => "tok"], null));
$mine = $r["json"]["invitations"][0] ?? [];
check("the student endpoint returns the same dates", ($mine["start_date"] ?? "") === $sd && ($mine["delivery_deadline"] ?? "") === $ed
      && ($mine["response_deadline"] ?? "") === "{$dl}:00", $r["out"]);

$r = $post(602, $dl, $sd, $ed);
// Captured once: recomputing it after the request can cross a minute boundary.
$postedDl = date("Y-m-d H:i", time() + 3 * 86400);
$r = run_child(child($MATCH, $partner, ["project_id" => 602, "csrf_token" => "tok",
  "response_deadline" => $postedDl, "start_date" => $sd, "delivery_deadline" => $ed], [], $ai));
$rows = $invs(602);
check("older clients that post dates: saved on the project first, then sent", ($r["json"]["ok"] ?? false) === true
      && $saved(602)[0] === "{$postedDl}:00" && $rows && $rows[0]["response_deadline"] === $saved(602)[0], [$r["out"], $saved(602)]);

// ---------------------------------------------------------------- 4. lifecycle lock
echo "\n4. Changes after invitations or execution have started\n";
$r = run_child(child($TL, $partner, null, ["project_id" => 601]));
check("pending invitations -> timeline locked (INVITATIONS_AWAITING_RESPONSE)", ($r["json"]["editable"] ?? true) === false
      && ($r["json"]["locked_reason"] ?? "") === "INVITATIONS_AWAITING_RESPONSE", $r["out"]);
$before601 = $saved(601);
$r = $post(601, date("Y-m-d H:i", time() + 5 * 86400), date("Y-m-d", time() + 6 * 86400), $ed);
check("saving while invitations are pending -> 409 TIMELINE_LOCKED, dates unchanged", ($r["json"]["error"] ?? "") === "TIMELINE_LOCKED" && $saved(601) === $before601, $r["out"]);
$r = run_child(child($MATCH, $partner, ["project_id" => 601, "csrf_token" => "tok"], [], $ai));
check("Auto Assign again while invitations are pending is still refused", ($r["json"]["error"] ?? "") === "INVITATIONS_AWAITING_RESPONSE", $r["out"]);

[$code, $body] = qoyne_inv_accept($conn, $sid, $invId);
check("the student accepts (fixture step)", $code === 200, $body);
$r = run_child(child($TL, $partner, null, ["project_id" => 601]));
check("accepted invitation -> timeline locked (PROJECT_STARTED)", ($r["json"]["editable"] ?? true) === false && ($r["json"]["locked_reason"] ?? "") === "PROJECT_STARTED", $r["out"]);
$r = $post(601, date("Y-m-d H:i", time() + 5 * 86400), date("Y-m-d", time() + 6 * 86400), $ed);
check("saving after students joined -> 409 TIMELINE_LOCKED, dates unchanged", ($r["json"]["reason"] ?? "") === "PROJECT_STARTED" && $saved(601) === $before601, $r["out"]);
$inv602 = (int)$one("SELECT id FROM phase3_invitations WHERE project_id=602");
check("accepting closed the student's other invitation (Phase 3.11 behaviour kept)", $one("SELECT status FROM phase3_invitations WHERE id={$inv602}") === "CLOSED_ACCEPTED_OTHER");

// 602: its only invitation is closed -> editable again, like Auto Assign's re-run rule.
$r = run_child(child($TL, $partner, null, ["project_id" => 602]));
check("only closed invitations left -> editable again", ($r["json"]["editable"] ?? false) === true, $r["out"]);

// 604: an invitation past its deadline (not yet expired by the job) no longer locks the timeline.
$q("UPDATE partner_phase3_projects SET invitation_response_deadline='{$dl}:00', timeline_start_date='{$sd}', timeline_end_date='{$ed}' WHERE id=604");
$r = run_child(child($MATCH, $partner, ["project_id" => 604, "csrf_token" => "tok"], [], $ai));
$inv604 = (int)$one("SELECT id FROM phase3_invitations WHERE project_id=604");
check("Auto Assign on 604 sends an invitation", ($r["json"]["ok"] ?? false) === true && $inv604 > 0, $r["out"] . $r["err"]);
$q("UPDATE phase3_invitations SET response_deadline=NOW() - INTERVAL 1 MINUTE WHERE id={$inv604}");
$r = run_child(child($TL, $partner, null, ["project_id" => 604]));
check("invitation past its deadline -> editable (it can no longer be accepted)", ($r["json"]["editable"] ?? false) === true, $r["out"]);
$newDl = date("Y-m-d H:i", time() + 3 * 86400);
$r = $post(604, $newDl, $sd, $ed);
check("the company updates the deadline for a new round", ($r["json"]["ok"] ?? false) === true && $saved(604)[0] === "{$newDl}:00", $r["out"]);
$r = run_child(child($MATCH, $partner, ["project_id" => 604, "csrf_token" => "tok"], [], $ai));
check("the next Auto Assign expires the old invitation and sends the new deadline", ($r["json"]["ok"] ?? false) === true
      && $one("SELECT status FROM phase3_invitations WHERE id={$inv604}") === "EXPIRED"
      && $one("SELECT response_deadline FROM phase3_invitations WHERE project_id=604 AND status='PENDING' ORDER BY id DESC LIMIT 1") === "{$newDl}:00", $r["out"] . $r["err"]);

// 605: a legacy team member without any invitation also counts as started.
$q("INSERT INTO phase3_teams (id, project_id, team_no, team_name, required_members, actual_members, status) VALUES (8605, 605, 1, 'T', 1, 1, 'ACTIVE')");
$q("INSERT INTO phase3_team_members (team_id, project_id, student_id, role_key, role_name, member_status) VALUES (8605, 605, 43, 'ml_engineer', 'ML Engineer', 'ACTIVE')");
$r = $post(605, $dl, $sd, $ed);
check("a project whose team already has members (legacy, no invitations) -> locked", ($r["json"]["reason"] ?? "") === "PROJECT_STARTED" && $saved(605) === [null, null, null], $r["out"]);

proc_terminate($srv); proc_close($srv); $srv = null;

// ---------------------------------------------------------------- 5. source checks (frontend contract)
echo "\n5. Company page contract\n";
$page = (string)@file_get_contents(realpath("{$ROOT}/../utbn-web/company_phase3.php"));
if ($page === "") {
  check("company_phase3.php found next to the backend (skipped)", true);
} else {
  check("the page no longer posts dates to match.php", !preg_match('/match\.php",\s*Object\.assign/', $page) && str_contains($page, 'postJson("phase3/match.php", { project_id: LAST_PROJECT_ID })'));
  check("the old duplicate date inputs are gone", !str_contains($page, "invResponseDeadline") && !str_contains($page, "invStartDate") && !str_contains($page, "invDeliveryDeadline"));
  $posTl = strpos($page, 'id="timelineBlock"'); $posAa = strpos($page, 'id="btnMatchPhase3"'); $posInv = strpos($page, 'id="invitationsBlock"');
  check("Project Timeline sits before Auto Assign, which sits before the invitations block", $posTl !== false && $posTl < $posAa && $posAa < $posInv);
  $en = json_decode((string)@file_get_contents(realpath("{$ROOT}/../utbn-web/assets/locales/en.json")), true) ?: [];
  $ar = json_decode((string)@file_get_contents(realpath("{$ROOT}/../utbn-web/assets/locales/ar.json")), true) ?: [];
  preg_match_all('/company_phase3_tl_[a-z_]+/', $page, $m);
  $keys = array_unique($m[0]);
  $missing = array_values(array_filter($keys, fn($k) => !isset($en[$k]) || !isset($ar[$k]) || $en[$k] === $ar[$k]));
  check("every timeline string exists in English and Arabic (" . count($keys) . " keys)", count($keys) > 20 && $missing === [], $missing);
}

// ---------------------------------------------------------------- live DB untouched
echo "\n6. Real database\n";
check("real database unchanged (CHECKSUM TABLE)", live_checksums($admin) === $liveBefore);

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail ? 1 : 0);
