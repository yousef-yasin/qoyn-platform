<?php
// utbn-backend/api/notifications/list.php
//
// Phase 3.11 -- the logged-in student's notifications.
// GET ?count_only=1          -> { unread_count }
// GET ?limit=N&unread_only=1 -> { unread_count, notifications[] }
// Each notification carries the CURRENT status of its invitation, so a status
// change is visible on the next read. Overdue pending invitations are expired
// first (lib/phase3_invitations.php::qoyne_inv_expire_due()).
require_once __DIR__ . "/../_phase3_bootstrap.php";
require_once __DIR__ . "/../../lib/phase3_invitations.php";

require_student();
$studentId = (int)$_SESSION["user_id"];

qoyne_inv_expire_due($conn, $studentId);
$unread = qoyne_notifications_unread_count($conn, $studentId);

if (!empty($_GET["count_only"])) {
  json_out(["ok" => true, "unread_count" => $unread]);
}

$limit = (int)($_GET["limit"] ?? 50);
$unreadOnly = !empty($_GET["unread_only"]);
json_out([
  "ok" => true,
  "unread_count" => $unread,
  "notifications" => qoyne_notifications_list($conn, $studentId, $limit > 0 ? $limit : 50, $unreadOnly),
]);
