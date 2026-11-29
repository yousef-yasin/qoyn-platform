<?php
/**
 * utbn-backend/lib/student_progress.php
 *
 * Shared "real student progress + skills" lookup. Extracted out of
 * api/company_student_match.php (Sprint 5 Phase 5) so Phase 6's read-only
 * results endpoint can show the same progress data without a second copy
 * of this SQL. Phase 5 was refactored to call this too — behavior is
 * unchanged, verified against real data after the extraction.
 *
 * Progress definition is exactly what Phase 5 already used: real
 * user_level_predictions where present, plus real PASS counts from
 * phase2_submissions / phase3_task_submissions — the same "completed
 * project" definition already used for the Portfolio / company dashboard
 * "Projects Completed" stat. Never inferred or fabricated.
 */

/**
 * @param mysqli $conn
 * @param int[] $studentIds
 * @return array<int, array{
 *   name: ?string,
 *   skills: string[],
 *   level_label: ?string,
 *   phase2_ready: ?bool,
 *   phase3_ready: ?bool,
 *   phase2_passed: int,
 *   phase2_total: int,
 *   phase3_passed: int,
 *   phase3_total: int
 * }>
 */
function qoyne_student_progress_and_skills(mysqli $conn, array $studentIds): array {
  $studentIds = array_values(array_unique(array_map('intval', $studentIds)));
  if (!$studentIds) return [];

  $idPlaceholders = implode(",", array_fill(0, count($studentIds), "?"));
  $idTypes = str_repeat("i", count($studentIds));

  $out = [];
  foreach ($studentIds as $sid) {
    $out[$sid] = [
      "name" => null,
      "skills" => [],
      "level_label" => null,
      "phase2_ready" => null,
      "phase3_ready" => null,
      "phase2_passed" => 0,
      "phase2_total" => 0,
      "phase3_passed" => 0,
      "phase3_total" => 0,
    ];
  }

  $nameStmt = $conn->prepare("SELECT id, full_name FROM users WHERE id IN ($idPlaceholders)");
  $nameStmt->bind_param($idTypes, ...$studentIds);
  $nameStmt->execute();
  $res = $nameStmt->get_result();
  while ($r = $res->fetch_assoc()) $out[(int)$r["id"]]["name"] = $r["full_name"];

  $skillStmt = $conn->prepare("
    SELECT us.user_id, s.skill_name
    FROM user_skills us
    JOIN skills s ON s.id = us.skill_id
    WHERE us.user_id IN ($idPlaceholders)
  ");
  $skillStmt->bind_param($idTypes, ...$studentIds);
  $skillStmt->execute();
  $res = $skillStmt->get_result();
  while ($r = $res->fetch_assoc()) $out[(int)$r["user_id"]]["skills"][] = $r["skill_name"];

  $levelStmt = $conn->prepare("
    SELECT user_id, level_label, phase2_ready, phase3_ready
    FROM user_level_predictions
    WHERE user_id IN ($idPlaceholders)
  ");
  $levelStmt->bind_param($idTypes, ...$studentIds);
  $levelStmt->execute();
  $res = $levelStmt->get_result();
  while ($r = $res->fetch_assoc()) {
    $sid = (int)$r["user_id"];
    $out[$sid]["level_label"] = $r["level_label"];
    $out[$sid]["phase2_ready"] = $r["phase2_ready"] !== null ? (bool)$r["phase2_ready"] : null;
    $out[$sid]["phase3_ready"] = $r["phase3_ready"] !== null ? (bool)$r["phase3_ready"] : null;
  }

  $phase2Stmt = $conn->prepare("
    SELECT user_id, COUNT(*) AS total, SUM(COALESCE(final_decision, decision) = 'PASS') AS passed
    FROM phase2_submissions
    WHERE user_id IN ($idPlaceholders)
    GROUP BY user_id
  ");
  $phase2Stmt->bind_param($idTypes, ...$studentIds);
  $phase2Stmt->execute();
  $res = $phase2Stmt->get_result();
  while ($r = $res->fetch_assoc()) {
    $sid = (int)$r["user_id"];
    $out[$sid]["phase2_total"] = (int)$r["total"];
    $out[$sid]["phase2_passed"] = (int)$r["passed"];
  }

  $phase3Stmt = $conn->prepare("
    SELECT student_id, COUNT(*) AS total, SUM(decision = 'PASS') AS passed
    FROM phase3_task_submissions
    WHERE student_id IN ($idPlaceholders)
    GROUP BY student_id
  ");
  $phase3Stmt->bind_param($idTypes, ...$studentIds);
  $phase3Stmt->execute();
  $res = $phase3Stmt->get_result();
  while ($r = $res->fetch_assoc()) {
    $sid = (int)$r["student_id"];
    $out[$sid]["phase3_total"] = (int)$r["total"];
    $out[$sid]["phase3_passed"] = (int)$r["passed"];
  }

  return $out;
}

/**
 * Renders the same "progress" text summary Phase 5 already builds for the
 * Gemini prompt, from a qoyne_student_progress_and_skills() row. Kept here
 * too so both the prompt-building code and any display code describe
 * progress in one sentence the same way.
 */
function qoyne_student_progress_summary(array $progress): string {
  $parts = [];
  if ($progress["level_label"] !== null) {
    $parts[] = "level: " . $progress["level_label"]
      . ", phase2 ready: " . ($progress["phase2_ready"] ? "yes" : "no")
      . ", phase3 ready: " . ($progress["phase3_ready"] ? "yes" : "no");
  }
  if ($progress["phase2_total"] > 0) {
    $parts[] = "solo projects: " . $progress["phase2_passed"] . " passed of " . $progress["phase2_total"] . " submitted";
  }
  if ($progress["phase3_total"] > 0) {
    $parts[] = "team project tasks: " . $progress["phase3_passed"] . " passed of " . $progress["phase3_total"] . " submitted";
  }
  return $parts ? implode("; ", $parts) : "";
}
