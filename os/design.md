# FLOX — Product Design System & UX Specification

**Product:** Flox — Personal Execution OS  
**Document:** `design.md`  
**Version:** 1.0 — design baseline  
**Date:** 26 October 2026  
**Companion:** [`prd.md`](./prd.md)  
**Design direction:** **Linear-level operational clarity + Snapchat-like chat immediacy and optimism, expressed through an original Flox brand.**  
**Platforms:** Desktop web (primary work surface), tablet, mobile responsive PWA  
**Theme:** Light, dark, system; dark/neutral information surfaces with a distinctive citrus-lime accent

---

## 1. Design brief

Flox combines two interface sensibilities that usually exist in separate products:

1. **Linear-inspired workspace** — fast, precise, information-dense and keyboard-friendly project navigation. Native-feeling issue lists, compact rows, command palette, search, projects, milestones, cycles, filtered views, peek panels and thoughtful hierarchy.
2. **Snapchat-inspired conversation** — a fast, human, low-friction chat entry point; recognizable message bubbles, immediate composer, a lively visual accent, thumb-accessible mobile navigation and lightweight gesture shortcuts.

Neither influence should be blindly copied. Flox should **not** replicate Linear's exact component geometry, wordmark, gradient/illustration system, colors or proprietary UI; nor should it use Snapchat's Ghost, yellow specification, camera-first architecture, Bitmoji, exact layouts or branding. Copy **interaction principles and user experience quality**, not protected identity, code or pixel-perfect screens.

### 1.1 Flox design thesis

> An intelligent command center that feels like a conversation when you need guidance and like a precision tool when you need to get work done.

**Keywords:** crisp, kinetic, purposeful, friendly, rigorous, bright, trustworthy, calm under pressure.

**Not:** childish, gamified chaos, banking app intimidation, giant productivity dashboards, social-media feed, neon overload, meaningless AI sparkle, fake achievement celebrations.

### 1.2 Design tension to manage

| Desired quality | Balancing rule |
|---|---|
| Chat warmth | Financial transactions and complex edits retain precise, reviewable forms |
| High density | Mobile screens show one meaningful action or decision at a time |
| Bright accent | Use sparingly for primary actions, active states, focus and positive signal |
| AI first | Never hide the traditional manual UI or demand prompting for simple operations |
| Gamification | Skill progression should be motivating but evidence-based, not streak-driven |
| Financial urgency | Use clear severity without punitive, alarming language |
| One unified experience | Modules share navigation and primitives but maintain task-appropriate layouts |

---

## 2. Product information architecture

### 2.1 Top-level navigation

Primary sections (in display order):

1. **Chat** — start here, communicate with Flox and act through structured cards.
2. **Today** — Big Three, focus, schedule, urgent finances, latest execution.
3. **Goals** — life goals, side quests, reviews and life areas.
4. **Projects** — cross-project work, Xing, Alaigbo, Aqqute and Nonagon.
5. **Finance** — cash, debt, obligations, budgets and forecasts.
6. **Skills** — skill inventory, practice, evidence and levels.
7. **Insights** — daily, weekly and monthly execution, outcomes and comparisons.
8. **Settings** — integrations, scoring rules, privacy, AI, imports, data and account.

**Focus** is a persistent global action/surface rather than a heavy primary navigation item. A current session can appear as a mini-player dock across app sections.

### 2.2 Desktop navigation model

- Slim primary rail or 240px collapsible left sidebar with workspace logo, navigation, favorite projects and connection sync health.
- Central content panel owns tables, dashboards or full conversation.
- Optional 340–420px right-side contextual pane for chat, issue peek, goal detail, finance insights or review explanation. Only **one** context pane at a time, with an option to pop out as a modal.
- Global command palette accessible via `Cmd/Ctrl + K`; search via `/` when not typing.
- Global quick-create button near top nav and keyboard shortcut `C` when not in a form field.
- Persistent compact focus-session indicator near workspace chrome while timer is active.

### 2.3 Mobile navigation model

Bottom navigation has **four primary tabs**: `Chat`, `Today`, `Projects`, `Me`. `Me` opens Goals, Finance, Skills, Insights, Settings and integrations in a clean list. A compact active-focus pill floats above bottom nav, never obscuring composer or accessibility controls.

- App launches into **Chat** by default; user may change startup tab.
- `Chat` composer is thumb-friendly and always accessible above keyboard/safe area.
- Header context menu switches thread scope (General, Today, particular Project, Finance, Goal).
- Mobile Projects opens project list → view → issue detail (full-screen sheet); no forced compressed desktop table.
- Side quests and Finance accessible in ≤2 taps from `Me`, and directly through global search/chat.
- Edge swipe for returning to thread list is a progressive enhancement, never the only means to navigate.
- No camera tab: Flox is a work/personal OS, not a photo messaging product.

### 2.4 Navigation cross-links

Every task can reveal project, goal, cycle, daily plan and active timer. Every debt reminder opens the relevant debt/obligation. Every AI response with data should link to a canonical record. Closing a detail overlay should preserve scroll, filters and the original conversation context.

---

## 3. Visual identity

### 3.1 Name and wordmark

**Name:** Flox (capitalized in product copy, lowercase acceptable in logotype).  
**Working positioning line:** *Run what matters.*  
**Internal design shorthand:** *Flox Flow* — chat → decision → execution → evidence.

**Wordmark concept:** lowercase geometric `flox` in a custom-feeling but legible sans; slightly tightened proportions, distinctive `x` cut/offset as a subtle intersection representing goals, time and resources. Do not reuse the visual construction of Linear or Snapchat marks.

**Logo mark:** a simple four-way or intersecting-path abstract `X`/flow junction inside a squircle, recognizable at 20px; no ghost, no camera, no checkmark lookalike. The lime/ink icon should work in monochrome.

**Logo variants:** full wordmark, icon-only, monochrome, dark-background reverse, 16–64px PWA sizes. Do not rely on animation for identity.

### 3.2 Color system

**Brand accent:** Flox Lime — `#D8F44E`. Distinct from Snapchat's brand yellow and deliberately more citron/chartreuse. **Accent is a signal, not the page background.** Dark graphite and warm off-white keep the system grounded.

#### Light theme design tokens

| Token | Hex | Use |
|---|---|---|
| `--flx-bg` | `#F7F8F5` | App canvas |
| `--flx-panel` | `#FFFFFF` | Elevated surfaces |
| `--flx-panel-muted` | `#F0F2ED` | Secondary panels and input backgrounds |
| `--flx-sidebar` | `#F1F3EF` | Main navigation shell |
| `--flx-ink` | `#171A19` | Primary text |
| `--flx-ink-secondary` | `#535C58` | Secondary text |
| `--flx-ink-tertiary` | `#737D77` | Muted metadata (check accessible contrast) |
| `--flx-border` | `#DCE1D9` | Hairline rules |
| `--flx-accent` | `#D8F44E` | Primary accents, actions, current focus |
| `--flx-accent-hover` | `#C9E83D` | Hover on accent surfaces |
| `--flx-accent-ink` | `#151A10` | Text/icons on accent |
| `--flx-focus` | `#516E00` | Accessible focus outlines |
| `--flx-info` | `#3567BD` | Informational states |
| `--flx-success` | `#147C57` | Completed/success |
| `--flx-warning` | `#9A6511` | Risk/due soon |
| `--flx-danger` | `#B33840` | Overdue/destructive |
| `--flx-chat-user` | `#D8F44E` | User bubble |
| `--flx-chat-assistant` | `#EFF1ED` | Flox response bubble |

#### Dark theme design tokens

