<?php
require_once __DIR__.'/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

/* Temporary authentication diagnostics. Contains stage names and timings only:
 * never credentials, tokens, email addresses, session IDs, or request bodies. */
$authTraceEnabled = $APP_ENV !== 'production' || xinng_env('XINNG_AUTH_DIAGNOSTICS') === '1';
$authTraceId = bin2hex(random_bytes(6));
$authTraceStarted = microtime(true);
function xinng_auth_trace(string $stage, array $context = []): void {
    global $authTraceEnabled, $authTraceId, $authTraceStarted;
    if (!$authTraceEnabled) return;
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
    $safe = array_intersect_key($context, array_flip(['result', 'driver_code', 'user_found', 'session_status']));
    $record = [
        'time' => date(DATE_ATOM),
        'request_id' => $authTraceId,
        'stage' => $stage,
        'elapsed_ms' => round((microtime(true) - $authTraceStarted) * 1000, 1),
        'memory_bytes' => memory_get_usage(true),
    ] + $safe;
    error_log(json_encode($record, JSON_UNESCAPED_SLASHES) . PHP_EOL, 3, $logDir . '/auth-diagnostic.log');
}
register_shutdown_function(static function (): void {
    $error = error_get_last();
    xinng_auth_trace('request.shutdown', ['result' => $error ? 'php_error_' . $error['type'] : 'clean']);
});

