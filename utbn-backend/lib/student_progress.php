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
    SELECT student_id,
           -- Phase 3.13: counted per task, so a resubmission after NEEDS_FIX
           -- is not a second task.
           COUNT(DISTINCT task_id) AS total,
           COUNT(DISTINCT CASE WHEN decision = 'PASS' THEN task_id END) AS passed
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

/**
 * Real learning progress (0-100) on the student's selected QOYN path: the
 * share of that path's published playlist videos the student has completed,
 * using exactly the rule api/student_path_playlists.php shows the student
 * (watched, and quiz submitted when the video has one). No selected path or
 * no videos yet -> 0, an honest "no progress", never a placeholder value.
 */
function qoyne_student_path_learning_progress(mysqli $conn, int $userId): int {
  try {
    $st = $conn->prepare("
      SELECT COUNT(DISTINCT v.id) AS total,
             COUNT(DISTINCT CASE WHEN svp.completed = 1
                                  AND (pvq.partner_video_id IS NULL OR pvs.id IS NOT NULL)
                                 THEN v.id END) AS done
      FROM user_selected_path usp
      JOIN partner_playlists p ON p.is_published = 1 AND COALESCE(p.source_path_id, p.path_id) = usp.path_id
      JOIN partner_videos v ON v.playlist_id = p.id
      LEFT JOIN student_video_progress svp ON svp.video_id = v.id AND svp.user_id = usp.user_id
      LEFT JOIN partner_video_quizzes pvq ON pvq.partner_video_id = v.id
      LEFT JOIN partner_video_submissions pvs ON pvs.partner_video_id = v.id AND pvs.student_user_id = usp.user_id
      WHERE usp.user_id = ?
    ");
    if (!$st) return 0;
    $st->bind_param("i", $userId);
    $st->execute();
    $r = $st->get_result()->fetch_assoc() ?: [];
  } catch (Throwable $e) {
    return 0;   // video tables not created yet on this install
  }
  $total = (int)($r["total"] ?? 0);
  if ($total <= 0) return 0;
  return max(0, min(100, (int)round(((int)$r["done"] / $total) * 100)));
}

/**
 * Phase 3 eligibility. The student journey is: complete the profile (choose a
 * role) -> add skills -> Phase 3. A student is eligible once they have
 *   - a role: a selected learning path (user_selected_path) or a top-ranked
 *     interest role (student_interest_roles.rank_position = 1) -- the two
 *     role sources Auto Assign (api/phase3/match.php) matches on, and
 *   - at least one skill in user_skills.
 * Coins and Phase 2 are no longer part of the rule (both retired); their
 * historical records are kept but not read here.
 */

/** SQL condition: student $userIdExpr has a role (selected path or top interest role). */
function qoyne_student_has_role_sql(string $userIdExpr): string {
  return "(EXISTS (SELECT 1 FROM user_selected_path usp_e WHERE usp_e.user_id = {$userIdExpr})
           OR EXISTS (SELECT 1 FROM student_interest_roles sir_e
                      WHERE sir_e.student_id = {$userIdExpr} AND sir_e.rank_position = 1))";
}

/** SQL condition: student $userIdExpr has at least one profile skill. */
function qoyne_student_has_skills_sql(string $userIdExpr): string {
  return "EXISTS (SELECT 1 FROM user_skills us_e WHERE us_e.user_id = {$userIdExpr})";
}

/** SQL condition for the Phase 3 eligible pool (users row aliased $alias). */
function qoyne_phase3_eligible_sql(string $alias = "u"): string {
  return "(" . qoyne_student_has_role_sql("{$alias}.id") . " AND " . qoyne_student_has_skills_sql("{$alias}.id") . ")";
}

/** @return array{eligible: bool, via: ?string, has_role: bool, has_skills: bool} */
function qoyne_student_phase3_eligibility(mysqli $conn, int $userId): array {
  $st = $conn->prepare("SELECT " . qoyne_student_has_role_sql("u.id") . " AS has_role, "
    . qoyne_student_has_skills_sql("u.id") . " AS has_skills FROM users u WHERE u.id = ? LIMIT 1");
  $st->bind_param("i", $userId);
  $st->execute();
  $r = $st->get_result()->fetch_assoc() ?: ["has_role" => 0, "has_skills" => 0];
  $hasRole = (bool)(int)$r["has_role"];
  $hasSkills = (bool)(int)$r["has_skills"];
  $eligible = $hasRole && $hasSkills;
  return ["eligible" => $eligible, "via" => $eligible ? "profile" : null, "has_role" => $hasRole, "has_skills" => $hasSkills];
}