| Token | Hex | Use |
|---|---|---|
| `--flx-bg` | `#101312` | App canvas |
| `--flx-panel` | `#181D1A` | Cards and rows |
| `--flx-panel-muted` | `#222A25` | Inputs and secondary surfaces |
| `--flx-sidebar` | `#151A17` | Navigation |
| `--flx-ink` | `#F1F4EF` | Primary text |
| `--flx-ink-secondary` | `#B5C0B8` | Secondary text |
| `--flx-ink-tertiary` | `#8E9B91` | Metadata |
| `--flx-border` | `#303B33` | Separators |
| `--flx-accent` | `#D8F44E` | Primary action/accent |
| `--flx-accent-hover` | `#E6FF74` | Hover/active |
| `--flx-accent-ink` | `#151A10` | Text on lime |
| `--flx-focus` | `#D8F44E` | Keyboard focus |
| `--flx-info` | `#77ADFF` | Information |
| `--flx-success` | `#52D6A1` | Success |
| `--flx-warning` | `#E9B462` | Warning |
| `--flx-danger` | `#FF8E91` | Error/overdue |
| `--flx-chat-user` | `#D8F44E` | User bubble |
| `--flx-chat-assistant` | `#252D27` | Flox response bubble |

**Contrast rule:** Never use mid-gray metadata on lime if it fails WCAG AA. Dark text on lime. Status badges include text or icon and never rely solely on color. Critical finance alerts favor text + icon + label.

#### Accent usage budget

- Approx. 5–10% of the typical workspace visible area should use vibrant accent; larger accent planes are acceptable on chat onboarding or one primary focus card.
- Highlight one primary CTA per surface.
- Colored metrics never substitute labels or numeric values.
- Avoid Snapchat's exact yellow `#FFFC00`, familiar ghost shape and brand assets.

### 3.3 Typography

Use a modern neutral grotesk/sans family, such as **Inter** or **Geist**, with system fallback; use tabular numerals for scores, balances, dates and timer. No requirement to bundle private/proprietary font files.

| Role | Desktop | Mobile | Weight |
|---|---|---|---|
| Display / launch | 40/44 | 32/36 | 600–700 |
| Screen title | 24/30 | 22/28 | 600 |
| Section heading | 18/24 | 18/24 | 600 |
| Card heading | 15/21 | 15/21 | 600 |
| Primary body | 14/21 | 15/22 | 400–500 |
| Compact issue row | 13/18 | 14/20 | 400–500 |
| Label/caption | 12/17 | 12/17 | 400–500 |
| Tiny metadata | 11/15 | 11/15 | 500 |
| Focus timer | 52/58 | 58/64 | 600 (tabular) |
| Large finance number | 26/32 | 28/34 | 600 (tabular) |

**Readability:** body is not squeezed merely to imitate Linear's density. Chat messages have generous line-height and a narrow reading measure (approx. 66–75 characters). Numerics use consistent locale and separators; currency code/₦ stays attached to amounts.

### 3.4 Spacing, radius, elevation and icons

4px base spacing grid. Suggested spacing tokens: `2, 4, 6, 8, 12, 16, 20, 24, 32, 40, 48, 64` px.

- Dense issue rows: 36–42px desktop, 52–64px mobile.
- Standard button: 36–40px desktop, minimum hit target 44×44px mobile.
- Cards: 12–16px radius; dialogs: 16–20px; chat bubbles: 18–22px with small directional asymmetry; primary floating composer: 20–24px.
- Use **hard 1px borders and subtle surfaces** as the default. Shadows limited to menus, elevated dialogs, composer and floating timer. No heavy glassmorphism.
- Lucide-like 1.8–2px stroke icon language. Icon sizing 16px dense rows, 18–20px nav, 22–24px mobile actions.
- Use dividers to structure information, not a sea of nested cards.

### 3.5 Motion language

- Micro-interactions: 120–180ms, ease-out.
- Panels, chat tool cards, modal/sheet entry: 180–240ms.
- Chat new message: subtle 140ms fade + 6px rise; scrolling respects reading position.
- Timer transition: restrained progress ring/pill; never animate every numerical metric continuously.
- `prefers-reduced-motion: reduce` disables non-essential movement and complex swipe animations.
- Successful work: subtle icon check + text update. Avoid confetti for ordinary actions, especially debt payments.

---

## 4. App shell — primary responsive layouts

### 4.1 Desktop, 1440px reference viewport

```text
┌────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Flox ◇        Search or command...                                  Focus 22:14   Sync ✓  ◉ │
├────────────────────┬───────────────────────────────────────────────┬─────────────────────────────┤
│ Workspace          │ TODAY                                         │ Flox Assistant              │
│                    │                                               │                             │
│ Chat               │ Good morning. Here's what matters.            │ Flox: You have 3 commitments│
│ Today              │ ───────────────────────────────────────────── │ and 2 payments due this week│
│ Goals              │ Today's Big Three                             │                             │
│ Projects           │ 1 ● Complete primary commitment               │ [Record references]         │
│   Xing             │ 2 ○ Review outstanding project milestone      │                             │
│   Alaigbo          │ 3 ○ Complete customer-facing work             │ You: Start focus on the first│
│   Aqqute           │                                               │                             │
│   Nonagon          │ ┌──────────────┬──────────────┬─────────────┐ │ [Action preview card]       │
│ Finance            │ │ Execution    │ Outcome      │ Focus       │ │                             │
│ Skills             │ │ Score —      │ Verified —   │ 0m          │ │ ┌─────────────────────────┐ │
│ Insights           │ └──────────────┴──────────────┴─────────────┘ │ │ Ask Flox...         ➤   │ │
│                    │                                               │ └─────────────────────────┘ │
│ + New              │ Projects / Upcoming / Recent activity         │                             │
│ Settings           │                                               │                             │
└────────────────────┴───────────────────────────────────────────────┴─────────────────────────────┘
```

**Notional dimensions:** header 52px; sidebar 232–252px; assistant sidecar 360–400px; center flexible and minimum ~500px before sidecar collapses. App max width unlimited for operational tables; content sections often cap at 1000–1150px inside center.

### 4.2 Chat-centric desktop view

```text
┌────────────────────┬──────────────────────────────────────────────────────────────────────────┐
│ Sidebar            │ [Thread: Flox / General ▼]                           Context / ···     │
│                    │                                                                          │
│ Recent             │          Flox: What would you like to move forward today?              │
│ • Daily Planning   │                                                                          │
│ • Xing Sync        │                                        You: Help me plan my day         │
│ • Debt Plan        │                                                                          │
│                    │          Flox: Here's a plan, based on your records.                    │
│                    │          [ Task 1 ] [ Task 2 ] [ Task 3 ]                            │
│                    │          [Review plan]     [Evidence links]                            │
│                    │                                                                          │
│                    │  ┌─────────────────────────────────────────────────────────────────┐   │
│                    │  │ +  Ask Flox anything...                          ⌘ tools   Send│   │
│                    │  └─────────────────────────────────────────────────────────────────┘   │
└────────────────────┴──────────────────────────────────────────────────────────────────────────┘
```

Chat content max reading measure ~760px, centered within conversation. Conversation list is searchable and keyboard-navigable. Messages do not use giant full-viewport bubbles; rich task/finance cards align with the assistant's message cluster.

### 4.3 Mobile view, 390px reference

```text
┌──────────────────────────────┐
│ ◇ Flox       Today ▼     ··· │
├──────────────────────────────┤
│                              │
│  Flox                        │
│  What's the priority today?  │
│                              │
│       ┌───────────────────┐  │
│       │ Plan my day       │  │
│       └───────────────────┘  │
│                              │
│  ┌────────────────────────┐  │
│  │ Today's Big Three      │  │
│  │ 1 Primary              │  │
│  │ 2 Supporting           │  │
│  │ 3 Supporting           │  │
│  │ [Review]  [Start]      │  │
│  └────────────────────────┘  │
│                              │
│                              │
│ ┌──────────────────────────┐ │
│ │ + Ask Flox...         ➤ │ │
│ └──────────────────────────┘ │
├──────────────────────────────┤
│ Chat     Today   Projects Me │
└──────────────────────────────┘
```

The mobile composer remains above the keyboard and safe-area; bottom navigation hides when the keyboard is open. On a scrollable chat, show “new messages” control rather than force-scrolling away from earlier answers.

