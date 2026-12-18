<?php
// utbn-backend/api/notifications/mark_read.php
//
// Phase 3.11 -- POST { notification_id } marks one notification read;
// POST { all: 1 } marks every notification of the student read.
// Only the student's own notifications can change.
require_once __DIR__ . "/../_phase3_bootstrap.php";
require_once __DIR__ . "/../../lib/phase3_invitations.php";

require_student();
require_once __DIR__ . "/../csrf.php";

$raw = file_get_contents("php://input");
if ($raw) {
  $j = json_decode($raw, true);
  if (is_array($j)) foreach ($j as $k => $v) { if (!isset($_POST[$k])) $_POST[$k] = $v; }
}
csrf_verify_request();
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") json_out(["ok" => false, "error" => "METHOD_NOT_ALLOWED"], 405);

$studentId = (int)$_SESSION["user_id"];
$id = (int)($_POST["notification_id"] ?? 0);
$all = !empty($_POST["all"]);
if (!$all && $id <= 0) json_out(["ok" => false, "error" => "MISSING_FIELDS"], 400);

$changed = qoyne_notifications_mark_read($conn, $studentId, $all ? null : $id);
json_out(["ok" => true, "changed" => $changed, "unread_count" => qoyne_notifications_unread_count($conn, $studentId)]);
