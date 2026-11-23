# STS FirstVersion architecture and decisions

Date: 2026-11-06. Implementation authorization: `evidence/FIRSTVERSION_IMPLEMENTATION_BRIEF.md` and the current owner instruction. All four Drive text files and `STS_ANALIZ_RAPORU.md` were read in full. Local PC drafts are not implementation authority. Historical claims are not new verification.

## Decisions

| ADR | Decision and evidence | Consequence |
|---|---|---|
| 01 | Modular PHP 8.3 monolith, server-rendered Turkish HTML. Brief; report v1.7 §15; requirements NFR-01. | One isolated application; no framework/CDN dependency. A monolithic script would obscure permissions; microservices would add operational cost without a school-scale need. |
| 02 | PDO SQLite provisionally follows report v1.7 §15; requirements v2 NFR-02 leaves database selection open. | FK enforcement, WAL, busy timeout, explicit transactions, migrations. SQL stays in repositories. MySQL migration requires a new adapter/migration and tests; compatibility is not claimed. |
| 03 | 10 consecutive bad passwords lock for 600 seconds; 900 seconds inactivity expires only the session. Master §5 and v2 NFR-08 override scenario's inconsistent 5/15. | Typed validated configurable policy; injectable clock; login identifiers normalized; role never inferred from username. |
| 04 | Admin creates accounts and resets passwords; no public registration and no mandatory first-login password change. Master §5. | Password hashes only, reset invalidates existing sessions. Account role is immutable after creation to preserve profile integrity; changing responsibility requires a separately provisioned account. |
| 05 | Manual attendance, weekly report review by assigned teacher or admin. v2 FR-05/08 and first-version exclusions override QR scenario. | QR/RFID, uploads, Excel import, SMS, native clients and external backup transfer are excluded; no fake endpoints. |
| 06 | Guardian sees linked child's placement and attendance counts only. v2 FR-13 and analysis diagram conflict. | No reports, evaluations, visit notes, risk notes or CSV for guardians. In-app absence messages contain only dates/status. |
| 07 | Evaluations use raw normalized 0–100 scores; an optional configurable 60/40 illustration never becomes an official mark. Scenario §6 and analysis. | Weights must sum to 1; no double weighting; maximum remains 100. Risk signals describe recorded absence/low score and require human review, not AI prediction or a legal threshold. |
| 08 | Critical records archive; no physical-delete UI. Master §7, v2 FR-14. | Archive preserves FK relationships; archived placement/term/profile prevents new changes. Admin can inspect and restore. Existing dependent records remain historically readable to authorized users. |
| 09 | All source/runtime/tests/logs/backups stay in FirstVersion; only `public/` is web root. Brief and current hard boundaries. | Official PHP container runs as UID/GID 1003, read-only root FS, no privileged/host networking/socket mount; unused loopback port only. No production service changes. |
| 10 | One internship per student per academic term for this version; start/end must fit the term. Master §11 and scenario stage 3 permit different terms. | UNIQUE(student_id,term_id), including archived records. Transfers within a term require an explicit later schema decision; historical placement ownership cannot be silently rewritten after tracking records exist. |

## Module and dependency rules

`src/Domain` contains validation, errors, weekly state transitions and score rules, independent of HTTP, environment and PDO. `src/Shared` owns clock abstractions. `src/Infrastructure` owns typed configuration, connection/migrations, transaction management, redacted audit and in-app notification persistence. Each feature has a repository for SQL and an application service for use cases. `src/Identity` owns accounts/login; `src/School` owns profiles, links, terms and assignments; `src/Tracking` owns attendance, reports, visits and evaluations; `src/Reporting` owns scoped read projections and CSV. `src/Http` contains small controllers, session/CSRF and renderer. Templates contain presentation only, no SQL or permission decisions. Composition is in `bootstrap.php`/`src/Application.php`.

Services receive dependencies in constructors. Mutation transactions include domain changes, audit and notifications. SQLite BEGIN IMMEDIATE serializes read-modify-write actions; unique keys remain the final duplicate barrier. Updates carry integer versions to reject stale forms. Audit only allows explicitly selected non-secret values. HTTP errors render Turkish messages; internal errors log event/class/correlation IDs without credentials, SQL, request bodies or session IDs.

## Data model

`roles → users`; users have role-specific `students`, `teachers`, `guardians` or `officials` profiles. `guardian_students` and `workplace_users` provide explicit many-to-many ownership. `terms`, `students`, `teachers`, `workplaces → internships`. Attendance is unique by internship/date; weekly reports by internship/week. `teacher_visits`, `evaluations`, `risk_reviews` and `notifications` refer to internships. Evaluations have a kind (`workplace`, `student`, `teacher`), author and a normalized score. Risk references internship only, avoiding contradictory student IDs. Audit references actor user; no cascading destructive deletes. Indexes cover ownership, dates and unread notifications.

## Role matrix

| Action | Admin | Teacher | Workplace official | Student | Guardian |
|---|---|---|---|---|---|
| Accounts, profiles, links, term, placement management | All | No | No | No | No |
| Placement and attendance read | All | Assigned | Linked workplace | Self | Linked child summary |
| Attendance create/update/archive | All | No | Linked workplace | No | No |
| Weekly draft/edit/submit | Administrative archive only | No | No | Self | No |
| Weekly review/approve/correction | All | Assigned | No | No | No |
| Visits and school assessment | All | Assigned | No | No | No |
| Student evaluates workplace | No impersonation | No | No | Self | No |
| Workplace evaluates student | No impersonation | No | Linked workplace | No | No |
| Detailed reports/CSV, human risk review | All | Assigned | No | No | No |
| Notification read/mark read | Own | Own | Own | Own | Own |
| Audit and archive management | All | No | No | No | No |

Record access is checked server-side on every detail, mutation and export. A 403 preserves the valid login. Lists use the same scoped policy. Notification visibility is rechecked against current relationships to avoid stale assignment leaks.

## Extending a module

Add domain behavior and failing tests first; add a numbered migration if needed; put parameterized SQL in a feature repository; expose a small service method taking the authenticated actor; use AccessPolicy, clock and a transaction; audit non-secret changes; wire it in Application and a small controller; add a template and HTTP acceptance test. Do not put SQL in templates or read environment inside domain code. A future notification/QR/mobile adapter must call these services, never bypass ownership checks.

## Acceptance and limitations

Synthetic fixtures must cover five roles and a second unrelated cohort. Verify wrong IDs, CSRF, 10/10 lock/expiry, 15-minute inactivity, constraints/races, report correction/resubmit, archive/reactivation, export scope/formula escaping, normalized scores, notification ownership, persistence after reopen and consistent backup/isolated restore. Loopback HTTP uses real cookies, PHP and SQLite. Browser visual acceptance, school acceptance, real capacity, HTTPS production rollout, encrypted off-host backups and MySQL remain separate validations. Existing demo lives outside this selected workspace; no write/read of that source is authorized here. A public HTTP hash comparison may be reported only if actually performed; the analysis hash is historical.