### 4.4 Breakpoints and adaptive logic

| Width | Mode | Behavior |
|---|---|---|
| `< 600px` | Mobile | Bottom nav, single-screen detail, full-screen chat, bottom sheets |
| `600–899px` | Compact/tablet | Collapsible icon rail, single center panel, context drawers |
| `900–1199px` | Desktop compact | Sidebar plus content, AI opens overlay/drawer |
| `≥1200px` | Desktop full | Sidebar + central workspace + optional persistent AI pane |

Do not render controls solely based on pointer type or orientation. Keyboard navigation remains available in every layout. At 200% text zoom, the app must remain usable without hiding critical controls.

---

## 5. Conversational interface — detailed requirements

This is Flox's defining surface. Borrow Snapchat's **sense of immediacy**, not ephemeral messaging semantics: Flox's decisions and records require durable history.

### 5.1 Chat structure

A chat thread contains: scope chip, optional linked entity, messages, timestamps, message status, content blocks, evidence/source references, action proposals, approvals and a sticky multi-line composer. Thread types:

- **General Flox** (default)
- **Today / planning**
- **Project-specific** (Xing, Alaigbo, Aqqute, Nonagon)
- **Finance** (sensitive-context indicator)
- **Goals / Skills / Review**

Each thread can jump to its linked workspace view and vice versa. Switching context must not silently expose personal-finance details in an unrelated project view.

### 5.2 Message layout

- **User:** right aligned in Flox Lime bubble, dark ink; max 78% width mobile / ~62% desktop; rounded 20px with a subtly tighter lower-right corner. Bubble can accommodate multiline text without horizontal scrolling.
- **Flox:** left aligned on subdued neutral surface or borderless text with compact Flox mark; max readable text width ~700px; rich actionable content in distinct embedded cards.
- **System/activity:** centered compact neutral timeline event; e.g. “Alaigbo sync completed at 10:42 WAT” with click-through.
- Timestamp is subtle, shown on hover/focus/long press or within message detail; exact date always available.
- Model-generated text uses Markdown sanitized with safe link handling; code blocks/tables horizontal-scroll if needed without breaking entire viewport.
- Tool result references show a **source chip**: `Xing · Last synced 10:42`, `Personal Finance · As of today`, `Manual record`, or `Estimate`.
- A message with missing/stale information says so explicitly, never masquerading as current truth.

### 5.3 Composer

**Elements:** attachment/evidence button `+`, auto-resizing text input (one to six lines by default), context chip, optional selected-object chip, send arrow, optional microphone **only if actual speech-to-text is implemented and privacy consent obtained**.

- `Enter` sends on desktop, `Shift+Enter` newline; configurable for users who prefer Enter newline.
- Mobile keyboard send action configurable; supports multiline.
- Empty send disabled, pending-send shows stop/cancel when stream can be stopped.
- Drag/drop/paste images or files only after evidence storage is implemented; preview and confirm before upload.
- Context actions near composer: `Plan day`, `Start focus`, `Log expense`, `Update goal`, `Review week`; these insert draft intents or open confirmation, never perform hidden mutations.
- Sensitive finance thread shows label `Private financial context` plus explanation of cloud AI context sharing.

### 5.4 AI response components

The assistant can produce structured response blocks. All have separate reusable components, not hard-coded one-off chat HTML:

| Type | Visual format | Allowed actions |
|---|---|---|
| `TextResponse` | Regular bubble/body | Copy, cite, follow-up |
| `TaskSuggestionCard` | Compact rows with check/priority/date | Review, add to plan, open task |
| `DailyPlanProposal` | Ranked Big Three with effort and impact tags | Approve plan, edit, reject |
| `GoalProgressCard` | Progress, evidence, last observation | Inspect, add observation |
| `SourceStatusCard` | Connection state and timestamp | Sync now, view conflict |
| `FocusStartCard` | Task + timer preset + action | Start session after user action |
| `FinancialSnapshotCard` | Cash, debt, dues and as-of timestamp | Open finance, simulate |
| `PaymentReminderCard` | Amount, due date, creditor (masked if configured) | Open debt, mark payment via protected flow |
| `AffordabilityCard` | Available/at-risk/unknown + assumptions | Revise budget, approve gate override |
| `ScoreExplanationCard` | Formula inputs and source evidence | Inspect policy, view commitments |
| `ApprovalCard` | Field diff, impact, provenance and risk tier | Confirm / Cancel |
| `ErrorRecoveryCard` | Human-readable failure + retry | Retry safe request, open manual UI |

**Never auto-execute** high-impact changes merely because an approval card appears. Submit by an actual authenticated user action, wait for server response, and display resulting record ID/status.

### 5.5 Message lifecycle and feedback

`draft → sending → receiving/streaming → completed`, with `failed`, `cancelled`, `awaiting_approval`, and `action_executed` as explicit statuses. Distinguish model response delivered from backend mutation committed.

- Streaming does not break layout or yank scroll position.
- On failure, user draft retained; retry uses idempotency keys for writes.
- On long responses, show compact progress and usable partial content, not an indefinite spinner.
- Assistant may include “Why?” or “Sources” affordances; explanations should fit within expandable cards instead of walls of text by default.

### 5.6 Snapchat-inspired mobile interaction details

- Chat opens in one tap and starts ready for input; frictionless resume of recent thread.
- Swipe between chat list and current thread where compatible with OS back navigation; a visible back action is always present.
- Long press on a message opens `Copy`, `Quote`, `View sources`, `Create task from text` where appropriate.
- Quick reactions are **not essential** and should not be developed before core workflow; if added later, reactions must not count as project execution or verification.
- Big expressive input area and occasional bright accent, but **no disappearing chats**: financial and execution history is permanent unless separately exported/deleted under explicit retention policies.
- Chat supports a subtle “Flox is reasoning through your records” status without anthropomorphic claims of sentience.

### 5.7 Conversational design copy

- Good: “Your Xing tracker last synced 38 minutes ago. Two issues are blocked.”
- Good: “This plan is over your estimated capacity by 90 minutes. Want to move one task?”
- Good: “I can model repayment options, but two interest rates are missing.”
- Bad: “Everything is on track!” when records are stale.
- Bad: “You failed today” after an incomplete plan.
- Bad: “I paid your debt” if the app merely logged a payment.
- Bad: “Your income is ₦X” when referring to forecast rather than received cash.

### 5.8 Chat & Notes workspace

Use one shared workspace with `Chats`, `Notes & Ideas`, and `Diary` tabs. Keep thread and entry switching in a compact secondary rail on desktop and a short, scrollable switcher on mobile. Chat history is thread-scoped; each assistant reply that reaches Gemini's 5,000-token cap receives a visible incomplete-response notice and failed responses expose a retry action.

Notes use an explicit editor and save action. Ideas are visually classified notes with deliberate project conversion; the resulting project links back to its source idea. Diary has date navigation and an explicit "Discuss this entry with Gemini" action with a disclosure that only the selected entry is sent. Never show diary content in the default search or general assistant context.

Reminders appear as linked records with their saved timezone, due state, complete, snooze, reschedule, and open actions. Keep them visually distinct from tasks; creating or delivering a reminder must not imply a task was created.

Chat streams response text as it arrives. Gemini can propose note or reminder functions, but each proposal shows its fields and requires explicit owner confirmation before it is written. The thread header also offers a summary action; the generated summary is an editable, unsaved note draft linked to the source thread, and the owner is told that generating it sends that conversation to Gemini.

---

## 6. Linear-inspired project management experience

### 6.1 Project navigation and lists

