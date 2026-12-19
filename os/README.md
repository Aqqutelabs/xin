# Flox Personal Execution OS

This module is intentionally contained within `/os/`. It uses the existing Xing PHP session and MySQL connection while keeping all product records in tables prefixed with `os_`. The current release implements the PRD's core shell using the host application's proven PHP/MySQL stack rather than introducing a second runtime and database.

## Local use

1. Configure the repository `.env` with the existing MySQL settings.
2. Sign in through `/signin.php`.
3. Open `/os/`.
4. Configure the repository's scheduled worker to run `php worker.php --schedule` periodically (for example, every 15 minutes). This delivers Finance check-in notifications while the app is closed; opening Flox also catches up overdue reviews.

## Implemented core

- Responsive Flox shell, command palette, light/dark themes and PWA scope.
- Separate Home dashboard and dense To Do list with replaceable Now focus, Today/Tomorrow capacity limits, longer planning horizons, independent do-dates and deadlines, EDT/cost, project cost rollups and inline modal validation.
- Canonical execution hierarchy: goals own verified milestones, projects connect to goals many-to-many, and every task belongs to exactly one project. Tasks never link directly to goals.
- Tasks can include child checklist subtasks with independent completion tracking.
- Milestone contribution records, recurrence templates with independent occurrences, skill allocation and an idempotent XP ledger, manual time logs and a transaction-safe domain event outbox.
- Durable task-linked focus sessions with 15-minute durations, pause/resume/end, automatic 30-minute pause-and-confirm checkpoints, Shift Focus interruption history, explicit Done, daily Tasks Slayed and Focus Today metrics, 96-slot day clock, and a fixed subtle cross-tab-safe boundary chime.
- Goal and side-quest separation, initial goal version records, project/task links and audit events.
- `os/private/chronicle.json` is a private, owner-scoped JSON snapshot of Flox tasks, goals and milestones, projects, chat messages, finance transactions, and skills. Successful write requests refresh the snapshot; `GET /os/api.php?action=chronicle` rebuilds and returns only the signed-in owner's actual records for local inspection or RAG. Its chat and financial contents are not sent to Gemini. The JSON is data, not an action/event journal, and Apache access to its directory is denied.
- Project portfolio with truthful `unknown` progress when no task evidence exists.
- Server-only Gemini chat grounded in a bounded snapshot. Recognized focus commands call the same validated backend focus operations as the UI; Gemini itself receives no database access.
- Finance uses the existing `os_financial_transactions` table as its authoritative ledger. It currently supports multi-currency accounts and spaces, transaction posting, transfers, reversals, debt/payment records, expected inflows, commitments, daily review check-ins and currency-separated dashboard metrics.
- Insights compares day, week, month and year periods across focus effort, planned-versus-completed execution, verified milestone outcomes, project allocation, skill practice and posted finance/debt records. Rule-based reviews are generated in the browser and cite supporting records; personal analytics are not sent to an AI provider.
- Finance reminder delivery uses the shared `scheduled_jobs` worker and notification service. Configure `php worker.php --schedule` as a recurring system task; browser timers are not used as the durable scheduler.
- Finance is still an active implementation: installment schedules, a debt payoff planner, cash-flow scenarios, transaction search/edit/export, full space/account administration and Gemini finance operations remain outside the current release.

See `docs/implementation-tracker.json` for machine-readable status. A checked-in file alone is not considered shipped; the PRD exit gates still require the listed tests and owner acceptance.

The service worker scope, start URL and cached assets are restricted to `/os/`. API responses are never cached.

See `IMPLEMENTATION_TRACKER.md` for the staged delivery plan and production gates.
