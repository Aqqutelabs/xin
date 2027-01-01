<?php
require_once __DIR__.'/config.php';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
readfile(__DIR__.(str_contains($path, '/dist/') ? '/kyte/dist/index.html' : '/kyte/index.html'));
