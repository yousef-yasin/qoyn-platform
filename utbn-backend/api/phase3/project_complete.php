<?php
// utbn-backend/api/phase3/project_complete.php
//
// Phase 3.11 -- the company's final evaluation. POST { project_id }.
// Allowed only when every task assigned to the team's active members has a
// submission and every submission has a company review. Records the team
// review (phase3_sync_team_review), marks the team and its members COMPLETED
// and notifies the students, who become eligible for new invitations.
require_once __DIR__ . "/../_phase3_bootstrap.php";
require_once __DIR__ . "/../../lib/phase3_invitations.php";

require_partner();
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") json_out(["ok" => false, "error" => "METHOD_NOT_ALLOWED"], 405);
$partnerUserId = (int)($_SESSION["user_id"] ?? 0);
$companyId = require_partner_company_id();

require_once __DIR__ . "/../csrf.php";
$raw = file_get_contents("php://input");
if ($raw) {
  $j = json_decode($raw, true);
  if (is_array($j)) foreach ($j as $k => $v) { if (!isset($_POST[$k])) $_POST[$k] = $v; }
}
csrf_verify_request();

$projectId = (int)($_POST["project_id"] ?? 0);
if ($projectId <= 0) json_out(["ok" => false, "error" => "project_id required"], 400);

[$code, $body] = qoyne_project_complete($conn, $projectId, $companyId, $partnerUserId);
json_out($body, $code);
