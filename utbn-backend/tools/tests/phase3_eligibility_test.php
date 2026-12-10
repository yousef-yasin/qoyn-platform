<?php
/**
 * Phase 3 eligibility: a role (selected path or top interest role) AND at
 * least one profile skill. Coins and Phase 2 are not part of the rule.
 *
 *   CV_TEST_DB=<name>_test php tools/tests/phase3_eligibility_test.php
 *
 * *_test database only; writes nothing persistent (TEMPORARY table copies).
 */

if (PHP_SAPI !== "cli") exit(1);
$ROOT = realpath(__DIR__ . "/../..");
require_once "$ROOT/lib/db_credentials.php";
require_once "$ROOT/lib/student_progress.php";

$c = qoyne_load_db_credentials();
$db = getenv("CV_TEST_DB") ?: $c["dbname"];
if (!preg_match('/_test$/', $db)) { echo "REFUSED: '$db' is not a *_test database\n"; exit(2); }
$conn = new mysqli($c["host"], $c["user"], $c["pass"], $db, (int)($c["port"] ?? 3306));

$PASS = 0; $FAIL = 0;
function check(string $n, bool $ok, $d = null): void { global $PASS, $FAIL; if ($ok) { $PASS++; echo "  PASS  $n\n"; } else { $FAIL++; echo "  FAIL  $n" . ($d !== null ? " -- " . json_encode($d) : "") . "\n"; } }

foreach (["users", "user_skills", "user_selected_path", "student_interest_roles"] as $t) {
  $ddl = $conn->query("SHOW CREATE TABLE `$t`")->fetch_row()[1];
  $ddl = preg_replace('/,\s*CONSTRAINT [^\n]*(?=\n)/', '', $ddl);
  $conn->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $ddl));
}

// id => [coins, has_path, interest_rank (0 = none), skills]
$cases = [
  1 => [0,     true,  0, 2],   // path + skills
  2 => [0,     false, 1, 1],   // top interest role + skill
  3 => [0,     false, 2, 1],   // only a non-top interest role: no role
  4 => [0,     true,  0, 0],   // role but no skills
  5 => [0,     false, 0, 3],   // skills but no role
  6 => [50000, false, 0, 0],   // coins alone no longer qualify
  7 => [0,     false, 0, 0],   // fresh student
];
foreach ($cases as $id => [$coins, $path, $rank, $skills]) {
  $conn->query("INSERT INTO users (id, full_name, email, password_hash, role, coins) VALUES ($id, 'S$id', 's$id@example.invalid', 'x', 'student', $coins)");
  if ($path) $conn->query("INSERT INTO user_selected_path (user_id, path_id) VALUES ($id, 1)");
  if ($rank) $conn->query("INSERT INTO student_interest_roles (student_id, role_id, rank_position) VALUES ($id, 1, $rank)");
  for ($k = 1; $k <= $skills; $k++) $conn->query("INSERT INTO user_skills (user_id, skill_id) VALUES ($id, $k)");
}

$want = [1 => true, 2 => true, 3 => false, 4 => false, 5 => false, 6 => false, 7 => false];
$labels = [1 => "selected path + skills", 2 => "top interest role + skill", 3 => "non-top interest role only",
           4 => "role, no skills", 5 => "skills, no role", 6 => "50000 coins, no profile", 7 => "fresh student"];

echo "1. Per-student eligibility\n";
foreach ($want as $id => $ok) {
  $e = qoyne_student_phase3_eligibility($conn, $id);
  check(sprintf("%-28s -> %s", $labels[$id], $ok ? "eligible" : "not eligible"), $e["eligible"] === $ok && $e["via"] === ($ok ? "profile" : null), $e);
}

echo "\n2. Auto Assign pool SQL agrees with the per-student rule\n";
$pool = array_map("intval", array_column($conn->query("SELECT u.id FROM users u WHERE u.role='student' AND " . qoyne_phase3_eligible_sql("u") . " ORDER BY u.id")->fetch_all(MYSQLI_ASSOC), "id"));
check("pool = [1, 2]", $pool === [1, 2], $pool);
$src = file_get_contents("$ROOT/api/phase3/match.php");
check("match.php uses the shared rule, no coin gate", strpos($src, 'qoyne_phase3_eligible_sql("u")') !== false && !preg_match('/AND\s+u\.coins\s*>/', $src));
check("no coins were changed", (int)$conn->query("SELECT SUM(coins) FROM users")->fetch_row()[0] === 50000);

echo "\n{$PASS} passed, {$FAIL} failed\n";
exit($FAIL ? 1 : 0);
