<?php
if (PHP_SAPI !== 'cli') exit;
session_save_path(sys_get_temp_dir());
require_once dirname(__DIR__).'/config.php';
function check_launch(bool $value, string $message): void {
    if (!$value) throw new RuntimeException($message);
}
foreach (file(__DIR__.'/../.env.example') as $line) {
    if (preg_match('/^(APP_MODE|FEATURE_[A-Z_]+)=/', $line)) putenv(trim($line));
}
foreach (['ask.php','signup.php','signin.php','reset_password.php','forgot_password.php','q.php','resolve.php'] as $route) {
    check_launch(xinng_route_enabled($route), $route);
}
foreach (['api/pages.php','api/short-links.php','pages.php','tools/teleprompter/index.php','insights.php','dashboard.php','admin.php','unknown.php'] as $route) {
    check_launch(!xinng_route_enabled($route), $route);
}
check_launch(xinng_start_page()==='ask','login destination');
check_launch(count(xinng_launch_links(true))===4,'Ask navigation');
putenv('FEATURE_QR=on');
check_launch(xinng_route_enabled('api/qr-codes.php') && !xinng_route_enabled('api/pages.php'),'independent QR flag');
putenv('APP_MODE=full');
check_launch(xinng_route_enabled('pages.php') && xinng_start_page()==='dashboard','full mode');
echo "Launch checks passed\n";
