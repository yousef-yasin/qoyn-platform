---
topic: dashboard
title: Student Dashboard
keywords: dashboard, student dashboard, home, main page, home page, landing page, start page
related_files: student-dashboard.php
---

# Student Dashboard

`student-dashboard.php` is the main landing page for a logged-in student, and the starting point for almost every student action on QOYN.

## What it does
- Requires an active student session (`$_SESSION["user_id"]`); redirects to `login.html` if missing.
- Greets the student using their name/email from the session and shows an avatar built from their initial.
- Provides top navigation to: Home, My Page, Phases (dropdown with Phase 3 once the student is eligible), AI (dropdown: AI Potential / AI Job Simulator), Pricing, and Logout.
- Hosts the QOYNE assistant: both the floating robot button (bottom-right) and an "Ask QOYNE" link open the same slide-out chat panel without leaving the page.
- Below the hero, the page explains QOYN's phase structure (1: Complete your profile, 2: Add your skills, 3: Phase 3 -- collaborate on real team projects).

## When to point a student here
- They ask "where do I start" or "what's the home page."
- They're lost and need a central hub to navigate from.