- Project sidebar favorites nested under Projects, with a project-specific icon and status dot.
- A project opens to `Overview`, `Issues`, `Board`, `Milestones`, `Cycles`, `Timeline`, `Resources`, `Activity` (show only applicable tabs; collapse overflow).
- Header: project name, health, stage/status, source sync indicator, target date and `•••` menu. No sprawling hero section.
- Compact task rows: status control, issue key, title, priority, project/milestone, due, estimate and source indicator. Secondary metadata reveals on hover or selection.
- Inline editing for simple fields; complex descriptions in detail pane. Keyboard navigation `J/K` or arrow keys, `Enter` open, `Esc` close.
- Board groups by status and supports accessible drag/drop plus keyboard move alternative; saved filters and sort persist in URL when possible.
- List supports multi-select, batch actions, quick filters and a meaningful zero-results state.

### 6.2 Project list row anatomy

```text
[Status] [FLX-0142]  Integrate source-record mapping        [High] [Xing] [Oct 28] [↗ source]
```

- Dense but scan-friendly; title always receives most width.
- A source icon/tag means **origin** and links to the actual source record; do not imply write permissions.
- Unavailable source: faded sync dot + “Last synced ...” tooltip accessible by focus.
- Mirrored read-only fields have lock icon in detail inspector, with explanation.

### 6.3 Task detail / peek panel

Right-pane width ~430–520px or centered dialog 720–860px; on mobile full-screen sheet. Layout:

1. Key and title with inline edit permission indicator.
2. Status, priority, owner, due date, estimate, cycle, project, milestone.
3. Body/description and attachments; Markdown supported.
4. Dependencies/blocked by.
5. Goal links + “Why this matters.”
6. Daily schedule/focus activity.
7. Source provenance (provider, ID, last sync, ownership, allowed write-back).
8. Activity timeline with immutable significant changes.

Detail must preserve background list position and keyboard focus on close.

### 6.4 Cycles, milestones and timeline

- **Cycles** resemble lightweight iteration planning: current cycle, upcoming, previous; capacity, count of tasks, completed/blocked and carryover.
- **Milestones** are project checkpoint groups with status, due, dependency and progress methodology.
- **Timeline** displays bounded projects and milestones (week/month/quarter zoom) without pretending uncertain dates are certain. Mark tentative dates with dashed outlines and labels.
- **Saved views:** e.g. `Urgent`, `Blocked`, `This Week`, `Side-Quest Work`, `Revenue-Driving Work`, `Stale Syncs`, `Debt-Related`, `In Review`.

### 6.5 Productivity keyboard map (Flox-specific)

| Shortcut | Action |
|---|---|
| `Cmd/Ctrl + K` | Command palette |
| `/` | Global search (unless typing) |
| `C` | Create task |
| `G` then `T` | Today |
| `G` then `P` | Projects |
| `G` then `F` | Finance |
| `G` then `C` | Chat |
| `J/K` or `↑/↓` | Next/previous list item |
| `Enter` | Open selected record |
| `Space` | Toggle task peek where safe |
| `Esc` | Close overlay, deselect, cancel action |
| `?` | Keyboard help |

Avoid conflicting global shortcuts when cursor is inside an input, editor, timer widget or text area. Show discovered shortcuts as tooltips, not as instructions user must memorize.

---

## 7. Page-level screen specifications

### 7.1 Screen 01 — Launch / Onboarding

**Goal:** get into usable local app quickly without pretending data exists.

Sequence:

1. Welcome: Flox brand + `Your life. In motion.` or `Run what matters.`
2. Local owner setup: unlock/authentication, local-data explanation.
3. Workspace preferences: time zone (Africa/Lagos suggested), default NGN currency, visual theme.
4. Import or create: existing trackers, scoring rules/goals, finances. Each optional and resumable.
5. Gemini: provide server-side key through settings, see provider disclosure, `Skip for now`.
6. Ready: Chat opens with grounded next steps and empty-state prompts.

Visual: minimal, generous spacing, small lime accent surfaces, concise progress, one question per step, no large celebratory illustration required.

### 7.2 Screen 02 — Chat Home

**Goal:** immediate useful conversation with real workspace context.

Regions: top context/title, chat timeline, persistent composer, suggestions, context drawer. Empty state should say “Ask Flox to plan your day, inspect a project, or review your finances.” and offer three actionable prompts. If no data, offer `Connect tracker` and `Add life goal`, not a fictional summary.

### 7.3 Screen 03 — Today / Execution Dashboard

**Hierarchy:**

1. Header: date, current capacity, `Plan today` / `Revise plan`.
2. Big Three commitment list, with clear primary marker and start buttons.
3. Focus mini-player or start-session CTA.
4. Three concise metric cards: **Effort**, **Execution**, **Outcomes** (no blended deceptive number).
5. Due-soon finance banner when relevant; optional hidden state with snooze controls.
6. Active project strip (source health and next action, not giant charts).
7. Calendar/time-blocks optional; reviews and end-of-day closeout lower on page.

Desktop shows priority column and secondary insights; mobile orders priorities, focus, due obligations, then insights. Avoid a dashboard built entirely of cards when a compact list is more useful.

### 7.4 Screen 04 — Goals

Tabs: `Life Goals` / `Side Quests` / `Life Areas` / `History`.

**Life Goal list:** priority, title, status, metric progress with verification label, horizon, last observation, linked projects/skills. Filters by area, priority, status, date and progress freshness.

**Goal detail:** outcome definition, why, metrics and trend, related work, resource allocation, history, reviews, status changes. Prominent `Record progress` for verified observation.

**Side Quest list:** always visually distinct with neutral dashed/outlined accent or `Quest` label; display time cap, spend cap and review date. Promotion triggers commitment gate card, not a single-tap status toggle.

### 7.5 Screen 05 — Projects Hub

A single cross-project grid/list, with four known project templates if present: Xing, Alaigbo, Aqqute, Nonagon. Show source type, sync timestamp, project health, active milestones, blocked issues, current cycle and goal alignment. Source not connected is a setup state. Sort/filter by priority, upcoming due, health, money at risk and ownership.

### 7.6 Screen 06 — Project Detail

Header with breadcrumb `Projects / Xing`, status, sync. Tabs described in §6. One compact **Goal contribution** box and **Financial allocation** box accessible from overview. Project Issues is primary working tab. Site route `/projects/:key` or equivalent; deep-link into `/projects/:key/issues/:id`.

### 7.7 Screen 07 — Finance Command Centre

Visually rigorous, calmer than chat. Finance screens should resemble a trustworthy ledger rather than a gamified wallet.

Header: book selector `Personal ▼` / `Business ▼`; `As of` timestamp; add transaction control and privacy mask toggle.

Top metrics: Available Cash, Outstanding Debt, Next 30 Days Due, Project Free Cash/Reserve (with calculation info). Below: next obligations, debts grouped by creditor, cash-flow trend, budgets/projects, recent transactions and forecast/scenario panel.

**Important visual treatment:** use precise amounts and clear currency; never show bare `₦0` when no finance records exist—show `Not set up` or `Unknown`. Estimated data gets dashed outline or a prominent `Estimate` label.

### 7.8 Screen 08 — Debt Detail

Top: creditor (masked option), verified balance, currency, payment due, APR if known, last reconciliation. Timeline: original amount, payments, interest/fees, current balance, schedule, payoff scenarios. Buttons: `Record payment`, `Edit terms`, `View history`. `Record payment` opens protected review sheet with linked cash account and principal/interest/fee breakdown. Warn when figures lack lender statement verification.

### 7.9 Screen 09 — Budget / Project Affordability

Rows by project and time period, with approved, committed, spent, remaining and confidence. Spend request opens affordability gate:

- Time capacity
- Free cash and due obligations
- Priority displacement
- Evidence and assumptions

Four outcomes: `Afford`, `At risk`, `Insufficient data`, `Not affordable under current assumptions`. Provide explicit owner override flow without fake certainty.

### 7.10 Screen 10 — Skills

Skills table/cards: name, linked goal, practice minutes this period, XP, assessed mastery level, next assessment. Opening skill shows competency rubric, evidence, time chart and suggested practice tasks. XP bar uses accent sparingly; mastery is textual and assessment-backed. Do not use RPG character avatars or arcade reward design.

