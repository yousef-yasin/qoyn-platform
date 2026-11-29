<?php

/**
 * Phase 3.6 — dependency-level computation, shared by architect.php's
 * module grouping (§2.2) and match.php's team distribution (§2.5/D6), so
 * both use the exact same graph algorithm rather than two copies.
 *
 * Same conceptual approach as architect.php's own phase3_topo_sort_tasks()
 * (Kahn's algorithm) but tracks *layers* instead of a flat order: level 0
 * = tasks with no dependencies (or whose dependencies aren't in this same
 * task set), level N = tasks whose dependencies are all resolved by level
 * N-1 at the latest. Deterministic (ties broken by ascending task_code);
 * unknown/dangling dependency references are ignored as constraints, same
 * tolerance as phase3_topo_sort_tasks(); a cycle (or any task that can
 * never become available) is not silently treated as "most foundational"
 * -- it's placed one level after the last real level, matching
 * phase3_topo_sort_tasks()'s own fail-safe discipline of never pretending
 * a broken graph is clean.
 *
 * @param array $tasks each item needs 'task_code' (string) and
 *   'dependencies' (array of task_code strings, already decoded -- not a
 *   JSON string).
 * @return array<string,int> task_code => level (0-indexed)
 */
function phase3_compute_dependency_levels(array $tasks): array {
    $codeToDeps = [];
    foreach ($tasks as $t) {
        $code = (string)($t['task_code'] ?? '');
        if ($code === '' || isset($codeToDeps[$code])) continue;
        $deps = is_array($t['dependencies'] ?? null) ? $t['dependencies'] : [];
        $clean = [];
        foreach ($deps as $d) {
            if (!is_scalar($d)) continue;
            $d = (string)$d;
            if ($d !== '' && $d !== $code) $clean[] = $d;
        }
        $codeToDeps[$code] = $clean;
    }

    $knownCodes = array_keys($codeToDeps);
    foreach ($codeToDeps as $code => $deps) {
        $codeToDeps[$code] = array_values(array_intersect($deps, $knownCodes));
    }

    $levels = [];
    $resolved = [];
    $remaining = $codeToDeps;
    $currentLevel = 0;
    $maxIterations = count($codeToDeps) + 1; // safety bound against cycles

    while ($remaining && $currentLevel < $maxIterations) {
        $thisLevelCodes = [];
        foreach ($remaining as $code => $deps) {
            $allResolved = true;
            foreach ($deps as $d) {
                if (!isset($resolved[$d])) { $allResolved = false; break; }
            }
            if ($allResolved) $thisLevelCodes[] = $code;
        }
        if (!$thisLevelCodes) break; // cycle -- bail out, same fallback spirit as phase3_topo_sort_tasks()
        sort($thisLevelCodes);
        foreach ($thisLevelCodes as $code) {
            $levels[$code] = $currentLevel;
            $resolved[$code] = true;
            unset($remaining[$code]);
        }
        $currentLevel++;
    }

    // Leftover (cycle) tasks: placed after the last real level, never at 0.
    foreach (array_keys($remaining) as $code) {
        $levels[$code] = $currentLevel;
    }

    return $levels;
}

