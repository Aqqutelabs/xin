<?php if (!defined('DB_HOST')) exit; ?>
<link rel="stylesheet" href="assets/css/launch.css">
<div class="launch-account">
  <a href="ask?profile=1"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Profile', ENT_QUOTES, 'UTF-8') ?></a>
  <details class="launch-menu">
    <summary>Menu &#9776;</summary>
    <nav aria-label="Account">
      <?php foreach (xinng_launch_links(true) as $url => $label): ?>
        <a href="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($label) ?></a>
      <?php endforeach ?>
    </nav>
  </details>
</div>
<script>
document.addEventListener('click', event => {
  const menu = document.querySelector('.launch-menu[open]');
  if (menu && !menu.querySelector('summary').contains(event.target)) menu.open = false;
});
</script>