### 7.11 Screen 11 — Focus Mode

This is a dedicated distraction-reduced surface:

- Dominant time display (`25:00`), accessible progress visualization.
- Linked task title and project.
- Start/Pause/Resume/End controls, visible and keyboard accessible.
- Duration presets and break settings in collapsed controls.
- Optional focus-only full-screen and notification mute suggestion (cannot change OS settings without permission).
- Session completion sheet: actual focused time, evidence, task update, skill allocation and save.

No fake countdown in static mockups. The timer must be driven by real persisted session state once implemented.

### 7.12 Screen 12 — Insights & Reviews

Tabs: Day, Week, Month, Goals, Skills, Projects, Finance. Separate **Effort**, **Execution**, and **Outcome** sections. A review shows planned/actual, progress evidence, capacity and resource allocation; avoid punitive red streak calendars.

Charts: readable labeled bars/lines, explicit baselines, units and missing-data dots; no 3D effects, misleading axes or fabricated trends. Show weekly/monthly score formulas in drilldowns.

### 7.13 Screen 13 — Integrations and Source Status

Connection cards for Xing, Alaigbo, native Aqqute and Nonagon; latest sync, status, owner, read-only/write-back permission, imported counts and `Sync now`. Detail flow: discover source → sample → map → conflicts → confirm import → health. Mark unsupported fields clearly. Include `Disconnect` without erasing historical records by default, and explicit `Remove local mirror` destructive action.

### 7.14 Screen 14 — Settings and Data Ownership

Sections: Identity & security, Appearance, AI provider & privacy, Notifications, Scoring policy, Skill XP, Finance settings, Integrations, Import/export, Backups, Developer diagnostics. Each displays effective current setting and impact of change. Saving a new scoring policy opens retroactivity choice and audit summary; changing AI privacy mode previews data scope.

---

## 8. Component inventory and design anatomy

All components implement light/dark variants, hover/focus/disabled states, accessible labels, optimistic updates only when safe and `loading`, `empty`, `stale`, `error` as appropriate. Build components once; use shared design tokens and domain-specific wrappers.

### 8.1 Shell and navigation

| Component | Anatomy | Behavior |
|---|---|---|
| `AppShell` | Global header + left sidebar + content + optional right pane | Responsive breakpoint transitions; scroll positions preserved |
| `PrimaryNav` | Logo, nav items, active state, projects, settings | Keyboard traversal, collapse/expand, accessible icons |
| `MobileTabBar` | Chat, Today, Projects, Me | Safe area, active labels, keyboard-aware |
| `CommandPalette` | Search input, sections, results, keyboard hints | Search tasks/goals and execute permitted commands; `Ctrl/Cmd+K` |
| `GlobalSearch` | Search input, entity tabs, metadata, recency | Highlight matches, filter per privacy rules |
| `Breadcrumbs` | Parent links, current section | Truncate intelligently on mobile |
| `WorkspaceTopBar` | Current scope, quick create, timer pill, sync state | Avoid overload; overflow actions on narrow widths |
| `ContextPane` | Header, content, close/expand | Only one open per main area; focus and scroll restoration |
| `RecordReferenceChip` | Entity icon, title or source, as-of status | Opens exact referenced record, indicates freshness |

### 8.2 Data and project components

| Component | Required properties | States / interactions |
|---|---|---|
| `IssueRow` | Key, status, title, priority, due, project, source, selected | Hover/selected/keyboard focus/read-only/stale |
| `IssueStatusControl` | Current state, allowed transitions | Inline menu with pending/rejected transition |
| `ProjectSummary` | Title, health, milestone %, blocker count, data freshness | Open project; no percent without basis |
| `IssueDetailPanel` | Task content, properties, dependencies, goal links, source history | Inline edit, close, next/previous |
| `TaskList` | Rows, filters, sort, selection, view mode | Virtualize long lists, empty/loading/error |
| `KanbanBoard` | Status columns, count, cards | Accessible drag/drop plus keyboard/menu alternative |
| `TimelineView` | Bars, tentative dates, milestone markers, zoom | Scroll, focus details, readable labels |
| `CycleCard` | Dates, task count, capacity, completion | Open backlog or cycle detail |
| `SavedViewTabs` | Label, count, pinned, filters | Filter persistence; overflow dropdown |
| `ImportPreview` | Counts, sample rows, mappings, conflicts | Step through validation and accept |
| `SyncHealth` | Source, last success, next run, error | Manual sync, details and failure diagnostics |
| `QuickTaskCreate` | Title, project, status, due, goal link | Minimal fields first; advanced expandable |

### 8.3 Goal, scoring and focus components

| Component | Contents | Key interaction |
|---|---|---|
| `GoalCard` | Title, metric, last verification, time horizon | Record progress, open details |
| `SideQuestCard` | Experiment, time cap, spend cap, review date | Pause or promotion gate |
| `CommitmentGate` | Time, money, displacement, evidence checklist | Review; explicit user override |
| `DailyBigThree` | Ranked commitments, task links, estimates | Reorder, accept, start focus, complete |
| `ScoreMetric` | Score value, denominator, formula link, policy version | Opens exact calculation trace |
| `GoalOutcomeTrend` | Observed actual values and evidence | View evidence; distinguish estimates |
| `FocusMiniPlayer` | Actual countdown, linked task, pause/resume | Persistent navigation-safe control |
| `FocusFullScreen` | Large time, action buttons, one task | Exit without ending session; keyboard accessible |
| `SkillProgress` | XP, goal links, assessed level, evidence count | Log practice, inspect assessment |
| `ReviewSummary` | Effort/execution/outcome with references | Expand drivers, compare period |

### 8.4 Finance components

| Component | Required contents | Guardrails |
|---|---|---|
| `MoneyMetricCard` | Value, currency, book, as-of, basis | Missing value ≠ zero; privacy toggle |
| `AccountBalanceRow` | Account, currency, reconciled balance, status | Supports visibility masking |
| `DebtRow` | Creditor, verified outstanding, APR known/unknown, next due | Sensitive display; source link |
| `ObligationRow` | Amount, due, mandatory/optional, paid status | Due-soon/overdue labels, no payment action without confirmation |
| `LedgerTable` | Posted date, account/category, credit/debit, amount, reference | Immutable posted records; corrections via review flow |
| `TransactionComposer` | Type, account, amount, currency, counterparty, category | Inline validations and posting preview |
| `DebtPaymentSheet` | Account outflow, principal, interest, fee, due settlement | Must balance; Tier 3 confirmation |
| `BudgetProgress` | Approved, committed, paid, remaining, period | Warning if over budget with explicit math |
| `CashForecast` | Actual vs expected, scenarios, projected low | Source confidence and assumption labels |
| `AffordabilityGate` | Financial + time + priority + evidence facts | `Unknown` state allowed and expected |

### 8.5 Chat components

`ChatThreadList`, `ChatThreadHeader`, `MessageGroup`, `MessageBubble`, `MessageSourceChips`, `ChatComposer`, `ComposerAttachmentPreview`, `TypingProgress`, `AiActionPreview`, `AiActionResult`, `ApprovalDrawer`, `RichTaskCard`, `RichFinanceCard`, `SuggestedPromptChips`, `ChatEmptyState`, `ChatPrivacyNotice`, `ChatRetry`, `ContextSwitcher`.

The same action preview and confirmation component should be usable **both** from chat and from manual finance/project flows. Approval rules must not differ depending on entry point.

### 8.6 Status design taxonomy

A consistent text + icon language:

| State | Appearance | Copy examples |
|---|---|---|
| Ready / normal | Neutral text and outline | `Ready`, `Planned` |
| In progress | Accent marker | `In progress`, `Focus active` |
| Verified success | Green check + label | `Synced`, `Recorded` |
| Due soon / financial risk | Warm amber icon + label | `Due in 3 days`, `Cash shortfall risk` |
| Blocked / failed | Red icon + explicit reason | `Blocked`, `Import failed` |
| Offline/stale | Neutral dashed dot with `as of` | `Offline`, `Last synced Monday` |
| Unknown | Outlined circle/question icon | `Unknown`, `Needs data` |
| Draft/estimate | Lighter tone + label | `Draft`, `Forecast` |

