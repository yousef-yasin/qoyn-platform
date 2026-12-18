<?php
// utbn-backend/api/phase3/my_invitations.php
//
// Phase 3.11 -- the logged-in student's project invitations.
// GET            -> { invitations[], active_project, unread_count }
// GET ?id=N      -> { invitation } (full details); also marks the student's
//                   notifications about this invitation as read.
// Overdue pending invitations are expired before reading.
require_once __DIR__ . "/../_phase3_bootstrap.php";
require_once __DIR__ . "/../../lib/phase3_invitations.php";

require_student();
$studentId = (int)$_SESSION["user_id"];

qoyne_inv_expire_due($conn, $studentId);
$activeProject = qoyne_student_active_project($conn, $studentId);

$id = (int)($_GET["id"] ?? 0);
if ($id > 0) {
  $inv = qoyne_inv_load($conn, $id);
  if (!$inv || (int)$inv["student_id"] !== $studentId) {
    json_out(["ok" => false, "error" => "INVITATION_NOT_FOUND"], 404);
  }
  qoyne_notifications_mark_invitation_read($conn, $studentId, $id);
  $details = qoyne_inv_details($conn, $inv);
  $details["can_accept"] = $details["can_respond"] && $activeProject === null;
  json_out([
    "ok" => true,
    "invitation" => $details,
    "active_project" => $activeProject,
    "unread_count" => qoyne_notifications_unread_count($conn, $studentId),
  ]);
}

$list = qoyne_inv_list_for_student($conn, $studentId);
foreach ($list as &$item) $item["can_accept"] = $item["can_respond"] && $activeProject === null;
unset($item);
json_out([
  "ok" => true,
  "invitations" => $list,
  "active_project" => $activeProject,
  "unread_count" => qoyne_notifications_unread_count($conn, $studentId),
]);
