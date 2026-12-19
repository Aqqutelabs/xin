# FLOX — Product Requirements Document

**Product:** Flox — Personal Execution OS  
**Document:** `prd.md`  
**Version:** 1.0 — implementation baseline  
**Date:** 26 October 2026  
**Status:** Approved product direction; defaults may be modified through settings  
**Companion:** [`design.md`](./design.md)  
**Primary user:** Owner/operator managing multiple ventures, personal goals, skills, financial obligations and daily execution  
**Build philosophy:** Local-first · Conversation-first · Real-data-driven · Financially aware · Auditable · Codex-maintainable

---

## 1. Executive summary

Flox is a personal operating system for turning life ambitions into deliberate, measurable execution. Unlike a conventional task manager, Flox connects **long-horizon life goals**, **projects**, **side quests**, **real development trackers**, **daily commitments**, **focus sessions**, **skills**, **personal and business finances**, and **conversational AI** within one coherent system.

The initial product is a **private, single-owner local-first web application/PWA**. A **Gemini-powered conversational assistant** is its primary interaction layer; conventional dashboards, project views and forms are complete alternative interfaces. **Codex is the engineering backbone**, working with a local Git repository, documented schemas, tests, migrations and a locally accessible database. Flox's own backend—not either AI model—owns rules, state transitions, scoring, budgets and durable data writes.

Flox is influenced by Linear's project-management information architecture (issues, projects, milestones, cycles, filtered views and shortcuts) and Snapchat's approachable, chat-centered interactions (rapid conversation access, immediate composer, conversational affordances). **Do not reproduce either product's logos, proprietary assets, exact screens, illustrations or source code.** Flox must have an original brand and interface; details are specified in `design.md`.

### 1.1 Problem statement

The user operates multiple overlapping initiatives—**Xing**, **Alaigbo**, **Aqqute**, and **Nonagon**—while also pursuing professional, personal and financial goals. Existing development trackers for Xing (`/tracker`) and Alaigbo hold real project progress; Aqqute and Nonagon do not yet have standardized trackers. Life goals and life scores live separately. Financial debt and spending obligations constrain the resources available for projects. Without an integrated system, it is difficult to tell whether time spent is moving important outcomes, whether a new idea deserves commitment, and whether the next investment is affordable.

### 1.2 Product promise

> Flox tells me what matters, shows what is actually happening, helps me do the work, and keeps my plans honest about time, evidence and money.

### 1.3 Non-negotiable product rules

1. **Real data over invented data.** Imported tracker records retain source provenance; unknown progress must appear as unknown, not estimated.
2. **Goals are not side quests.** Committed outcomes outrank optional experiments; points cannot be gamed by completing low-stakes tasks.
3. **Effort ≠ execution ≠ results.** Present independent measures; do not collapse them into one opaque “productivity” number.
4. **Financial obligations before discretionary projects.** Never silently recommend spending that ignores debt and upcoming commitments.
5. **Local data is authoritative.** No AI provider or external project tracker is the canonical store for Flox-native goals, finance, scoring, skills or focus history.
6. **Existing tracker source-of-truth is respected.** Until explicitly migrated, external project records remain authoritative in their origin systems.
7. **Gemini suggests and invokes validated tools; the backend decides and writes.** No raw SQL or direct filesystem mutation by chat tools.
8. **Codex-friendly by construction.** Explicit repository structure, schema migrations, seed fixtures, tests, runbooks and agent instructions.
9. **Reversible and auditable actions.** Monetary records, scores and goal-history changes can be traced to their source and actor.
10. **The app remains useful without AI or internet.** Core views, planning, timers and local records function when Gemini is unavailable, subject to the local host being running.

---

## 2. Goals, outcomes and boundaries

### 2.1 User outcomes

| ID | Desired outcome | Verification |
|---|---|---|
| O-01 | View actual progress across four ventures | Xing/Alaigbo imported with provenance; Aqqute/Nonagon created as native projects |
| O-02 | Create, edit, pause, archive and complete life goals | Full CRUD and immutable change history |
| O-03 | Differentiate core life goals from side quests | Separate types, review flows, commitment gates and reward policies |
| O-04 | Preserve and extend existing life-scoring system | Import/configuration of previous daily/weekly/monthly data and rules |
| O-05 | Track skill development tied to goals | Skill relationships, practice ledger and evidence-based leveling |
| O-06 | Focus on daily work | Task-linked Pomodoro with durable sessions and interruptions |
| O-07 | Control the app by conversation | Chat can read, plan and safely invoke approved structured actions |
| O-08 | Understand debt and resource constraints | Debt register, due obligations, cash flow and project budgets |
| O-09 | Keep ownership and access through Codex | Local database, reproducible development environment, backups and documented APIs |

### 2.2 Initial target and non-goals

**Initial target:** one primary owner, local installation, browser/PWA access, optional future multi-device access via a secured host/VPN.

**In scope:** goals, side quests, projects, task management, connector imports, scoring, skill progression, focus, finance, chat, reviews, audit, settings, local data and engineering infrastructure.

**Not in v1:** public social network, chat between Flox users, bank transfers, automatic debt repayments, brokerage trading, paid marketplace, enterprise multi-tenancy, a native desktop application, full accounting/ERP replacement, real-time bank feeds without an authorized connector, cryptocurrency wallet custody, or arbitrary autonomous agent edits to production code.

### 2.3 Proposed launch indicators (targets, not observed metrics)

- ≥95% of source-record imports reconciled without loss or duplication on supported fixtures.
- 100% of monetary edits are attributable and reversible via compensating entries; no destructive financial record deletion.
- ≥90% success for an agreed suite of 30 representative conversational tasks, with no unauthorized writes.
- ≥99% correct goal/scoring computations against deterministic golden fixtures.
- Daily planning flow can be completed in under three minutes with a populated database.
- Focus timer records elapsed time without relying solely on an active foreground browser tab.
- Core list navigation feels immediate; performance targets defined in §19.

---

## 3. Users, roles and vocabulary

### 3.1 Role model

- **Owner (v1):** sees and controls personal records and connected projects; confirms sensitive actions.
- **Local automation service:** scoped actor for sync jobs and scheduled calculations.
- **AI agent:** untrusted planner/tool caller with declared permissions; never a privileged database role.
- **Developer/Codex:** works through repository, local dev DB and approved migration/test workflows, not the live financial ledger by default.
- **Future optional collaborators:** outside v1; schema and authorization must not accidentally expose personal finance.

### 3.2 Canonical terminology

| Term | Meaning |
|---|---|
| **Life goal** | Deliberately committed, outcome-based objective with metrics, dates and a priority |
| **Side quest** | Non-core experiment, hobby or opportunity with separate resource allocation and scoring |
| **Project** | Bounded body of work supporting one or more life goals, optionally linked to an external tracker |
| **Milestone** | Significant deliverable or checkpoint within a project |
| **Issue/task** | Executable unit of work, with state, owner, due date, estimate, priority and relations |
| **Cycle** | Weekly or multiweek planning period for selecting near-term project work |
| **Daily commitment** | Scheduled task or outcome included in the user's daily plan |
| **Focus session** | Timed work interval attributed to a task, project and optionally skill |
| **Skill practice** | Logged deliberate practice, evidence or assessment attributable to a skill |
| **Execution score** | Adherence to planned, weighted commitments |
| **Effort** | Time/attention spent, reported separately from achieved results |
| **Outcome progress** | Change in measurable goal results, supported by evidence |
| **Financial obligation** | Contractual/planned liability due, including debt installment or recurring bill |
| **Source record** | Imported entity retaining `provider`, `source_id`, `source_url`, `fetched_at` and source metadata |
| **Commitment gate** | Decision checkpoint for adding or materially expanding a core objective/project |

---

## 4. System map and relationship model

```text
Life Area ──> Life Goal ──> (Goal ↔ Project) ──> Milestone ──> Task
                │                │                    │
                ├── Metric       ├── Budget            └── Daily Commitment
                ├── Skill        ├── Financial Entries          │
                └── Reviews      └── External Tracker           └── Focus Session
                      │                                              │
                      └───────────── Scoring Engine ────────────────┘

Side Quest ──> Optional Task/Experiment ──> Separate Time & Finance Allocation

Cash Accounts + Income + Expenses + Debts + Obligations
      └── Financial Engine ──> Affordability Gate + Cash Forecast

Gemini Chat ──> Scoped Tool Router ──> Domain Services ──> Local Database
                                  └── Source Adapters (read first)

Codex ──> Repository + Tests + Schema Migrations + Local Dev Tooling
```

