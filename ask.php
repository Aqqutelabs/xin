<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';
require_once __DIR__.'/includes/ask-handles.php';
session_start();
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex');

function askHtml($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function askQuery(string $sql, array $args = []): PDOStatement {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
function askFail(string $message, int $code = 422): void {
    global $pdo;
    if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code($code);
    exit($message);
}
function askLimit(string $key, int $limit): void {
    $bucket = hash('sha256', $key);
    askQuery('INSERT INTO ask_limits(bucket,expires) VALUES (?,NOW()+INTERVAL 10 MINUTE)
        ON DUPLICATE KEY UPDATE hits=IF(expires<=NOW(),1,hits+1),
        expires=IF(expires<=NOW(),NOW()+INTERVAL 10 MINUTE,expires)', [$bucket]);
    if (askQuery('SELECT hits FROM ask_limits WHERE bucket=?', [$bucket])->fetchColumn() > $limit)
        askFail('Please wait a few minutes before sending again.', 429);
}

$base = rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])), '/');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!preg_match('~^'.preg_quote($base,'~').'/ask(?:/([a-z0-9_-]+))?/?$~iD', $path, $match))
    askFail('Link not found.',404);
$handle = $match[1] ?? '';
$public = $handle !== '';
$id = (int)($_SESSION['user_id'] ?? 0);
if (!$public && !$id) {
    header("Location: $base/signin");
    exit;
}
$token = csrf_token();
session_write_close();
$pdo = get_db_connection();
if (!$pdo) askFail('Ask is temporarily unavailable.',503);
if ($public) {
    $owner = askQuery('SELECT user_id FROM ask_handles WHERE handle=?',[strtolower($handle)])->fetchColumn();
    if ($owner) {
        $id = (int)$owner;
    } elseif (preg_match('/-([1-9]\d*)$/D',$handle,$parts)) {
        $id = (int)$parts[1];
    } else {
        askFail('Link not found.',404);
    }
}
$user = askQuery("SELECT name,avatar_url FROM users WHERE id=? AND status='active' AND deleted_at IS NULL",[$id])->fetch();
if (!$user) askFail('Link not found.',404);
$name = $user['name'];
$slug = trim(substr(preg_replace('/[^a-z0-9]+/','-',strtolower($name)),0,32),'-') ?: 'xing';
$profile = askQuery('SELECT * FROM ask_profiles WHERE user_id=?',[$id])->fetch();
if (!$profile) {
    $generated = $slug.'-'.$id;
    if ($public && $handle !== $generated) askFail('Link not found.',404);
    askQuery('INSERT IGNORE INTO ask_profiles(user_id,handle) VALUES (?,?)',[$id,$generated]);
    $profile = askQuery('SELECT * FROM ask_profiles WHERE user_id=?',[$id])->fetch();
}
if ($public && $handle !== $profile['handle']) {
    if (!$owner) askFail('Link not found.',404);
    if (in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true)) {
        header("Location: $base/ask/".$profile['handle'], true, 302);
        exit;
    }
}
$link = xinng_public_base_url().'/ask/'.$profile['handle'];
$open = (bool)$profile['accepting'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['token'] ?? null) || !verify_csrf_token($_POST['token']))
        askFail('Refresh the page and try again.',403);
    $action = $_POST['action'] ?? '';
    if (!$public && in_array($action, ['check_handle', 'change_handle'], true)) askChangeHandle($id, $action === 'change_handle');
    $body = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';
    if ($public || $action === 'answer') {
        if (!mb_check_encoding($body,'UTF-8') || mb_strlen($body)>240 || !preg_match('/[^\s\p{C}]/u',$body))
            askFail('Write between 1 and 240 characters.');
        $body = preg_replace('/\s+/u',' ',$body);
    }
    $pdo->beginTransaction();
    if ($public) {
        if ($action !== 'send' || !askQuery('SELECT accepting FROM ask_profiles WHERE user_id=? FOR UPDATE',[$id])->fetchColumn())
            askFail('This inbox is closed.',403);
        if (preg_match('~\b(kys|kill yourself|go die|fuck|bitch|slut|nigg(?:er|a))\b|https?://|www\.~iu',$body))
            askFail('Keep it kind and leave out links.');
        askQuery('DELETE FROM ask_limits WHERE expires<=NOW() LIMIT 100');
        askLimit('send:'.$_SERVER['REMOTE_ADDR'],10);
        askLimit('duplicate:'.$id.':'.mb_strtolower($body),1);
        askQuery('INSERT INTO ask_messages(recipient,question) VALUES (?,?)',[$id,$body]);
    } elseif ($action === 'toggle') {
        askQuery('UPDATE ask_profiles SET accepting=? WHERE user_id=?',[($_POST['open'] ?? '')==='1' ? 1 : 0,$id]);
    } else {
        $mid = filter_var($_POST['id'] ?? '',FILTER_VALIDATE_INT);
        $where = ' WHERE id=? AND recipient=? AND reported_at IS NULL';
        $args = [$mid,$id];
        if (!$mid || !askQuery('SELECT id FROM ask_messages'.$where.' FOR UPDATE',$args)->fetchColumn())
            askFail('Message unavailable.',404);
        switch ($action) {
            case 'delete': askQuery('DELETE FROM ask_messages'.$where,$args); break;
            case 'report': askQuery('UPDATE ask_messages SET reported_at=NOW(),answer=NULL'.$where,$args); break;
            case 'answer': askQuery('UPDATE ask_messages SET answer=?'.$where,[$body,$mid,$id]); break;
            default: askFail('Unknown action.');
        }
    }
    $pdo->commit();
    exit('OK');
}
if (!$public) {
    $unlockTime = askUnlockTime($id);
    $before = filter_input(INPUT_GET,'before',FILTER_VALIDATE_INT) ?: PHP_INT_MAX;
    $messages = askQuery('SELECT * FROM ask_messages WHERE recipient=? AND reported_at IS NULL AND id<? ORDER BY id DESC LIMIT 31',[$id,$before])->fetchAll();
    $more = count($messages)>30;
    if ($more) array_pop($messages);
}
$avatar = trim($user['avatar_url'] ?? '');
if ($avatar && !preg_match('~^https?://~i',$avatar)) $avatar = $base.'/'.ltrim($avatar,'/');
require __DIR__.'/includes/ask-view.php';
