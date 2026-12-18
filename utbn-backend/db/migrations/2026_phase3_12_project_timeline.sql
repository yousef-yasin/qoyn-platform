-- Phase 3.12 -- Project timeline entered by the company.
--
-- The company saves the project's timeline on the project itself before Auto
-- Assign (company_phase3.php -> Matching tab -> "Project Timeline",
-- api/phase3/project_timeline.php). Auto Assign (api/phase3/match.php) reads
-- these saved dates and copies them onto every invitation it creates
-- (phase3_invitations.response_deadline / start_date / delivery_deadline), so
-- invitations already sent keep the dates they were sent with.
--
--   invitation_response_deadline  last moment students can accept or decline
--                                 an invitation (platform time, like
--                                 phase3_invitations.response_deadline)
--   timeline_start_date           planned start of project execution
--   timeline_end_date             planned completion date (= the invitations'
--                                 delivery deadline)
--
-- Validation is the Phase 3.11 rule set (qoyne_inv_validate_dates() in
-- lib/phase3_invitations.php). The dates cannot be changed while invitations
-- are awaiting a response or accepted, or once the team has started.
--
-- Additive only: four nullable columns, no data changes. Safe to re-run.

ALTER TABLE `partner_phase3_projects`
  ADD COLUMN IF NOT EXISTS `invitation_response_deadline` datetime DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `timeline_start_date` date DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `timeline_end_date` date DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `timeline_updated_at` datetime DEFAULT NULL;
