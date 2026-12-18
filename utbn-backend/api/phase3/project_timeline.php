<?php
// utbn-backend/api/phase3/project_timeline.php
//
// Phase 3.12 -- the project timeline the company enters before Auto Assign.
//   GET  ?project_id=  -> the saved timeline, whether it can be changed now
//                         (and why not), and the platform clock.
//   POST { project_id, response_deadline, start_date, end_date }
//                      -> validates (Phase 3.11 rules) and saves it.
// Auto Assign (match.php) sends these saved dates with every invitation.
require_once __DIR__ . "/../_phase3_bootstrap.php";
require_once __DIR__ . "/../../lib/phase3_invitations.php";

require_partner();
$companyId = require_partner_company_id();
$method = $_SERVER["REQUEST_METHOD"] ?? "";
if ($method !== "GET" && $method !== "POST") json_out(["ok" => false, "error" => "METHOD_NOT_ALLOWED"], 405);

if ($method === "POST") {
  require_once __DIR__ . "/../csrf.php";
  $raw = file_get_contents("php://input");
  if ($raw) {
    $j = json_decode($raw, true);
    if (is_array($j)) foreach ($j as $k => $v) { if (!isset($_POST[$k])) $_POST[$k] = $v; }
  }
  csrf_verify_request();
}

$projectId = (int)($method === "POST" ? ($_POST["project_id"] ?? 0) : ($_GET["project_id"] ?? 0));
if ($projectId <= 0) json_out(["ok" => false, "error" => "project_id required"], 400);

$own = $conn->prepare("SELECT id, approved_at FROM partner_phase3_projects WHERE id=? AND company_id=? LIMIT 1");
if (!$own) json_out(["ok" => false, "error" => "PREPARE_FAILED"], 500);
$own->bind_param("ii", $projectId, $companyId);
$own->execute();
$found = $own->get_result()->fetch_assoc();
$own->close();
if (!$found) json_out(["ok" => false, "error" => "PROJECT_NOT_FOUND"], 404);

if ($method === "POST") {
  [$code, $body] = qoyne_project_timeline_save(
    $conn, $projectId, $companyId,
    $_POST["response_deadline"] ?? "", $_POST["start_date"] ?? "", $_POST["end_date"] ?? ""
  );
  if ($code !== 200) json_out($body, $code);
}

$timeline = qoyne_project_timeline_get($conn, $projectId);
if ($timeline === null) json_out(["ok" => false, "error" => "TIMELINE_UNAVAILABLE"], 500);
$locked = qoyne_project_timeline_lock_reason($conn, $projectId);
json_out([
  "ok" => true,
  "project_id" => $projectId,
  "timeline" => $timeline,
  // Auto Assign also needs the approved specification (match.php).
  "spec_approved" => $found["approved_at"] !== null,
  "editable" => $locked === null,
  "locked_reason" => $locked["reason"] ?? null,
  "locked_message" => $locked["message"] ?? null,
  // The platform clock, so the page compares the deadline with the same
  // clock the server uses (no browser time zone involved).
  "server_now" => date("Y-m-d H:i:s"),
  "timezone" => date_default_timezone_get(),
  // Readable form: fixed-offset zones ("Etc/GMT-3", used when APP_TIMEZONE is
  // not set) are shown as just the offset.
  "timezone_label" => (str_starts_with(date_default_timezone_get(), "Etc/") || date_default_timezone_get() === "UTC")
    ? "UTC" . date("P") : date_default_timezone_get() . ", UTC" . date("P"),
]);
