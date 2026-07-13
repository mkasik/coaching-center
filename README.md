# Coaching Center Management

A self-hosted admin system for a private tutoring/coaching center, built with vanilla PHP. Handles student enrollment, daily attendance, and monthly fee collection in one dashboard.

## Features

- **Student management** — enrollment with class, contact info, guardian phone, and a per-student monthly fee
- **One-click daily attendance** — pick a date, mark every active student Present / Late / Absent, save in one request (upserts, so re-visiting a date just updates it)
- **Monthly fee generation** — one button creates this month's fee record for every active student at their assigned rate; existing records are never duplicated
- **Fee tracking** — see paid vs. due per month, mark a fee paid with one click
- **Reports** — 6-month fee collection trend (collected vs. due) and a per-student attendance-rate table for the current month
- **Role-based auth** — Admin and Viewer roles with session-based access control

## Tech Stack

- PHP (PDO, prepared statements, `INSERT ... ON DUPLICATE KEY UPDATE` for attendance upserts)
- MySQL
- Bootstrap 5
- Chart.js
- Vanilla JS (AJAX, JSON endpoints under `/ajax`)

## Architecture

A flat-file, framework-free PHP structure: pages render server-side PHP and talk to `/ajax/*.php` endpoints for mutations. Each AJAX endpoint accepts a POST JSON body and returns a `{ success, message, data }` envelope. Student records use Bootstrap modals for create/edit; attendance and fees have their own dedicated bulk-action screens since they're daily/monthly workflows rather than simple CRUD.

```
├── ajax/            # JSON API endpoints (students, attendance, fees, users)
├── assets/          # CSS/JS
├── includes/        # shared layout partials
├── config.php       # DB + site config (reads from env, falls back to local defaults)
├── db.php           # PDO connection singleton
├── functions.php    # shared helpers (money/date formatting, badge classes)
├── install.php      # one-time DB installer (creates tables + first admin)
├── auth.php / login.php / logout.php
├── dashboard.php / students.php / attendance.php / fees.php / reports.php / users.php
```

## Setup

1. Create a MySQL database.
2. Set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` as environment variables (or edit the defaults in `config.php`).
3. Visit `install.php` once to create the schema and your first admin account, then delete or rename it.
4. Add students, then use **Attendance** and **Fees** for the daily/monthly workflow.

## Screenshots

_Dashboard, attendance sheet, and fee tracking — add screenshots here._
