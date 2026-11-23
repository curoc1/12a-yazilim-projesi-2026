# STS FirstVersion implementation plan

Goal: implement and verify the authorized five-role school workflows in this exact workspace.

Architecture: modular PHP/PDO SQLite monolith defined in ARCHITECTURE.md. No git mutations or deployment. The user explicitly authorized execution without another design approval.

- [x] Read the six required evidence documents; resolve conflicting login, QR, grading and database decisions.
- [x] Record architecture, role matrix, dependency rules, data model and acceptance decisions before source.
- [x] Build `tests/run.php` with synthetic fixture and expected domain/ownership/state behavior; capture initial failure.
- [x] Implement `src/Domain`, `src/Shared`, `src/Infrastructure`, `migrations/001_initial.sql`, `bootstrap.php` and `src/Application.php`.
- [x] Implement Identity and School repositories/services: accounts/reset/activation/archive, profiles/links, terms/assignments, login lock and scoped access.
- [x] Implement Tracking and Reporting services: attendance CRUD/archive/versioning, weekly state machine, teacher visits, reciprocal evaluations, risk reviews, reports/CSV and notifications.
- [x] Implement `src/Http`, `templates`, `public` with Turkish forms, server ownership checks, session regeneration/inactivity, CSRF and generic errors.
- [x] Add reproducible CLI migration/bootstrap, backup/restore and loopback launch commands with workspace-contained paths and no fixed credentials.
- [x] Run PHP syntax, domain/integration, race/backup and real HTTP tests; repair actual failures and retain logs in `evidence/verification`.
- [x] Review final source against scope and isolation; update delivery report and checkpoint with exact evidence and remaining limits.

Primary test commands will use `bin/php` (official local PHP image, non-root) and `bin/test`. HTTP tests launch only this app on a loopback socket. Acceptance details and final actual results are separate from planned assertions.