function phase3_create_team(mysqli $conn, int $project_id, int $team_no, string $team_name, int $required_members): int {
    $st = $conn->prepare("
        INSERT INTO phase3_teams
        (project_id, team_no, team_name, required_members, actual_members, status)
        VALUES (?, ?, ?, ?, 0, 'ACTIVE')
    ");

    if (!$st) {
        // Security hardening (QOYN Security Audit - Finding M6): this used to
        // die() with the raw mysqli error string (query structure/column
        // names) written straight into the HTTP response body. Log the real
        // detail server-side; return only a generic error code to the
        // client, same as every other phase3 endpoint's json_out() failure
        // path.
        error_log("[team_lib.php] phase3_create_team PREPARE_FAILED: " . $conn->error);
        json_out(["ok" => false, "error" => "TEAM_CREATE_FAILED"], 500);
    }

    $st->bind_param("iisi", $project_id, $team_no, $team_name, $required_members);
    $st->execute();

    if ($st->error) {
        error_log("[team_lib.php] phase3_create_team EXECUTE_FAILED: " . $st->error);
        json_out(["ok" => false, "error" => "TEAM_CREATE_FAILED"], 500);
    }

    $id = (int)$conn->insert_id;
    $st->close();
    return $id;
}

function phase3_add_team_member(
    mysqli $conn,
    int $team_id,
    int $project_id,
    int $student_id,
    string $role_key,
    string $role_name
): void {
    $st = $conn->prepare("
        INSERT IGNORE INTO phase3_team_members
        (team_id, project_id, student_id, role_key, role_name, member_status)
        VALUES (?, ?, ?, ?, ?, 'ACTIVE')
    ");
    $st->bind_param("iiiss", $team_id, $project_id, $student_id, $role_key, $role_name);
    $st->execute();
}

function phase3_refresh_team_actual_members(mysqli $conn, int $team_id): void {
    $st = $conn->prepare("
        UPDATE phase3_teams t
        SET actual_members = (
            SELECT COUNT(*)
            FROM phase3_team_members m
            WHERE m.team_id = t.id AND m.member_status='ACTIVE'
        )
        WHERE t.id = ?
    ");
    $st->bind_param("i", $team_id);
    $st->execute();
}

/**
 * Blueprint §2.11/§11 (blueprint-native Phase 3.2 row) — "a dependency-
 * blocked module caps its own score rather than being silently excluded
 * from the average" / "a team blocked by an incomplete dependency cannot
 * score above NEEDS_FIX." Implicitly approved (§13: "Remaining Open
 * Decisions: None" lists no separate gate for this), read as a corollary
 * of D6's uneven/blocked-distribution handling.
 *
 * A team's task is "blocked" when a task it declares a dependency on
 * (dependencies_json, the same flat task_code array
 * phase3_compute_dependency_levels() already reads) has not itself been
 * ACCEPTED (latest submission decision = PASS) -- whether because it was
 * never submitted, never reviewed, or reviewed as FAIL/NEEDS_FIX. Dangling
 * dependency references (task_code not in this team's own task set) are
 * ignored, the same tolerance phase3_compute_dependency_levels() already
 * applies -- this is deliberately a separate, simpler check (a direct
 * "is this declared dependency accepted?" lookup), not a reuse of that
 * function, since capping doesn't need the graph's level numbers, only
 * whether any single dependency edge is unresolved.
 *
 * @return string[] human-readable blocking pairs, empty if nothing is blocked
 */
function phase3_find_blocked_dependencies(mysqli $conn, int $project_id, int $team_id): array {
    $tq = $conn->prepare("
        SELECT task_code, dependencies_json
        FROM phase3_tasks
        WHERE project_id=? AND team_id=?
    ");
    $tq->bind_param("ii", $project_id, $team_id);
    $tq->execute();
    $tasks = $tq->get_result()->fetch_all(MYSQLI_ASSOC);
    $tq->close();
    if (!$tasks) return [];

    $knownCodes = array_column($tasks, "task_code");

    // Latest submission's decision per task_code for this team -- same
    // "latest submission wins" convention api/phase3/partner_queue.php
    // already uses.
    $sq = $conn->prepare("
        SELECT t.task_code, s.decision
        FROM phase3_tasks t
        JOIN phase3_task_submissions s ON s.task_id = t.id
        JOIN (
            SELECT task_id, MAX(submitted_at) AS mx
            FROM phase3_task_submissions
            WHERE project_id=? AND team_id=?
            GROUP BY task_id
        ) last ON last.task_id = s.task_id AND last.mx = s.submitted_at
        WHERE t.project_id=? AND t.team_id=?
    ");
    $sq->bind_param("iiii", $project_id, $team_id, $project_id, $team_id);
    $sq->execute();
    $decisionByCode = [];
    foreach ($sq->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $decisionByCode[$row["task_code"]] = $row["decision"];
    }
    $sq->close();

    $blocking = [];
    foreach ($tasks as $t) {
        $deps = json_decode($t["dependencies_json"] ?? "[]", true);
        if (!is_array($deps)) continue;
        foreach ($deps as $depCode) {
            $depCode = (string)$depCode;
            if ($depCode === "" || $depCode === $t["task_code"]) continue;
            if (!in_array($depCode, $knownCodes, true)) continue; // dangling ref -- ignored, not a block
            $depDecision = $decisionByCode[$depCode] ?? null;
            if ($depDecision !== "PASS") {
                $blocking[] = "{$t["task_code"]} depends on {$depCode} (" . ($depDecision ?? "not submitted") . ")";
            }
        }
    }
    return $blocking;
}

function phase3_sync_team_review(mysqli $conn, int $project_id, int $team_id, int $partner_id): void {
    $sql = "
        SELECT
          AVG(COALESCE(s.score,0)) AS avg_score,
          AVG(COALESCE(s.partner_rating,0)) AS avg_partner_rating,
          COUNT(*) AS reviewed_count
        FROM phase3_task_submissions s
        WHERE s.project_id=? AND s.team_id=? AND s.partner_reviewed_at IS NOT NULL
    ";
    $st = $conn->prepare($sql);
    $st->bind_param("ii", $project_id, $team_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();

    $avg_score = $row ? (float)$row["avg_score"] : 0;
    $avg_partner_rating = $row ? (float)$row["avg_partner_rating"] : 0;

    $final_score = round(($avg_score * 0.8) + (($avg_partner_rating / 5) * 100 * 0.2), 2);

    // Dependency-block cap: never lets an unresolved dependency chain
    // produce an unearned PASS. Only ever lowers final_score (never raises
    // it), and the existing threshold ladder below is reused unchanged --
    // capping the score is the only new behavior, not a new formula.
    $blockingDeps = phase3_find_blocked_dependencies($conn, $project_id, $team_id);
    if ($blockingDeps && $final_score >= 80) {
        $final_score = 79.99;
    }

    $final_decision = "NEEDS_FIX";
    if ($final_score >= 80) $final_decision = "PASS";
    elseif ($final_score < 50) $final_decision = "FAIL";

    $summary = "Auto team summary generated from member submissions";
    if ($blockingDeps) {
        $summary .= ". Unresolved task dependencies: " . implode("; ", $blockingDeps);
    }

    $up = $conn->prepare("
        INSERT INTO phase3_team_reviews
        (project_id, team_id, partner_id, avg_score, avg_partner_rating, final_score, final_decision, summary, reviewed_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
          avg_score=VALUES(avg_score),
          avg_partner_rating=VALUES(avg_partner_rating),
          final_score=VALUES(final_score),
          final_decision=VALUES(final_decision),
          summary=VALUES(summary),
          reviewed_at=NOW()
    ");
    $up->bind_param(
        "iiidddss",
        $project_id,
        $team_id,
        $partner_id,
        $avg_score,
        $avg_partner_rating,
        $final_score,
        $final_decision,
        $summary
    );
    $up->execute();
}

/**
 * Phase 3.7 (D4/§2.11) — skill-evidence write-back: when a partner marks a
 * task PASS (api/phase3/partner_review_save.php), the task's own declared
 * skills (phase3_tasks.skills_json -- the same flat skill-name array
 * architect.php already writes) become real evidence for that student in
 * Phase 1's existing user_skills table -- APPROVED per D4 to target
 * Phase 1's existing evidence tables directly, not a new parallel
 * student-signal store. Reuses qoyne_resolve_or_create_skill()
 * (lib/student_profile_intake.php), the same free-text-name -> skills.id
 * resolver the profile wizard / skill search already use.
 *
 * user_skills has a UNIQUE (user_id, skill_id) key, so a student can only
 * have one row per skill: a completed Phase 3 task is treated as an
 * upgrade to that skill's evidence -- source is overwritten to point at
 * this exact task (traceable back to the task/review that produced it,
 * the blueprint's own acceptance criterion) and confidence is raised to
 * the max of its previous value and 1 (never lowered), the same
 * GREATEST() convention api/extract_user_skills.php already uses against
 * this same table.
 */
function phase3_write_skill_evidence(mysqli $conn, int $student_id, int $task_id, array $skillNames): void {
    if ($student_id <= 0 || $task_id <= 0 || !$skillNames) return;

    require_once __DIR__ . "/../../lib/student_profile_intake.php";

    $source = "phase3_task_{$task_id}";
    $ins = $conn->prepare("
        INSERT INTO user_skills (user_id, skill_id, source, confidence)
        VALUES (?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE
          source = VALUES(source),
          confidence = GREATEST(confidence, VALUES(confidence))
    ");
    if (!$ins) return;

    foreach ($skillNames as $name) {
        $name = trim((string)$name);
        if ($name === "") continue;
        $skillId = qoyne_resolve_or_create_skill($conn, $name);
        if (!$skillId) continue;
        $ins->bind_param("iis", $student_id, $skillId, $source);
        $ins->execute();
    }
}

/*
|--------------------------------------------------------------------------
| Phase 3.8 -- moved here (unchanged) from api/phase3/task_submit.php,
| which was its only caller before this phase. The GitHub PR-merge webhook
| (api/phase3/github_webhook.php) needs the exact same "archive the team
| chat once every assigned task has >=1 submission" behavior, via the new
| shared phase3_record_task_submission() below, so this had to move
| somewhere both callers can reach -- team_lib.php, same as every other
| function shared between task_submit.php and the rest of Phase 3.
|--------------------------------------------------------------------------
*/
function phase3_archive_team_chat_if_completed(mysqli $conn, int $project_id, int $team_id): void {
  $sql = "
    SELECT
      COUNT(*) AS total_assignments,
      SUM(
        CASE
          WHEN EXISTS (
            SELECT 1
            FROM phase3_task_submissions s
            WHERE s.project_id = a.project_id
              AND s.task_id = a.task_id
              AND s.student_id = a.student_id
          ) THEN 1 ELSE 0
        END
      ) AS submitted_count
    FROM phase3_task_assignments a
    JOIN phase3_team_members m
      ON m.project_id = a.project_id
     AND m.student_id = a.student_id
    WHERE a.project_id=?
      AND m.team_id=?
  ";

  $st = $conn->prepare($sql);
  if (!$st) {
    return;
  }

  $st->bind_param("ii", $project_id, $team_id);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  $st->close();

  $total = (int)($row["total_assignments"] ?? 0);
  $submitted = (int)($row["submitted_count"] ?? 0);

  if ($total <= 0 || $submitted < $total) {
    return; // not every assigned task has a submission yet -- team stays ACTIVE
  }

  $conn->begin_transaction();

  try {
    $up = $conn->prepare("
      UPDATE chat_threads
      SET is_archived=1
      WHERE phase_source='phase3'
        AND phase3_project_id=?
        AND team_id=?
        AND is_team_chat=1
    ");
    if (!$up) {
      throw new Exception($conn->error);
    }
    $up->bind_param("ii", $project_id, $team_id);
    $up->execute();
    $up->close();

    $upTeam = $conn->prepare("
      UPDATE phase3_teams
      SET status='COMPLETED'
      WHERE id=? AND status='ACTIVE'
    ");
    if (!$upTeam) {
      throw new Exception($conn->error);
    }
    $upTeam->bind_param("i", $team_id);
    $upTeam->execute();
    $upTeam->close();

    $upMembers = $conn->prepare("
      UPDATE phase3_team_members
      SET member_status='COMPLETED'
      WHERE team_id=? AND member_status='ACTIVE'
    ");
    if (!$upMembers) {
      throw new Exception($conn->error);
    }
    $upMembers->bind_param("i", $team_id);
    $upMembers->execute();
    $upMembers->close();

    $conn->commit();
  } catch (Throwable $e) {
    $conn->rollback();
  }
}

/**
 * Phase 3.8 (D3, second half) — records a task submission and runs its
 * full existing cascade (duplicate-guard, insert, task/assignment/project
 * status updates, chat archival, student-refresh + AI-grade-worker
 * triggers). Factored out of api/phase3/task_submit.php (this phase) so a
 * GitHub PR merge -- a second, repo-native way a submission can arrive --
 * reuses exactly this path instead of a second copy of the same INSERT +
 * cascade. task_submit.php (student upload/manual repo_url) is the only
 * other caller, refactored this phase to call this same function so there
 * is only ever one submission-recording implementation.
 *
 * Never sets score/decision to anything but the existing PENDING default.
 * §2.10 keeps partner_review_save.php as "the sole source of company
 * acceptance" -- unchanged by this phase -- so a PR merge is read here as
 * a submission ARRIVING (identical in effect to today's manual repo_url
 * path), never as an automatic PASS.
 *
 * @param string $source "STUDENT_UPLOAD" | "GITHUB_PR_MERGE" -- recorded
 *   into evidence_json only, for traceability; does not change behavior.
 * @return array{ok:bool, error?:string, project_id?:int, team_id?:int}
 */
function phase3_record_task_submission(
    mysqli $conn,
    int $project_id,
    int $team_id,
    int $task_id,
    int $student_id,
    string $task_code,
    string $role_name,
    string $repo_url,
    string $zip_path,
    string $notes,
    string $source
): array {
    $chkSub = $conn->prepare("
        SELECT id
        FROM phase3_task_submissions
        WHERE project_id=? AND team_id=? AND task_id=? AND student_id=?
        LIMIT 1
    ");
    if (!$chkSub) return ["ok" => false, "error" => "PREPARE_FAILED"];
    $chkSub->bind_param("iiii", $project_id, $team_id, $task_id, $student_id);
    $chkSub->execute();
    $existingSubmission = $chkSub->get_result()->fetch_assoc();
    $chkSub->close();

    if ($existingSubmission) {
        return ["ok" => false, "error" => "TASK_ALREADY_SUBMITTED", "project_id" => $project_id, "team_id" => $team_id];
    }

    $submitted_at = date("Y-m-d H:i:s");
    $evidence_json = json_encode([
        "review_mode" => "COMPANY",
        "team_id" => $team_id,
        "zip_path" => $zip_path,
        "notes" => $notes,
        "task_code" => $task_code,
        "role_name" => $role_name,
        "source" => $source,
    ], JSON_UNESCAPED_UNICODE);
    $grade_json = json_encode([
        "review_mode" => "COMPANY",
        "team_id" => $team_id,
        "status" => "PENDING_COMPANY_REVIEW",
    ], JSON_UNESCAPED_UNICODE);
    $score = 0;
    $decision = "PENDING";

    $ins = $conn->prepare("
        INSERT INTO phase3_task_submissions
        (project_id, team_id, task_id, student_id, repo_url, zip_path, notes, submitted_at,
         evidence_json, grade_json, score, decision)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
    ");
    if (!$ins) return ["ok" => false, "error" => "PREPARE_FAILED"];
    $ins->bind_param(
        "iiiissssssis",
        $project_id,
        $team_id,
        $task_id,
        $student_id,
        $repo_url,
        $zip_path,
        $notes,
        $submitted_at,
        $evidence_json,
        $grade_json,
        $score,
        $decision
    );
    if (!$ins->execute()) {
        $ins->close();
        return ["ok" => false, "error" => "INSERT_FAILED"];
    }
    $ins->close();

    $upA = $conn->prepare("
        UPDATE phase3_task_assignments
        SET status='WAITING_COMPANY_REVIEW', submitted_at=NOW()
        WHERE task_id=? AND student_id=?
    ");
    if ($upA) {
        $upA->bind_param("ii", $task_id, $student_id);
        $upA->execute();
        $upA->close();
    }

    $upT = $conn->prepare("
        UPDATE phase3_tasks
        SET status='SUBMITTED'
        WHERE id=? AND project_id=?
    ");
    if ($upT) {
        $upT->bind_param("ii", $task_id, $project_id);
        $upT->execute();
        $upT->close();
    }

    $upP = $conn->prepare("
        UPDATE partner_phase3_projects
        SET status='REVIEWING'
        WHERE id=? AND status IN ('PUBLISHED', 'MATCHED')
    ");
    if ($upP) {
        $upP->bind_param("i", $project_id);
        $upP->execute();
        $upP->close();
    }

    phase3_archive_team_chat_if_completed($conn, $project_id, $team_id);

    require_once __DIR__ . "/../../lib/student_ai_pipeline.php";
    qoyne_enqueue_student_refresh($conn, $student_id, "project_added");
    qoyne_trigger_student_async_worker();

    require_once __DIR__ . "/../../lib/phase3_grade_pipeline.php";
    qoyne_trigger_phase3_grade_worker();

    return ["ok" => true, "project_id" => $project_id, "team_id" => $team_id];
}

/**
 * Phase 3.9 — moved here (unchanged) from api/phase3/match.php, which was
 * its only caller before this phase. The new student-facing
 * github_workspace_setup.php needs the exact same "get or create this
 * project/team's chat thread" behavior to deliver its one-time GitHub-ready
 * notification, and can't require match.php directly (that file calls
 * require_partner() at load time, which would reject a student session) —
 * same reasoning phase3_record_task_submission()'s own move-to-team_lib.php
 * comment already documents for an identical shape of problem.
 */
function phase3_ensure_team_chat(mysqli $conn, int $company_id, int $project_id, int $team_id): array {
    $chk = $conn->prepare("
        SELECT id
        FROM chat_threads
        WHERE company_id=?
          AND COALESCE(student_id,0)=0
          AND COALESCE(team_id,0)=?
          AND COALESCE(phase2_submission_id,0)=0
          AND COALESCE(phase3_project_id,0)=?
          AND COALESCE(phase3_task_id,0)=0
          AND is_team_chat=1
        LIMIT 1
    ");
    if (!$chk) {
        return ["thread_id" => 0, "created" => false];
    }

    $chk->bind_param("iii", $company_id, $team_id, $project_id);
    $chk->execute();
    $row = $chk->get_result()->fetch_assoc();
    $chk->close();

    if ($row) {
        return [
            "thread_id" => (int)$row["id"],
            "created"   => false
        ];
    }

    $ins = $conn->prepare("
        INSERT INTO chat_threads
        (company_id, student_id, team_id, is_team_chat, phase_source, phase2_submission_id, phase3_project_id, phase3_task_id, created_by, last_message_at)
        VALUES (?, 0, ?, 1, 'phase3', 0, ?, 0, ?, NOW())
    ");
    if (!$ins) {
        return ["thread_id" => 0, "created" => false];
    }

    $ins->bind_param("iiii", $company_id, $team_id, $project_id, $company_id);
    $ins->execute();
    $thread_id = (int)$conn->insert_id;
    $ins->close();

    return [
        "thread_id" => $thread_id,
        "created"   => true
    ];
}

/**
 * Phase 3.9 — sends one system-attributed chat message into an existing
 * thread, bypassing api/chat/send.php's own require_chat_login()+thread
 * ownership check on purpose: this fires from a server-side action
 * (github_workspace_setup.php) with no live company session to authenticate
 * through that endpoint. Attributed as sender_role='company' /
 * sender_id=$company_id — the same project owner a student already sees
 * posting in this exact thread, not a new sender identity. Same raw INSERT
 * api/chat/send.php performs, plus the same last_message_at touch.
 */
function phase3_send_system_message(mysqli $conn, int $company_id, int $thread_id, string $message): void {
    if ($thread_id <= 0 || trim($message) === "") return;

    $ins = $conn->prepare("
        INSERT INTO chat_messages (thread_id, sender_id, sender_role, message, is_read, created_at)
        VALUES (?, ?, 'company', ?, 0, NOW())
    ");
    if (!$ins) return;
    $ins->bind_param("iis", $thread_id, $company_id, $message);
    $ins->execute();
    $ins->close();

    $up = $conn->prepare("UPDATE chat_threads SET last_message_at = NOW() WHERE id=?");
    if ($up) {
        $up->bind_param("i", $thread_id);
        $up->execute();
        $up->close();
    }
}

/**
 * Phase 3.9 — shared by github_workspace_get.php and github_workspace_setup.php
 * so both resolve "the student's current assignment" identically: most
 * recent assignment_id, same convention my_capstone.php's own frontend
 * _loadTasksImpl() already uses to pick which project's tasks to render.
 * Returns null if the student has no Phase 3 assignment at all.
 */
function phase3_get_current_assignment(mysqli $conn, int $student_id): ?array {
    $st = $conn->prepare("
        SELECT a.id AS assignment_id, a.project_id, a.task_id,
               t.task_code, t.role_name,
               p.capstone_title, p.partner_user_id AS company_user_id
        FROM phase3_task_assignments a
        JOIN phase3_tasks t ON t.id = a.task_id
        JOIN partner_phase3_projects p ON p.id = a.project_id
        WHERE a.student_id = ?
        ORDER BY a.id DESC
        LIMIT 1
    ");
    $st->bind_param("i", $student_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    return $row ?: null;
}

function phase3_get_team_id_for_student_task(mysqli $conn, int $project_id, int $student_id, int $task_id): int {
    $sql = "
        SELECT t.team_id
        FROM phase3_tasks t
        JOIN phase3_team_members m
          ON m.team_id = t.team_id
         AND m.project_id = t.project_id
        WHERE t.project_id=? AND t.id=? AND m.student_id=?
        LIMIT 1
    ";
    $st = $conn->prepare($sql);
    $st->bind_param("iii", $project_id, $task_id, $student_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    return $row ? (int)$row["team_id"] : 0;
}