xinng_auth_trace('bootstrap.complete');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    xinng_auth_trace('post.received');
    $email = xinng_normalize_email((string)($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        xinng_auth_trace('input.rejected', ['result' => 'csrf']);
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } elseif ($email === '' || $password === '') {
        xinng_auth_trace('input.rejected', ['result' => 'missing_fields']);
        $errors[] = 'Both email and password are required.';
    } else {
        xinng_auth_trace('database.connect.start');
        $pdo = get_db_connection();
        xinng_auth_trace('database.connect.finish', ['result' => $pdo ? 'connected' : 'failed']);
        if ($pdo) {
            xinng_ensure_auth_security_tables($pdo);
            if (xinng_auth_rate_limited($pdo, 'signin', $email, 5, 900)) {
                xinng_record_auth_event($pdo, 'signin', 'blocked', null, $email, ['reason' => 'rate_limit']);
                $errors[] = 'Too many sign-in attempts. Please wait 15 minutes and try again.';
            } else {
            xinng_auth_trace('user.query.start');
            $stmt = $pdo->prepare('SELECT id, email, password_hash, name, status FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            xinng_auth_trace('user.query.finish', ['user_found' => $user ? 'yes' : 'no']);
            xinng_auth_trace('password.verify.start');
            $passwordValid = $user ? password_verify($password, $user['password_hash']) : password_verify($password, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            if ($user && $passwordValid && ($user['status'] ?? 'active') === 'active') {
              xinng_auth_trace('password.verify.finish', ['result' => 'valid']);
              xinng_auth_trace('session.start.begin', ['session_status' => (string)session_status()]);
              if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
                throw new RuntimeException('Unable to start the authenticated session.');
              }
              session_regenerate_id(true);
              $_SESSION['user_id'] = $user['id'];
              $_SESSION['user_name'] = $user['name'];
              $newHash = password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT) ? password_hash($password, PASSWORD_DEFAULT) : $user['password_hash'];
              $pdo->prepare('UPDATE users SET password_hash = ?, last_login_at = NOW(), updated_at = NOW() WHERE id = ?')->execute([$newHash, (int)$user['id']]);
              xinng_record_auth_event($pdo, 'signin', 'succeeded', (int)$user['id'], $email);
              xinng_auth_trace('session.write.complete', ['session_status' => (string)session_status()]);

              $device = 'Web browser';
              $location = 'Current session';
              $time = date('Y-m-d H:i:s');
              $redirect = xinng_start_page();
              if (xinng_feature('qr') && !empty($_SESSION['pending_qr'])) {
                xinng_auth_trace('pending_qr.persist.start');
                $savedId = xinng_persist_pending_qr($pdo, $_SESSION['pending_qr'], (int)$user['id']);
                if ($savedId > 0) $_SESSION['pending_qr']['saved_qr_id'] = $savedId;
                $redirect = 'qr_codes.php';
                xinng_auth_trace('pending_qr.persist.finish', ['result' => $savedId > 0 ? 'saved' : 'not_saved']);
              }
              session_write_close();
              xinng_auth_trace('session.lock.released', ['session_status' => (string)session_status()]);

              xinng_auth_trace('notification.create.start');
              try { xinng_create_notification($pdo, (int)$user['id'], 'security', 'Signed in successfully', 'Your account was accessed from this browser session.', 'dashboard.php'); } catch (Throwable $e) { error_log('Login notification failed: ' . $e->getMessage()); }
              xinng_auth_trace('notification.create.finish');
              xinng_auth_trace('login_alert.send.start');
              try { xinng_send_login_alert_email((int)$user['id'], $user['email'] ?? $email, $user['name'], $device, $location, $time); } catch (Throwable $e) { error_log('Login alert failed: ' . $e->getMessage()); }
              xinng_auth_trace('login_alert.send.finish');
              xinng_auth_trace('redirect.send', ['result' => $redirect]);
              header('Location: ' . $redirect, true, 303);
              exit;
            } else {
                xinng_auth_trace('password.verify.finish', ['result' => 'invalid']);
                xinng_record_auth_event($pdo, 'signin', 'failed', $user ? (int)$user['id'] : null, $email, ['reason' => $user && ($user['status'] ?? 'active') !== 'active' ? 'inactive' : 'credentials']);
                $errors[] = 'Invalid credentials.';
            }
            }
        } else {
            $errors[] = 'Unable to connect to the database.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sign in — <?= htmlspecialchars($APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/brand.css">
  <link rel="stylesheet" href="assets/css/auth.css?v=<?= filemtime(__DIR__ . '/assets/css/auth.css') ?>">
  <?php require __DIR__ . '/includes/google-analytics.php'; ?>
</head>
<body class="auth-page">
  <main class="auth-wrap">
    <aside class="auth-story" aria-label="Welcome to Xinng">
      <a href="index.php" class="auth-home">xin.ng <span aria-hidden="true">&nearr;</span></a>
      <div class="auth-story-copy"><p class="auth-eyebrow">A PLACE FOR YOUR DIFFERENT SIDES</p><h2>Make yourself<br>at home.</h2><p>Your profile, your work, your next big idea.<br>Bring it all together with Xinng.</p></div>
      <div class="auth-mascot"><img src="assets/images/drag-xinng/stare.png" alt="Xinng the dragon" width="1254" height="1254"></div>
      <p class="auth-story-foot">One home. More possibilities.</p>
    </aside>
    <section class="auth-card" aria-labelledby="auth-title">
      <div class="auth-head">
        <a class="xinng-brand xinng-brand--auth" href="<?= e(xinng_public_base_url()) ?>/index.php" aria-label="Xinng home"><img class="xinng-brand__image" src="<?= e(xinng_brand_logo_url(xinng_public_base_url())) ?>" alt="Xinng" width="1736" height="906"></a>
        <h1 id="auth-title">Welcome back.</h1>
        <p class="small">Sign in to pick up where you left off.</p>
      </div>

      <?php foreach ($errors as $err): ?>
        <div class="error" role="alert"><?= htmlspecialchars($err) ?></div>
      <?php endforeach; ?>

      <form method="post" class="auth-form" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label for="auth-email">Email address</label>
        <input id="auth-email" autocomplete="email" placeholder="you@example.com" name="email" type="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <label for="signin-password">Password</label>
        <div class="pw-wrap">
          <input id="signin-password" name="password" type="password" autocomplete="current-password" required>
          <button type="button" class="eye-toggle" data-target="signin-password" aria-label="Show password" aria-pressed="false">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>

        <div class="form-foot">
          <label style="font-weight:700"><input type="checkbox" name="remember"> Remember</label>
          <button class="btn brand-gradient-btn" type="submit">Sign in</button>
        </div>
      </form>

      <div style="text-align:center;margin-top:12px" class="small">Forgot your password? <a href="forgot_password.php">Reset it</a></div>
      <div style="text-align:center;margin-top:8px" class="small">Don't have an account? <a href="signup.php">Create one</a></div>
    </section>
  </main>

  <script>
  (function(){
    const eye = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.86 21.86 0 0 1 5.07-6.11"/><path d="M1 1l22 22"/></svg>';
    document.querySelectorAll('.eye-toggle').forEach(btn=>{
      const target = document.getElementById(btn.dataset.target);
      if(!target) return;
      btn.innerHTML = eye;
      btn.addEventListener('click', ()=>{
        const show = target.type === 'password'; target.type = show ? 'text' : 'password'; btn.innerHTML = show ? eyeOff : eye; btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password'); btn.setAttribute('aria-pressed', String(show));
      });
    });
  })();
  </script>
</body>
</html>
