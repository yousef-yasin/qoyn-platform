<?php
// Security hardening (QOYN Security Audit - Finding M1): session is
// started by db.php below (hardened: SameSite=Lax, HttpOnly,
// secure-when-HTTPS) -- starting it here first would make db.php's own
// PHP_SESSION_NONE guard see an already-active session and silently skip
// that hardening, same fix already applied to phase2_submit_project.php.
header("Content-Type: application/json; charset=utf-8");

$try = [
  __DIR__ . "/db.php",
  __DIR__ . "/../db.php",
  __DIR__ . "/../config/db.php",
  __DIR__ . "/../includes/db.php"
];

$found = null;
foreach ($try as $p) {
  if (file_exists($p)) {
    $found = $p;
    break;
  }
}

if (!$found) {
  http_response_code(500);
  echo json_encode(["ok" => false, "error" => "DB_FILE_NOT_FOUND"], JSON_UNESCAPED_UNICODE);
  exit;
}

require_once $found;

if (!isset($_SESSION["user_id"])) {
  http_response_code(401);
  echo json_encode(["ok" => false, "error" => "NOT_LOGGED_IN"], JSON_UNESCAPED_UNICODE);
  exit;
}

$user_id = (int) $_SESSION["user_id"];

$coins_video = 0;
$coins_code = 0;
$coins_training = 0;
$coins_phase2 = 0;
$coins_user = 0;

// video_rewards
$hasVR = $conn->query("SHOW TABLES LIKE 'video_rewards'");
if ($hasVR && $hasVR->num_rows > 0) {
  $st = $conn->prepare("SELECT COALESCE(SUM(total_coin),0) AS s FROM video_rewards WHERE user_id=?");
  if ($st) {
    $st->bind_param("i", $user_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $coins_video = (int) ($row["s"] ?? 0);
    $st->close();
  }
}

// code_rewards
$hasCR = $conn->query("SHOW TABLES LIKE 'code_rewards'");
if ($hasCR && $hasCR->num_rows > 0) {
  $st = $conn->prepare("SELECT COALESCE(SUM(coin_awarded),0) AS s FROM code_rewards WHERE user_id=?");
  if ($st) {
    $st->bind_param("i", $user_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $coins_code = (int) ($row["s"] ?? 0);
    $st->close();
  }
}

// training_rewards
$hasTR = $conn->query("SHOW TABLES LIKE 'training_rewards'");
if ($hasTR && $hasTR->num_rows > 0) {
  $st = $conn->prepare("SELECT COALESCE(SUM(coins_awarded),0) AS s FROM training_rewards WHERE user_id=?");
  if ($st) {
    $st->bind_param("i", $user_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $coins_training = (int) ($row["s"] ?? 0);
    $st->close();
  }
}

// phase2_submissions
$hasP2 = $conn->query("SHOW TABLES LIKE 'phase2_submissions'");
if ($hasP2 && $hasP2->num_rows > 0) {
  $st = $conn->prepare("SELECT COALESCE(SUM(coins_awarded),0) AS s FROM phase2_submissions WHERE user_id=?");
  if ($st) {
    $st->bind_param("i", $user_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $coins_phase2 = (int) ($row["s"] ?? 0);
    $st->close();
  }
}

// users.coins
$st = $conn->prepare("SELECT COALESCE(coins,0) AS c FROM users WHERE id=? LIMIT 1");
if ($st) {
  $st->bind_param("i", $user_id);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  $coins_user = (int) ($row["c"] ?? 0);
  $st->close();
}

// اعتمد فقط رصيد المستخدم من جدول users
$coins_total = $coins_user;

// Coins are switched off by QOYN_COINS_ENABLED (default off): balances stay in
// the database but are not exposed, so nothing in the UI can show them.
require_once __DIR__ . "/../lib/feature_flags.php";
$coins_enabled = qoyne_coins_enabled();

// Phase 3 eligibility (role + at least one skill), the same rule Auto Assign
// uses -- lib/student_progress.php.
require_once __DIR__ . "/../lib/student_progress.php";
$p3 = qoyne_student_phase3_eligibility($conn, $user_id);

$out = [
  "ok" => true,
  "user_id" => $user_id,
  "coins_enabled" => $coins_enabled,
  "coins_total" => $coins_enabled ? $coins_total : 0,
  "phase3_eligible" => $p3["eligible"],
  "phase3_eligible_via" => $p3["via"],
  "phase3_has_role" => $p3["has_role"],
  "phase3_has_skills" => $p3["has_skills"],
];
if ($coins_enabled) {
  $out["breakdown"] = [
    "users_coins" => $coins_user,
    "video_rewards" => $coins_video,
    "code_rewards" => $coins_code,
    "training_rewards" => $coins_training,
    "phase2_rewards" => $coins_phase2
  ];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
