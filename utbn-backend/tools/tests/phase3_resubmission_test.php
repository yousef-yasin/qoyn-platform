<?php
/**
 * Phase 3.13 -- resubmission after a NEEDS_FIX company review.
 *
 *   C:\xampp\php\php.exe tools\tests\phase3_resubmission_test.php
 *
 * Safety (same pattern as tools/tests/phase3_invitations_test.php):
 *   - NEVER writes to the real database. Creates a throwaway database
 *     (PHASE3_RESUB_TEST_DB, default utbn_db_resubmission_test), copies only
 *     table STRUCTURES, applies the Phase 3.11/3.12 migrations, uses synthetic
 *     rows only, and drops it at the end. Refuses to run if it already exists.
 *   - Endpoints run in child processes whose DB credentials are replaced
 *     (auto_prepend_file) by the throwaway database's; the AI service and the
 *     backend worker nudges point at a closed local port.
 *   - The real database is only read (CHECKSUM TABLE) before and after.
 */
if (PHP_SAPI !== "cli") { http_response_code(404); exit; }
require_once __DIR__ . "/../../lib/db_credentials.php";
mysqli_report(MYSQLI_REPORT_OFF);

$ROOT = realpath(__DIR__ . "/../..");
$creds = ($credsEnv = getenv("P3INV_CREDS")) ? json_decode($credsEnv, true) : qoyne_load_db_credentials();
if ($creds === null) { fwrite(STDERR, "DB credentials missing\n"); exit(2); }
$realDb = $creds["dbname"];
$testDb = getenv("PHASE3_RESUB_TEST_DB") ?: "utbn_db_resubmission_test";
if ($testDb === $realDb || !preg_match('/_test$/', $testDb)) { fwrite(STDERR, "Refusing: not a *_test database\n"); exit(2); }

// Worker nudges (student refresh / grade worker) must not reach a real server.
putenv("BACKEND_INTERNAL_URL=http://127.0.0.1:9/utbn-backend");
putenv("AI_SERVICE_URL=http://127.0.0.1:9");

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
$TMP = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "p3resub_" . bin2hex(random_bytes(4));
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
foreach (["2026_phase3_11_invitations_notifications.sql", "2026_phase3_12_project_timeline.sql"] as $m) {
  $conn->multi_query(file_get_contents("{$ROOT}/db/migrations/{$m}"));
  while ($conn->more_results() && $conn->next_result()) { /* drain */ }
  if ($conn->errno) { fwrite(STDERR, "migration {$m} failed: {$conn->error}\n"); exit(2); }
}

require_once "{$ROOT}/lib/phase3_invitations.php";
require_once "{$ROOT}/lib/student_progress.php";
if (!function_exists("json_out")) { function json_out($a, $c = 200) { throw new RuntimeException("json_out " . json_encode($a)); } }

$q = function (string $sql) use ($conn) { if (!$conn->query($sql)) { fwrite(STDERR, "fixture failed: {$conn->error}\n{$sql}\n"); exit(2); } };
$one = fn(string $sql) => $conn->query($sql)->fetch_row()[0] ?? null;