**Relationships are many-to-many where needed:** a project may advance multiple life goals; a skill may support multiple goals; tasks may link to multiple skills but count time only once. Every generated score references distinct source evidence IDs to prevent double counting.

---

## 5. Module 1 — Projects and external tracker integration

### 5.1 Project registry

Four launch project profiles must exist as templates, **not fake progress data**:

| Project | Initial source type | Default management mode | Notes |
|---|---|---|---|
| Xing | Existing `/tracker` route | External-authoritative | Detect whether underlying source is API, database, JSON or repo file |
| Alaigbo | Existing tracker | External-authoritative | Discover source and map status/milestone semantics |
| Aqqute | No current tracker | Flox-native | Business/operations/sales plus software/product activities |
| Nonagon | No current tracker | Flox-native | Editorial calendar, publication pipeline, growth and distribution |

No connector can be considered implemented because a project has a web page. Connector onboarding **must** discover the actual backing data or receive an export/authorized API. The path `/tracker` alone is not an integration contract.

### 5.2 Native project and issue model

- Projects: title, key, description, objective, state (`proposed`, `planned`, `active`, `paused`, `completed`, `cancelled`, `archived`), priority (`urgent`, `high`, `medium`, `low`, `none`), health (`on_track`, `at_risk`, `off_track`, `unknown`), dates, budget, projected return, owner, goal links, tags and source mode.
- Milestones: scoped to project; title, description, status, target date, progress methodology and dependent milestones.
- Tasks/issues: local key (`FLX-####` for native), source key, title, rich description, state (`backlog`, `todo`, `in_progress`, `blocked`, `in_review`, `done`, `cancelled`), priority, estimate, due date, completed date, links, labels, subissues, blocker dependencies and attachments.
- Views: inbox/triage, my work, backlog, list, Kanban board, timeline, cycles, calendar, milestones and saved filters.
- Issue controls: create, edit, link, batch action, keyboard-first quick create, quick search, command palette, history, comments/notes and filters.
- Cycles: configurable 1–4 week duration, capacity, start/end, carryover and actual throughput; do not equate closed issues with verified business outcomes.
- Goal-linked project view shows **why** work matters; per-project health and financial profile accessible without leaving the project.

### 5.3 Integration adapter contract

Each adapter implements:

```ts
interface TrackerAdapter {
  key: string;
  discover(config: ConnectionConfig): Promise<SourceCapabilities>;
  validate(config: ConnectionConfig): Promise<ValidationResult>;
  preview(config: ConnectionConfig, options?: PreviewOptions): Promise<ImportPreview>;
  readSnapshot(cursor?: string): Promise<SourceSnapshot>;
  readChanges?(cursor: string): Promise<SourceDelta>;
  pushChange?(change: AuthorizedChange): Promise<PushResult>; // optional, default off
  health(): Promise<ConnectionHealth>;
}
```

**Required import/export routes:** CSV, JSON and REST API if source supports it. A repository-backed file adapter can read explicitly configured JSON/Markdown schemas; no blind scraping of HTML. Add direct DB access only with read-only credentials and explicit schema mapping. Future GitHub issue integration is optional.

**Normalized incoming fields:** `source_system`, `source_entity_type`, `source_id`, `source_url`, `project_id`, `parent_id`, `title`, `body`, `status_original`, `status_mapped`, `priority_original`, `priority_mapped`, `start_at`, `due_at`, `completed_at`, `updated_at_source`, `imported_at`, `content_hash`, `raw_payload_ref`.

**Import workflow:** configure → test connection → show mapping and first 20 sample records → show counts/conflicts → confirm import → persist source IDs → first sync → health/status dashboard. Import must be idempotent via unique `(connection_id, entity_type, source_id)`.

**Conflict rules:** external-owned fields overwrite their Flox mirror after provenance-aware reconciliation; Flox annotations (goal links, personal priority, budgets, notes, personal schedule) remain local; local attempted edit to read-only field is blocked or staged as an approval-required change request. Source deletion becomes tombstone/archived mapping, not silent historical deletion.

**Sync:** manual sync required; configurable periodic sync when local service running (default suggested 15 minutes, changeable). Store cursor, sync job history, failures, last success, record count, mapping version and health. Recover from partial failures transactionally, paginate, retry with bounded backoff, and expose stale-data warnings. Source connections must not write by default. Two-way sync is opt-in per connection and per mutation type after an approval flow.

### 5.4 Native templates

**Aqqute starter workflows:** leads → qualified → proposal → negotiating → won/lost; delivery pipeline; training cohort planning; marketing campaigns; collections/receivables. Templates are editable and optional.

**Nonagon starter workflows:** idea → research → outline → writing → fact-check → design → scheduled → published → repurposed; publication dates and content performance. Analytics fields accept manual evidence and future authorized imports; no fabricated metrics.

### 5.5 Acceptance tests

- Importing the same snapshot three times creates exactly one mirrored record per source ID.
- A change in external task status updates its mirror without removing Flox-specific goal links or annotations.
- Import mapping preview and rollback are available before/after a sync error.
- A disconnected source shows its last verified sync timestamp and never displays an invented current state.
- Search, list, board, cycle, filter and milestone views operate on both native and mirrored records.

---

## 6. Module 2 — Life goals, side quests and commitment governance

### 6.1 Life goal record

Fields: title, why/purpose, life area, description, priority, owner, status (`draft`, `committed`, `active`, `paused`, `achieved`, `abandoned`, `archived`), start/target dates, metric type (`numeric`, `currency`, `percentage`, `binary`, `milestone`, `qualitative`), baseline, target, unit, latest verified value, evidence, confidence, goal weight, linked projects, linked skills, dependencies, review cadence, projected time/cost and notes.

Capabilities: create/edit; adjust target with versioning; roll up evidence; pause/resume; outcome updates; progress history; periodic review; migrate/archive; distinguish target updates from actual performance. Life goals should not automatically derive success from issue completion unless the goal metric specifically uses project delivery.

### 6.2 Side quest record

Fields: title, motivation, experiment hypothesis, optional success criterion, maximum time allocation, spending cap, status (`idea`, `approved`, `active`, `paused`, `promoted`, `completed`, `dropped`), optional due date, learning notes, linked task/project and evaluation date. No requirement to justify every hobby with revenue.

Side quests appear in separate views with a **separate points bucket** and cannot silently consume life-goal scoring weights. Time and cost must be visible. Promote to a committed life goal using a confirmation form that records displaced commitment(s) and new expected resources.

### 6.3 Commitment gate

Required for: promoting a side quest, committing a new core goal, approving a material new project, or exceeding a configurable project's spending/time threshold.

Four gate dimensions:

1. **Time:** available focus hours versus current planned hours.
2. **Money:** current free cash, mandatory due obligations, approved project spend and worst-case shortfall.
3. **Priority:** explicitly nominate what is reduced, delayed or delegated.
4. **Evidence:** reason, user conviction, market/customer evidence where relevant, assumptions and decision date.

The gate presents `Proceed`, `Proceed with warning`, `Defer`, or `Keep as side quest`. It advises; owner may explicitly override, with rationale recorded. Never make mental-health-style guilt judgments or block ordinary essential personal tasks.

### 6.4 Acceptance tests

- Editing a life-goal target creates a version and does not rewrite historic scores.
- Side-quest task completion cannot increase core life-goal score unless independently linked and approved as core work.
- Gate flags insufficient funds using financial rules; user override is recorded but not silently accepted.
- Archived goals preserve completion history and links.

---

## 7. Module 3 — Life scoring, progress and reviews

### 7.1 Migration principle

**The pre-existing life tracker and its rules are not supplied yet.** Flox must include import tools and a rules editor to reconstruct the owner's actual original scoring system. The scoring algorithm below is an **initial default proposal**, not a replacement claimed to be the original. A migrated rule profile must be validated against sample historical days before it is activated.

### 7.2 Three independent quantities

