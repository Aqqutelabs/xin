<?php
require_once __DIR__.'/config.php';
session_start();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = xinng_normalize_email((string)($_POST['email'] ?? ''));
    $slug_raw = trim($_POST['slug'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } elseif ($name === '' || $email === '' || $password === '') {
        $errors[] = 'All fields are required.';
    } elseif (mb_strlen($name, 'UTF-8') > 120 || strlen($email) > 190) {
        $errors[] = 'Name or email is too long.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Provide a valid email address.';
    } elseif ($passwordError = xinng_password_error($password)) {
        $errors[] = $passwordError;
    } else {
        $pdo = get_db_connection();
        if (!$pdo) {
            $errors[] = 'Unable to connect to the database.';
        } else {
            xinng_ensure_auth_security_tables($pdo);
            if (xinng_auth_rate_limited($pdo, 'signup', $email, 5, 3600)) {
                $errors[] = 'Too many account creation attempts. Please try again later.';
            } else {
                xinng_record_auth_event($pdo, 'signup', 'requested', null, $email);
            }
            $slug_error = null;
            if (!$errors && $slug_raw !== '') {
                $slug_check = xinng_validate_page_slug($pdo, $slug_raw);
                if (!$slug_check['ok']) {
                    $slug_error = $slug_check['error'];
                }
            }

            if ($errors) {
                // A prior security or validation check already supplied the response.
            } elseif ($slug_error) {
                $errors[] = $slug_error;
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    xinng_ensure_short_link_tables($pdo);
                    xinng_ensure_page_builder_tables($pdo);
                    xinng_ensure_credit_tables($pdo);
                    xinng_ensure_api_token_table($pdo);
                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare('INSERT INTO users (uuid, name, email, password_hash, credit_balance, credits_purchased_total, credits_used_total, created_at, updated_at) VALUES (UUID(), ?, ?, ?, 1000, 0, 0, NOW(), NOW())');
                    $stmt->execute([$name, $email, $hash]);
                    $newId = $pdo->lastInsertId();
                    $apiToken = xinng_feature('developer_api') ? xinng_issue_api_token($pdo, (int)$newId) : null;

                    $stmt = $pdo->prepare('INSERT INTO credit_transactions (user_id, type, amount, reason, reference, created_at) VALUES (?, "signup_bonus", 1000, "Signup bonus", "signup", NOW())');
                    $stmt->execute([$newId]);

                    $make_slug = function ($s) {
                        $s = mb_strtolower($s, 'UTF-8');
                        $s = preg_replace('/[^a-z0-9]+/u', '-', $s);
                        $s = trim($s, '-');
                        if ($s === '') {
                            return 'u' . bin2hex(random_bytes(3));
                        }
                        return $s;
                    };

                    $base_slug = $slug_raw !== '' ? (xinng_normalize_back_half($slug_raw) ?? $make_slug($slug_raw)) : $make_slug($name);

                    $slug = $base_slug;
                    $i = 0;
                    $check = $pdo->prepare('
                        SELECT
                            (SELECT COUNT(*) FROM pages WHERE slug = ? AND deleted_at IS NULL) +
                            (SELECT COUNT(*) FROM short_links WHERE back_half = ? AND deleted_at IS NULL) +
                            (SELECT COUNT(*) FROM qr_codes WHERE back_half = ? AND deleted_at IS NULL)
                    ');

                    while (true) {
                        $check->execute([$slug, $slug, $slug]);
                        $cnt = (int)$check->fetchColumn();
                        if ($cnt === 0 && !in_array($slug, xinng_reserved_back_halves(), true)) {
                            break;
                        }
                        $i++;
                        $slug = $base_slug . '-' . $i;
                    }

                    $title = $name ?: $slug;
                    $stmt = $pdo->prepare('INSERT INTO pages (user_id, page_type, slug, title, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())');
                    $stmt->execute([$newId, 'creator', $slug, $title]);

                    $pdo->commit();

                    try {
                        xinng_ensure_personal_workspace($pdo, (int)$newId, $name);
                        xinng_send_welcome_email($newId, $email, $name);
                        xinng_record_auth_event($pdo, 'signup', 'succeeded', (int)$newId, $email);
                    } catch (Throwable $sideEffectError) {
                        error_log('Signup post-creation action failed: ' . $sideEffectError->getMessage());
                    }

                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $newId;
                    $_SESSION['user_name'] = $name;
                    if ($apiToken) $_SESSION['new_api_token'] = $apiToken;

                    if (xinng_feature('qr') && !empty($_SESSION['pending_qr'])) {
                        $savedId = xinng_persist_pending_qr($pdo, $_SESSION['pending_qr'], $newId);
                        if ($savedId > 0) {
                            $_SESSION['pending_qr']['saved_qr_id'] = $savedId;
                        }
                        header('Location: qr_codes.php');
                        exit;
                    }

                    header('Location: '.xinng_start_page());
                    exit;
                } catch (PDOException $e) {
                    if ($pdo && $pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    if (strpos($e->getMessage(), 'Duplicate') !== false) {
                        $errors[] = 'An account with that email already exists.';
                    } else {
                        $errors[] = 'Database error. Check logs.';
                        error_log($e->getMessage());
                    }
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sign up — <?= htmlspecialchars($APP_NAME) ?></title>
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
        <h1 id="auth-title"><?= xinng_full_mode() ? 'Your home starts here.' : 'Get your Ask link.' ?></h1>
        <p class="small"><?= xinng_full_mode() ? 'Create your account and make room for what you do.' : 'Choose your Xing handle to start receiving anonymous messages.' ?></p>
      </div>

      <?php foreach ($errors as $err): ?>
        <div class="error" role="alert"><?= htmlspecialchars($err) ?></div>
      <?php endforeach; ?>

      <form method="post" class="auth-form" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label for="auth-name">Your name</label>
        <input id="auth-name" autocomplete="name" placeholder="Your full name" name="name" type="text" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">

        <label for="auth-email">Email address</label>
        <input id="auth-email" autocomplete="email" placeholder="you@example.com" name="email" type="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <label for="slug-input">Your Xinng address <span class="optional">(optional)</span></label>
        <div class="address-field"><span class="address-prefix">xin.ng/</span>
          <input id="slug-input" aria-describedby="slug-status" autocomplete="off" spellcheck="false" name="slug" type="text" placeholder="yourname" value="<?= htmlspecialchars(is_string($_POST['slug'] ?? $_GET['slug'] ?? '') ? ($_POST['slug'] ?? $_GET['slug'] ?? '') : '', ENT_QUOTES, 'UTF-8') ?>">
          </div><span id="slug-status" class="slug-status" role="status" aria-live="polite"></span>

        <label for="signup-password">Password</label>
        <div class="pw-wrap">
          <input id="signup-password" name="password" type="password" autocomplete="new-password" required aria-describedby="signup-password-requirements">
          <button type="button" class="eye-toggle" data-target="signup-password" aria-label="Show password" aria-pressed="false">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        <small id="signup-password-requirements" class="small">Use at least 8 characters, including a letter and a number.</small>

        <div class="form-foot">
          <small class="small">By creating an account you agree to our terms.</small>
          <button class="btn brand-gradient-btn" type="submit">Create account</button>
        </div>
      </form>

      <div style="text-align:center;margin-top:12px" class="small">Already have an account? <a href="signin.php">Sign in</a></div>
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
  // slug availability check
  (function(){
    const input = document.getElementById('slug-input');
    const status = document.getElementById('slug-status');
    const submit = document.querySelector('button[type="submit"]');
    if (!input || !status || !submit) return;

    let last = '';
    let timer = null;
    const reserved = <?= json_encode(xinng_reserved_back_halves()) ?>;
    function normalize(s){
      const cleaned = (s || '').trim().toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9_-]+/g, '').replace(/^-+|-+$/g, '');
      return cleaned;
    }
    function setStatus(cls, txt){ status.className = 'slug-status '+cls; status.textContent = txt; }
    function checkSlugNow(value){
      const slug = normalize(value);
      if (!slug) {
        setStatus('available', '');
        submit.disabled = false;
        return;
      }
      if (slug.length < 3) {
        setStatus('unavailable', 'at least 3 chars');
        submit.disabled = true;
        return;
      }
      if (slug.length > 64) {
        setStatus('unavailable', 'too long');
        submit.disabled = true;
        return;
      }
      if (reserved.includes(slug)) {
        setStatus('unavailable', 'reserved');
        submit.disabled = true;
        return;
      }
      if (slug === last) return;
      last = slug;
      setStatus('checking','checking...');
      const form = new URLSearchParams();
      form.append('slug', slug);
      form.append('csrf_token', document.querySelector('input[name="csrf_token"]').value || '');
      fetch('check_slug_post.php', { method: 'POST', body: form }).then(r=>r.json()).then(data=>{
        if (!data.ok) {
          const err = data.error || 'error';
          if (err === 'csrf') {
            setStatus('unavailable', 'session expired');
          } else {
            setStatus('unavailable', err);
          }
          submit.disabled = true;
          return;
        }
        if (data.available) { setStatus('available', data.slug + ' available'); submit.disabled = false; }
        else { setStatus('unavailable', data.slug + ' taken'); submit.disabled = true; }
      }).catch(()=>{ setStatus('unavailable','error'); submit.disabled = true; });
    }
    input.addEventListener('input', ()=>{
      submit.disabled = false;
      clearTimeout(timer);
      timer = setTimeout(()=>checkSlugNow(input.value), 350);
    });
    // initial check if prefilled
    if (input.value.trim() !== '') { checkSlugNow(input.value); }
    else { setStatus('available', ''); }
  })();
  </script>
</body>
</html>
