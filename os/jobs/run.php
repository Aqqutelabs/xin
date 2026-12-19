<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/lib/bootstrap.php';

try {
    $pdo = os_db();
} catch (Throwable $exception) {
    fwrite(STDERR, "Execution OS database unavailable.\n");
    exit(1);
}
$limit = max(1, min(50, (int)($argv[1] ?? 10)));
$processed = 0;

while ($processed < $limit) {
    $pdo->beginTransaction();
    // A plain transactional row lock supports the older MariaDB builds common on cPanel/XAMPP.
    // Concurrent runners may briefly serialize here, but cannot claim the same job.
    $stmt = $pdo->query("SELECT * FROM os_jobs WHERE status='queued' AND available_at <= NOW() ORDER BY id LIMIT 1 FOR UPDATE");
    $job = $stmt->fetch();
    if (!$job) {
        $pdo->commit();
        break;
    }
    $pdo->prepare("UPDATE os_jobs SET status='running', attempts=attempts+1, locked_at=NOW() WHERE id=?")->execute([(int)$job['id']]);
    $pdo->commit();

    try {
        // Stage 1 intentionally accepts only housekeeping. AI briefs are added behind the same queue in Stage 3.
        if ($job['job_type'] !== 'housekeeping') throw new RuntimeException('Unsupported job type: ' . $job['job_type']);
        $pdo->prepare("UPDATE os_jobs SET status='completed', completed_at=NOW(), last_error=NULL WHERE id=?")->execute([(int)$job['id']]);
    } catch (Throwable $exception) {
        $retry = (int)$job['attempts'] + 1 < 3;
        $stmt = $pdo->prepare("UPDATE os_jobs SET status=?, available_at=IF(?=1, DATE_ADD(NOW(), INTERVAL 15 MINUTE), available_at), last_error=? WHERE id=?");
        $stmt->execute([$retry ? 'queued' : 'failed', $retry ? 1 : 0, mb_substr($exception->getMessage(), 0, 1000), (int)$job['id']]);
    }
    $processed++;
}

echo "Execution OS jobs processed: {$processed}\n";

