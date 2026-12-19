<?php
/**
 * Phase 3.11 -- student notifications and project invitations.
 *
 * The single implementation of every invitation rule, shared by Auto Assign
 * (api/phase3/match.php), the student endpoints (api/phase3/my_invitations.php,
 * api/phase3/invitation_respond.php, api/notifications/*), the company
 * endpoints (api/phase3/project_invitations.php, api/phase3/project_complete.php)
 * and the tests. Endpoints only authenticate and translate the
 * [http_code, body] results returned here.
 *
 * Rules:
 *   - A student has an ACTIVE project while he/she has an ACTIVE
 *     phase3_team_members row. Only one is allowed.
 *   - Accepting an invitation adds the student to the team and creates the
 *     task assignments; every other PENDING invitation of that student is
 *     closed with CLOSED_ACCEPTED_OTHER (not a refusal).
 *   - No invitation is created, and none can be accepted, while the student
 *     has an active project.
 *   - A project is completed only by the company (qoyne_project_complete())
 *     after every assigned task has a submission and every submission has a
 *     company review; the members then become eligible again.
 *   - A PENDING invitation whose response deadline has passed becomes EXPIRED.
 *
 * Fit percentages are never computed here: Auto Assign passes the value of
 * qoyne_compute_student_project_match() (lib/skill_fit.php), the same function
 * the student's own opportunity list uses. Dates are entered by the company.
 */

require_once __DIR__ . "/../api/phase3/team_lib.php";

const QOYNE_INV_PENDING      = "PENDING";
const QOYNE_INV_ACCEPTED     = "ACCEPTED";
const QOYNE_INV_DECLINED     = "DECLINED";
const QOYNE_INV_EXPIRED      = "EXPIRED";
const QOYNE_INV_CLOSED_OTHER = "CLOSED_ACCEPTED_OTHER";

const QOYNE_STUDENT_LOCK_TIMEOUT = 10;

function qoyne_inv_status_label(string $status): string {
  switch ($status) {
    case QOYNE_INV_PENDING:      return "Pending";
    case QOYNE_INV_ACCEPTED:     return "Accepted";
    case QOYNE_INV_DECLINED:     return "Declined";
    case QOYNE_INV_EXPIRED:      return "Expired";
    case QOYNE_INV_CLOSED_OTHER: return "Closed – Student Accepted Another Project";
  }
  return $status;
}

/**
 * Validates the three company-entered dates.
 * response_deadline: "Y-m-d H:i", "Y-m-d\TH:i" or "Y-m-d H:i:s", in the future.
 * start_date / delivery_deadline: "Y-m-d".
 * start_date must not be before the response deadline's day; the delivery
 * deadline must be after the start date.
 */
function qoyne_inv_validate_dates($response, $start, $delivery, ?DateTimeImmutable $now = null): array {
  $now = $now ?: new DateTimeImmutable("now");
  $response = trim(str_replace("T", " ", (string)$response));
  $start = trim((string)$start);
  $delivery = trim((string)$delivery);
  if ($response === "" || $start === "" || $delivery === "") {
    return ["ok" => false, "error" => "DATES_REQUIRED", "reason" => "DATES_REQUIRED",
            "message" => "Enter the response deadline, the project start date and the delivery deadline."];
  }
  $r = null;
  foreach (["Y-m-d H:i:s", "Y-m-d H:i"] as $fmt) {
    $d = DateTimeImmutable::createFromFormat("!" . $fmt, $response);
    if ($d && $d->format($fmt) === $response) { $r = $d; break; }
  }
  $s = DateTimeImmutable::createFromFormat("!Y-m-d", $start);
  $e = DateTimeImmutable::createFromFormat("!Y-m-d", $delivery);
  if (!$r || !$s || $s->format("Y-m-d") !== $start || !$e || $e->format("Y-m-d") !== $delivery) {
    return ["ok" => false, "error" => "INVALID_DATES", "reason" => "DATE_FORMAT", "message" => "One of the dates is not a valid date."];
  }
  if ($r <= $now) {
    return ["ok" => false, "error" => "INVALID_DATES", "reason" => "DEADLINE_PAST", "message" => "The response deadline must be in the future."];
  }
  if ($s < $r->setTime(0, 0)) {
    return ["ok" => false, "error" => "INVALID_DATES", "reason" => "START_BEFORE_DEADLINE", "message" => "The project cannot start before the response deadline."];
  }
  if ($e <= $s) {
    return ["ok" => false, "error" => "INVALID_DATES", "reason" => "END_NOT_AFTER_START", "message" => "The delivery deadline must be after the project start date."];
  }
  return ["ok" => true, "response_deadline" => $r->format("Y-m-d H:i:s"),
          "start_date" => $s->format("Y-m-d"), "delivery_deadline" => $e->format("Y-m-d")];
}

/* ------------------------------------------------------------------ active project */

/** SQL condition: the student in $userIdExpr has an ACTIVE membership (optionally in a project other than `?`). */
function qoyne_student_has_active_project_sql(string $userIdExpr, bool $excludeProjectParam = false): string {
  return "EXISTS (SELECT 1 FROM phase3_team_members am WHERE am.student_id = {$userIdExpr} AND am.member_status = 'ACTIVE'"
       . ($excludeProjectParam ? " AND am.project_id <> ?" : "") . ")";
}

