<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/background-jobs.php';
require_once __DIR__ . '/services/ProviderAdapter.php';
require_once __DIR__ . '/os/lib/bootstrap.php';

$pdo = get_db_connection();
if (!$pdo) { fwrite(STDERR, "Database connection failed.\n"); exit(1); }
$arguments = array_slice($argv, 1);
$limit = 20;
foreach ($arguments as $argument) if (preg_match('/^--limit=(\d+)$/', $argument, $match)) $limit = max(1, min(500, (int)$match[1]));
$workerId = gethostname() . ':' . getmypid();

XinngJobRegistry::register('weekly_analytics', static fn(array $payload, PDO $pdo): array => ['sent'=>xinng_send_due_weekly_analytics_reports()]);
XinngJobRegistry::register('platform_housekeeping', static fn(array $payload, PDO $pdo): array => ['released'=>xinng_release_stale_jobs($pdo, (int)($payload['stale_minutes'] ?? 15))]);
XinngJobRegistry::register('finance_daily_checkins', static function(array $payload, PDO $pdo): array {
    os_ensure_schema($pdo);
    os_finance_ensure_schema($pdo);
    $now = new DateTimeImmutable('now', new DateTimeZone('Africa/Lagos'));
    $users = $pdo->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN);
    $delivered = 0;
    foreach ($users as $userId) {
        $checkin = os_finance_checkin($pdo, (int)$userId, $now);
        if (!empty($checkin['delivered_at'])) $delivered++;
    }
    return ['checkins_checked'=>count($users),'reminders_delivered'=>$delivered];
});
XinngJobRegistry::register('finance_recurring_inflows', static function(array $payload, PDO $pdo): array {
    os_ensure_schema($pdo);os_finance_ensure_schema($pdo);$users=$pdo->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN);$created=0;foreach($users as $userId)$created+=os_finance_generate_inflows($pdo,(int)$userId,90);return ['users_checked'=>count($users),'occurrences_created'=>$created];
});
XinngJobRegistry::register('os_reminders_due', static function(array $payload, PDO $pdo): array {
    os_ensure_schema($pdo);
    if (!function_exists('xinng_ensure_communication_tables') || !function_exists('xinng_create_notification')) {
        throw new RuntimeException('Flox notification service is unavailable.');
    }
    xinng_ensure_communication_tables($pdo);
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $due = $pdo->prepare("SELECT id,user_id,title,message,linked_entity_type,linked_entity_id FROM os_reminders WHERE delivered_at IS NULL AND ((status='scheduled' AND remind_at<=?) OR (status='snoozed' AND snoozed_until<=?)) ORDER BY remind_at,id LIMIT 200");
    $stamp = $now->format('Y-m-d H:i:s');
    $due->execute([$stamp, $stamp]);
    $delivered = 0;
    foreach ($due->fetchAll() as $reminder) {
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT * FROM os_reminders WHERE id=? AND user_id=? FOR UPDATE');
            $lock->execute([(int)$reminder['id'], (int)$reminder['user_id']]);
            $current = $lock->fetch();
            if (!$current || $current['delivered_at'] !== null ||
                !(($current['status'] === 'scheduled' && $current['remind_at'] <= $stamp) ||
                  ($current['status'] === 'snoozed' && $current['snoozed_until'] !== null && $current['snoozed_until'] <= $stamp))) {
                $pdo->commit();
                continue;
            }
            $pdo->prepare("UPDATE os_reminders SET status='due',delivered_at=?,updated_at=NOW() WHERE id=? AND user_id=?")->execute([$stamp, (int)$current['id'], (int)$current['user_id']]);
            $href = match ($current['linked_entity_type'] ?? '') {
                'note', 'chat_thread' => '/os/#chat',
                'project' => '/os/projects/' . (int)$current['linked_entity_id'],
                'task' => '/os/#todo',
                'debt', 'financial_obligation' => '/os/#finance',
                default => '/os/#chat',
            };
            xinng_create_notification($pdo, (int)$current['user_id'], 'reminder', (string)$current['title'], (string)($current['message'] ?? 'A reminder you scheduled is due.'), $href);
            $pdo->commit();
            $delivered++;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    return ['reminders_delivered'=>$delivered];
});

try {
    if (in_array('--schedule', $arguments, true)) {
        xinng_dispatch_due_schedules($pdo);
        $users=$pdo->query('SELECT DISTINCT user_id FROM os_recurrence_rules WHERE status=\'active\'')->fetchAll(PDO::FETCH_COLUMN);
        $generated=0;foreach($users as $recurrenceUserId)$generated+=os_generate_recurrences($pdo,(int)$recurrenceUserId);
        fwrite(STDOUT,"Recurring tasks generated: {$generated}\n");
    }
    xinng_release_stale_jobs($pdo);
    $processed = 0;
    while ($processed < $limit && ($job = xinng_claim_job($pdo, $workerId, ['default','communications']))) {
        xinng_run_job($pdo, $job);
        $processed++;
    }
    fwrite(STDOUT, "Jobs processed: {$processed}\n");
} catch (Throwable $e) {
    fwrite(STDERR, 'Worker failed: ' . $e->getMessage() . "\n");
    exit(1);
}