- **Effort metrics:** focused minutes, planned hours, task effort, practice sessions; raw facts, not performance conclusions.
- **Execution score:** percentage of weighted commitments completed for a period, using frozen plans and an explicit schedule-adjustment policy.
- **Outcome progress:** verified movement in target metrics (e.g., collected revenue, debt balance reduction, product release, competency assessment). Never infer actual business results solely from work hours or story points.

### 7.3 Suggested configurable scoring profile (v1 default)

For each day, at planning cutoff, freeze eligible daily commitments with weights `w_i` (positive) and approved completion credit `c_i` between 0 and 1:

`Daily Execution Score = 100 × Σ(w_i × c_i) / Σ(w_i)`

- If there are **no planned eligible commitments**, record `unscored`, not 0 or 100.
- `c_i` defaults to 1 only when accepted completion evidence exists, otherwise 0. Partial credit disabled by default; if enabled, require a published rubric for milestones.
- Default weighting proposal: primary daily commitment = 5, each secondary = 3, additional preplanned commitment = 1; owner can modify.
- Tasks added during the day require an explicit `add_to_plan` action and reason. After-the-fact task creation does not retroactively improve the denominator.
- Late completion is attributed to the completion date for activity and to the original plan according to a versioned late-work rule; no double scoring.
- Reschedules after cutoff retain an audit trail and an adjustment flag. Exceptional relief days may be `excluded` from comparisons with reason; never silently change history.
- Side-quest bonus, if enabled, is recorded as a **separate 0–10 quest activity score**, never added to core daily score.

**Weekly score:** `100 × (sum of weighted earned credits for eligible weekly commitments) / (sum of eligible planned weights)`; show daily average separately.  
**Monthly score:** same period-weighted method across the month. This avoids treating a lightly planned day as equivalent to a heavily planned day. Report both weighted and simple daily averages for transparency.

**Outcome dashboard:** independent goal metrics, baseline/target/current/verified time; track slope and confidence, not a fabricated composite percent for heterogeneous goals.

### 7.4 Rule and evidence integrity

- Store `scoring_policy_version`, period cutoff, timezone, plan snapshot, inputs, computed result, explanation, generated timestamp and immutable score-event IDs.
- Recompute history only as an explicit backfill with before/after preview; preserve older version snapshots.
- Score updates must be deterministic and idempotent.
- Timezone default: **Africa/Lagos (WAT)**; configurable for travel and daylight changes elsewhere. Persist timestamps in UTC and period dates in user timezone.
- Imported historical scores retain original values and labels; if rules are unknown, label them `legacy_unverified`, not recomputed.

### 7.5 Reviews

- **Daily closeout:** planned vs completed, effort, blockers, score and one adjustment for tomorrow.
- **Weekly review:** execution consistency, goal movement, skill practice, time allocation, debt/payment changes, project momentum, neglected priorities.
- **Monthly review:** outcomes vs baseline, capacity, spending against plans, side-quest distraction cost, goal renewal or retirement, next commitments.
- AI narrative must cite actual record links/data and acknowledge stale or missing syncs.

### 7.6 Acceptance tests

- Golden fixtures cover no-task days, paused goals, cutoff changes, late tasks, partial credit, changed scoring rules, imported legacy scores and crossing midnight.
- Adding an unplanned easy task after the planning cutoff never boosts core score without approved plan revision.
- An imported milestone and a local alias cannot earn duplicate completion credit for the same source event.

---

## 8. Module 4 — Skills and mastery progression

### 8.1 Skill model

Skill fields: title, category, why, linked life goals/projects, starting level, current verified competency, target level, baseline assessment, practice plan, evidence types, XP ledger, confidence, last practice, review dates and evaluation notes.

### 8.2 Proposed progression engine

Skills earn practice XP through credible logged activity, but **XP and competence are different**:

- Time-based XP: default 1 XP per 10 *verified* minutes of focused practice (configurable); daily capped at 12 XP/skill unless explicit exception.
- Applied-work XP: rubric-based 5–25 XP for concrete deliverable with evidence; do not award automatically from unverified chat claims.
- Assessment XP: rubric-based 10–50 XP with a recorded result/evidence artifact.
- No duplicate XP: a focus session may be allocated across multiple skills only if time is partitioned; total allocated minutes cannot exceed session time.
- Mastery levels (`Exploring`, `Developing`, `Practicing`, `Proficient`, `Advanced`, `Expert`) require **competency evidence and/or assessment thresholds**, not just accumulated XP.
- User can adjust the default XP formula with a versioned policy; never alter historical XP silently.

### 8.3 User workflows and acceptance

Create skill → link to goal → define learning practice and assessment → start task-linked focus → log evidence → see XP/effort → periodically assess mastery. If a goal changes or is archived, preserve skill history. A single learning task may support more than one goal, but contribution should be transparent.

---

## 9. Module 5 — Daily planning and task execution

### 9.1 Today model

Primary home flow: **Review state → Choose Big Three → Confirm schedule → Focus → Close out.**

- One primary daily commitment and up to two supporting commitments, with overrides allowed and explicitly displayed.
- Pull tasks from all projects and goals; show source sync state and dependencies.
- Priority suggestions consider hard deadlines, goal importance, financial urgency, blockers, available time and freshness of evidence.
- Separate `must_do`, `should_do`, `could_do` and side-quest timebox.
- Provide drag reorder, keyboard entry, start timer, defer, delegate, mark blocked, document outcome and quick replan.
- Scheduled time blocks are optional; support realistic capacity and buffers. Imported external tasks are not automatically scheduled without user approval.
- Daily plan is versioned; commitments must have stable IDs and expected effort.

### 9.2 Prioritization guidance (transparent, not an invisible AI score)

Recommended ranking factors shown as human-readable reasons: obligation due imminently, committed goal importance, source project blocker status, impact evidence, effort/capacity, available funds and due-date risk. The recommendation is **not an irreversible assignment**; show “why this task” and allow reprioritization.

### 9.3 Acceptance tests

- Today aggregates tasks without duplicate mirrors.
- A task without source freshness is labeled stale.
- Changing the plan after cutoff records the reason and maintains a prior snapshot.
- Finishing a task does not create a verified goal outcome unless the required evidence exists.

---

## 10. Module 6 — Pomodoro and focus engine

### 10.1 Timer behavior

- Presets: 25/5, 45/10, 60/15 minutes; custom values; long break after user-configurable number of focus blocks.
- Start, pause, resume, stop, skip break, extend, end early, mark interrupted and mark completed.
- Link session to task, project, daily commitment and optional skill allocation.
- Store start timestamp, intended duration, pause spans, actual active milliseconds, interruption reason, session status and completion source.
- Use monotonic clock where available for active rendering, but reconcile from persisted timestamps on refresh/reopen; **do not treat browser `setInterval` counts as authoritative elapsed time**.
- Session-state persistence, browser notification permissions opt-in, optional audio/haptics respecting system accessibility preferences.
- Detect overlap and prevent double-counting active focus across simultaneous sessions.
- On offline browser/host connection, preserve local client checkpoint and reconcile through idempotent session events when host reconnects.

### 10.2 Reports

By day, week, month, project, goal and skill: actual focused minutes, planned versus actual focus, interruption rate, session completions, rest compliance (optional, not moralized).

### 10.3 Acceptance tests

- Reload or background tab does not extend or shorten timer incorrectly.
- Pause time never counts as focused time; cancelled sessions retain data but do not count as completed.
- Linking the same session to a task and skill does not double-count minutes in global totals.

---

## 11. Module 7 — Conversational intelligence

### 11.1 Interaction promise

The conversation is Flox's **primary navigation and action surface**, but every core feature must remain operable without chat. Desktop can display a persistent AI sidecar; mobile prioritizes a full-screen conversational home. Conversations are persistent, searchable and scoped by context (Today, Finances, Goals, Project, Skill or General).

### 11.2 Required intent categories

1. **Query:** “What is actually completed in Xing?”
2. **Planning:** “Build today's Big Three from my active goals.”
3. **Project action:** “Move the second task to tomorrow.”
4. **Goals:** “Make this a side quest, not a life goal.”
5. **Focus:** “Start a 45-minute sprint on the first task.”
6. **Skills:** “Record 30 minutes of NDT study against the appropriate skill.”
7. **Finance:** “What payments fall due before next Friday?”
8. **Advisory:** “Can I afford this ₦150,000 project expense?”
9. **Review:** “Why was last week weaker than the previous week?”
10. **System:** “When did Alaigbo last sync? What failed?”

