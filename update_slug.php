<?php
require_once __DIR__.'/config.php';
header('Content-Type: application/json; charset=utf-8');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['user_id'])) { echo json_encode(['ok' => false, 'error' => 'auth']); exit; }
$user_id = (int)$_SESSION['user_id'];
$page_id = (int)($_POST['page_id'] ?? 0);
$new_slug_raw = trim($_POST['slug'] ?? '');
$token = $_POST['csrf_token'] ?? null;
if (!verify_csrf_token($token)) { echo json_encode(['ok' => false, 'error' => 'csrf']); exit; }
if ($page_id < 0 || $new_slug_raw === '') { echo json_encode(['ok' => false, 'error' => 'invalid']); exit; }

$pdo = get_db_connection();
if (!$pdo) { echo json_encode(['ok' => false, 'error' => 'db']); exit; }
xinng_ensure_short_link_tables($pdo);
xinng_ensure_page_builder_tables($pdo);

// Legacy accounts without a personal page can claim a handle without publishing a page.
if ($page_id === 0) {
    $check = xinng_validate_page_slug($pdo, $new_slug_raw);
    if (!$check['ok']) { echo json_encode($check); exit; }
    try {
        $before = xinng_begin_page_change($pdo, $user_id);
        if ($before !== null) throw new RuntimeException('Personal page already exists.');
        $pdo->prepare("INSERT INTO pages(user_id,page_type,slug,title,is_published,status,created_at,updated_at)
            VALUES (?,'creator',?,?,0,'draft',NOW(),NOW())")->execute([$user_id,$check['slug'],$_SESSION['user_name'] ?? 'Profile']);
        xinng_check_page_change($pdo, $user_id, $before);
        $pdo->commit();
        echo json_encode(['ok'=>true,'slug'=>$check['slug']]);
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['ok'=>false,'error'=>$error instanceof XinngHandleCooldown ? $error->getMessage() : 'Unable to claim this handle. Refresh and try again.']);
    }
    exit;
}
if (!xinng_feature('pages') && (int)(xinng_personal_page($pdo, $user_id)['id'] ?? 0) !== $page_id) xinng_unavailable(true);

// verify ownership
$stmt = $pdo->prepare('SELECT user_id FROM pages WHERE id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$page_id]);
$owner = $stmt->fetchColumn();
if (!$owner || (int)$owner !== $user_id) { echo json_encode(['ok' => false, 'error' => 'forbidden']); exit; }

$slugCheck = xinng_validate_page_slug($pdo, $new_slug_raw, $page_id);
if (!$slugCheck['ok']) { echo json_encode(['ok' => false, 'error' => $slugCheck['error']]); exit; }
$new_slug = $slugCheck['slug'];

// update
$stmt = $pdo->prepare('UPDATE pages SET slug = ?, updated_at = NOW() WHERE id = ? AND user_id = ? AND deleted_at IS NULL');
try {
    $before = xinng_begin_page_change($pdo, $user_id);
    $stmt->execute([$new_slug, $page_id, $user_id]);
    xinng_check_page_change($pdo, $user_id, $before);
    $pdo->commit();
    echo json_encode(['ok' => true, 'slug' => $new_slug]);
} catch (XinngHandleCooldown $e) {
    $pdo->rollBack();
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'db']);
}
