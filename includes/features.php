<?php
declare(strict_types=1);

// Read on each request. An absent or misspelled mode must never launch the full platform.
function xinng_full_mode(): bool {
    return strtolower(trim(xinng_env('APP_MODE', 'ask_only'))) === 'full';
}

function xinng_feature(string $name): bool {
    if ($name === 'core' || xinng_full_mode()) return true;
    if ($name === 'full') return false;
    if ($name === 'published_pages' && xinng_feature('pages')) return true;
    if (in_array($name, ['events','ai'], true) && !xinng_feature('pages')) return false;
    $default = in_array($name, ['redirects', 'qr_scans'], true) ? 'on' : 'off';
    return filter_var(xinng_env('FEATURE_'.strtoupper($name), $default), FILTER_VALIDATE_BOOLEAN);
}

function xinng_start_page(): string {
    return xinng_feature('dashboard') ? 'dashboard' : 'ask';
}

function xinng_route_enabled(string $route): bool {
    if (xinng_full_mode()) return true;
    $feature = match ($route) {
        'index.php','signup.php','signin.php','logout.php','forgot_password.php','reset_password.php',
        'ask.php','check_slug.php','check_slug_post.php','update_slug.php','resolve.php' => 'core',
        'dashboard.php' => 'dashboard',
        'pages.php','page_builder.php','api/pages.php' => 'pages',
        'page.php','public_page.php','link.php' => 'published_pages',
        'short_links.php','api/short-links.php' => 'links',
        'qr.php','qr_codes.php','create_qr.php','edit_qr_code.php','api/qr-codes.php' => 'qr',
        'q.php' => 'qr_scans',
        'events.php','event_checkout.php','event_ticket.php','event_orders.php','event_public.php' => 'events',
        'ai_page.php','api/ai-page.php' => 'ai',
        'insights.php' => 'insights',
        'workspaces.php' => 'workspaces',
        'notifications.php' => 'notifications',
        'credits.php','wallet_plans.php','credit-pricing-component.php','nowpayments_init.php',
        'nowpayments_ipn.php','paystack_init.php','paystack_verify.php','subscription_init.php',
        'subscription_verify.php' => 'wallet',
        'pricing.php' => 'wallet',
        'api/token.php','api/signup.php' => 'developer_api',
        'api/x/account.php','api/x/analytics.php','api/x/connect.php','api/x/callback.php',
        'api/x/disconnect.php','api/x/publish.php' => 'x',
        'tools/teleprompter/index.php' => 'teleprompter',
        'tool/x-revenue-calculator/index.php','tools/creator-calculator/x/index.php',
        'tools/creator-calculator/x/result.php','tools/creator-calculator/x/share.php',
        'tools/creator-calculator/x/lookup.php' => 'calculator',
        'admin.php' => 'admin',
        default => 'full',
    };
    return xinng_feature($feature);
}

function xinng_unavailable(bool $json = false): never {
    http_response_code(404);
    header('Cache-Control: no-store');
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        exit('{"ok":false,"error":"not_available"}');
    }
    exit('Not found');
}

function xinng_guard_request(): void {
    if (PHP_SAPI === 'cli' || xinng_full_mode()) return;
    // Use the resolved script, not a URL or query parameter supplied by the visitor.
    $file = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    $root = dirname(__DIR__).DIRECTORY_SEPARATOR;
    if (!$file || !str_starts_with($file, $root)) xinng_unavailable();
    $route = strtolower(str_replace('\\', '/', substr($file, strlen($root))));
    if (xinng_route_enabled($route)) return;
    if ($route === 'dashboard.php' && in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'],true)) {
        header('Location: ask', true, 302);
        exit;
    }
    xinng_unavailable(str_starts_with($route, 'api/') || $_SERVER['REQUEST_METHOD'] !== 'GET');
}

function xinng_launch_links(bool $private): array {
    $links = $private ? ['ask'=>'Inbox', 'ask#my-link'=>'My link', 'ask?profile=1'=>'Profile'] : [];
    $items = $private ? [
        'dashboard'=>['dashboard','Den'], 'links'=>['short_links','Short links'],
        'pages'=>['pages','Pages'], 'qr'=>['qr_codes','QR codes'], 'events'=>['events','Events'],
        'ai'=>['ai_page','AI Page Builder'], 'insights'=>['insights','Insights'],
        'wallet'=>['wallet','Wallet'], 'workspaces'=>['workspaces','Workspaces'],
    ] : [
        'links'=>['short_links','Short links'], 'pages'=>['#pages','Pages'], 'qr'=>['#qr','QR codes'], 'wallet'=>['pricing','Pricing'],
        'home_learn'=>['#learn','Learn'], 'home_faq'=>['#faq','FAQs'],
    ];
    $items += ['teleprompter'=>['tools/teleprompter/','Teleprompter'], 'calculator'=>['tools/creator-calculator/x/','Creator calculator']];
    foreach ($items as $key => [$url,$label]) {
        if (xinng_feature($key)) $links[$url] = $label;
    }
    if ($private) $links['logout'] = 'Sign out';
    return $links;
}