### 11.3 Structured tool contract

Gemini may emit **only** tool calls exposed by Flox's server-side typed tool registry. Minimum tools:

| Read tools | Write/command tools |
|---|---|
| `get_today_plan` | `create_task`, `update_task`, `reschedule_task` |
| `list_goals`, `get_goal_progress` | `create_goal`, `update_goal`, `change_goal_status` |
| `list_projects`, `get_project_health` | `create_side_quest`, `promote_side_quest` |
| `get_tracker_sync_status` | `start_focus_session`, `pause_focus_session`, `finish_focus_session` |
| `get_financial_snapshot` | `record_transaction`, `record_debt_payment`, `add_obligation` |
| `list_due_obligations` | `log_skill_practice`, `attach_skill_evidence` |
| `get_score_explanation` | `update_daily_plan`, `request_source_writeback`, `run_sync` |
| `get_skill_progress` | `create_project`, `add_project_budget`, `run_commitment_gate` |

Tool actions must have JSON Schema/Zod validation, typed arguments, owner scope, idempotency keys, authorization policy, read/write classification, audit context, undo strategy and explicit result with canonical object references. AI responses link back to affected records.

### 11.4 Approval tiers

- **Tier 0 — Read:** list/query/summarize; may run without confirmation.
- **Tier 1 — Low-impact reversible writes:** add note, draft task, tag item; optional preauthorized user setting.
- **Tier 2 — Plan or status changes:** reschedule, complete, change goal priority, award verified XP; display confirmation or enabled scoped approval policy.
- **Tier 3 — Financial and destructive/high-impact:** record or modify money, delete/archive in bulk, write back to external trackers, override commitment gate, change scoring policy, change integrations, export sensitive data; require explicit user confirmation each time (or stricter policy).
- **Never allowed by chat:** arbitrary SQL, shell commands, unrestricted file writes, unattended payments, changing access controls, sending secrets to provider.

AI prompts and imported tracker text are untrusted inputs. Server permissions are the authority. Confirmations show **exact fields, before/after values, scope and source**; rejected actions have no side effects.

### 11.5 Context grounding and explainability

- Assemble relevant records server-side with provenance, timestamps and field visibility, without dumping the full database into model context.
- Financial records sent to remote AI only as needed; offer privacy modes (`full local UI`, `minimized numeric summary`, `masked creditor names`).
- Source-derived claims include click-through record references and **last verified sync time**.
- Separate facts, estimates and proposed actions explicitly.
- If Gemini times out, display retry and offer conventional UI flows; never mark writes complete before backend confirmation.
- Persist conversation threads, messages, tool call requests, approvals and result references locally; optional disable chat-history retention.
- Conversation summaries/cache are non-authoritative and rebuildable.

### 11.6 Acceptance tests

- Prompt injection inside imported issue descriptions cannot trigger unauthorized writes or reveal secrets.
- “Move task to tomorrow” acts only on the clearly referenced task or asks which task if ambiguous; shows updated schedule after backend response.
- “I have ₦300,000” does **not** change actual cash balance unless user explicitly records a transaction/correction.
- With Gemini unavailable, all manual workflows and local scoring remain operational.

### 11.7 Chat & Notes workspace

The Chat & Notes workspace provides independent persistent chat threads and three note types: General, Idea, and Diary. Ideas remain notes until the owner deliberately converts one into an existing project. Side quests use `os_projects.commitment_type='side_quest'`; they are not a second project store. Opportunity conversion remains unavailable until a real opportunity service is integrated.

Diary records are private by default. They are excluded from normal chat context and default search. The owner must explicitly choose a diary entry to share with Gemini; only that entry is sent, and the resulting thread is linked back to it. Notes support explicit save, edit, pin, archive, delete, search, source-thread links, project links, and reminders.

Reminders are independent scheduled records with an IANA timezone, optional linked entity, snooze, reschedule, completion, cancellation, and durable notification delivery through the shared worker. They never create tasks implicitly. Gemini responses are configured for up to 5,000 output tokens; the UI must disclose `MAX_TOKENS` responses as potentially incomplete and retain a retry path for provider errors.

Gemini may propose `create_note` and `create_reminder` function calls. Proposals are stored with the assistant message and must be explicitly confirmed or dismissed by the owner; validate arguments and ownership on the server, and never treat model output as authorization. Chat responses stream through Gemini SSE and are persisted after the stream completes. The owner can request a thread summary, review/edit it in the note editor, and save it as a note linked to its source conversation; generating a summary explicitly sends that selected thread to Gemini, including a diary-linked thread only after owner confirmation.

---

## 12. Module 8 — Finance and debt command centre

### 12.1 Finance scope and separation

Support separate **Personal** and **Business** books, with optional project and entity tags. Do not merge business revenue into personal disposable funds without an actual owner draw/transfer. Each book has accounts, transactions, obligations, budgets, debts and forecasts. Financial dashboard may aggregate with clear entity labels; double-entry across entities must remain reconcilable.

### 12.2 Required financial objects

| Object | Required information |
|---|---|
| Account | Book, name, type (`cash`, `bank`, `wallet`, `receivable`, `payable`, other), currency, opening balance, reconciliation timestamp |
| Transaction | Date, amount in minor units, currency, direction/entry, category, book, account(s), counterparty, project, memo, evidence, import ref, status |
| Transfer | Both accounts, FX conversion if applicable, transaction group ID, fees; preserve conservation and audit |
| Debt | Creditor, debtor/book, initial/current balance, currency, interest regime and rate (or `unknown`), payment schedule, due dates, collateral notes, grace/default status, source |
| Debt payment | Principal applied, interest applied, fees, payment date, linked cash transaction and debt |
| Obligation | Amount or estimate, currency, category, payee, due date, recurring rule, importance, settlement status and evidence |
| Income stream | Source, expected vs collected, frequency, confidence, book, related receivable |
| Budget | Scope (personal/project/category), approved total, period, committed, actual, remaining, approval/override history |
| Financial target | Debt payoff, cash buffer, savings, earnings, investment reserve with baseline and current evidence |
| FX rate | Currency pair, effective time, rate and provenance; historical conversions use snapshot, not latest rate |

**Currency:** NGN first, also support USD and other ISO 4217 currencies. Store amounts as **integer minor units or exact decimal**, never binary floating-point. All comparisons are currency-aware, with exchange-rate availability and source displayed. Do not combine multi-currency amounts when rate is unknown.

### 12.3 Dashboard measures

- **Available cash:** reconciled liquid balances excluding restricted amounts, as of explicit timestamp.
- **Outstanding debt:** verified unpaid principal + separately disclosed accrued interest/fees, grouped by creditor/currency.
- **Next 7/30/60/90-day obligations:** scheduled mandatory dues, showing paid/overdue/uncertain entries.
- **Free cash (projection):** available cash + conservatively expected cleared receipts − mandatory obligations − committed expenses − chosen reserve; display formula and scenario inputs.
- **Project affordability:** available approved budget vs estimated/committed/paid expenditure and downside exposure; distinguish expected sales from cash collected.
- **Monthly net cash flow:** actual inflows minus outflows, not equivalent to profit.

**Never** use a simple sum of all debts across mixed currencies without an explicit FX basis; **never** count unrealized projected revenue as available liquidity.

### 12.4 Debt planning

- Debt register with statement reconciliation and balance-history graph.
- Schedule upcoming minimum payments, fees and APR calculations where loan terms are complete.
- Strategy comparison: avalanche, snowball and user-defined priorities; scenarios must respect minimum dues and cash buffer.
- Show projected payoff dates as **estimates under stated assumptions**; if interest terms are unknown, show a no-interest illustrative model clearly labeled or request data.
- Allow manual recorded payments; do not initiate external payments.
- Alerts: payment approaching, overdue, insufficient projected cash, duplicate obligation, budget exceeded.

### 12.5 Personal vs venture funding

A project has approved budget, spend request queue, actual spending, planned obligations, potential sources of funding and expected cash inflows. Side quests have separate caps. A resource gate surfaces opportunity cost and prioritized debts but never automatically blocks essential living costs or forces debt advice as personalized financial instruction.