function qoyne_student_active_project(mysqli $conn, int $studentId): ?array {
  $st = $conn->prepare("
    SELECT m.project_id, m.team_id, m.role_name, p.capstone_title AS project_title
    FROM phase3_team_members m
    LEFT JOIN partner_phase3_projects p ON p.id = m.project_id
    WHERE m.student_id = ? AND m.member_status = 'ACTIVE'
    ORDER BY m.id DESC LIMIT 1
  ");
  if (!$st) return null;
  $st->bind_param("i", $studentId);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  $st->close();
  if (!$row) return null;
  return ["project_id" => (int)$row["project_id"], "team_id" => (int)$row["team_id"],
          "role_name" => $row["role_name"], "project_title" => $row["project_title"]];
}

/* ------------------------------------------------------------------ student lock */

function qoyne_student_lock(mysqli $conn, int $studentId): bool {
  $name = "qoyne_student_inv_" . $studentId;
  $t = QOYNE_STUDENT_LOCK_TIMEOUT;
  $st = $conn->prepare("SELECT GET_LOCK(?, ?) AS got");
  if (!$st) return false;
  $st->bind_param("si", $name, $t);
  $st->execute();
  $got = (int)($st->get_result()->fetch_assoc()["got"] ?? 0);
  $st->close();
  return $got === 1;
}

function qoyne_student_unlock(mysqli $conn, int $studentId): void {
  $name = "qoyne_student_inv_" . $studentId;
  $st = $conn->prepare("SELECT RELEASE_LOCK(?)");
  if (!$st) return;
  $st->bind_param("s", $name);
  $st->execute();
  $st->get_result();
  $st->close();
}

/* ------------------------------------------------------------------ notifications */

function qoyne_notify(mysqli $conn, int $studentId, string $type, ?int $invitationId, ?int $projectId, array $data = []): int {
  $json = json_encode($data, JSON_UNESCAPED_UNICODE);
  $st = $conn->prepare("
    INSERT INTO student_notifications (student_id, type, invitation_id, project_id, data_json)
    VALUES (?, ?, ?, ?, ?)
  ");
  if (!$st) return 0;
  $st->bind_param("isiis", $studentId, $type, $invitationId, $projectId, $json);
  $st->execute();
  $id = (int)$conn->insert_id;
  $st->close();
  return $id;
}

/** Company name + project title used in notification payloads. */
function qoyne_inv_project_labels(mysqli $conn, int $projectId): array {
  $st = $conn->prepare("
    SELECT p.capstone_title, pt.company_name
    FROM partner_phase3_projects p
    LEFT JOIN partners pt ON pt.id = p.company_id
    WHERE p.id = ? LIMIT 1
  ");
  if (!$st) return ["company_name" => "", "project_title" => ""];
  $st->bind_param("i", $projectId);
  $st->execute();
  $row = $st->get_result()->fetch_assoc() ?: [];
  $st->close();
  return ["company_name" => (string)($row["company_name"] ?? ""), "project_title" => (string)($row["capstone_title"] ?? "")];
}

function qoyne_notify_invitation(mysqli $conn, array $inv, string $type, string $status): void {
  $labels = qoyne_inv_project_labels($conn, (int)$inv["project_id"]);
  qoyne_notify($conn, (int)$inv["student_id"], $type, (int)$inv["id"], (int)$inv["project_id"],
    $labels + ["status" => $status, "role_name" => (string)($inv["role_name"] ?? "")]);
}

function qoyne_notifications_unread_count(mysqli $conn, int $studentId): int {
  $st = $conn->prepare("SELECT COUNT(*) AS n FROM student_notifications WHERE student_id=? AND is_read=0");
  if (!$st) return 0;
  $st->bind_param("i", $studentId);
  $st->execute();
  $n = (int)($st->get_result()->fetch_assoc()["n"] ?? 0);
  $st->close();
  return $n;
}

/** Latest notifications, each with the CURRENT status of its invitation. */
function qoyne_notifications_list(mysqli $conn, int $studentId, int $limit = 50, bool $unreadOnly = false): array {
  $limit = max(1, min(100, $limit));
  $sql = "
    SELECT n.id, n.type, n.invitation_id, n.project_id, n.data_json, n.is_read, n.read_at, n.created_at,
           i.status AS invitation_status
    FROM student_notifications n
    LEFT JOIN phase3_invitations i ON i.id = n.invitation_id AND i.student_id = n.student_id
    WHERE n.student_id = ?" . ($unreadOnly ? " AND n.is_read = 0" : "") . "
    ORDER BY n.id DESC
    LIMIT {$limit}
  ";
  $st = $conn->prepare($sql);
  if (!$st) return [];
  $st->bind_param("i", $studentId);
  $st->execute();
  $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
  $st->close();
  $out = [];
  foreach ($rows as $r) {
    $data = json_decode((string)$r["data_json"], true);
    $invStatus = $r["invitation_status"] !== null ? (string)$r["invitation_status"] : null;
    $out[] = [
      "id" => (int)$r["id"],
      "type" => (string)$r["type"],
      "invitation_id" => $r["invitation_id"] !== null ? (int)$r["invitation_id"] : null,
      "project_id" => $r["project_id"] !== null ? (int)$r["project_id"] : null,
      "data" => is_array($data) ? $data : [],
      "is_read" => (bool)$r["is_read"],
      "read_at" => $r["read_at"],
      "created_at" => $r["created_at"],
      "invitation_status" => $invStatus,
      "invitation_status_label" => $invStatus !== null ? qoyne_inv_status_label($invStatus) : null,
    ];
  }
  return $out;
}

/** Marks one notification (or all when $notificationId is null) as read. Returns rows changed. */
function qoyne_notifications_mark_read(mysqli $conn, int $studentId, ?int $notificationId): int {
  if ($notificationId !== null) {
    $st = $conn->prepare("UPDATE student_notifications SET is_read=1, read_at=NOW() WHERE id=? AND student_id=? AND is_read=0");
    if (!$st) return 0;
    $st->bind_param("ii", $notificationId, $studentId);
  } else {
    $st = $conn->prepare("UPDATE student_notifications SET is_read=1, read_at=NOW() WHERE student_id=? AND is_read=0");
    if (!$st) return 0;
    $st->bind_param("i", $studentId);
  }
  $st->execute();
  $n = $st->affected_rows;
  $st->close();
  return max(0, $n);
}

/** Marks every notification about one invitation as read (used when the student opens it). */
function qoyne_notifications_mark_invitation_read(mysqli $conn, int $studentId, int $invitationId): void {
  $st = $conn->prepare("UPDATE student_notifications SET is_read=1, read_at=NOW() WHERE student_id=? AND invitation_id=? AND is_read=0");
  if (!$st) return;
  $st->bind_param("ii", $studentId, $invitationId);
  $st->execute();
  $st->close();
}

/* ------------------------------------------------------------------ invitations */

function qoyne_inv_load(mysqli $conn, int $invitationId): ?array {
  $st = $conn->prepare("SELECT * FROM phase3_invitations WHERE id=? LIMIT 1");
  if (!$st) return null;
  $st->bind_param("i", $invitationId);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  $st->close();
  return $row ?: null;
}

function qoyne_inv_task_ids(array $inv): array {
  $ids = json_decode((string)($inv["task_ids_json"] ?? "[]"), true);
  if (!is_array($ids)) return [];
  return array_values(array_unique(array_filter(array_map("intval", $ids), fn($x) => $x > 0)));
}

function qoyne_team_mark_unfilled(mysqli $conn, int $teamId): void {
  $st = $conn->prepare("UPDATE phase3_teams SET status='UNFILLED' WHERE id=? AND completed_at IS NULL AND status IN ('ACTIVE','UNFILLED')");
  if (!$st) return;
  $st->bind_param("i", $teamId);
  $st->execute();
  $st->close();
}

/**
 * Expires PENDING invitations whose response deadline has passed, optionally
 * only for one student and/or one project. Each expiry notifies the student
 * and returns the seat (team reported UNFILLED). Returns how many expired.
 */
function qoyne_inv_expire_due(mysqli $conn, ?int $studentId = null, ?int $projectId = null): int {
  $sql = "SELECT * FROM phase3_invitations WHERE status='PENDING' AND response_deadline < NOW()";
  $types = ""; $args = [];
  if ($studentId !== null) { $sql .= " AND student_id=?"; $types .= "i"; $args[] = $studentId; }
  if ($projectId !== null) { $sql .= " AND project_id=?"; $types .= "i"; $args[] = $projectId; }
  $st = $conn->prepare($sql);
  if (!$st) return 0;
  if ($types !== "") $st->bind_param($types, ...$args);
  $st->execute();
  $due = $st->get_result()->fetch_all(MYSQLI_ASSOC);
  $st->close();

  $n = 0;
  foreach ($due as $inv) {
    if (qoyne_inv_set_status($conn, (int)$inv["id"], QOYNE_INV_PENDING, QOYNE_INV_EXPIRED)) {
      $n++;
      qoyne_team_mark_unfilled($conn, (int)$inv["team_id"]);
      qoyne_notify_invitation($conn, $inv, "invitation_expired", QOYNE_INV_EXPIRED);
    }
  }
  return $n;
}

/** Compare-and-set of an invitation status; true only if this call changed it. */
function qoyne_inv_set_status(mysqli $conn, int $invitationId, string $from, string $to, ?int $closedBy = null): bool {
  $responded = in_array($to, [QOYNE_INV_ACCEPTED, QOYNE_INV_DECLINED], true);
  $sql = "UPDATE phase3_invitations SET status=?, "
       . ($responded ? "responded_at=NOW()" : "closed_at=NOW(), closed_by_invitation_id=?")
       . " WHERE id=? AND status=?";
  $st = $conn->prepare($sql);
  if (!$st) return false;
  if ($responded) $st->bind_param("sis", $to, $invitationId, $from);
  else $st->bind_param("siis", $to, $closedBy, $invitationId, $from);
  $st->execute();
  $ok = $st->affected_rows === 1;
  $st->close();
  return $ok;
}

/**
 * Creates one PENDING invitation and its notification.
 * $f: project_id, team_id, company_id, student_id, role_key, role_name,
 *     task_ids (int[]), fit_percent (?float), match_score (?float),
 *     match_reason (string), response_deadline, start_date, delivery_deadline
 *     (already validated by qoyne_inv_validate_dates()).
 */
function qoyne_inv_create(mysqli $conn, array $f): array {
  $studentId = (int)$f["student_id"];
  $taskIds = array_values(array_unique(array_filter(array_map("intval", $f["task_ids"] ?? []), fn($x) => $x > 0)));
  if ($studentId <= 0 || !$taskIds) return ["ok" => false, "error" => "INVALID_INVITATION"];

  if (qoyne_student_active_project($conn, $studentId) !== null) {
    return ["ok" => false, "error" => "STUDENT_HAS_ACTIVE_PROJECT"];
  }

  $projectId = (int)$f["project_id"]; $teamId = (int)$f["team_id"]; $companyId = (int)$f["company_id"];
  $roleKey = (string)($f["role_key"] ?? ""); $roleName = (string)($f["role_name"] ?? "");
  $tasksJson = json_encode($taskIds);
  $fit = isset($f["fit_percent"]) && $f["fit_percent"] !== null ? (float)$f["fit_percent"] : null;
  $score = isset($f["match_score"]) && $f["match_score"] !== null ? (float)$f["match_score"] : null;
  $reason = (string)($f["match_reason"] ?? "");
  $resp = (string)$f["response_deadline"]; $start = (string)$f["start_date"]; $deliv = (string)$f["delivery_deadline"];

  $st = $conn->prepare("
    INSERT INTO phase3_invitations
      (project_id, team_id, company_id, student_id, role_key, role_name, task_ids_json,
       fit_percent, match_score, match_reason, status, response_deadline, start_date, delivery_deadline)
    VALUES (?,?,?,?,?,?,?,?,?,?, 'PENDING', ?,?,?)
  ");
  if (!$st) return ["ok" => false, "error" => "PREPARE_FAILED"];
  $st->bind_param("iiiisssddssss", $projectId, $teamId, $companyId, $studentId, $roleKey, $roleName, $tasksJson,
                  $fit, $score, $reason, $resp, $start, $deliv);
  if (!$st->execute()) { $err = $st->errno; $st->close(); return ["ok" => false, "error" => $err === 1062 ? "ALREADY_INVITED" : "INSERT_FAILED"]; }
  $id = (int)$conn->insert_id;
  $st->close();

  $inv = ["id" => $id, "project_id" => $projectId, "student_id" => $studentId, "role_name" => $roleName];
  qoyne_notify_invitation($conn, $inv, "invitation_received", QOYNE_INV_PENDING);
  return ["ok" => true, "invitation_id" => $id];
}

/** Full student-facing view of one invitation (company, project, role, tasks, dates, status). */
function qoyne_inv_details(mysqli $conn, array $inv): array {
  $st = $conn->prepare("
    SELECT p.capstone_title, p.capstone_description, pt.company_name
    FROM partner_phase3_projects p
    LEFT JOIN partners pt ON pt.id = p.company_id
    WHERE p.id = ? LIMIT 1
  ");
  $st->bind_param("i", $inv["project_id"]);
  $st->execute();
  $p = $st->get_result()->fetch_assoc() ?: [];
  $st->close();

  $tasks = [];
  $ids = qoyne_inv_task_ids($inv);
  if ($ids) {
    $in = implode(",", array_map("intval", $ids));
    $pid = (int)$inv["project_id"];
    $res = $conn->query("SELECT id, task_code, description, deliverables_json FROM phase3_tasks WHERE project_id={$pid} AND id IN ({$in}) ORDER BY task_order ASC, id ASC");
    foreach ($res ? $res->fetch_all(MYSQLI_ASSOC) : [] as $t) {
      $deliv = json_decode((string)($t["deliverables_json"] ?? ""), true);
      $tasks[] = ["task_id" => (int)$t["id"], "task_code" => (string)$t["task_code"],
                  "description" => (string)($t["description"] ?? ""),
                  "deliverables" => is_array($deliv) ? array_values(array_filter($deliv, "is_string")) : []];
    }
  }

  $status = (string)$inv["status"];
  return [
    "invitation_id" => (int)$inv["id"],
    "project_id" => (int)$inv["project_id"],
    "company_name" => (string)($p["company_name"] ?? ""),
    "project_title" => (string)($p["capstone_title"] ?? ""),
    "description" => (string)($p["capstone_description"] ?? ""),
    "fit_percent" => $inv["fit_percent"] !== null ? (float)$inv["fit_percent"] : null,
    "role_key" => (string)($inv["role_key"] ?? ""),
    "role_name" => (string)($inv["role_name"] ?? ""),
    "tasks" => $tasks,
    "response_deadline" => (string)$inv["response_deadline"],
    "start_date" => (string)$inv["start_date"],
    "delivery_deadline" => (string)$inv["delivery_deadline"],
    "status" => $status,
    "status_label" => qoyne_inv_status_label($status),
    "created_at" => (string)$inv["created_at"],
    "responded_at" => $inv["responded_at"],
    "closed_at" => $inv["closed_at"],
    "can_respond" => $status === QOYNE_INV_PENDING,
  ];
}

function qoyne_inv_list_for_student(mysqli $conn, int $studentId): array {
  $st = $conn->prepare("SELECT * FROM phase3_invitations WHERE student_id=? ORDER BY (status='PENDING') DESC, id DESC");
  if (!$st) return [];
  $st->bind_param("i", $studentId);
  $st->execute();
  $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
  $st->close();
  return array_map(fn($r) => qoyne_inv_details($conn, $r), $rows);
}

/**
 * Student accepts an invitation. Returns [http_code, body].
 * Under the student lock (no two accepts of the same student interleave) and
 * the project lock (no interleaving with Auto Assign / submissions / reviews).
 */
function qoyne_inv_accept(mysqli $conn, int $studentId, int $invitationId): array {
  if (!qoyne_student_lock($conn, $studentId)) {
    return [409, ["ok" => false, "error" => "BUSY", "message" => "Another response is being processed. Please try again."]];
  }
  try {
    qoyne_inv_expire_due($conn, $studentId);
    $inv = qoyne_inv_load($conn, $invitationId);
    if (!$inv || (int)$inv["student_id"] !== $studentId) {
      return [404, ["ok" => false, "error" => "INVITATION_NOT_FOUND"]];
    }
    if ($inv["status"] !== QOYNE_INV_PENDING) {
      return [409, ["ok" => false, "error" => "INVITATION_NOT_PENDING", "status" => $inv["status"],
                    "status_label" => qoyne_inv_status_label((string)$inv["status"])]];
    }
    $active = qoyne_student_active_project($conn, $studentId);
    if ($active !== null) {
      return [409, ["ok" => false, "error" => "ACTIVE_PROJECT_EXISTS", "active_project" => $active,
                    "message" => "You already have an active project. You can accept a new invitation after the company completes its final evaluation of that project."]];
    }

    $projectId = (int)$inv["project_id"];
    $teamId = (int)$inv["team_id"];
    $lock = phase3_project_lock($conn, $projectId);
    if ($lock === false) {
      return [409, ["ok" => false, "error" => "PROJECT_BUSY", "message" => "The project is busy. Please try again in a moment."]];
    }
    try {
      $tq = $conn->prepare("SELECT id, completed_at FROM phase3_teams WHERE id=? AND project_id=? LIMIT 1");
      $tq->bind_param("ii", $teamId, $projectId);
      $tq->execute();
      $team = $tq->get_result()->fetch_assoc();
      $tq->close();
      $taskIds = qoyne_inv_task_ids($inv);
      $okTasks = [];
      if ($team && $taskIds) {
        $in = implode(",", $taskIds);
        $res = $conn->query("SELECT id, task_code FROM phase3_tasks WHERE project_id={$projectId} AND team_id={$teamId} AND id IN ({$in})");
        $okTasks = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
      }
      if (!$team || $team["completed_at"] !== null || !$taskIds || count($okTasks) !== count($taskIds)) {
        return [409, ["ok" => false, "error" => "INVITATION_STALE",
                      "message" => "This project has changed since the invitation was sent, so it can no longer be accepted."]];
      }

      $conn->begin_transaction();
      try {
        if (!qoyne_inv_set_status($conn, $invitationId, QOYNE_INV_PENDING, QOYNE_INV_ACCEPTED)) {
          throw new RuntimeException("STATE_CHANGED");
        }
        $roleKey = (string)($inv["role_key"] ?? "");
        $roleName = (string)($inv["role_name"] ?? "");
        phase3_add_team_member($conn, $teamId, $projectId, $studentId, $roleKey, $roleName);
        $mq = $conn->prepare("UPDATE phase3_team_members SET member_status='ACTIVE' WHERE team_id=? AND student_id=?");
        if (!$mq) throw new RuntimeException("MEMBERSHIP_FAILED");
        $mq->bind_param("ii", $teamId, $studentId);
        $mq->execute();
        $mq->close();
        // The insert above is INSERT IGNORE and this codebase runs with
        // mysqli_report(MYSQLI_REPORT_OFF): a failed insert would be silent.
        // The ACTIVE membership must exist before anything is committed.
        $vq = $conn->prepare("SELECT COUNT(*) AS n FROM phase3_team_members WHERE team_id=? AND student_id=? AND member_status='ACTIVE'");
        if (!$vq) throw new RuntimeException("MEMBERSHIP_FAILED");
        $vq->bind_param("ii", $teamId, $studentId);
        $vq->execute();
        $members = (int)($vq->get_result()->fetch_assoc()["n"] ?? 0);
        $vq->close();
        if ($members !== 1) throw new RuntimeException("MEMBERSHIP_MISSING");

        $score = (float)($inv["match_score"] ?? 0);
        $reason = "Accepted invitation #{$invitationId}" . (($inv["match_reason"] ?? "") !== "" ? " ; " . $inv["match_reason"] : "");
        $ins = $conn->prepare("
          INSERT INTO phase3_task_assignments (project_id, task_id, task_code, student_id, match_score, reason, status)
          VALUES (?, ?, ?, ?, ?, ?, 'ASSIGNED')
        ");
        $upT = $conn->prepare("
          UPDATE phase3_tasks SET status='ASSIGNED'
          WHERE id=? AND project_id=? AND (status IS NULL OR UPPER(TRIM(status)) IN ('OPEN','ASSIGNED',''))
        ");
        foreach ($okTasks as $t) {
          $tid = (int)$t["id"]; $code = (string)$t["task_code"];
          $ins->bind_param("iisids", $projectId, $tid, $code, $studentId, $score, $reason);
          if (!$ins->execute()) throw new RuntimeException("ASSIGN_FAILED");
          $upT->bind_param("ii", $tid, $projectId);
          $upT->execute();
        }
        $ins->close(); $upT->close();
        phase3_refresh_team_actual_members($conn, $teamId);

        // One active project: every other pending invitation closes (not a refusal).
        $oq = $conn->prepare("SELECT * FROM phase3_invitations WHERE student_id=? AND status='PENDING' AND id<>?");
        $oq->bind_param("ii", $studentId, $invitationId);
        $oq->execute();
        $others = $oq->get_result()->fetch_all(MYSQLI_ASSOC);
        $oq->close();
        $closed = [];
        foreach ($others as $o) {
          if (qoyne_inv_set_status($conn, (int)$o["id"], QOYNE_INV_PENDING, QOYNE_INV_CLOSED_OTHER, $invitationId)) {
            $closed[] = (int)$o["id"];
            qoyne_team_mark_unfilled($conn, (int)$o["team_id"]);
            qoyne_notify_invitation($conn, $o, "invitation_closed", QOYNE_INV_CLOSED_OTHER);
          }
        }
        qoyne_notify_invitation($conn, $inv, "invitation_accepted", QOYNE_INV_ACCEPTED);
        $conn->commit();
      } catch (Throwable $e) {
        $conn->rollback();
        if ($e->getMessage() === "STATE_CHANGED") {
          return [409, ["ok" => false, "error" => "INVITATION_NOT_PENDING"]];
        }
        error_log("[phase3_invitations] accept failed for invitation {$invitationId}: " . $e->getMessage());
        return [500, ["ok" => false, "error" => "ACCEPT_FAILED"]];
      }
      return [200, ["ok" => true, "invitation_id" => $invitationId, "status" => QOYNE_INV_ACCEPTED,
                    "status_label" => qoyne_inv_status_label(QOYNE_INV_ACCEPTED),
                    "project_id" => $projectId, "team_id" => $teamId, "closed_invitation_ids" => $closed]];
    } finally {
      if ($lock === "acquired") phase3_project_unlock($conn, $projectId);
    }
  } finally {
    qoyne_student_unlock($conn, $studentId);
  }
}

/** Student declines an invitation. Returns [http_code, body]. */
function qoyne_inv_decline(mysqli $conn, int $studentId, int $invitationId): array {
  if (!qoyne_student_lock($conn, $studentId)) {
    return [409, ["ok" => false, "error" => "BUSY", "message" => "Another response is being processed. Please try again."]];
  }
  try {
    qoyne_inv_expire_due($conn, $studentId);
    $inv = qoyne_inv_load($conn, $invitationId);
    if (!$inv || (int)$inv["student_id"] !== $studentId) {
      return [404, ["ok" => false, "error" => "INVITATION_NOT_FOUND"]];
    }
    if (!qoyne_inv_set_status($conn, $invitationId, QOYNE_INV_PENDING, QOYNE_INV_DECLINED)) {
      $now = qoyne_inv_load($conn, $invitationId);
      return [409, ["ok" => false, "error" => "INVITATION_NOT_PENDING", "status" => $now["status"] ?? null,
                    "status_label" => qoyne_inv_status_label((string)($now["status"] ?? ""))]];
    }
    qoyne_team_mark_unfilled($conn, (int)$inv["team_id"]);
    qoyne_notify_invitation($conn, $inv, "invitation_declined", QOYNE_INV_DECLINED);
    return [200, ["ok" => true, "invitation_id" => $invitationId, "status" => QOYNE_INV_DECLINED,
                  "status_label" => qoyne_inv_status_label(QOYNE_INV_DECLINED)]];
  } finally {
    qoyne_student_unlock($conn, $studentId);
  }
}

/* ------------------------------------------------------------------ company side */

function qoyne_inv_list_for_project(mysqli $conn, int $projectId): array {
  $st = $conn->prepare("
    SELECT i.*, u.full_name AS student_name
    FROM phase3_invitations i
    LEFT JOIN users u ON u.id = i.student_id
    WHERE i.project_id=?
    ORDER BY i.id ASC
  ");
  if (!$st) return [];
  $st->bind_param("i", $projectId);
  $st->execute();
  $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
  $st->close();
  return array_map(fn($r) => [
    "invitation_id" => (int)$r["id"],
    "team_id" => (int)$r["team_id"],
    "student_id" => (int)$r["student_id"],
    "student_name" => (string)($r["student_name"] ?? ""),
    "role_name" => (string)($r["role_name"] ?? ""),
    "task_ids" => qoyne_inv_task_ids($r),
    "fit_percent" => $r["fit_percent"] !== null ? (float)$r["fit_percent"] : null,
    "status" => (string)$r["status"],
    "status_label" => qoyne_inv_status_label((string)$r["status"]),
    "response_deadline" => (string)$r["response_deadline"],
    "start_date" => (string)$r["start_date"],
    "delivery_deadline" => (string)$r["delivery_deadline"],
    "responded_at" => $r["responded_at"],
    "closed_at" => $r["closed_at"],
  ], $rows);
}

function qoyne_inv_count_for_project(mysqli $conn, int $projectId, string $status): int {
  $st = $conn->prepare("SELECT COUNT(*) AS n FROM phase3_invitations WHERE project_id=? AND status=?");
  if (!$st) return -1;
  $st->bind_param("is", $projectId, $status);
  $st->execute();
  $n = (int)($st->get_result()->fetch_assoc()["n"] ?? 0);
  $st->close();
  return $n;
}

/**
 * Readiness of the latest team of a project for completion: every assignment
 * of an ACTIVE member must have a submission (all required work submitted and
 * received by the company) and that submission must carry a company review.
 */
function qoyne_project_completion_status(mysqli $conn, int $projectId): array {
  $tq = $conn->prepare("SELECT id, status, completed_at FROM phase3_teams WHERE project_id=? ORDER BY id DESC LIMIT 1");
  $tq->bind_param("i", $projectId);
  $tq->execute();
  $team = $tq->get_result()->fetch_assoc();
  $tq->close();
  if (!$team) return ["team_id" => 0, "ready" => false, "reason" => "NO_TEAM"];

  $teamId = (int)$team["id"];
  $out = ["team_id" => $teamId, "completed_at" => $team["completed_at"], "ready" => false,
          "members" => 0, "tasks_total" => 0, "not_submitted" => [], "not_reviewed" => []];
  // Legacy teams were completed before completed_at existed (status COMPLETED, completed_at NULL):
  // they are already completed too. Reported as such; no completion date is invented for them.
  if ($team["completed_at"] !== null || strcasecmp(trim((string)$team["status"]), "COMPLETED") === 0) {
    $out["reason"] = "ALREADY_COMPLETED";
    return $out;
  }

  // Phase 3.13: "reviewed" is judged on the LATEST submission, so a
  // resubmission after NEEDS_FIX must be reviewed again before completion.
  $latest = phase3_latest_submission_sql("s");
  $st = $conn->prepare("
    SELECT a.task_id, a.task_code, a.student_id,
           (SELECT COUNT(*) FROM phase3_task_submissions s
             WHERE s.project_id=a.project_id AND s.task_id=a.task_id AND s.student_id=a.student_id) AS subs,
           (SELECT COUNT(*) FROM phase3_task_submissions s
             WHERE s.project_id=a.project_id AND s.task_id=a.task_id AND s.student_id=a.student_id
               AND s.partner_reviewed_at IS NOT NULL AND {$latest}) AS reviewed
    FROM phase3_task_assignments a
    JOIN phase3_team_members m ON m.project_id=a.project_id AND m.student_id=a.student_id
    WHERE a.project_id=? AND m.team_id=? AND m.member_status='ACTIVE'
    ORDER BY a.task_id
  ");
  $st->bind_param("ii", $projectId, $teamId);
  $st->execute();
  $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
  $st->close();

  $mq = $conn->prepare("SELECT COUNT(*) AS n FROM phase3_team_members WHERE team_id=? AND member_status='ACTIVE'");
  $mq->bind_param("i", $teamId);
  $mq->execute();
  $out["members"] = (int)($mq->get_result()->fetch_assoc()["n"] ?? 0);
  $mq->close();

  $out["tasks_total"] = count($rows);
  foreach ($rows as $r) {
    if ((int)$r["subs"] === 0) $out["not_submitted"][] = (string)$r["task_code"];
    elseif ((int)$r["reviewed"] === 0) $out["not_reviewed"][] = (string)$r["task_code"];
  }
  if ($out["members"] === 0 || !$rows) $out["reason"] = "NO_ACTIVE_MEMBERS";
  elseif ($out["not_submitted"]) $out["reason"] = "WORK_NOT_SUBMITTED";
  elseif ($out["not_reviewed"]) $out["reason"] = "EVALUATION_PENDING";
  else { $out["ready"] = true; $out["reason"] = null; }
  return $out;
}

/**
 * The company's final evaluation: completes the project team and releases its
 * members for new invitations. Returns [http_code, body].
 */
function qoyne_project_complete(mysqli $conn, int $projectId, int $companyId, int $partnerUserId): array {
  $pq = $conn->prepare("SELECT id FROM partner_phase3_projects WHERE id=? AND company_id=? LIMIT 1");
  $pq->bind_param("ii", $projectId, $companyId);
  $pq->execute();
  $own = $pq->get_result()->fetch_assoc();
  $pq->close();
  if (!$own) return [404, ["ok" => false, "error" => "PROJECT_NOT_FOUND"]];

  $lock = phase3_project_lock($conn, $projectId);
  if ($lock === false) return phase3_project_busy_refusal("Completing the project");
  try {
    $status = qoyne_project_completion_status($conn, $projectId);
    if (!$status["ready"]) {
      $messages = [
        "NO_TEAM" => "This project has no team yet.",
        "ALREADY_COMPLETED" => "This project has already been completed.",
        "NO_ACTIVE_MEMBERS" => "No student has accepted an invitation to this project yet.",
        "WORK_NOT_SUBMITTED" => "Not all required work has been submitted yet.",
        "EVALUATION_PENDING" => "Review every submitted task before completing the project.",
      ];
      $reason = (string)$status["reason"];
      return [409, ["ok" => false, "error" => $reason, "message" => $messages[$reason] ?? "The project cannot be completed yet.",
                    "completion" => $status]];
    }
    $teamId = (int)$status["team_id"];

    $mq = $conn->prepare("SELECT student_id FROM phase3_team_members WHERE team_id=? AND member_status='ACTIVE'");
    $mq->bind_param("i", $teamId);
    $mq->execute();
    $members = array_map("intval", array_column($mq->get_result()->fetch_all(MYSQLI_ASSOC), "student_id"));
    $mq->close();

    $conn->begin_transaction();
    try {
      phase3_sync_team_review($conn, $projectId, $teamId, $partnerUserId);
      $ut = $conn->prepare("UPDATE phase3_teams SET status='COMPLETED', completed_at=NOW(), completed_by=? WHERE id=? AND completed_at IS NULL");
      $ut->bind_param("ii", $companyId, $teamId);
      $ut->execute();
      if ($ut->affected_rows !== 1) throw new RuntimeException("TEAM_STATE_CHANGED");
      $ut->close();
      $um = $conn->prepare("UPDATE phase3_team_members SET member_status='COMPLETED' WHERE team_id=? AND member_status='ACTIVE'");
      $um->bind_param("i", $teamId);
      $um->execute();
      $um->close();

      // Pending invitations to this (now finished) project can no longer be taken up.
      $pi = $conn->prepare("SELECT * FROM phase3_invitations WHERE project_id=? AND status='PENDING'");
      $pi->bind_param("i", $projectId);
      $pi->execute();
      foreach ($pi->get_result()->fetch_all(MYSQLI_ASSOC) as $inv) {
        if (qoyne_inv_set_status($conn, (int)$inv["id"], QOYNE_INV_PENDING, QOYNE_INV_EXPIRED)) {
          qoyne_notify_invitation($conn, $inv, "invitation_expired", QOYNE_INV_EXPIRED);
        }
      }
      $pi->close();

      $labels = qoyne_inv_project_labels($conn, $projectId);
      foreach ($members as $sid) {
        qoyne_notify($conn, $sid, "project_completed", null, $projectId, $labels);
      }
      $conn->commit();
    } catch (Throwable $e) {
      $conn->rollback();
      error_log("[phase3_invitations] complete failed for project {$projectId}: " . $e->getMessage());
      return [500, ["ok" => false, "error" => "COMPLETE_FAILED"]];
    }
    return [200, ["ok" => true, "project_id" => $projectId, "team_id" => $teamId, "released_students" => $members]];
  } finally {
    if ($lock === "acquired") phase3_project_unlock($conn, $projectId);
  }
}

/* ------------------------------------------------------------------ project timeline (Phase 3.12) */

/**
 * The timeline the company saved on the project (db/migrations/
 * 2026_phase3_12_project_timeline.sql). Auto Assign copies it onto every
 * invitation it creates. Values are returned exactly as stored (platform
 * time, no conversion): response_deadline "Y-m-d H:i:s", dates "Y-m-d".
 */
function qoyne_project_timeline_get(mysqli $conn, int $projectId): ?array {
  $st = $conn->prepare("SELECT invitation_response_deadline, timeline_start_date, timeline_end_date, timeline_updated_at
                        FROM partner_phase3_projects WHERE id=? LIMIT 1");
  if (!$st) return null;
  $st->bind_param("i", $projectId);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  $st->close();
  if (!$row) return null;
  $out = [
    "response_deadline" => $row["invitation_response_deadline"],
    "start_date" => $row["timeline_start_date"],
    "end_date" => $row["timeline_end_date"],
    "updated_at" => $row["timeline_updated_at"],
  ];
  $out["complete"] = $out["response_deadline"] !== null && $out["start_date"] !== null && $out["end_date"] !== null;
  return $out;
}

/**
 * Why the timeline cannot be changed right now, or null when it can. The same
 * lifecycle rule Auto Assign uses for a re-run (api/phase3/match.php,
 * phase3_invitation_rerun_refusal): invitations already sent carry their own
 * copy of the dates, so the timeline is frozen while any of them is accepted
 * or still awaiting a response, and once the team has started (members exist).
 * It is editable again when every invitation was declined or has expired.
 */
function qoyne_project_timeline_lock_reason(mysqli $conn, int $projectId): ?array {
  $q = $conn->prepare("
    SELECT
      (SELECT COUNT(*) FROM phase3_invitations WHERE project_id=? AND status='ACCEPTED') AS accepted,
      (SELECT COUNT(*) FROM phase3_invitations WHERE project_id=? AND status='PENDING' AND response_deadline >= NOW()) AS pending,
      (SELECT COUNT(*) FROM phase3_team_members WHERE project_id=? AND member_status IN ('ACTIVE','COMPLETED')) AS members
  ");
  if (!$q) {
    return ["reason" => "CHECK_FAILED", "message" => "The project's invitations could not be checked, so the timeline was not changed."];
  }
  $q->bind_param("iii", $projectId, $projectId, $projectId);
  $q->execute();
  $r = $q->get_result()->fetch_assoc();
  $q->close();
  if ((int)$r["accepted"] > 0 || (int)$r["members"] > 0) {
    return ["reason" => "PROJECT_STARTED",
            "message" => "The timeline cannot be changed: students have already joined this project."];
  }
  if ((int)$r["pending"] > 0) {
    return ["reason" => "INVITATIONS_AWAITING_RESPONSE",
            "message" => "The timeline cannot be changed while invitations are awaiting the students' responses."];
  }
  return null;
}

/**
 * Validates (qoyne_inv_validate_dates) and saves the project timeline.
 * The caller has checked that the company owns the project.
 * Returns [http_code, body].
 */
function qoyne_project_timeline_save(mysqli $conn, int $projectId, int $companyId, $response, $start, $end): array {
  $v = qoyne_inv_validate_dates($response, $start, $end);
  if (!$v["ok"]) {
    return [400, ["ok" => false, "error" => $v["error"], "reason" => $v["reason"], "message" => $v["message"]]];
  }
  $lock = phase3_project_lock($conn, $projectId);
  if ($lock === false) return phase3_project_busy_refusal("Saving the project timeline");
  try {
    $locked = qoyne_project_timeline_lock_reason($conn, $projectId);
    if ($locked) {
      $code = $locked["reason"] === "CHECK_FAILED" ? 500 : 409;
      return [$code, ["ok" => false, "error" => "TIMELINE_LOCKED", "reason" => $locked["reason"], "message" => $locked["message"]]];
    }
    $up = $conn->prepare("UPDATE partner_phase3_projects
                          SET invitation_response_deadline=?, timeline_start_date=?, timeline_end_date=?, timeline_updated_at=NOW()
                          WHERE id=? AND company_id=?");
    if (!$up) return [500, ["ok" => false, "error" => "SAVE_FAILED"]];
    $up->bind_param("sssii", $v["response_deadline"], $v["start_date"], $v["delivery_deadline"], $projectId, $companyId);
    $ok = $up->execute();
    $up->close();
    $saved = $ok ? qoyne_project_timeline_get($conn, $projectId) : null;
    // Identical values saved again within the same second change no row, so
    // the stored values are compared instead of the affected-row count.
    if (!$saved || $saved["response_deadline"] !== $v["response_deadline"]
        || $saved["start_date"] !== $v["start_date"] || $saved["end_date"] !== $v["delivery_deadline"]) {
      return [500, ["ok" => false, "error" => "SAVE_FAILED"]];
    }
    return [200, ["ok" => true, "timeline" => $saved]];
  } finally {
    if ($lock === "acquired") phase3_project_unlock($conn, $projectId);
  }
}