Never use the same lime mark to mean both `high priority` and `completed`. Keep semantic mappings consistent across modules.

---

## 9. Forms, editing and high-impact action patterns

### 9.1 Progressive disclosure

Simple actions expose only what is necessary:

- Add task: `Title` + `Project` by default. Priority, estimate, dates, goal link, milestone and recurrence under details.
- Add goal: `Outcome`, `Why`, `Target`, `Date`, `Priority`. Metrics and evidence type visible before commitment.
- Add debt: `Creditor`, `Balance`, `Currency`, `Next due date`; rate/interest terms can be marked unknown and completed later.
- Log skill practice: skill, duration, evidence/type, linked task; avoid demanding full reflective writing.
- Add expense: amount, account/book, category, date, project; preview and confirm required for posted financial entry.

Advanced attributes open in second-level panels without changing the object identifier or losing draft input.

### 9.2 Form validation

- Inline human-language validation; retain typed data on error.
- Monetary amount explicit with currency and decimals; input masks preserve precision rather than rounding silently.
- Long forms autosave **drafts**, not posted entries, and identify draft state.
- Date/time controls show WAT / current timezone when urgency depends on it.
- A dangerous action is not enabled by an indistinct toggle; show affected records and exact result.
- Destructive controls never appear adjacent to the primary “save” button without separation.

### 9.3 Approval card pattern

```text
┌─────────────────────────────────────────────────────────────┐
│ Review proposed change                              RISK 3 │
│                                                             │
│ Record: Personal / Debt payment                             │
│ Account: [Cash account]                                     │
│ Amount: ₦80,000                                             │
│ Date: 26 Oct 2026                                           │
│                                                             │
│ After recording:                                            │
│   Cash balance:     ₦420,000 → ₦340,000                     │
│   Outstanding loan: ₦300,000 → ₦220,000 (illustrative)      │
│                                                             │
│ [Cancel]                         [Confirm and record]      │
└─────────────────────────────────────────────────────────────┘
```

*All values above are fictional UI examples. Real approval must come from actual records with currency correctness and treatment of interest/fees.*

Approval workflow: proposed → validation → accurate preview → authenticated click → posting → server result → immutable audit reference. Optimistic success is disallowed for sensitive financial actions.

### 9.4 Source data editing

External read-only mirror fields show `Managed in Xing` or `Managed in Alaigbo` with source link and `Request edit` only if connector supports approved write-back. Flox-owned annotations remain directly editable. Mixed data is visually differentiated in detail views, not by permanently cluttering issue rows.

---

## 10. Interaction patterns and microstates

### 10.1 Filtering and search

- Filters appear as compact removable chips above data lists; complex conditions open a builder panel.
- `Saved view` action available after changing a query.
- Empty filtered result says `No matches for these filters` and offers `Clear filters`.
- Empty database says `No items yet` and offers relevant creation/import; never infer score zero from absence.
- Use optimistic UI for low-impact reversible tasks with rollback toast; protect finance and external tracker writes.

### 10.2 Notifications and interruptions

- Urgent financial due alerts in a small persistent notice above main tasks only when real due obligations exist.
- Pending source errors in sidebar sync indicator and integration page, without interrupting focus mode unnecessarily.
- Messages arriving while focus full screen is active may be summarized silently or deferred based on user preference.
- “Start timer” stays one tap/shortcut from task list, Today and chat proposal cards.
- Toasts auto-dismiss only for noncritical reversible success; errors and important confirmations remain accessible.

### 10.3 Panels, drawers and modals

- Issue peek opens from right with no page navigation on desktop, preserves selected row state.
- Finance transaction entry uses stable full dialog/sheet with confirmation and guardrail copy.
- On mobile, dialogs become bottom sheets if short, full-screen flows if long. Bottom sheets do not cover system keyboard.
- Sidepane and modal have clear close affordance, Escape/back support, focus trap as appropriate, focus restoration and accessible title.

### 10.4 Offline, loading and stale states

**Loading:** skeleton matching final structure, not giant animated illustrations.  
**Offline host disconnected:** banner `Local server unavailable; showing last saved data` with timestamp, manual reconnect control and no fabricated sync.  
**Gemini unavailable:** chat error + retry and manual action shortcuts; other modules continue.  
**Importing:** counted progress, current entity, cancel/retry, source errors and result summary.  
**Unknown metrics:** `—` or `Not available`, never `0%` without a denominator.  
**Stale finances:** `Last reconciled [date]` and caution in affordability model.  
**No debt data:** `Add your debts to see repayments and payoff scenarios`, not “Debt-free.”

### 10.5 Page transitions

Routing must update shareable/copyable local URLs for entity records. The app returns to the former list position after closing detail; chat thread scope persists across navigation. Avoid excessive page-level route animation which slows operational use.

---

## 11. Data visualization and explanatory UI

### 11.1 Score cards

Show three separate metrics:

```text
┌───────────────────┐ ┌───────────────────┐ ┌───────────────────┐
│ Effort            │ │ Execution         │ │ Outcomes          │
│ 3h 15m focused   │ │ 76 / 100          │ │ 2 goals advanced  │
│ 4 sessions        │ │ 13/17 weight      │ │ verified evidence │
└───────────────────┘ └───────────────────┘ └───────────────────┘
```

*Values illustrative only.*

- Effort chart: hours/minutes by day, stacked by project or task type.
- Execution chart: score trend with policy version annotation and unscored dates.
- Outcome chart: goal-specific measure units/baseline, separate lines rather than forcing unrelated currency/percent metrics together.
- Goals display verification and last observation. Never translate an ambiguous percentage into success without underlying measurement.

### 11.2 Financial charts

- Cash runway / forecast: past **solid** line for actual, future **dashed** line for projected; optional confidence band; axes with currency and dates.
- Debt balance: actual historical snapshot and scenario estimate clearly distinguished.
- Obligations: due-date bars grouped by mandatory/optional or book.
- Budget: approved total, committed and paid visualized as a labeled segmented bar; avoid counting paid money twice in committed total.
- Charts have accessible summary text and table view; negative cash or missing FX never hidden by truncated axes.

### 11.3 Project visualizations

- Initiative/goal-to-project relationship map optional later; v1 prioritizes readable tables and pills.
- Completion graphs use known milestone/task totals and indicate methodology (`issue-count`, `weighted-estimate`, or `manual milestone`).
- Stale imported data gets label near graph title and suppresses “live” badges.
- Timeline rows use valid current dates but show uncertainty labels for coarse dates (`Q4 2026`, etc.).

### 11.4 Gamification principles

XP is visible in Skills, not sprayed across every page. Avoid streak penalties and dramatic loss animations. Celebrate proven competence occasionally with restrained milestone copy; do not confuse practice volume with mastery level.

---

## 12. Accessibility and inclusive interaction

**Baseline target: WCAG 2.2 AA.** Implement and manually test:

- Keyboard access to all controls, drag/drop alternatives, visible focus and sensible reading/tab order.
- Focus remains inside modal while open and restores to the invoking button on close.
- Text and essential controls maintain appropriate color contrast; validate actual rendered combinations, not only token values.
- 44×44px mobile touch hit targets or sufficient spacing.
- At 200% text zoom, avoid clipped primary controls; at 400% zoom, critical chat and finance actions must remain accessible by reflow.
- Live timer announces state changes without speaking every second; accessible label exposes time remaining.
- New chat content uses polite live-region strategy only when appropriate; no stream-by-stream screen-reader spam.
- Charts have numerical tables, short text descriptions and non-color encodings.
- Reduced motion respected; any sound/notifications opt in.
- No mandatory swipe gestures, voice input, long press or drag to perform essential work.
- Error messages reference field and required correction without relying on color.
- Locale-aware number and date formatting; WAT timezone visible for due dates.