### 12.6 Data integrity and controls

- Financial posting is append-only at ledger-event level; editing a posted entry creates correction/reversal plus replacement, retaining history.
- Unposted drafts may be edited. Reconciliation and source import deduplicate by stable ID/fingerprint plus user review.
- Required validation: nonnegative principal, date consistency, payment total, currency matching, no accidental account overdraft claims; negative cash balance allowed only when account policy permits and clearly shown.
- Encryption at rest where practical (OS full-disk encryption plus protected backup), secrets excluded from repository, masked identifiers in logs, database backup encryption, session lock.
- AI-generated financial projections cannot claim guaranteed returns or silently auto-record.

### 12.7 Acceptance tests

- Transfer between two personal accounts changes combined liquid position only by fees/FX effects.
- An installment recorded as paid reduces outstanding due obligation but cannot reduce debt principal twice.
- A business receivable does not increase personal cash before a recorded receipt and legitimate transfer.
- Underfunded new side quest raises a warning using due obligations and reserve rules.
- Editing a posted transaction creates an auditable correction chain.

---

## 13. Module 9 — Local-first architecture and Codex backbone

### 13.1 Engineering stack (preferred baseline)

| Layer | Recommendation | Rationale |
|---|---|---|
| Application | TypeScript + React with Next.js (supported stable release at build time) | Rich client UX and local Node server |
| UI | Tailwind CSS + accessible headless primitives, custom Flox components | Precise design tokens, keyboard interaction |
| Database | SQLite in WAL mode with foreign keys | Simple, durable private single-owner local store |
| ORM/schema | Drizzle ORM + explicit SQL migrations (or equivalently tested migration system) | Typed persistence and reviewable schema |
| Validation | Zod and server-side domain validation | Stable AI/API mutation contracts |
| Background tasks | Local bounded job runner persisted in DB | Syncs, rollups, reminders; survives restart |
| AI | Gemini adapter through server; provider abstraction | Model-swappable and secret-preserving |
| Testing | Unit + integration + Playwright E2E | Deterministic calculations and workflows |
| Packaging | Docker Compose optional; direct Node setup mandatory | Works on current desktop dev environment |
| Offline | PWA cached shell + local client operation queue for limited commands | Resilience without pretending remote sync is available |

The database resides on the **local host running Flox**. A phone/PWA cannot access it when that machine is off or unreachable. Remote access later requires a private secured endpoint, VPN or deliberate encrypted synchronization architecture; installing the PWA alone does not make a local host available anywhere.

### 13.2 Database ownership

Flox's local database is canonical for Flox-native records. Imported source mirrors store provenance, source payload fingerprints and synchronized field history. `src/server/repositories` is the only ordinary read/write path; access from AI tool implementations passes through domain services.

**Dev vs real data:** `data/flox.dev.sqlite` for Codex experiments and tests; `data/flox.sqlite` for actual personal data. Codex should have development DB access by default, not automatic write access to production finances. Any migration touching the real DB needs backup and user authorization.

### 13.3 Proposed repository layout

```text
flox/
├── app/
│   ├── (auth)/
│   ├── (workspace)/
│   │   ├── today/             # Home and daily planning
│   │   ├── chat/              # Conversational interface
│   │   ├── goals/             # Life goals and side quests
│   │   ├── projects/          # Linear-inspired project tools
│   │   ├── skills/
│   │   ├── focus/
│   │   ├── finance/
│   │   ├── reviews/
│   │   └── settings/
│   └── api/
├── src/
│   ├── components/            # Design system, task rows, chat, command menu
│   ├── features/              # UI per module
│   ├── server/
│   │   ├── auth/
│   │   ├── ai/                # Gemini + typed tool registry
│   │   ├── domain/            # Goal, task, score, finance, skill logic
│   │   ├── integrations/      # Xing/Alaigbo/import adapters
│   │   ├── jobs/
│   │   ├── repositories/
│   │   └── audit/
│   ├── lib/
│   └── styles/
├── db/
│   ├── schema/
│   ├── migrations/
│   └── fixtures/
├── data/                       # gitignored: sqlite, uploads, backups
├── docs/
│   ├── architecture.md
│   ├── database.md
│   ├── connectors.md
│   ├── scoring-policy.md
│   ├── security.md
│   └── runbooks/
├── tests/
│   ├── unit/
│   ├── integration/
│   ├── e2e/
│   └── golden/
├── scripts/
├── AGENTS.md                   # Codex rules and workflows
├── .env.example
├── prd.md
├── design.md
└── README.md
```

### 13.4 Security model

- Single-owner session authentication, session timeout/lock, secure cookies and CSRF protections for state changes.
- Default bind to `127.0.0.1` locally; never expose to public internet by default.
- API keys in environment/OS secret storage; do not persist plaintext keys in SQLite or upload them to Gemini.
- Financial data classified sensitive; selective provider context, encrypted backups, private logs and no production PII in seed fixtures.
- Server scopes every resource to owner/book; deny by default on ambiguous AI write.
- No direct SQL endpoints, arbitrary path access, code execution or open-ended external HTTP proxies available to chat.
- Imports treat all description/markdown text as untrusted; sanitize rendered content, guard against prompt injection and malicious attachment links.
- Explicit export and restore for local data ownership; verify backup restore against a throwaway DB regularly.

### 13.5 Background jobs and offline behavior

Use persisted jobs with idempotency and retries. Types: connector polling, score materialization, forecast recompute, due-obligation notifications, backups and review preparation. Job execution depends on an active local host. If host is off, run catch-up on startup with duplicate prevention and a user-visible missed-job report. Avoid telling the user a job completed if it was never executed.

---

## 14. Canonical data model and schema requirements

All first-class entities have `id` (UUID/ULID), `created_at`, `updated_at`, `archived_at` where relevant, `owner_id`, optimistic `version`, and actor/audit references. Do **not** delete and recreate records as an update. Prefer relational tables for domain queries and JSON only for flexible third-party payloads or validated optional metadata.

### 14.1 Core tables (minimum design contract)