// ---------------------------------------------------------------- fixtures
// Company 900 owns projects 601 (two tasks: 6011 -> student 21, 6012 -> student 22),
// 602 (task 6021 -> student 23, FAIL case) and 603 (task 6031 -> student 24, GitHub case).
$q("INSERT INTO partners (id, company_name, email, partner_type, password_hash) VALUES (900, 'Alpha Co', 'alpha@test.invalid', 'company', 'x')");
$q("INSERT INTO users (id, full_name, email, password_hash, role) VALUES (900, 'Alpha Co', 'alpha@test.invalid', 'x', 'partner')");
foreach ([21, 22, 23, 24] as $sid) {
  $q("INSERT INTO users (id, full_name, email, password_hash, role) VALUES ({$sid}, 'Student {$sid}', 's{$sid}@test.invalid', 'x', 'student')");
}
$plan = [601 => [6011 => 21, 6012 => 22], 602 => [6021 => 23], 603 => [6031 => 24]];
foreach ($plan as $pid => $tasks) {
  $team = 7000 + $pid;
  $q("INSERT INTO partner_phase3_projects (id, partner_user_id, company_id, capstone_title, capstone_description, status, approved_at)
      VALUES ({$pid}, 900, 900, 'Project {$pid}', 'Description {$pid}', 'MATCHED', NOW())");
  $q("INSERT INTO phase3_teams (id, project_id, team_no, team_name, required_members, actual_members, status)
      VALUES ({$team}, {$pid}, 1, 'Team {$pid}', " . count($tasks) . ", " . count($tasks) . ", 'ACTIVE')");
  $q("INSERT INTO chat_threads (company_id, student_id, team_id, is_team_chat, phase_source, phase2_submission_id, phase3_project_id, phase3_task_id, created_by, created_at, last_message_at, is_archived)
      VALUES (900, 0, {$team}, 1, 'phase3', 0, {$pid}, 0, 900, NOW(), NOW(), 0)");
  $k = 0;
  foreach ($tasks as $tid => $sid) {
    $k++;
    $q("INSERT INTO phase3_tasks (id, project_id, team_id, task_code, task_order, role_key, role_name, description, skills_json, status)
        VALUES ({$tid}, {$pid}, {$team}, 'T{$tid}', {$k}, 'backend_developer', 'Backend Developer', 'Task {$tid}', '[\"php\"]', 'OPEN')");
    $q("INSERT INTO phase3_task_assignments (project_id, task_id, task_code, student_id, status) VALUES ({$pid}, {$tid}, 'T{$tid}', {$sid}, 'ASSIGNED')");
    $q("INSERT INTO phase3_team_members (team_id, project_id, student_id, role_key, role_name, member_status)
        VALUES ({$team}, {$pid}, {$sid}, 'backend_developer', 'Backend Developer', 'ACTIVE')");
  }
}

// ---------------------------------------------------------------- child processes
$prepend = $TMP . DIRECTORY_SEPARATOR . "prepend.php";
file_put_contents($prepend, '<?php
function qoyne_load_db_credentials(): ?array { return json_decode((string)getenv("P3T_CREDS"), true); }
if (!function_exists("getallheaders")) { function getallheaders() { return []; } }
$__s = getenv("P3T_SESSION");
if ($__s) {
  session_save_path((string)getenv("P3T_SESSDIR"));
  session_id("p3r" . getmypid());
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
  "BACKEND_INTERNAL_URL" => "http://127.0.0.1:9/utbn-backend",
]);
function call(string $script, array $session, ?array $post, array $get = []): array {
  global $prepend, $childEnv, $ROOT;
  $e = $childEnv;
  $e["P3T_SESSION"] = json_encode($session);
  $e["P3T_GET"] = json_encode($get);
  if ($post !== null) $e["P3T_POST"] = json_encode($post + ["csrf_token" => "tok"]);
  $p = proc_open([PHP_BINARY, "-d", "auto_prepend_file=" . $prepend, "-d", "display_errors=stderr", "{$ROOT}/{$script}"],
                 [1 => ["pipe", "w"], 2 => ["pipe", "w"]], $pipes, null, $e);
  $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
  fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
  return ["out" => $out, "err" => $err, "json" => json_decode($out, true)];
}
$stu = fn(int $id) => ["user_id" => $id, "role" => "student", "email" => "s{$id}@test.invalid", "csrf_token" => "tok"];
$partner = ["user_id" => 900, "role" => "partner", "email" => "alpha@test.invalid", "csrf_token" => "tok"];
$review = fn(int $pid, int $tid, int $sid, string $decision, int $score, int $rating, string $comment) =>
  call("api/phase3/partner_review_save.php", $GLOBALS["partner"], [
    "project_id" => $pid, "task_id" => $tid, "student_id" => $sid,
    "final_decision" => $decision, "score" => $score, "rating" => $rating, "comment" => $comment,
  ]);
$submit = fn(int $tid, int $sid, string $repo) =>
  call("api/phase3/task_submit.php", $GLOBALS["stu"]($sid), ["task_id" => $tid, "repo_url" => $repo, "notes" => "attempt"]);

$teamStatus = fn(int $team) => (string)$one("SELECT status FROM phase3_teams WHERE id={$team}");
$chatArchived = fn(int $pid) => (int)$one("SELECT is_archived FROM chat_threads WHERE phase3_project_id={$pid} AND is_team_chat=1");
$subCount = fn(int $tid, int $sid) => (int)$one("SELECT COUNT(*) FROM phase3_task_submissions WHERE task_id={$tid} AND student_id={$sid}");

// ---------------------------------------------------------------- 1. first submissions
echo "1. First submissions\n";
$r = $submit(6011, 21, "https://example.invalid/repo-21-v1");
check("student 21 submits task 6011 -> ok", ($r["json"]["ok"] ?? false) === true, $r["out"] . $r["err"]);
$r = $submit(6011, 21, "https://example.invalid/repo-21-again");
check("second submit while awaiting review -> 409 TASK_ALREADY_SUBMITTED", ($r["json"]["error"] ?? "") === "TASK_ALREADY_SUBMITTED" && $subCount(6011, 21) === 1, $r["out"]);
check("team still ACTIVE with one of two tasks submitted", $teamStatus(7601) === "ACTIVE");
$r = $submit(6012, 22, "https://example.invalid/repo-22-v1");
check("student 22 submits task 6012 -> ok", ($r["json"]["ok"] ?? false) === true, $r["out"] . $r["err"]);
check("all work submitted -> team SUBMITTED, team chat archived", $teamStatus(7601) === "SUBMITTED" && $chatArchived(601) === 1);

// ---------------------------------------------------------------- 2. NEEDS_FIX reopens
echo "\n2. A NEEDS_FIX review reopens the task\n";
$r = $review(601, 6011, 21, "NEEDS_FIX", 40, 2, "Add input validation");
check("company reviews 6011 as NEEDS_FIX -> ok", ($r["json"]["ok"] ?? false) === true, $r["out"] . $r["err"]);
check("team back to ACTIVE, team chat un-archived", $teamStatus(7601) === "ACTIVE" && $chatArchived(601) === 0);
$st = qoyne_project_completion_status($conn, 601);
check("completion: 6012 still unreviewed -> EVALUATION_PENDING", $st["reason"] === "EVALUATION_PENDING" && $st["not_reviewed"] === ["T6012"], $st);
$r = $review(601, 6012, 22, "PASS", 85, 4, "Good");
check("company reviews 6012 as PASS -> ok", ($r["json"]["ok"] ?? false) === true, $r["out"]);
check("team stays ACTIVE while 6011 awaits its fix", $teamStatus(7601) === "ACTIVE");
$r = $submit(6012, 22, "https://example.invalid/repo-22-v2");
check("PASS is final: resubmitting 6012 -> 409 TASK_ALREADY_SUBMITTED", ($r["json"]["error"] ?? "") === "TASK_ALREADY_SUBMITTED" && $subCount(6012, 22) === 1, $r["out"]);
$r = call("api/phase3/my_tasks.php", $stu(21), null);
$mine = array_values(array_filter($r["json"]["tasks"] ?? $r["json"]["items"] ?? [], fn($t) => (int)($t["task_id"] ?? 0) === 6011));
check("my_tasks gives the student the latest decision NEEDS_FIX + review time (drives the resubmit form)",
      ($mine[0]["decision"] ?? "") === "NEEDS_FIX" && !empty($mine[0]["partner_reviewed_at"]), substr($r["out"], 0, 400));

// ---------------------------------------------------------------- 3. resubmission
echo "\n3. Resubmission\n";
$firstId = (int)$one("SELECT id FROM phase3_task_submissions WHERE task_id=6011 AND student_id=21");
$r = $submit(6011, 21, "https://example.invalid/repo-21-v2");
check("student 21 resubmits 6011 -> ok", ($r["json"]["ok"] ?? false) === true, $r["out"] . $r["err"]);
$new = $conn->query("SELECT * FROM phase3_task_submissions WHERE task_id=6011 AND student_id=21 ORDER BY id DESC LIMIT 1")->fetch_assoc();
$old = $conn->query("SELECT * FROM phase3_task_submissions WHERE id={$firstId}")->fetch_assoc();
check("new row: PENDING, unreviewed, evidence links to the earlier attempt",
      $subCount(6011, 21) === 2 && $new["decision"] === "PENDING" && $new["partner_reviewed_at"] === null
      && (int)(json_decode($new["evidence_json"], true)["resubmission_of"] ?? 0) === $firstId, $new);
check("earlier attempt kept with its NEEDS_FIX review", $old["decision"] === "NEEDS_FIX" && $old["partner_comment"] === "Add input validation" && $old["repo_url"] === "https://example.invalid/repo-21-v1");
check("all work current again -> team SUBMITTED, team chat archived", $teamStatus(7601) === "SUBMITTED" && $chatArchived(601) === 1);
$r = $submit(6011, 21, "https://example.invalid/repo-21-v3");
check("a pending resubmission cannot be replaced -> 409 TASK_ALREADY_SUBMITTED", ($r["json"]["error"] ?? "") === "TASK_ALREADY_SUBMITTED" && $subCount(6011, 21) === 2, $r["out"]);
$st = qoyne_project_completion_status($conn, 601);
check("completion waits for the review of the resubmission -> EVALUATION_PENDING [T6011]", $st["reason"] === "EVALUATION_PENDING" && $st["not_reviewed"] === ["T6011"], $st);
[$code, $body] = qoyne_project_complete($conn, 601, 900, 900);
check("company cannot complete yet -> 409 EVALUATION_PENDING", $code === 409 && ($body["error"] ?? "") === "EVALUATION_PENDING", $body);

// ---------------------------------------------------------------- 4. company-facing views
echo "\n4. Company and student views use the latest submission\n";
$r = call("api/phase3/partner_queue.php", $partner, null, ["status" => "ALL"]);
$rows = array_values(array_filter($r["json"]["items"] ?? [], fn($i) => (int)$i["task_id"] === 6011));
check("partner_queue: one row for 6011, the new submission, with no stale review attached",
      count($rows) === 1 && (int)$rows[0]["submission_id"] === (int)$new["id"] && $rows[0]["partner_final_decision"] === null
      && $rows[0]["partner_comment"] === null && $rows[0]["decision"] === "PENDING", $rows);
$r = call("api/phase3/task_students.php", $partner, null, ["task_id" => 6011]);
$items = $r["json"]["items"] ?? $r["json"]["students"] ?? [];
check("task_students: one candidate row for student 21 (the latest)", count($items) === 1 && (int)$items[0]["submission_id"] === (int)$new["id"] && $items[0]["partner_final_decision"] === null, $r["out"]);
$r = call("api/phase3/partner_project_submissions.php", $partner, null, ["project_id" => 601]);
$byId = [];
foreach ($r["json"]["items"] ?? $r["json"]["submissions"] ?? [] as $i) $byId[(int)$i["submission_id"]] = $i;
check("project submissions: history lists both attempts of 6011", isset($byId[$firstId], $byId[(int)$new["id"]]), $r["out"]);
check("earlier attempt shows its own NEEDS_FIX review", ($byId[$firstId]["partner_final_decision"] ?? "") === "NEEDS_FIX"
      && ($byId[$firstId]["partner_comment"] ?? "") === "Add input validation" && (int)($byId[$firstId]["partner_rating"] ?? 0) === 2, $byId[$firstId] ?? null);
$newRow = $byId[(int)$new["id"]] ?? [];
check("new attempt shows no review yet", $newRow && array_key_exists("partner_final_decision", $newRow)
      && $newRow["partner_final_decision"] === null && $newRow["partner_comment"] === null && $newRow["partner_reviewed_at"] === null, $newRow);
$r = call("api/phase3/my_results.php", $stu(21), null);
$res = [];
foreach ($r["json"]["items"] ?? $r["json"]["results"] ?? [] as $i) $res[(int)$i["submission_id"]] = $i;
check("my_results: new attempt has no review attached; earlier keeps its own comment",
      isset($res[(int)$new["id"]], $res[$firstId]) && $res[(int)$new["id"]]["review_comment"] === null
      && $res[$firstId]["partner_comment"] === "Add input validation", $r["out"]);
$r = call("api/phase3/team_members.php", $partner, null, ["team_id" => 7601]);
$sum = $r["json"]["summary"] ?? $r["json"]["team"] ?? [];
check("team_members summary decision ignores the superseded NEEDS_FIX (latest: PENDING + PASS -> PENDING)",
      ($sum["final_decision"] ?? "") === "PENDING", $r["out"]);
$r = call("api/phase3/project_teams.php", $partner, null, ["project_id" => 601]);
$team = ($r["json"]["teams"] ?? [])[0] ?? [];
check("project_teams: decision from latest submissions only, 2 current submissions",
      ($team["final_decision"] ?? "") !== "NEEDS_FIX" && (int)($team["submissions_count"] ?? -1) === 2, $team);

// ---------------------------------------------------------------- 5. review + complete
echo "\n5. Reviewing the resubmission, team score and completion\n";
$r = $review(601, 6011, 21, "PASS", 90, 5, "Fixed");
check("company reviews the resubmission as PASS -> ok", ($r["json"]["ok"] ?? false) === true, $r["out"]);
$old2 = $conn->query("SELECT decision, partner_comment FROM phase3_task_submissions WHERE id={$firstId}")->fetch_assoc();
check("the review landed on the new row only; earlier attempt untouched", $old2["decision"] === "NEEDS_FIX" && $old2["partner_comment"] === "Add input validation"
      && $one("SELECT decision FROM phase3_task_submissions WHERE id=" . (int)$new["id"]) === "PASS");
$tr = $conn->query("SELECT avg_score, avg_partner_rating FROM phase3_team_reviews WHERE team_id=7601")->fetch_assoc();
check("team score averages the latest reviews only (90, 85 -> 87.50; 5, 4 -> 4.50)", (float)$tr["avg_score"] === 87.5 && (float)$tr["avg_partner_rating"] === 4.5, $tr);
check("team stays SUBMITTED after a PASS", $teamStatus(7601) === "SUBMITTED");
[$code, $body] = qoyne_project_complete($conn, 601, 900, 900);
check("company completes the project -> 200, team COMPLETED", $code === 200 && $teamStatus(7601) === "COMPLETED", $body);
$prog = qoyne_student_progress_and_skills($conn, [21]);
check("student progress counts the task once (1 total, 1 passed)", ($prog[21]["phase3_total"] ?? -1) === 1 && ($prog[21]["phase3_passed"] ?? -1) === 1, $prog[21] ?? null);
$r = $review(601, 6011, 21, "NEEDS_FIX", 50, 3, "late change");
check("a review after completion never reopens a COMPLETED team", $teamStatus(7601) === "COMPLETED", $r["out"]);

// ---------------------------------------------------------------- 6. FAIL is final
echo "\n6. FAIL is final\n";
$submit(6021, 23, "https://example.invalid/repo-23-v1");
$review(602, 6021, 23, "FAIL", 20, 1, "Off-topic");
$r = $submit(6021, 23, "https://example.invalid/repo-23-v2");
check("resubmitting after FAIL -> 409 TASK_ALREADY_SUBMITTED", ($r["json"]["error"] ?? "") === "TASK_ALREADY_SUBMITTED" && $subCount(6021, 23) === 1, $r["out"]);
check("FAIL does not reopen the team (stays SUBMITTED)", $teamStatus(7602) === "SUBMITTED");

// ---------------------------------------------------------------- 7. GitHub webhook redelivery
echo "\n7. Merged-PR path: redelivery is not a fix\n";
$gh = fn(string $url) => phase3_record_task_submission($conn, 603, 7603, 6031, 24, "T6031", "Backend Developer", $url, "", "merged PR", "GITHUB_PR_MERGE", true);
check("merged PR #1 recorded", ($gh("https://github.com/x/y/pull/1")["ok"] ?? false) === true);
$review(603, 6031, 24, "NEEDS_FIX", 45, 2, "Tests fail");
$r = $gh("https://github.com/x/y/pull/1");
check("redelivered webhook for the same PR after NEEDS_FIX -> TASK_ALREADY_SUBMITTED, no new row", ($r["error"] ?? "") === "TASK_ALREADY_SUBMITTED" && $subCount(6031, 24) === 1, $r);
$r = $gh("https://github.com/x/y/pull/2");
check("a new merged PR after NEEDS_FIX is recorded as the resubmission", ($r["ok"] ?? false) === true && ($r["resubmission"] ?? false) === true && $subCount(6031, 24) === 2, $r);
check("no project lock left behind", (int)$one("SELECT IS_FREE_LOCK('" . phase3_project_lock_name(603) . "')") === 1);

// ---------------------------------------------------------------- live DB untouched
echo "\n8. Real database\n";
check("real database unchanged (CHECKSUM TABLE)", live_checksums($admin) === $liveBefore);

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail ? 1 : 0);
