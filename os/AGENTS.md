# FLOX engineering notes

- `os_financial_transactions` is the only authoritative financial ledger.
- Store money as integer minor units; never persist binary floating-point money.
- Forecasts, commitments, budgets, debt principal and actual spend are distinct.
- Posted edits use reversal/correction records and audit events, never deletion.
- Scope every finance operation by `user_id` and use `os/lib/finance.php`.
- Keep forecast, commitment, debt principal, interest expense and available cash as separate measures.
- Run `php worker.php --schedule` periodically for durable Finance check-in reminder delivery; the Finance page also catches up overdue reviews when reopened.
- Chat & Notes records live in `os_chat_threads`, `os_chat_messages`, `os_notes`, `os_note_links`, and `os_reminders`; do not introduce separate Ideas, Diary, or Side Quest stores.
- Scope every thread, note, search, reminder, and conversion to the signed-in `user_id`. Diary content must not enter default Gemini context or default search; only an explicit single-entry share may send it.
- The Gemini reply cap is 5,000 output tokens. Surface `MAX_TOKENS` metadata as a potentially incomplete response, and preserve failed messages for retry.
- Universal reminder delivery is registered as `os_reminders_due` in the shared scheduler; run `php worker.php --schedule` periodically. Browser timers alone are not durable.
- Gemini may propose only the declared note and reminder functions. Persist proposals with assistant messages and require explicit owner confirmation before writes; validate all arguments and user/thread ownership server-side. Never execute arbitrary SQL or treat model output as authorization.
- Stream chat text from Gemini SSE and persist the final message only after the stream ends. Keep the failed-message retry path when provider streaming fails.
- Conversation summaries are user-triggered, may include a diary-linked thread only after explicit confirmation, and must open as editable unsaved note drafts linked to the source thread.
- Portfolio evaluation imports belong in `os_project_portfolio_evaluations`; reported revenue, cost, and grind must never create ledger, focus, XP, task, milestone, or goal records.
- `portfolio-2026-10-29:*` identifiers are stable import keys. Skip ambiguous matches instead of guessing.
