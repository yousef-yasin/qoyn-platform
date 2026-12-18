<?php
// utbn-backend/api/phase3/project_invitations.php
//
// Phase 3.11 -- company view of one project's invitations and of its
// readiness for completion (final evaluation).
// GET ?project_id=N -> { invitations[], completion }
require_once __DIR__ . "/../_phase3_bootstrap.php";
require_once __DIR__ . "/../../lib/phase3_invitations.php";

require_partner();
$companyId = require_partner_company_id();

$projectId = (int)($_GET["project_id"] ?? 0);
if ($projectId <= 0) json_out(["ok" => false, "error" => "project_id required"], 400);

$st = $conn->prepare("SELECT id FROM partner_phase3_projects WHERE id=? AND company_id=? LIMIT 1");
$st->bind_param("ii", $projectId, $companyId);
$st->execute();
if (!$st->get_result()->fetch_assoc()) json_out(["ok" => false, "error" => "PROJECT_NOT_FOUND"], 404);
$st->close();

qoyne_inv_expire_due($conn, null, $projectId);
json_out([
  "ok" => true,
  "project_id" => $projectId,
  "invitations" => qoyne_inv_list_for_project($conn, $projectId),
  "completion" => qoyne_project_completion_status($conn, $projectId),
]);