---

## 13. UX content system

### 13.1 Voice and tone

Flox should sound like a capable, concise operator. **Warm in interaction, exact in facts, skeptical of unsupported progress, neutral around debt.**

- Prefer `Your next payment is due 29 October` over `Don't forget your debt!`.
- Prefer `No verified outcome recorded this week` over `You made no progress`.
- Prefer `Two issue updates may be stale` over `Everything looks good`.
- Prefer `This would reduce your projected free cash below your reserve` over `You can't afford that` (unless rule definitively shows a shortfall).
- Prefer `Needs review` / `Unknown` over invented confidence.

### 13.2 Action verbs

Use predictable vocabulary: `Create`, `Add`, `Record`, `Start`, `Pause`, `Resume`, `Complete`, `Defer`, `Sync`, `Preview`, `Approve`, `Cancel`, `Correct`, `Export`, `Restore`.

Use `Record payment`, not `Pay now`, if no external payment is actually initiated. `Start focus` launches timer; `Complete task` changes task state but does not automatically assert milestone/business-outcome success.

### 13.3 Writing lengths

- Primary button max ~22 characters when possible.
- Navigation 1–2 words.
- Toast one sentence plus optional next action.
- Empty state headline ≤9 words, description ≤25 words, one clear primary action.
- Long financial explanations in expandable disclosures; key assumptions visible before approval.

---

## 14. Design tokens implementation

Suggested CSS variable baseline. Maintain one source of truth for tokens; Tailwind/theme mapping derives from them.

```css
:root {
  color-scheme: light;
  --flx-bg: #F7F8F5;
  --flx-panel: #FFFFFF;
  --flx-panel-muted: #F0F2ED;
  --flx-sidebar: #F1F3EF;
  --flx-ink: #171A19;
  --flx-ink-secondary: #535C58;
  --flx-ink-tertiary: #737D77;
  --flx-border: #DCE1D9;
  --flx-accent: #D8F44E;
  --flx-accent-hover: #C9E83D;
  --flx-accent-ink: #151A10;
  --flx-focus: #516E00;
  --flx-info: #3567BD;
  --flx-success: #147C57;
  --flx-warning: #9A6511;
  --flx-danger: #B33840;
  --flx-chat-user: #D8F44E;
  --flx-chat-assistant: #EFF1ED;
  --flx-radius-sm: 8px;
  --flx-radius-md: 12px;
  --flx-radius-lg: 16px;
  --flx-radius-bubble: 20px;
  --flx-sidebar-width: 244px;
  --flx-context-width: 380px;
  --flx-header-height: 52px;
  --flx-focus-ring: 0 0 0 3px rgba(81, 110, 0, .35);
}

[data-theme="dark"] {
  color-scheme: dark;
  --flx-bg: #101312;
  --flx-panel: #181D1A;
  --flx-panel-muted: #222A25;
  --flx-sidebar: #151A17;
  --flx-ink: #F1F4EF;
  --flx-ink-secondary: #B5C0B8;
  --flx-ink-tertiary: #8E9B91;
  --flx-border: #303B33;
  --flx-accent: #D8F44E;
  --flx-accent-hover: #E6FF74;
  --flx-accent-ink: #151A10;
  --flx-focus: #D8F44E;
  --flx-info: #77ADFF;
  --flx-success: #52D6A1;
  --flx-warning: #E9B462;
  --flx-danger: #FF8E91;
  --flx-chat-user: #D8F44E;
  --flx-chat-assistant: #252D27;
  --flx-focus-ring: 0 0 0 3px rgba(216, 244, 78, .40);
}

:where(button, a, input, textarea, select, [tabindex]):focus-visible {
  outline: 2px solid var(--flx-focus);
  outline-offset: 3px;
}

@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after {
    scroll-behavior: auto !important;
    animation-duration: 0.01ms !important;
    transition-duration: 0.01ms !important;
  }
}
```

**Implementation note:** Any later change to color, type or shape tokens should be made centrally and tested across finance, chat and issue management. Do not recreate Linear's CSS, inspect proprietary code for copying, or embed Snapchat assets.

---

## 15. Component states and interaction acceptance matrix

| Interaction | Rest | Hover/focus | Pending | Success | Failure |
|---|---|---|---|---|---|
| Create goal | `Add goal` | Border/focus ring | `Creating...` disabled double-click | Open canonical goal record | Retain draft + field error |
| Import tracker | `Import` | Summary tooltip | Record counts / progress | Imported count + source timestamp | Recoverable failed batch details |
| Complete task | Status `To do` | Quick status menu | Optimistic only if reversible | `Done` + audit record | Restore state and show error |
| Record debt payment | Draft entry | Explain principal/interest split | Locked posting preview | `Recorded` + ledger reference | No false cash update; retry safe |
| Start focus | Configured task | Start button focus | Create session idempotently | Live timer + task link | Clear retry; no phantom session |
| Send chat | Draft text | Send visible | Streaming & cancel affordance | Completed message | Draft retained, retry available |
| AI Tier 3 action | Proposal only | Preview diff | Explicit approval required | Server mutation link | No side effect, error details |
| Sync connector | Last known health | `Sync now` | Progress + cancel when safe | Last success and changes | Stale warning and diagnostics |

For every component, test with realistic long titles, extremely large numeric balances, negative cash, unknown APR, missing dates, long imported descriptions, stale sources and keyboard-only navigation.

---

## 16. Responsive implementation guide

### 16.1 Desktop layout behavior

- Default project list displays 5–7 meaningful columns max; use optional column toggles for density.
- AI context pane is collapsible; do not squeeze center below minimum comfortable list width.
- Sidebar project sections expand/collapse, remember preference; keyboard navigable.
- Finance uses a wider center panel with no permanent sidecar when detailed ledger is open, unless screen has room.
- Today supports more whitespace around primary commitments while project lists remain dense.

### 16.2 Tablet behavior

- Floating context pane overlays center or opens as drawer; background dim and focus management required.
- Preserve quick-add and command search, adapted to touch and external keyboard.
- Board columns horizontally scroll with clear visual hint and alternative `List` tab.
- Finance account/debt tables collapse secondary columns into row detail.

### 16.3 Mobile behavior

- One active pane at a time; subviews use back navigation and breadcrumbs.
- Priority task actions available with visible menu rather than hover.
- Chat message cards stretch near width with breathing room; don't exceed screen.
- Issue list rows show key, status, title and one relevant metadata label; rest in detail.
- Finance headline figures stack 2-up if readable, otherwise 1-up; maintain masked amount toggles.
- Approvals require explicit button, keyboard/tab accessible; no gesture-to-confirm for money.
- Bottom safe-area padding for composer, focus mini-player and navigation.

---

## 17. User flow specifications

### 17.1 Morning workflow

```text
Open Flox
   ↓
Chat greeting / Today summary (real records only)
   ↓
Tap "Plan today" or ask Flox
   ↓
Review suggestions: priority, goal, available time, financial urgency
   ↓
Edit Big Three → Confirm plan (version created)
   ↓
Start task-linked focus → Work → Finish
   ↓
Optional skill evidence / task completion
   ↓
End-day review: effort, execution, outcomes
```

### 17.2 Side quest promotion

```text
Side quest / idea
   ↓
Promote to life goal
   ↓
Commitment gate: Time | Money | Priority displacement | Evidence
   ↓
Known affordable? ─ No/Unknown → warn, offer Defer or Revise
         │
         Yes or explicitly overridden
         ↓
Goal definition + target + metric + review cadence
         ↓
Commit → audited goal record; task/project links preserved
```

### 17.3 Financial payment recording

```text
Debt detail → Record payment
   ↓
Select paying account, amount, currency, payment date
   ↓
Allocate principal / interest / fee, tie obligation
   ↓
Server validates balance, ledger posting, duplication
   ↓
Review exact before/after calculation + confirmation
   ↓
Post immutable transaction + debt event + obligation settlement
   ↓
Success with canonical ledger link; updated snapshot
```

