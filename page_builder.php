<?php
require_once __DIR__ . '/config.php';
session_start();
if (empty($_SESSION['user_id'])) { header('Location: signin.php'); exit; }
$user_id = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$id = (int)($_GET['id'] ?? 0);
$pdo = get_db_connection();
if (!$pdo || $id <= 0) { http_response_code(404); echo 'Page not found'; exit; }
xinng_ensure_page_builder_tables($pdo);
$canRemoveBranding = xinng_user_has_paid_access($pdo, $user_id);
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function initials3(string $name): string { return strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?: 'X', 0, 2)); }
$stmt = $pdo->prepare('SELECT * FROM pages WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$id, $user_id]);
$page = $stmt->fetch();
if ($page && $page['page_type'] === 'event' && !xinng_feature('events')) xinng_unavailable();
if (!$page) { http_response_code(404); echo 'Page not found'; exit; }
$stmt = $pdo->prepare('SELECT * FROM page_blocks WHERE page_id = ? AND deleted_at IS NULL ORDER BY position ASC, id ASC');
$stmt->execute([$id]);
$blocks = array_map(static function($b) { $b['metadata'] = !empty($b['metadata']) ? json_decode($b['metadata'], true) : []; $b['is_active'] = (bool)$b['is_active']; return $b; }, $stmt->fetchAll());
$stmt = $pdo->prepare('SELECT * FROM page_socials WHERE page_id = ? AND deleted_at IS NULL ORDER BY position ASC, id ASC');
$stmt->execute([$id]);
$socials = array_map(static function($s) { $s['is_active'] = (bool)$s['is_active']; return $s; }, $stmt->fetchAll());
$corporateMetadata = xinng_load_corporate_page_data($pdo, (int)$page['id'], $page);
$eventMetadata = xinng_load_event_page_data($pdo, (int)$page['id'], $page);
$state = [
	'id' => (int)$page['id'],
	'page_type' => in_array($page['page_type'] ?? 'creator', ['creator', 'corporate', 'event'], true) ? $page['page_type'] : 'creator',
	'corporate' => $corporateMetadata,
	'event' => $eventMetadata,
	'slug' => $page['slug'],
	'title' => $page['title'] ?? '',
	'description' => $page['description'] ?? ($page['bio'] ?? ''),
	'profile_image' => $page['profile_image_path'] ?? ($page['profile_image_url'] ?? ''),
	'header' => ['mode' => $page['header_mode'] ?? 'color', 'color' => $page['header_color'] ?? '#26282C', 'gradient_start' => $page['header_gradient_start'] ?? '#26282C', 'gradient_end' => $page['header_gradient_end'] ?? '#0A9994', 'image' => $page['header_image_path'] ?? '', 'fit' => $page['header_fit'] ?? 'cover'],
	'background' => ['mode' => $page['background_mode'] ?? 'color', 'color' => $page['background_color'] ?? '#FFFAF6', 'gradient_start' => $page['background_gradient_start'] ?? '#FFFAF6', 'gradient_end' => $page['background_gradient_end'] ?? '#FFFFFF', 'image' => $page['background_image_path'] ?? ''],
	'theme' => $page['theme'] ?? 'default',
	'layout' => $page['layout'] ?? 'simple',
	'font' => $page['font'] ?? 'system',
	'text_color' => $page['title_color'] ?? '#26282C',
	'description_color' => $page['description_color'] ?? '#26282C',
	'socials' => $socials,
	'social_style' => $page['social_icon_style'] ?? 'original',
	'social_placement' => $page['social_placement'] ?? 'top',
	'block_style' => ['shape' => $page['block_shape'] ?? 'rounded', 'shadow' => $page['block_shadow'] ?? 'soft', 'block_color' => $page['block_color'] ?? '#0A9994', 'block_text_color' => $page['block_text_color'] ?? '#FFFAF6'],
	'blocks' => $blocks,
	'branding' => ['hide_xinng_logo' => $canRemoveBranding && !empty($page['hide_xinng_logo'])],
];
$isPersonalHandle = (int)(xinng_personal_page($pdo, $user_id)['id'] ?? 0) === $id;
$handleUnlock = $isPersonalHandle ? xinng_handle_unlock($pdo, $user_id) : null;
$publicUrl = xinng_short_url($page['slug']);
$csrf = csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Page Builder - <?= e($page['title'] ?: $page['slug']) ?></title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/dashboard.css?v=20261019-pages-nav">
  <link rel="stylesheet" href="assets/css/preview-pane.css?v=20261019f">
  <?php require __DIR__ . '/includes/google-analytics.php'; ?>
</head>
<body class="builder-page">
  <header class="builder-topbar">
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
      <a class="xinng-brand xinng-brand--small" href="<?= e(xinng_public_base_url()) ?>/index.php" aria-label="Xinng home"><img class="xinng-brand__image" src="<?= e(xinng_brand_logo_url(xinng_public_base_url())) ?>" alt="Xinng" width="1736" height="906"></a>
      <button class="ghost-btn" id="back-to-pages" type="button"><i class="fa-solid fa-arrow-left"></i>&nbsp;Back to pages</button>
      <div class="builder-url"><i class="fa-solid fa-link"></i><strong id="builder-url-text"><?= e(str_replace(['http://','https://'], '', $publicUrl)) ?></strong><button id="copy-page-url" type="button"><i class="fa-regular fa-copy"></i></button></div>
    </div>
    <div class="builder-actions">
<?php if (xinng_route_enabled('ai_page.php')): ?>      <a class="small-btn builder-ai-link" href="ai_page.php"><i class="fa-solid fa-wand-magic-sparkles"></i> AI builder</a><?php endif ?>
      <div class="builder-icon-actions" aria-label="Page tools">
        <button class="small-btn" type="button" aria-label="More page tools"><i class="fa-solid fa-ellipsis"></i></button>
        <a class="small-btn" href="<?= e($publicUrl) ?>" target="_blank" rel="noopener" aria-label="Open public page"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
      </div>
      <button class="small-btn builder-share-btn" type="button" id="share-page-on-x" data-x-share="<?= e($publicUrl) ?>" data-x-share-text="Check out my Xinng page."><i class="fa-brands fa-x-twitter"></i>Share on X</button>
      <div class="save-state is-saved" id="save-state" role="status" aria-live="polite">
        <span class="save-state-dot" aria-hidden="true"></span><strong>All changes saved</strong>
      </div>
      <button class="small-btn primary" id="publish-page" type="button" disabled>Publish changes</button>
    </div>
  </header>
  <main class="builder-shell">
    <aside class="builder-global-nav" aria-label="Workspace navigation">
<?php if (xinng_route_enabled('short_links.php')): ?>      <a href="short_links.php"><i class="fa-solid fa-link"></i><span>Short Links</span></a><?php endif ?>
      <div class="builder-page-nav-group">
        <a class="<?= ($page['page_type'] ?? '') === 'event' ? 'has-active-child' : 'active' ?>" href="pages.php"><i class="fa-regular fa-file-lines"></i><span>Pages</span></a>
        <div class="builder-page-nav-children" role="group" aria-label="Pages">
<?php if (xinng_route_enabled('events.php')): ?>          <a class="<?= ($page['page_type'] ?? '') === 'event' ? 'active' : '' ?>" href="events.php"><i class="fa-solid fa-calendar-days"></i><span>Events</span></a><?php endif ?>
<?php if (xinng_route_enabled('ai_page.php')): ?>          <a href="ai_page.php"><i class="fa-solid fa-wand-magic-sparkles"></i><span>AI Page Builder</span></a><?php endif ?>
        </div>
      </div>
<?php if (xinng_route_enabled('qr_codes.php')): ?>      <a href="qr_codes.php"><i class="fa-solid fa-qrcode"></i><span>QR Codes</span></a><?php endif ?>
<?php if (xinng_route_enabled('insights.php')): ?>      <a href="insights.php"><i class="fa-solid fa-chart-line"></i><span>Insights</span></a><?php endif ?>
    </aside>
    <section class="builder-workspace">
      <nav class="builder-tabs">
        <button class="active" data-tab="build" type="button">Build</button>
        <button data-tab="design" type="button">Design</button>
        <button data-tab="track" type="button">Track</button>
        <span class="feedback-link"><i class="fa-regular fa-message"></i> Leave Feedback</span>
      </nav>
      <div class="builder-panel">
        <section class="builder-tab active" id="tab-build">
          <div class="builder-mode-note" id="builder-mode-note"></div>
          <div class="event-builder" id="event-builder" hidden></div>
          <div id="generic-builder">
          <button class="primary-btn builder-add-btn" id="add-block" type="button"><span class="label-icon"><i class="fa-solid fa-plus"></i></span>Add</button>
          <div class="block-type-menu" id="block-type-menu" hidden>
            <div class="block-type-group" id="suggested-block-types"></div>
            <button class="block-more-toggle" id="show-more-blocks" type="button">More blocks</button>
            <div class="block-type-group more" id="more-block-types" hidden></div>
          </div>
          <div id="block-list"></div>
          </div>
        </section>
        <section class="builder-tab" id="tab-design">
          <div class="design-intro">
            <div><h1>Make it unmistakably yours.</h1><p>Every choice below updates the phone preview instantly.</p></div>
          </div>
          <div class="design-card corporate-fields" id="corporate-fields" hidden>
            <h2 id="structured-page-heading">Structured Page Content</h2>
            <p class="muted-row" id="structured-page-help">These fields drive the public page and live preview.</p>
            <div id="corporate-editor"></div>
          </div>
          <div class="design-card design-card--identity">
            <h2 id="profile-section-title">Profile</h2>
            <p class="design-card-copy">Add an event logo or event mark, then set the title people will recognize.</p>
            <div class="event-identity-primary">
              <div class="event-logo-field">
                <label>Event logo</label>
                <div class="image-picker">
                  <div class="profile-photo-control">
                    <label class="image-placeholder" id="profile-image-preview" for="profile-image-input" title="Add event logo"><span class="profile-photo-plus" aria-hidden="true">+</span><span class="sr-only">Add event logo</span></label>
                    <button class="profile-photo-remove" id="remove-profile-image" type="button" aria-label="Remove event logo" title="Remove event logo" hidden>&times;</button>
                  </div>
                  <input id="profile-image-input" type="file" accept="image/*" hidden>
                  <small class="image-picker-help">Click to add or change. PNG, JPG or WebP.</small>
                </div>
              </div>
              <div class="event-title-field">
                <label>Title <span id="title-count">0/32</span></label>
                <input id="page-title" maxlength="32">
              </div>
            </div>
            <label>Description <span id="desc-count">0/80</span></label><input id="page-description" maxlength="80">
          </div>
          <div class="design-card design-card--page">
            <h2>Page</h2><label for="page-slug"><?= $isPersonalHandle ? 'Xing handle' : 'Slug' ?></label>
            <input id="page-slug" maxlength="64" <?= $handleUnlock ? 'readonly' : '' ?>>
            <?php if ($isPersonalHandle): ?>
              <small><?= $handleUnlock ? 'Next change available '.e($handleUnlock).'.' : 'Your personal page and Ask share this handle. You can change it once every 72 hours. Old links will stop working.' ?></small>
            <?php endif ?>
            <h3>Themes</h3><div class="theme-row" id="theme-row"></div>
            <h3>Layout</h3><div class="layout-row" id="layout-row"></div>
          </div>
          <div class="design-card design-card--visual">
            <h2>Header</h2>
            <div class="segmented" data-bind="header.mode"><button data-value="color">Color</button><button data-value="gradient">Gradient</button><button data-value="image">Image</button></div>
            <div class="form-grid"><label data-mode-owner="header" data-mode-field="color">Color<input id="header-color" type="text"></label><label data-mode-owner="header" data-mode-field="gradient">Gradient start<input id="header-gradient-start" type="text"></label><label data-mode-owner="header" data-mode-field="gradient">Gradient end<input id="header-gradient-end" type="text"></label></div>
            <label class="upload-surface" data-mode-owner="header" data-mode-field="image"><i class="fa-regular fa-image"></i><span><strong>Upload header image</strong><small>This becomes the event cover in the live preview.</small></span><b>Choose file</b><input id="header-image-input" type="file" accept="image/*" hidden></label>
          </div>
          <div class="design-card design-card--visual">
            <h2>Background</h2>
            <div class="segmented" data-bind="background.mode"><button data-value="color">Color</button><button data-value="gradient">Gradient</button><button data-value="image">Image</button></div>
            <div class="form-grid"><label data-mode-owner="background" data-mode-field="color">Color<input id="background-color" type="text"></label><label data-mode-owner="background" data-mode-field="gradient">Gradient start<input id="background-gradient-start" type="text"></label><label data-mode-owner="background" data-mode-field="gradient">Gradient end<input id="background-gradient-end" type="text"></label></div>
            <label class="upload-surface" data-mode-owner="background" data-mode-field="image"><i class="fa-regular fa-images"></i><span><strong>Upload background image</strong><small>Shown behind the event details and ticket action.</small></span><b>Choose file</b><input id="background-image-input" type="file" accept="image/*" hidden></label>
          </div>
          <div class="design-card" id="block-design-card">
            <h2>Text color</h2>
            <div class="form-grid"><label>Title<input id="title-color" type="text"></label><label>Description<input id="description-color" type="text"></label><label>Font<select id="font-select"><option value="system">Default system</option><option value="Montserrat">Montserrat</option><option value="Inter">Inter</option><option value="Arial">Arial</option><option value="Poppins">Poppins</option></select></label></div>
          </div>
          <div class="design-card">
            <h2>Socials</h2><div class="social-picker" id="social-picker"></div>
            <h3>Style</h3><div class="radio-row" id="social-style-row"></div>
            <h3>Placement</h3><div class="radio-row" id="social-placement-row"></div>
          </div>
          <div class="design-card">
            <h2>Blocks</h2><h3>Shape</h3><div class="block-style-grid" id="block-shape-row"></div><h3>Shadow</h3><div class="block-style-grid" id="block-shadow-row"></div>
            <div class="form-grid"><label>Block color<input id="block-color" type="text"></label><label>Block text<input id="block-text-color" type="text"></label></div>
          </div>
          <div class="design-card branding-card">
            <div class="branding-card-copy"><div><h2>Branding</h2><p>Remove the Xinng mark from your published page.</p></div><span class="paid-badge"><i class="fa-solid fa-crown"></i> Paid</span></div>
            <label class="branding-toggle"><span><strong>Hide Xinng logo</strong><small><?= $canRemoveBranding ? 'Available on your account' : 'Upgrade to unlock this option' ?></small></span><input id="hide-branding" type="checkbox" <?= $canRemoveBranding ? '' : 'disabled aria-disabled="true"' ?>></label>
            <?php if (!$canRemoveBranding): ?><a class="branding-upgrade" href="credits.php">View paid options <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
          </div>
        </section>
        <section class="builder-tab" id="tab-track">
          <div class="design-card">
            <h2>Page analytics</h2>
            <p class="muted-row">Monitor the page’s reach, engagement, and actions from the same builder view.</p>
            <div id="analytics-panel" class="analytics-panel"></div>
          </div>
        </section>
      </div>
    </section>
    <aside class="builder-preview" data-preview-pane data-preview-label="page preview">
      <span class="live-badge">Live preview</span>
      <div class="phone bitly-phone"><div class="phone-screen" id="page-preview"></div></div>
      <p class="preview-note">Scheduled and Disabled links are not shown</p>
    </aside>
  </main>
  <script>
  window.initialPageState = <?= json_encode($state, JSON_UNESCAPED_SLASHES) ?>;
  window.pageBuilderConfig = { logoUrl: <?= json_encode(xinng_brand_logo_url(xinng_public_base_url())) ?>, csrf: <?= json_encode($csrf) ?>, publicBase: <?= json_encode(rtrim(xinng_public_base_url(), '/')) ?>, canRemoveBranding: <?= $canRemoveBranding ? 'true' : 'false' ?> };
    (function(){
      // Track simple dirty state without interrupting navigation with browser dialogs
      window.pageBuilderDirty = false;
      const shell = document.querySelector('.builder-shell');
      const setDirty = ()=> { window.pageBuilderDirty = true; };
      if (shell) {
        shell.addEventListener('input', setDirty, true);
        shell.addEventListener('change', setDirty, true);
        shell.addEventListener('click', (e)=>{
          if (e.target.closest('.builder-add-btn') || e.target.closest('.builder-block-actions') || e.target.closest('.small-btn') || e.target.closest('.segmented') || e.target.closest('.theme-dot') || e.target.closest('.layout-card')) setDirty();
        }, true);
      }

      const backBtn = document.getElementById('back-to-pages');
      backBtn?.addEventListener('click', (ev)=>{
        ev.preventDefault();
        const dest = 'pages.php';
        window.location.href = dest;
      });

    })();
  </script>
  <script src="assets/js/page-builder.js?v=20270101-handle"></script>
  <script src="assets/js/x-share.js"></script>
  <script src="assets/js/preview-pane.js?v=20261019b"></script>
</body>
</html>