| Table | Key columns and constraints |
|---|---|
| `users` | `id`, `display_name`, `timezone`, `currency_preference`, `created_at` |
| `sessions` | `id`, `user_id`, `hashed_token`, `expires_at`, `revoked_at` |
| `life_areas` | `id`, `owner_id`, `name`, `sort_order` |
| `goals` | `id`, `owner_id`, `life_area_id`, `goal_type`, `title`, `status`, `priority`, `weight`, `start_date`, `target_date`, `current_version_id` |
| `goal_versions` | `id`, `goal_id`, `version_no`, `target_definition_json`, `reason`, `effective_at`, `actor_id` |
| `goal_metrics` | `id`, `goal_id`, `metric_type`, `unit`, `baseline_decimal`, `target_decimal`, `direction`, `required_evidence_type` |
| `goal_metric_observations` | `id`, `metric_id`, `observed_at`, `value_decimal`, `evidence_id`, `verified`, `source_id` |
| `side_quests` | `id`, `owner_id`, `title`, `status`, `hypothesis`, `time_cap_minutes`, `spend_cap_minor`, `currency`, `review_at`, `promoted_goal_id` |
| `projects` | `id`, `owner_id`, `key`, `title`, `status`, `health`, `source_mode`, `start_date`, `target_date`, `budget_id` |
| `goal_project_links` | unique `(goal_id, project_id)`, contribution note, optionally weighting; deletion soft/audited |
| `project_milestones` | `id`, `project_id`, `title`, `status`, `target_date`, `sort_order`, `source_record_id` |
| `tasks` | `id`, `project_id`, `milestone_id`, `parent_task_id`, `title`, `body`, `status`, `priority`, `estimate_minutes`, `due_at`, `completed_at`, `source_record_id`, `version` |
| `task_dependencies` | unique `(task_id, blocker_task_id)` and no self-reference; detect cycles |
| `task_labels`, `task_label_links` | tag catalog and many-to-many relation |
| `task_events` | immutable history: `task_id`, `event_type`, `old_json`, `new_json`, `actor`, `at` |
| `cycles`, `cycle_tasks` | cycle window, scope, unique cycle/task relation, carryover info |
| `saved_views` | name, scope, `filters_json` (validated schema), sort, layout, owner |
| `daily_plans` | `id`, `owner_id`, `local_date`, `timezone`, `status`, `cutoff_at`, `current_version` and unique owner/date |
| `daily_plan_versions` | `id`, `daily_plan_id`, `version_no`, `frozen_at`, `reason`, `snapshot_json` |
| `daily_commitments` | `id`, `plan_version_id`, `task_id`, `rank`, `weight_decimal`, `planned_minutes`, `credit_policy_id` |
| `score_policies` | `id`, `owner_id`, `version_no`, `effective_from`, validated policy and side-quest rules |
| `score_events` | immutable event IDs linking commitment, evidence and earning rule; idempotent uniqueness |
| `score_snapshots` | `id`, `owner_id`, `period_type`, `period_start`, `period_end`, `policy_version`, `earned`, `eligible`, `score`, `calculated_at`, `input_hash` |
| `skills` | `id`, `owner_id`, `name`, `category`, `mastery_level`, `target_level`, `evidence_rule_id` |
| `skill_goal_links` | unique `(skill_id, goal_id)` |
| `focus_sessions` | `id`, `owner_id`, `task_id`, `status`, `started_at`, `ended_at`, `target_ms`, `active_ms`, `client_request_id` unique |
| `focus_pause_spans` | `id`, `session_id`, `paused_at`, `resumed_at`, reason |
| `focus_skill_allocations` | `session_id`, `skill_id`, `allocated_ms`, with service-level sum ≤ actual active_ms |
| `skill_events` | `id`, `skill_id`, `kind`, `xp_awarded`, `minutes`, `evidence_id`, `source_session_id`, `policy_version`, `at` |
| `skill_assessments` | `id`, `skill_id`, `level_before`, `level_after`, `rubric_json`, `evidence_id`, `assessed_at` |
| `connections` | `id`, `owner_id`, `provider`, `connection_type`, `config_ref`, `mapping_version`, `sync_mode`, `last_success_at`, `status` |
| `source_records` | `id`, `connection_id`, `entity_type`, `source_id`, `source_key`, `source_updated_at`, `hash`, `raw_json`, unique `(connection_id, entity_type, source_id)` |
| `source_entity_links` | `source_record_id`, `local_entity_type`, `local_entity_id`, `ownership_json` |
| `sync_jobs` | `id`, `connection_id`, `cursor_in`, `cursor_out`, `status`, `started_at`, `finished_at`, counts, error |
| `chat_threads` | `id`, `owner_id`, `context_type`, `context_id`, `title`, `created_at` |
| `chat_messages` | `id`, `thread_id`, `role`, `content`, `model`, `created_at`, `tool_status`, token/cost metadata (optional) |
| `ai_action_requests` | `id`, `message_id`, `tool_name`, `arguments_json`, `permission_tier`, `status`, `idempotency_key`, `preview_json` |
| `action_approvals` | `id`, `action_request_id`, `decision`, `approved_by`, `approved_at`, `reason` |
| `financial_books` | `id`, `owner_id`, `book_type`, `name`, `base_currency`, `settings_json` |
| `financial_accounts` | `id`, `book_id`, `type`, `currency`, `name`, `opening_balance_minor`, `restricted_minor`, `last_reconciled_at` |
| `ledger_transactions` | `id`, `book_id`, `occurred_at`, `posted_at`, `status`, `description`, `external_ref`, `reversal_of_id`, `source` |
| `ledger_entries` | `id`, `transaction_id`, `account_id`, `amount_minor` **signed**; enforce balancing within same currency/FX bridging treatment |
| `debts` | `id`, `book_id`, `creditor`, `currency`, `original_principal_minor`, `rate_type`, `apr_decimal`, `balance_source`, `due_rule`, `status` |
| `debt_events` | `id`, `debt_id`, `kind`, `principal_minor`, `interest_minor`, `fees_minor`, `ledger_transaction_id`, `effective_at` |
| `obligations` | `id`, `book_id`, `debt_id`, `description`, `amount_minor`, `currency`, `due_at`, `recurrence_rule`, `priority`, `status`, `fulfilled_by_id` |
| `budgets` | `id`, `book_id`, `project_id`, `side_quest_id`, `period_start`, `period_end`, `approved_minor`, `currency`, `policy` |
| `budget_commitments` | `id`, `budget_id`, `amount_minor`, `currency`, `status`, `approved_at`, `actual_transaction_id` |
| `income_forecasts` | `id`, `book_id`, `amount_minor`, `currency`, `probability`, `expected_at`, `source_id`, `received_transaction_id` |
| `fx_rates` | `id`, `base_currency`, `quote_currency`, `rate_decimal`, `effective_at`, `provider`, `recorded_at` |
| `financial_forecasts` | `id`, `book_id`, `horizon`, `assumptions_json`, `generated_at`, `snapshot_json` |
| `evidence` | `id`, `owner_id`, `type`, `uri_or_path`, `sha256`, `source`, `created_at`, `verified_at`, `verification_method` |
| `notifications` | `id`, `owner_id`, `kind`, `scheduled_for`, `delivered_at`, `status`, `related_entity_id` |
| `audit_events` | immutable `id`, `actor_type`, `actor_id`, `object_type`, `object_id`, `operation`, `before_hash`, `after_hash`, `at`, `request_id` |
| `jobs` | `id`, `kind`, `payload_json`, `status`, `run_after`, `attempts`, `idempotency_key`, `last_error` |

**Important ledger note:** in double-entry mode financial accounts include asset, liability, income and expense ledgers. Postings must balance in the same currency or use explicit FX clearing accounts and fees. `financial_accounts.type` must permit all required ledger account classes, not just visible cash/bank accounts. If the first release uses a simpler cash-ledger UI, still design migrations and posting services to support proper reconciliations.

### 14.2 Invariants and indexing

- Foreign keys enabled on every SQLite connection; `CHECK` for valid enums or reference tables; `NOT NULL` for required fields.
- Soft archival for goals/tasks/projects; preserve referenced historical records.
- Unique native keys by workspace and unique remote IDs by connection and type.
- Index tasks on `(project_id,status,due_at)`, goals `(owner_id,status,target_date)`, daily plans `(owner_id,local_date)`, ledger entries `(account_id)`, obligations `(book_id,due_at,status)`, source records `(connection_id,source_id)` and jobs `(status,run_after)`.
- `active_ms` and XP allocations cannot be negative; FX rates must be positive; finance amount precision must not truncate.
- Every mutation event includes `correlation_id` for tracing a user/chat/source action across the system.
- Backup/restore supports SQLite WAL consistency (online backup API or safe checkpoint), and schema version checks before reopening.

### 14.3 Migration and seed policy

- Migrations sequential, checked into Git and run with clear version and reversible backup instructions.
- No production seeding with invented scores, debts, project statuses or income. Use **synthetic fixtures only in development**.
- Onboarding imports CSV/JSON exports of existing scores/goals/debts and tracker data, with field mapping, dry-run, duplicate preview and import report.
- Each import has an `import_batch_id` and optional rollback support for non-posted records. Financial posted imports require compensating reversal, not deletion.

---

## 15. API and backend contract

Suggested REST-style local endpoints. Exact framework routing may differ, but contracts, response semantics and permissions must remain stable. Auth required except local setup/unlock endpoints.

