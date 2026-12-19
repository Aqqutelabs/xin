# Personal Execution OS — implementation tracker

Owner: Aquila  
Route: `https://xin.ng/os/`  
Display timezone: `Africa/Lagos`  
Architecture: existing PHP/Xing session + isolated MySQL `os_*` tables + scoped PWA + CLI cron worker

## Product rules captured

- Ofissa is strategic priority 1.
- Active stack: Ofissa, Xing, Nonagon, Aqqute, Personal.
- PHIF is closed.
- Standalone Alaigbo is archived.
- Xing Nano game is deferred; activation requires its Xing tracker milestone gate.
- Credentials and Gemini calls remain server-side.
- The daily surface is optimized for Big Three, capture, focus, interruption parking and reliable resumption.

## Stage 1 — foundation and daily execution

- [x] Inspect Xing application, authentication, database and hosting conventions.
- [x] Isolate all feature files under `/os/` and data under `os_*` tables.
- [x] Reuse authenticated Xing identity without changing existing authentication.
- [x] Seed the requested project portfolio and lifecycle states idempotently.
- [x] Build the Today dashboard and Today’s Big Three.
- [x] Add next actions and quick capture.
- [x] Add focus session timing, interruption parking and resume trails.
- [x] Add installable `/os/` PWA manifest, icons and scoped service worker.
- [x] Add a lock-safe CLI job queue runner with bounded retries.
- [x] Validate schema creation and the empty queue against the connected local MariaDB database.
- [ ] Validate through an authenticated browser session.
- [ ] Generate PNG 192px/512px icons for Android launchers that do not accept SVG icons.

## Stage 2 — planning system

- [ ] Goals UI with weekly, monthly, quarterly and yearly horizons.
- [x] Goal milestones, many-to-many goal/project contributions, and removal of direct task-to-goal links.
- [ ] Weekly review: wins, misses, constraints, next week and portfolio rebalancing.
- [ ] Inbox processing into task, goal, note, waiting item or archive.
- [x] Expand project cards into direct-link detail views with editable overview, next action, focus/resume context, project tasks, milestones, notes, resources, decisions, progress and activity.
- [ ] Add authenticated browser coverage for the Project Details acceptance criteria and external tracker write-back.
- [ ] Enforce the Nano milestone gate through tracker integration.
- [ ] Search, filters and activity history.

## Stage 3 — Gemini assistance

- [ ] Add a server-only Gemini client using `GEMINI_API_KEY` and `GEMINI_MODEL`.
- [ ] Queue daily brief generation and weekly review synthesis.
- [ ] Suggest Big Three from active goals, deadlines and strategic rank; never auto-commit priorities.
- [ ] Turn approved captures into structured actions with a confirmation step.
- [ ] Store prompt version, model, source record IDs and response metadata for auditability.
- [ ] Add timeouts, rate limits, JSON schema validation and safe retry handling.

## Stage 4 — automation and reliability

- [ ] Cron schedules for morning brief, end-of-day shutdown and weekly review preparation.
- [ ] Notification preference and quiet-hours controls in Africa/Lagos.
- [ ] Job administration: queued, running, failed, retry and dead-letter visibility.
- [ ] Offline capture outbox with Background Sync fallback.
- [ ] Cross-device conflict handling and optimistic update reconciliation.
- [ ] Database backup/restore drill for `os_*` tables.

## Stage 5 — hardening and release

- [ ] Feature flag access to the intended Xing account(s).
- [ ] Authorization, CSRF, ownership, race and job idempotency test suites.
- [ ] Accessibility and Android install/standalone-mode checks.
- [ ] Performance budget and slow-network test.
- [ ] cPanel cron runbook and deployment checklist.
- [ ] Production smoke test at `https://xin.ng/os/` with existing Xing routes regression-checked.

## Hosting notes

- Apache already serves real directories before Xing’s public short-link catch-all, so `/os/` does not require a root rewrite change.
- Point cron at `php /absolute/path/to/xing/os/jobs/run.php 10` once per minute. The runner is CLI-only.
- No secret is present in the manifest, JavaScript, service worker or API responses.
- The schema is created lazily on first authenticated access, matching existing Xing conventions; a formal migration should be used before a multi-user release.

## PRD roadmap alignment (26 October 2026)

- **Step 01 — partial:** authenticated local boot, isolated schema, PWA and audit tables exist. Formal migrations and backup/restore proof remain open.
- **Step 02 — partial:** Flox shell, command palette, Today and read-only grounded Gemini chat exist. Streaming and typed read-card rendering remain open.
- **Step 03 — partial:** goal and side-quest creation, separation and initial goal history exist. Full edit/pause/archive, metrics and promotion gate remain open.
- **Step 04 — partial:** native projects/tasks, Big Three snapshots and focus entry points exist. Scoring policy and golden fixtures remain open.
- **Step 08 — partial:** full Skills & Mastery module implemented (`os_skills`, `os_skill_xp_events` ledger with reversals, versioned XP policies, goal/project/task links, non-overlapping focus session attribution, rubric deliverables, competency assessments separated from XP, and 8-week practice chart); authenticated browser E2E coverage remains open.
- **Steps 05–06, 10–12 — in progress / gated:** connectors, forecasts, AI write approvals and release hardening remain gated by earlier exit criteria.

Machine-readable state: `docs/implementation-tracker.json`.

