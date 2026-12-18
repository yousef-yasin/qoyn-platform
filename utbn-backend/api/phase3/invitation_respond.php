<?php
// utbn-backend/api/phase3/invitation_respond.php
//
// Phase 3.11 -- POST { invitation_id, action: "accept" | "decline" }.
// Every rule (ownership, pending status, response deadline, one active
// project, automatic closure of the student's other pending invitations) is
// enforced in lib/phase3_invitations.php, never only in the UI.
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
$invitationId = (int)($_POST["invitation_id"] ?? 0);
$action = strtolower(trim((string)($_POST["action"] ?? "")));
if ($invitationId <= 0 || !in_array($action, ["accept", "decline"], true)) {
  json_out(["ok" => false, "error" => "MISSING_FIELDS"], 400);
}

[$code, $body] = $action === "accept"
  ? qoyne_inv_accept($conn, $studentId, $invitationId)
  : qoyne_inv_decline($conn, $studentId, $invitationId);

$body["unread_count"] = qoyne_notifications_unread_count($conn, $studentId);
json_out($body, $code);