| Route / action | Method | Purpose |
|---|---|---|
| `/api/today` | GET | Return plan, Big Three, score snapshot, focus summary, overdue flags |
| `/api/today/plan` | PUT | Versioned edit to daily plan; optimistic concurrency token |
| `/api/goals` | GET/POST | List/filter, create goal |
| `/api/goals/:id` | GET/PATCH | Read/edit with version |
| `/api/goals/:id/observations` | POST | Add verified metric observation |
| `/api/side-quests` | GET/POST | List/create, enforce separate type |
| `/api/side-quests/:id/promote` | POST | Run commitment gate then approved promotion |
| `/api/projects` | GET/POST | List/create projects and source health |
| `/api/projects/:id/tasks` | GET/POST | List/create project tasks |
| `/api/tasks/:id` | GET/PATCH | Task details and state with provenance-aware policy |
| `/api/cycles` | GET/POST | Cycle views and creation |
| `/api/connections` | GET/POST | Connector registry, permissions and health |
| `/api/connections/:id/preview` | POST | Discovery and import mapping dry-run |
| `/api/connections/:id/sync` | POST | Start idempotent sync job |
| `/api/scoring/period` | GET | Score + evidence/explanation for selected period |
| `/api/scoring/policies` | GET/POST | Versioned policy configuration with preview |
| `/api/skills` | GET/POST | Skill registry |
| `/api/skills/:id/events` | GET/POST | XP/practice/evidence ledger |
| `/api/focus/sessions` | GET/POST | Start/list focus sessions |
| `/api/focus/sessions/:id/events` | POST | Pause/resume/finish via idempotent state machine |
| `/api/finance/summary` | GET | Book-scoped liquidity, debt, obligations, forecast |
| `/api/finance/accounts` | GET/POST | Account setup and balances |
| `/api/finance/transactions` | GET/POST | Draft/post financial transaction through ledger service |
| `/api/finance/debts` | GET/POST | Debt registry |
| `/api/finance/debts/:id/payments` | POST | Record principal/interest/fee payment |
| `/api/finance/obligations` | GET/POST | Upcoming dues and updates |
| `/api/finance/budgets` | GET/POST | Approve/inspect budgets and commitments |
| `/api/finance/forecast` | POST | Produce explicit-assumption forecast without mutation |
| `/api/chat/threads` | GET/POST | Conversations |
| `/api/chat/threads/:id/messages` | GET/POST | Message send/stream and grounding references |
| `/api/ai/actions/:id/decision` | POST | Approve/reject exact requested operation |
| `/api/reviews/:period` | GET | Daily/weekly/monthly report backed by records |
| `/api/export` | POST | Owner-approved scoped export |
| `/api/backup` | POST | Local encrypted backup and verification |
| `/api/health` | GET | Local runtime and migrations (do not expose secrets) |

### 15.1 API conventions

- JSON error envelope `{ code, message, details?, correlationId }` and stable status codes.
- Pagination cursor for large lists, server-side query parsing for filters, stable sort and ISO date strings.
- POST/PATCH mutations require request ID and/or idempotency key where repetition could duplicate financial or focus events.
- Optimistic concurrency for editing `version` fields. Conflict response includes current server state and selectable retry path.
- Query outputs include `data_as_of` and `source_freshness` where imported records are involved.
- Generated calculations include formula/rule version and evidence references.
- Financial write tools have stricter authorization and explicit record preview before posting.

---

## 16. Critical end-to-end user journeys

### Journey A — First run and real-data import

1. Start Flox locally and create/unlock owner session.
2. Choose timezone, currency, privacy profile and scoring-rule onboarding.
3. Choose `Connect Xing`, `Connect Alaigbo`, `Import file` or `Do later`.
4. Enter permitted source settings; test connectivity and identify actual data backing.
5. Review preview: entities, mapped statuses, duplicates, unsupported fields and last-modified timestamps.
6. Approve import; see an audit-backed sync summary and first valid project overview.
7. Create native Aqqute/Nonagon trackers from editable templates, with no invented progress.
8. Add/import initial life goals, life score history and finance accounts when available.
9. Today dashboard shows accurate completeness warnings until data is populated.

### Journey B — Conversational morning planning

1. Open Flox, chat is ready; Today summary displays due obligations and stale project syncs.
2. Ask “What should I work on today?”
3. Assistant retrieves commitments, deadlines, capacity, linked goals, project source freshness and financial urgency.
4. Assistant proposes Big Three with record links, reasons and estimates; marks confidence/stale inputs.
5. Owner approves; server creates versioned daily plan.
6. Owner taps first task → starts timer → works → logs outcome/evidence → closes out.
7. Daily execution and skill events recompute deterministically.

### Journey C — Starting another project under financial constraint

1. Create side-quest proposal with rough cost and effort.
2. Attempt to promote to core goal or approve major project spending.
3. Gate reads mandatory bills, debt payments, reserved cash, budget and time load.
4. Show `Available`, `At risk`, or `Insufficient data` with assumptions; show displaced commitment.
5. Owner can defer, revise, or confirm override with note.
6. Decision and financial forecast snapshot remain retrievable in the project history.

### Journey D — Debt update and budget review

1. Register creditor, currency, balance, terms and due dates; mark missing rate as unknown.
2. Import or manually post payments to an account and debt event.
3. Backend reconciles account outflow, interest allocation, outstanding balance and obligation status.
4. Dashboard reflects new cash and debt without treating repayment as a project expense unless deliberately attributed.
5. Ask Gemini for payoff scenarios; it provides assumptions and read-only options, not instructions to transfer money.

### Journey E — Sync conflict

1. Mirror Xing issue into Flox and add personal priority/goal link.
2. Native Xing tracker changes status externally.
3. Sync applies external-owned status but preserves Flox-owned links.
4. Source health shows last sync and event summary.
5. If unsupported write-back was requested, Flox queues a reviewable change request and never overwrites source blindly.

### Journey F — Network loss / Gemini failure

1. Device loses internet while local host is reachable: project, finance, score and timer UI remain usable.
2. Gemini messages fail gracefully with retry; queued messages never execute repeated writes on retry.
3. If the local host also becomes unreachable, PWA provides cached read-only snapshot and clearly labels it stale; limited locally queued actions only where conflict resolution is safe.
4. When the host reconnects, queued actions show review/reconciliation; money mutations do not auto-post from offline client queue.

---

## 17. Notification, search and import/export requirements

- **Unified search:** tasks, project names, goals, side quests, skills, conversation titles, notes; separate explicit opt-in financial search for privacy. Search highlight and deep links.
- **Command palette:** create task, switch project, start timer, search, add observation, open chat, go to finance, sync project. Power-user keyboard support.
- **Notifications:** imminent debt obligations, upcoming goal deadlines, broken sync, approved scheduled focus reminders, backup failure. User sets frequency; avoid harassing productivity prompts.
- **Exports:** CSV/JSON for goals, projects and tasks; data portability archive; financial export CSV with ledger/balancing information; chat archive optional. Never export bank credentials/API secrets.
- **Attachments/evidence:** local protected files, sha256 checksums, type/size checks, no executing uploaded content, stable references.
- **Review digest:** generated from local records. Delivery through app when open; optionally browser notifications if authorized, without claiming guaranteed delivery when machine is off.

---

## 18. Non-functional requirements

### 18.1 Performance and scale

Proposed v1 test dataset: 20,000 tasks, 500 milestones, 500 goals/quests, 5,000 focus sessions, 100,000 ledger entries and 20,000 chat messages. Use pagination and virtualization where appropriate.

- Local dashboard initial meaningful content < 2 s on an ordinary development laptop with warm DB and typical dataset.
- Filter, task detail and sidebar navigation target p95 < 250 ms for local API response, excluding first-start migrations.
- Typed input and timer controls remain responsive during background sync and Gemini streaming.
- Large imports operate in bounded batches and report progress rather than blocking the UI.

### 18.2 Reliability

- Local DB WAL, regular checkpoint and consistent online backups.
- No lost ledger postings or duplicate imported issues on retries; test crash during import and focus session end.
- All job retries idempotent, with dead-letter/error states visible.
- Offline and provider failure cases never show success prematurely.

### 18.3 Accessibility and usability

- WCAG 2.2 AA target: color contrast, keyboard paths, accessible forms, visible focus, readable labels and reduced-motion preference.
- Full mouse/keyboard operation on desktop, touch targets ≥44×44 CSS px for mobile.
- Do not rely on gestures alone; swipe actions always have visible equivalents.
- Timezone and currency explicitly labeled throughout.

### 18.4 Data privacy and retention

- Local-by-default storage; only selected tool context sent to Gemini. Explicit consent/disclosure of AI provider processing.
- Configurable chat retention and local logs without sensitive raw financial payloads.
- Single-owner export/delete policy with finance-history caution and backup implications explained.
- Secrets in environment/secret store; no production personal financial data in version control.

---

## 19. Analytics, instrumentation and observability

**Private first-party telemetry only by default**—no automatic third-party behavioral tracker.

Measure: successful daily-plan creation, time to first focus, focus completion rate, goal review cadence, source sync reliability, connector import error rate, AI action confirmation/cancellation, undo rate, scoring backfill discrepancies, forecast freshness, crash/error rate and financial reconciliation failures. Track metrics anonymously within the local app unless owner opts into sharing.

