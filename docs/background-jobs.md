# Background jobs, schedules and provider adapters

Run migrations first:

```bash
php migrate.php
```

Run the worker and dispatch due schedules from one cPanel cron entry every minute:

```bash
cd /path/to/xing && /usr/local/bin/php worker.php --schedule --limit=20
```

The worker is CLI-only. Jobs are claimed atomically, support delayed execution, priority, deduplication, bounded exponential retries, stale-lock recovery and a terminal `dead` state. `scheduled_jobs` converts due schedules into deduplicated jobs. The initial schedule queues the existing weekly analytics communication.

Product modules register handlers through `XinngJobRegistry::register()` and enqueue work with `xinng_enqueue_job()`. External services implement `XinngProviderAdapter` and execute through `xinng_execute_provider()`, which requires an idempotency key and records the provider operation without storing credentials.

Operational checks:

- Alert when queued jobs are older than their expected service window.
- Alert on any `dead` job and repeated provider failure.
- Keep the cron process single-purpose and use the production PHP binary.
- Never expose `worker.php` over HTTP or place provider secrets in job payloads.
- Retry dead jobs only after fixing the underlying cause and use a new deduplication key when a genuinely new operation is intended.

