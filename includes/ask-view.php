<?php if (!isset($profile)) exit; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $public ? 'Ask '.askHtml($name) : 'Ask · Inbox' ?></title>
<?php require __DIR__ . '/pwa.php'; ?>
<?php if ($public): ?>
<link rel="stylesheet" href="<?= askHtml($base) ?>/assets/ask.css">
<?php else: ?>
<base href="<?= askHtml($base) ?>/">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap">
<?php foreach (['dashboard','workspace-sidebar','dashboard-home','dashboard-overview','ask-inbox'] as $style): ?>
<link rel="stylesheet" href="assets/css/<?= $style ?>.css?v=<?= filemtime(__DIR__."/../assets/css/$style.css") ?>">
<?php endforeach ?>
<?php endif ?>
<script defer src="<?= askHtml($base) ?>/assets/ask.js?v=4"></script>
</head>
<body class="<?= $public?'public':'dashboard-home overview-screen workspace-screen workspace-shell-page' ?>" data-token="<?= askHtml($token) ?>">
<?php if ($public): ?>
<header><a class="brand" href="<?= askHtml($base) ?>/"><img src="<?= askHtml($base.'/'.xinng_brand_logo_url()) ?>" alt="Xing"> Ask</a>
<a href="<?= askHtml($base) ?>/signin">Sign in</a></header>
<main>
<section class="panel compose">
<div class="avatar"><?= askHtml(mb_strtoupper(mb_substr($name,0,1))) ?>
<?php if ($avatar): ?><img src="<?= askHtml($avatar) ?>" alt="" onerror="this.remove()"><?php endif ?></div>
<small>@<?= askHtml($handle) ?></small>
<h1><?= askHtml($name) ?></h1>
<?php if ($open): ?>
<form id="send">
<label for="question">Send me an anonymous message</label>
<div class="field"><textarea required maxlength="240" id="question" placeholder="What have you always wanted to ask?"></textarea><output>0 / 240</output></div>
<button class="primary">Send anonymously <span>↗</span></button>
<p>Your name won’t appear in their inbox.</p>
</form>
<div id="sent" hidden role="status"><b>✓</b><h2>Message sent!</h2><p>It’s in their inbox.</p><button id="again">Send another</button></div>
<?php else: ?><p>This inbox is closed for now.</p><?php endif ?>
</section>
<a class="cta" href="<?= askHtml($base) ?>/signup">Create your own anonymous link ↗</a>
</main>
<?php else: ?>
<div class="dashboard no-preview">
<?php
$sidebarActive = 'ask';
$sidebarUserName = $name;
include __DIR__.'/workspace-sidebar.php';
?>
<main class="main" id="workspace">
<?php
$workspaceHeaderTitle = 'Ask';
$workspaceHeaderSubtitle = 'Manage anonymous messages and share your answers.';
include __DIR__.'/workspace-shell-header.php';
?>
<div class="content"><div class="editor-column ask-inbox">
<section class="ask-link">
<div>
<small>YOUR ANONYMOUS LINK</small>
<div class="ask-address">
<a id="link" href="<?= askHtml($link) ?>"><?= askHtml(preg_replace('~^https?://~','',$link)) ?></a>
<?php if (!$unlockTime): ?>
<button id="edit-handle" aria-controls="handle-form" aria-expanded="false">Edit handle</button>
<?php endif ?>
</div>
<?php if ($unlockTime): ?>
<p>Next handle change available <time id="handle-unlock" datetime="<?= askHtml($unlockTime) ?>"><?= gmdate('M j, Y H:i',strtotime($unlockTime)) ?> UTC</time>.</p>
<?php endif ?>
</div>
<div class="row"><button class="primary" id="copy"><i class="fa-regular fa-copy" aria-hidden="true"></i> Copy link</button><a class="button" href="https://wa.me/?text=<?= rawurlencode('Ask me anything anonymously 💌 '.$link) ?>"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp</a></div>
<?php if (!$unlockTime): ?>
<form id="handle-form" hidden>
<label for="ask-handle">Your Ask handle</label>
<div class="handle-controls">
<div class="handle-input"><span>/ask/</span><input id="ask-handle" value="<?= askHtml($profile['handle']) ?>" maxlength="30" autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="handle-help handle-status" required></div>
<button class="primary" id="save-handle" disabled>Save handle</button>
<button type="button" id="cancel-handle">Cancel</button>
</div>
<p id="handle-status" role="status"></p>
<p id="handle-help">You can change your handle once every 72 hours. Previous links will still work.</p>
</form>
<?php endif ?>
</section>
<div class="row heading"><h2>Inbox</h2><label class="ask-toggle"><input type="checkbox" id="accept" <?= $open?'checked':'' ?>>Accept messages</label></div>
<?php if (!$messages): ?>
<section class="panel empty"><div><i class="fa-regular fa-envelope" aria-hidden="true"></i></div><h2><?= $open?'Your first message starts here':'Your inbox is paused' ?></h2><p><?= $open?'Share your link to invite anonymous questions.':'Turn on messages when you’re ready.' ?></p></section>
<?php endif ?>
<?php foreach ($messages as $m): ?>
<article class="panel" data-id="<?= (int)$m['id'] ?>">
<div class="row"><small>Anonymous · <?= date('M j, g:i a',strtotime($m['created_at'])) ?></small>
<button data-action="report">Report</button><button data-action="delete">Delete</button></div>
<h2><?= askHtml($m['question']) ?></h2>
<p><?= askHtml($m['answer']) ?></p>
<button class="primary edit"><?= $m['answer']?'Edit & share':'Answer' ?> ↗</button>
</article>
<?php endforeach ?>
<?php if ($more): ?><a class="cta" href="ask?before=<?= (int)end($messages)['id'] ?>">Older messages →</a><?php endif ?>
<dialog aria-label="Answer card">
<div class="row"><strong>Answer card</strong><button id="close" aria-label="Close">×</button></div>
<canvas width="1080" height="1920" aria-label="Story preview"></canvas>
<div class="row" id="colors"></div>
<form id="reply">
<div class="field"><textarea required maxlength="240" placeholder="Write your answer…" aria-label="Your answer"></textarea><output></output></div>
<button class="primary">Save answer</button>
</form>
<div class="row" id="export" hidden><button id="download">Download PNG</button><button id="share" class="primary">Share ↗</button></div>
<p role="alert"></p>
</dialog>
</div></div></main></div>
<?php endif ?>
<div id="notice" role="status" hidden></div>
</body></html>