Logging: structured event type, timestamp, correlation ID, duration, success/failure and redacted parameters. Include a diagnostic export excluding personal descriptions, creditor names, account details and API keys by default.

---

## 20. Roadmap — 12 sequenced development steps

Four releases, with distinct evidence-based gates. **Do not prematurely implement speculative features before earlier foundations have passing tests.** Chat experience is usable in Step 2 and becomes deeper throughout.

| Step | Release | Scope | Exit gate |
|---|---|---|---|
| **01** | Core | Repository, AGENTS.md, local run, authentication, SQLite migrations, audit, backup, seed fixtures, basic design primitives | One-command dev boot; clean DB migration; backup and restore tested |
| **02** | Core | Chat-first shell, Gemini adapter, streaming threads, typed read tools, manual command palette and Today shell | Chat displays grounded read results; no direct DB writes from AI |
| **03** | Core | Goals, side quests, goal metrics, promotion/commitment gate, audit/version histories | Goal CRUD and quest separation E2E tests pass |
| **04** | Core | Native tasks/projects, Big Three, daily plan snapshots, scoring policy import/editor, day/week/month computation | Daily planning + scoring golden fixtures pass |
| **05** | Integrations | Connector framework, CSV/JSON import, source provenance, status mappings, sync job status | Idempotent sync and dry-run preview pass |
| **06** | Integrations | Connect actual Xing and Alaigbo data; native Aqqute and Nonagon workflow templates, views, milestones, cycles | Four projects visible with truthfully reported progress/status |
| **07** | Execution | Full focus/Pomodoro state machine, task/plan linking, timer recovery, notifications | Refresh, pause, overlap and offline timer tests pass |
| **08** | Execution | Skills ledger, XP policies, mastery evidence, goal links, focus attribution | No double-award XP or double-counted time |
| **09** | Execution | Finance books/accounts, ledger, debts, payments, obligations, budgets and imports | Money precision, posting, reconciliation and reversal tests pass |
| **10** | Intelligence | Financial forecasts, affordability gates, time capacity rules, resource-aware priorities | Missing APR / currency / revenue scenarios handled correctly |
| **11** | Intelligence | Gemini write-tool flow, exact preview and approvals, project-specific chat, reviewed external write-back where supported | Permission-tier and prompt-injection E2E tests pass |
| **12** | Intelligence | Reviews, analytics, accessibility, responsive PWA, backup hardening, performance and deployment docs | Full regression suite; local export and restore; acceptance sign-off |

### 20.1 Gates and dependencies

- Step 1 is prerequisite to all persisted domain work.
- Step 2 launches conversation using test fixtures initially, explicitly labeled synthetic.
- Step 4 scoring must be stable before Step 8 skill XP affects reports.
- Step 5 framework precedes production-grade Xing/Alaigbo adapter configuration.
- Step 9 ledger must be correct before Step 10 affordability recommendations.
- Step 11 AI financial writes require Step 9 posting guards and Step 10 policies.
- Step 12 includes explicit backup restore testing, not only creating backups.

### 20.2 Suggested tracking format for Codex

Every step becomes an epic with technical issues carrying: `FLOX-###`, summary, goal, scope, dependencies, affected tables/API, acceptance criteria, fixtures, migrations, tests, security review and completion evidence. Maintain a machine-readable `docs/implementation-tracker.json` **plus** a human-readable view and update both as work is completed. No step counts as shipped because files were generated: tests and explicit owner acceptance decide state.

---

## 21. Acceptance criteria by release

### Release 1 — Core

- Local app boots with no internet and no Gemini key, manual workflows functional.
- Personal goals and side quests clearly separate; typed goal metrics with history.
- Task/project CRUD, Today Big Three, daily snapshots, basic score explanations.
- Chat can read records and propose plans; write proposals remain guarded.
- Database and audit records survive restarts, migrations and backup/restore.

### Release 2 — Project truth

- Source adapters discover real backing data for Xing and Alaigbo; if access unavailable, show `not connected`, not fabricated percentage.
- Source records deduplicated and synced with provenance and conflict handling.
- Aqqute and Nonagon have usable native workflows and milestones.
- Project list/board/cycle views and cross-project Today query work.

### Release 3 — Execution and money

- Pomodoro persists correctly through tab reload/background.
- Skill XP cannot be double-counted; leveling needs competency evidence.
- Finance tracks accounts, income, expenses, debt, bills, project budgets and auditable payments across books.
- Daily, weekly and monthly performance comparisons use documented rules.

### Release 4 — Intelligent operating system

- Gemini can execute approved action paths but cannot bypass user permission gates.
- Financial feasibility uses actual book balances, debts, due obligations and explicit assumptions.
- Review explains effort, execution, outcomes and resource use separately.
- Responsive UI adheres to `design.md`; accessibility, performance and import tests pass.

---

## 22. Risks, mitigations and decision log

| Risk | Mitigation |
|---|---|
| `/tracker` pages not backed by exportable API | Discover source; fall back to owner-approved CSV/JSON export; preserve manual sync workflow |
| Two sources disagree on a task | Field ownership map, conflict display, no silent overwrite |
| Imported scores do not match legacy logic | Import rules first, validate sample days, preserve `legacy_unverified` until accepted |
| AI hallucinates completed work or liquidity | Citations to canonical records, missing-data states, server-side tool results only |
| Productivity gamification encourages easy tasks | Separate effort/execution/outcomes; no quest inflation; weights frozen |
| Financial data loss/corruption | Transactional ledger, WAL, encrypted backup, restore exercises and no direct AI SQL |
| Gemini provider outage or disclosure concern | Non-AI forms, minimized-context mode, provider adapter boundary |
| Codex accidentally edits actual financial data | Separate dev DB, guarded migrations, test fixtures and required production backup |
| Local host unavailable from phone | Disclose LAN/VPN/host requirement; cached read-only state; no false offline sync claims |
| Excessive product scope | Twelve vertical slices and launch gates; build only verified user value per step |
| Colorful chat surface compromises dense workflows | Separate expressiveness levels; preserve compact Linear-style data tables |

### 22.1 Unresolved real-data dependencies (not blocking the architecture)

1. Xing `/tracker` backing storage and authentication, source schema and supported exports.
2. Alaigbo tracker backing storage/schema.
3. Current life goals, scoring rules and historical scores to import.
4. Real finance opening balances, debt schedules, known currencies and business/personal separation.
5. Actual dev machine environment and existing preferred frontend backend stack.
6. Whether PWA should be accessed outside the local network; this affects hosting, authentication and sync architecture.

**Implementation instruction:** create explicit import/configuration screens and fixture interfaces now; do not invent or hard-code any of the missing user records.

---

## 23. Source references and design boundary

These references inform product interaction patterns, not copying assets or protected implementations:

- Linear: [Projects](https://linear.app/docs/projects), [Conceptual model](https://linear.app/docs/conceptual-model), [Custom views](https://linear.app/docs/custom-views), [Filters](https://linear.app/docs/filters), [Display options](https://linear.app/docs/display-options), [Linear Method](https://linear.app/method).
- Snapchat: [How to start a chat](https://help.snapchat.com/hc/en-us/articles/7012328141076-How-to-Start-a-Chat-on-Snapchat), [How to use Snapchat](https://help.snapchat.com/hc/en-gb/articles/7012332815508-How-to-Use-Snapchat).

**Design implementation:** `design.md` is the visual, navigation, component and interaction specification. Where an interaction affects persistent state, this PRD controls business rules; where appearance or layout is involved, `design.md` controls implementation.

---

## 24. Definition of done — global

A feature is not done unless:

1. Domain schema/migration and rollback/backup considerations are documented.
2. Validation and authorization exist at the backend, not only in UI or LLM prompt.
3. Success, empty, error, stale, loading and offline states are implemented.
4. Tests cover happy path, retries/duplicates, authorization and at least one adverse path.
5. Financial and scoring side effects have proven idempotency and auditability.
6. Keyboard, mobile and accessible interaction exists where applicable.
7. UI adheres to Flox tokens/components and does not clone reference brands.
8. Documentation and `AGENTS.md` are updated; trackers mark status with evidence.
9. No production credentials, personal debt details or real user financial records are committed to Git.
10. Owner can understand what happened, why it happened and how to correct it.

**End of `prd.md`.**
