-- Phase 3.11 -- Student notifications and project invitations.
--
-- Auto Assign (api/phase3/match.php) no longer puts students straight onto a
-- team: it creates one PENDING invitation per allocated student. The student
-- joins the team (phase3_team_members + phase3_task_assignments) only when the
-- invitation is accepted (lib/phase3_invitations.php).
--
-- Rules enforced on the backend (lib/phase3_invitations.php):
--   * one active project per student (an ACTIVE phase3_team_members row);
--   * accepting one invitation closes every other PENDING invitation of that
--     student with status CLOSED_ACCEPTED_OTHER ("Closed - Student Accepted
--     Another Project"), which is not a refusal;
--   * no new invitation while the student holds an active project; the student
--     becomes eligible again only when the company completes the project
--     (api/phase3/project_complete.php) after every required task has been
--     submitted and reviewed by the company.
--
-- Additive only: two new tables and two nullable columns. Safe to re-run.

CREATE TABLE IF NOT EXISTS `phase3_invitations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `role_key` varchar(80) DEFAULT NULL,
  `role_name` varchar(120) DEFAULT NULL,
  `task_ids_json` text NOT NULL,
  `fit_percent` decimal(5,2) DEFAULT NULL,
  `match_score` float DEFAULT NULL,
  `match_reason` text DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'PENDING',
  `response_deadline` datetime NOT NULL,
  `start_date` date NOT NULL,
  `delivery_deadline` date NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `responded_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `closed_by_invitation_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inv_team_student` (`team_id`, `student_id`),
  KEY `idx_inv_student_status` (`student_id`, `status`),
  KEY `idx_inv_project_status` (`project_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `student_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `type` varchar(40) NOT NULL,
  `invitation_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `data_json` text DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_student_read` (`student_id`, `is_read`, `id`),
  KEY `idx_notif_invitation` (`invitation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Company completion (final evaluation) of a project team.
ALTER TABLE `phase3_teams`
  ADD COLUMN IF NOT EXISTS `completed_at` datetime DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `completed_by` int(11) DEFAULT NULL;
