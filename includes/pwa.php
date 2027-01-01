<?php
declare(strict_types=1);

if (defined('XINNG_FAVICONS_RENDERED')) {
    return;
}
define('XINNG_FAVICONS_RENDERED', true);

$xinngDocumentRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
$xinngAppRoot = realpath(dirname(__DIR__));
$xinngBasePath = '';
if ($xinngDocumentRoot && $xinngAppRoot && (
    strcasecmp($xinngAppRoot, $xinngDocumentRoot) === 0
    || str_starts_with(strtolower($xinngAppRoot), strtolower(rtrim($xinngDocumentRoot, '\\/') . DIRECTORY_SEPARATOR))
)) {
    $xinngRelativeRoot = trim(str_replace('\\', '/', substr($xinngAppRoot, strlen($xinngDocumentRoot))), '/');
    $xinngBasePath = $xinngRelativeRoot !== '' ? '/' . $xinngRelativeRoot : '';
}
$xinngAppBase = htmlspecialchars($xinngBasePath, ENT_QUOTES, 'UTF-8');
$xinngFaviconBase = $xinngAppBase . '/assets/images/favicon';
?>
<link rel="icon" type="image/png" sizes="16x16" href="<?= $xinngFaviconBase ?>/favicon-16x16.png">
<link rel="icon" type="image/png" sizes="32x32" href="<?= $xinngFaviconBase ?>/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="192x192" href="<?= $xinngFaviconBase ?>/android-chrome-192x192.png">
<link rel="icon" type="image/png" sizes="512x512" href="<?= $xinngFaviconBase ?>/android-chrome-512x512.png">
<link rel="apple-touch-icon" sizes="180x180" href="<?= $xinngFaviconBase ?>/apple-touch-icon.png">
<link rel="shortcut icon" href="<?= $xinngFaviconBase ?>/favicon.ico">
<link rel="manifest" href="<?= $xinngAppBase ?>/manifest.webmanifest">
<meta name="theme-color" content="#4a1012">
<script defer src="<?= $xinngAppBase ?>/assets/js/pwa.js"></script>
