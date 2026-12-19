# Flox prioritized-work reconciliation — dry-run preview

Generated for 3 November 2026, Africa/Lagos. This is a **read-only preview**. No Flox, tracker, finance, goal, project, task, milestone, sidequest, recurrence, or ledger record was changed.

## Discovery result and blocker

- The repository confirms isolated `os_*` records, an external-authoritative Xing tracker, audit facilities, recurrence identity fields, and finance/task separation.
- The existing applied skills/life-goals report provides evidence for goal ID `1` (“50 Million”) and audience goal ID `20`. It does not prove their current state on 3 November.
- MySQL could not be queried. XAMPP showed a stale running PID, then a clean restart ended with “MySQL shutdown unexpectedly.” Therefore live IDs, current states, exact task matches, source mappings and recurrence IDs remain unverified.
- Because the brief requires live inspection and ambiguous matches must never auto-merge, all task matches are held as `CONFLICT` except the gated Xing tracker link. Applying is blocked.

## Proposed hierarchy

Goals remain context-only: Eunice Canada move; ₦50m target; Learn & Certify; audience growth; historical/paused Build 10 Websites. Tasks do not update their numeric progress.

Project order:

1. Ofissa — Commercial Operations
2. Aqqute — Clients & Delivery
3. Nonagon — Equipment OS & Marketplace
4. Xing / Xinng — Event Platform & Roadmap (external-authoritative)
5. Oil & Gas Playbook — Writing & Publication
6. Flox Migration & Setup (temporary; complete only after approved verification)

Safer — Drug Identification remains a separate, capped sidequest. Other optional ideas stay paused/backlog. PHIF remains closed, standalone Alaigbo archived, and Nano game deferred behind the existing Xing milestone gate.

Proposed task states are `todo` for P0 and `backlog` for P1/P2. The import must not mark any item `in_progress`; that remains an owner execution decision.

## Row-by-row plan

The canonical 24 rows, stable keys, priority order, proposed parent and gating metadata are in [`../imports/priority-work-20261103.fixture.json`](../imports/priority-work-20261103.fixture.json). Every `CONFLICT` means “query live records and choose REUSE / UPDATE / CREATE / LINK / NO-OP after evidence,” not “create.”

| Order | Tier | Parent | Proposed task | Current ID/state | Dry-run action | Reason |
|---:|:---:|---|---|---|---|---|
| 1 | P0 | Ofissa | Review deals/leads and reconcile contacts | unavailable | CONFLICT | May overlap Current Deals and Leads / Collate contacts; compiled contacts is reported done |
| 2 | P0 | Ofissa | Follow up qualified prospects | unavailable | CONFLICT | Must reuse active lead records and known follow-up dates |
| 3 | P0 | Ofissa | Progress PCE quotations, POs and proposals | unavailable | CONFLICT | May overlap POs for PCEs |
| 4 | P0 | Aqqute | Review deliverables, invoices and support issues | unavailable | CONFLICT | Do not infer payment or income |
| 5 | P0 | Aqqute | Recurring-service prospect shortlist | unavailable | CONFLICT | Existing outreach records unknown |
| 6 | P0 | Aqqute | Higher-value software offers | unavailable | CONFLICT | Existing proposal records unknown |
| 7 | P0 | Nonagon | Complete marketplace payment integration | unavailable | CONFLICT | Marketplace is in progress, not a fresh launch |
| 8 | P0 | Nonagon | Test complete marketplace flow | unavailable | CONFLICT | Distinct verification task; may already exist |
| 9 | P0 | Xing | Audit launched Event module | unavailable | CONFLICT | Event launch is done; tracker remains authoritative |
| 10 | P0 | Sidequest: Safer | Verify addressee and prepare NAFDAC letter | unavailable | CONFLICT | Keep capped; sending requires owner review |
| 11 | P1 | Nonagon | Vendor onboarding/listing verification | unavailable | CONFLICT | Reconcile Launch Nonagon / List Vendors |
| 12 | P1 | Nonagon | Marketplace agents workflow | unavailable | CONFLICT | Reconcile existing Agents item |
| 13 | P1 | Nonagon | Equipment OS review and Ofissa pilot | unavailable | CONFLICT | Existing app review may overlap |
| 14 | P1 | Nonagon | Test SaaS onboarding | unavailable | CONFLICT | Existing onboarding work unknown |
| 15 | P1 | Xing | Onboard Event organizers | unavailable | CONFLICT | Mirror tracker; no transaction inference |
| 16 | P1 | Xing | Resume next approved tracker milestone | source milestone unavailable | LINK | Never invent roadmap work; Nano gate stays closed |
| 17 | P1 | Aqqute | Assign delivery/support owners | unavailable | CONFLICT | Owners must not be invented |
| 18 | P2 | Oil & Gas Playbook | Reconcile manuscript scope/release plan | unavailable | CONFLICT | Reuse one book project and actual outline |
| 19 | P2 | Oil & Gas Playbook | Reconcile essential interviews | unavailable | CONFLICT | Preserve actual interview notes/statuses |
| 20 | P2 | Oil & Gas Playbook | Finish production checklist | unavailable | CONFLICT | Do not duplicate overlapping 38-item views |
| 21 | P2 | Nonagon | Continue Insight/content workflow | unavailable | CONFLICT | Preserve series and occurrence IDs |
| 22 | P2 | Linked marketing projects | Maintain audience-content tasks | unavailable | CONFLICT | Preserve channel tasks and real metrics |
| 23 | P2 | Ofissa | Review NAPE/PETAN/NCEC/DUNS | unavailable | CONFLICT | May map to four distinct existing tasks |
| 24 | P2 | Learning | Choose one immediate pathway | unavailable | CONFLICT | Do not activate every certification idea |

## Proposed differences requiring approval

- Goal ID `1`: if its target is still December 2026, preview changing it to May 2027. This is approval-required and is not in an apply set.
- Preserve owner-reported completions by updating existing entries only, using `reported_completed_on=2026-11-03` when the real completion timestamp is unknown.
- Archive remaining standalone PHIF commitments only after a live preview. Never recreate completed PHIF website history.
- Keep Xing/Xinng aliases mapped to one project and preserve external tracker authority until an explicitly approved cutover.
- Add ordering metadata so P0 precedes P1 and P2; do not mark the whole board in progress.

## Safety verification from code inspection

- Task completion writes completion/domain/XP records but does not call the finance transaction service.
- Financial writes are isolated in the finance domain and `os_financial_transactions` remains authoritative.
- The proposed fixture contains no amounts, forecasts, expected income, task monetary value, or finance automations.

## Apply gate

Do not approve an apply yet. First restore MySQL availability, rerun the dry-run against the real owner record and Xing tracker, resolve every conflict, review the exact archive list, and separately approve or reject the ₦50m target-date change. Only then create a backup and run an idempotent approved apply twice.