### 17.4 Chat-driven project update

```text
User: "Move the second Xing task to tomorrow"
   ↓
Resolve exact task from chat context
   ↓
Check mirror ownership and write-back support
   ↓
If Flox-owned daily schedule: preview + allowed update
If source-owned due date: approval for source write-back or explanation
   ↓
Owner approves high-impact source edit where needed
   ↓
Execute typed backend action → show actual result and source status
```

### 17.5 Source import

```text
Project settings → Add connection
   ↓
Source details → Validate permissions / discovery
   ↓
Preview schema + records + mapping + duplicates + unsupported fields
   ↓
Approve import → batch sync → review result
   ↓
Project opens with source labels and last successful sync
```

---

## 18. Implementation and design QA checklist

### 18.1 Foundational design QA

- [ ] Flox has original mark, colors and component details; no copied product logos/assets.
- [ ] Both light and dark themes work across every core screen.
- [ ] Core navigation follows IA; chat opens immediately and remains accessible.
- [ ] Mobile bottom bar and safe areas handle common device sizes and virtual keyboards.
- [ ] Project views are keyboard-first and satisfy task-row density/readability.
- [ ] UI has no unknown data displayed as a zero, percent or false “live” status.
- [ ] Focus timer text/controls reflect persistent session state, not a decorative mock timer.
- [ ] Money actions have explicit currency, book, source basis and approval steps.

### 18.2 State and accessibility QA

- [ ] Components support loading, error, empty, stale, disabled and success.
- [ ] Every form works with keyboard, error messages and focus restoration.
- [ ] Live chat/tool result references open the corresponding records.
- [ ] Screen readers are not spammed by chat streaming or timer seconds.
- [ ] Reduced motion, 200% zoom and contrast checks pass.
- [ ] Long financial numbers, untranslated imports and long issue titles wrap/truncate sensibly.
- [ ] Dark-theme status colors remain distinct and accessible.

### 18.3 Backend interaction QA

- [ ] Visual success depends on actual backend response for AI actions and financial posting.
- [ ] Source-owned fields visually indicate read-only/write-back behavior.
- [ ] Source freshness appears on imported project answers, cards and details.
- [ ] Scoring drilldown shows rule version and source evidence.
- [ ] Current debt balance and liquidity totals reconcile with ledger inputs.
- [ ] Chat provider outage does not disable conventional UI.
- [ ] Source import wizard preserves mappings and does not create duplicates.

### 18.4 Snapshot coverage

Produce visual regression snapshots for:

1. Desktop light: Chat, Today, Project List, Project Detail, Finance, Goal Detail.
2. Desktop dark: same screens, plus timer and approval card.
3. Mobile light and dark: Chat with rich cards, Today, bottom nav, issue sheet, debt payment, focus mode.
4. Empty states: no project connection, no goals, no debts, no Gemini key.
5. Error/stale: failed sync, disconnected local host, missing FX, unknown APR, AI action rejected.
6. Accessibility: focus ring and 200% zoom on core navigation and chat composer.

---

## 19. Detailed design-to-development handoff

### 19.1 Delivery order

1. **Tokens, app shell, command palette and standard states.** Implement all shared layout primitives before creating 12 different page-specific styles.
2. **Chat foundation.** Thread list, composer, message components, evidence/source chips and action previews; connect to Gemini adapter through backend.
3. **Issue/project primitives.** Task rows, list/board, detail peek, filters and source indicators.
4. **Goal and Today surfaces.** Big Three, goal detail, side quests, plan snapshots, scores.
5. **Focus and skill progress.** Active timer, mini-player, practice/assessment cards.
6. **Financial surfaces.** Ledger and debt precision; approval flows before cosmetic dashboards.
7. **Reviews, integrations and responsive polish.** Finish evidence and stale state design before charts.

This is a **design implementation order**, not a substitute for the 12-step engineering roadmap in `prd.md`.

### 19.2 Component hierarchy suggestion

```text
AppShell
 ├─ WorkspaceTopBar
 │   ├─ CommandPaletteTrigger
 │   ├─ FocusMiniPlayer
 │   └─ SourceSyncIndicator
 ├─ PrimaryNav / MobileTabBar
 ├─ RouteContent
 │   ├─ ChatPage → ChatThread → MessageGroup → Action/Source Cards
 │   ├─ TodayPage → DailyBigThree → ScoreMetric → FocusStart
 │   ├─ GoalsPage → GoalList / SideQuestList → GoalDetail / Gate
 │   ├─ ProjectsPage → ProjectList → IssueList / Board / DetailPanel
 │   ├─ FinancePage → MoneyMetric / DebtTable / Ledger / Forecast
 │   ├─ SkillsPage → SkillList → SkillProgress / Assessment
 │   └─ InsightsPage → ReviewSummary / Charts / Evidence
 └─ ContextPane / ApprovalDrawer / GlobalToast
```

### 19.3 Codex engineering directives

- Build accessible primitives and domain services; do not bake Gemini client calls into React UI components.
- Shared components in `src/components`, feature wrappers in `src/features`, tokens in CSS/theme config, route content in `app`.
- Record and honor keyboard semantics, action tiers, optimistic-update restrictions and read-only source ownership.
- Use actual API schemas and fixture states from `prd.md`; do not substitute invented financial data in live pages.
- Before opening an implementation step, record UX acceptance criteria and screens affected.
- Ensure component tests, interaction tests and snapshots cover each page in both themes.
- Match **intent and interaction quality** from reference products while keeping Flox unmistakably separate.
- Keep the first-run experience meaningful with no connected data or AI key.
- No release can be called complete when required empty, offline, stale and error states are missing.

---

## 20. Reference patterns and independent identity

### 20.1 What to learn from Linear

- High information density without visual noise.
- Projects → milestones/issues → cycles and goal-oriented grouping.
- Custom filters, multiple views of the same data, command palette, shortcuts and quick peek.
- Predictable status/picker controls, crisp hierarchy, rapid transitions.

**Reference:** [Linear Projects](https://linear.app/docs/projects), [Custom Views](https://linear.app/docs/custom-views), [Display Options](https://linear.app/docs/display-options), [Conceptual Model](https://linear.app/docs/conceptual-model), [The Linear Method](https://linear.app/method).

### 20.2 What to learn from Snapchat

- Chat as a first-class destination, fast open/resume, immediate composer.
- Conversation-list recency and frictionless thread navigation.
- Friendly shapes and high-recognition accent/color contrast.
- Mobile thumb reach and compact context actions.

**Reference:** [Snapchat: Start a chat](https://help.snapchat.com/hc/en-us/articles/7012328141076-How-to-Start-a-Chat-on-Snapchat), [Snapchat: How to use](https://help.snapchat.com/hc/en-gb/articles/7012332815508-How-to-Use-Snapchat).

### 20.3 Flox differentiation

The key distinction is that **chat is the control layer for evidence-based operational systems**. Flox's yellow-green accent is neither Snapchat's exact yellow nor a Linear purple/black reproduction. Financial rigor, scoring provenance, local ownership, and the relationship between goals and imported execution data are Flox's product identity—not cosmetic copies of either inspiration.

---

## 21. Global design definition of done

A screen is finished only when:

1. User can understand the page's primary question and take its primary action.
2. Visual hierarchy follows Flox tokens, typography and layout rules.
3. Sources, uncertainty, currency, financial book and time context are visible where material.
4. Full keyboard/touch operation exists; screen reader and focus paths are deliberate.
5. Pending/success/error/empty/offline/stale states exist and are truthful.
6. Chat proposals require the same server policy as manual operations.
7. The screen works at mobile, tablet, desktop, light and dark sizes.
8. Real imported records never lose their external provenance or become fake progress.
9. Automated interaction tests and visual snapshots pass.
10. The final interface feels like **Flox**, not a stitched screenshot of Linear and Snapchat.

**End of `design.md`.**
