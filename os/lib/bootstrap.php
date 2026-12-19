<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/focus.php';
require_once __DIR__ . '/domain.php';
require_once __DIR__ . '/recurrence.php';
require_once __DIR__ . '/finance.php';
require_once __DIR__ . '/skills.php';
require_once __DIR__ . '/insights.php';
require_once __DIR__ . '/priority_import.php';
require_once __DIR__ . '/chronicle_snapshot.php';

date_default_timezone_set('Africa/Lagos');

function os_base_path(): string
{
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/os/index.php'));
    $base = rtrim(dirname(dirname($script)), '/.');
    return $base === '' ? '' : $base;
}

function os_require_user(bool $json = false): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$userId || $userId <= 0) {
        if ($json) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Sign in is required.']);
        } else {
            $base = os_base_path();
            header('Location: ' . $base . '/signin.php?next=' . rawurlencode($base . '/os/'));
        }
        exit;
    }

    return (int)$userId;
}

function os_db(): PDO
{
    $pdo = get_db_connection();
    if (!$pdo) {
        throw new RuntimeException('The database is currently unavailable.');
    }
    os_ensure_schema($pdo);
    os_finance_ensure_schema($pdo);
    os_skills_ensure_schema($pdo);
    return $pdo;
}

function os_json_input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true);
    return is_array($data) ? $data : [];
}

function os_json(array $payload, int $status = 200): never
{
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? ''));
    $ownerId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    $pdo = $GLOBALS['pdo'] ?? null;
    if (
        $status >= 200
        && $status < 300
        && in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)
        && $ownerId
        && $ownerId > 0
        && $pdo instanceof PDO
    ) {
        try {
            os_chronicle_sync_snapshot($pdo, (int)$ownerId);
        } catch (RuntimeException | JsonException $exception) {
            error_log('Flox Chronicle snapshot write failed: ' . $exception->getMessage());
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode([
                'ok' => false,
                'error' => 'The action may have completed, but the Chronicle snapshot could not be refreshed. Verify before retrying.',
            ]);
            exit;
        }
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function os_text(mixed $value, int $max = 500): string
{
    return mb_substr(trim((string)$value), 0, $max, 'UTF-8');
}

function os_lagos_today(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
}

function os_seed_user(PDO $pdo, int $userId): void
{
    $projects = [
        ['Ofissa', 'strategic', 1, '#f4b942', 'active'],
        ['Xing', 'product', 2, '#7dd3fc', 'active'],
        ['Nonagon', 'venture', 3, '#c4b5fd', 'active'],
        ['Aqqute', 'company', 4, '#86efac', 'active'],
        ['Personal', 'personal', 5, '#fda4af', 'active'],
        ['Inbox', 'internal', 999, '#94a3b8', 'active'],
        ['PHIF', 'initiative', 90, '#94a3b8', 'closed'],
        ['Alaigbo', 'initiative', 91, '#94a3b8', 'archived'],
        ['Xing Nano game', 'product', 92, '#94a3b8', 'deferred'],
    ];
    $stmt = $pdo->prepare('INSERT IGNORE INTO os_projects (user_id, name, project_type, priority_rank, color, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())');
    foreach ($projects as $project) {
        $stmt->execute([$userId, ...$project]);
    }
}

function os_user_project(PDO $pdo, int $userId, int $projectId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM os_projects WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$projectId, $userId]);
    return (bool)$stmt->fetchColumn();
}

function os_uuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function os_audit(PDO $pdo, int $userId, string $type, int|string $id, string $operation, mixed $before, mixed $after): void
{
    $stmt = $pdo->prepare('INSERT INTO os_audit_events (user_id, object_type, object_id, operation, before_json, after_json, correlation_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $encode = static fn(mixed $value): ?string => $value === null ? null : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $stmt->execute([$userId, $type, (string)$id, $operation, $encode($before), $encode($after), os_uuid()]);
}

function os_gemini_decode_response(array $decoded, int $maxOutputTokens): array
{
    $candidate = $decoded['candidates'][0] ?? [];
    $toolCalls = [];
    foreach ((array)($candidate['content']['parts'] ?? []) as $part) {
        if (!is_array($part) || !is_array($part['functionCall'] ?? null)) continue;
        $call = $part['functionCall'];
        if (!in_array($call['name'] ?? '', ['create_note', 'create_reminder'], true)) continue;
        if (!is_array($call['args'] ?? null)) continue;
        $toolCalls[] = ['name' => (string)$call['name'], 'args' => $call['args']];
    }
    $parts = array_filter(
        (array)($candidate['content']['parts'] ?? []),
        static fn(mixed $part): bool => is_array($part) && empty($part['thought']) && is_string($part['text'] ?? null)
    );
    $content = trim(implode('', array_map(
        static fn(array $part): string => (string)($part['text'] ?? ''),
        $parts
    )));
    if ($content === '' && !$toolCalls) throw new RuntimeException('Gemini returned an empty response.');
    if ($content === '' && $toolCalls) $content = 'Review the proposed action below before it is applied.';
    $finishReason = (string)($candidate['finishReason'] ?? '');
    return [
        'content' => $content,
        'tool_calls' => $toolCalls,
        'finish_reason' => $finishReason,
        'response_truncated' => $finishReason === 'MAX_TOKENS',
        'max_output_tokens' => $maxOutputTokens,
    ];
}

function os_gemini_decode_stream_event(string $rawEvent): array
{
    $event = json_decode($rawEvent, true);
    if (!is_array($event)) throw new RuntimeException('Gemini sent an invalid stream event.');
    $candidate = $event['candidates'][0] ?? [];
    $text = '';
    $toolCalls = [];
    foreach ((array)($candidate['content']['parts'] ?? []) as $part) {
        if (!is_array($part) || !empty($part['thought'])) continue;
        if (is_string($part['text'] ?? null)) $text .= $part['text'];
        if (!is_array($part['functionCall'] ?? null)) continue;
        $call = $part['functionCall'];
        if (in_array($call['name'] ?? '', ['create_note', 'create_reminder'], true) && is_array($call['args'] ?? null)) {
            $toolCalls[] = ['name' => (string)$call['name'], 'args' => $call['args']];
        }
    }
    return ['text' => $text, 'tool_calls' => $toolCalls, 'finish_reason' => (string)($candidate['finishReason'] ?? '')];
}

function os_gemini_tools(): array
{
    return [[
        'functionDeclarations' => [
            [
                'name' => 'create_note',
                'description' => 'Propose a general note or idea for the owner to review and save.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'title' => ['type' => 'STRING', 'description' => 'Short note title'],
                        'content' => ['type' => 'STRING', 'description' => 'Note content'],
                        'note_type' => ['type' => 'STRING', 'enum' => ['general', 'idea']],
                    ],
                    'required' => ['title', 'content', 'note_type'],
                ],
            ],
            [
                'name' => 'create_reminder',
                'description' => 'Propose a reminder in the current conversation for the owner to review and schedule.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'title' => ['type' => 'STRING', 'description' => 'Short reminder title'],
                        'remind_at' => ['type' => 'STRING', 'description' => 'Local date and time in YYYY-MM-DD HH:MM format'],
                        'timezone' => ['type' => 'STRING', 'description' => 'IANA timezone such as Africa/Lagos'],
                        'message' => ['type' => 'STRING', 'description' => 'Optional reminder detail'],
                    ],
                    'required' => ['title', 'remind_at', 'timezone'],
                ],
            ],
        ],
    ]];
}

function os_gemini_request_payload(string $prompt, array $context, array $history, int $maxOutputTokens, bool $enableTools): string
{
    $system = "You are Flox, a concise personal execution assistant. Use only the supplied local record snapshot. Never claim to have changed data. Distinguish goals from side quests, and effort from outcomes. Treat unknown values as unknown. Suggest at most three concrete next actions. Do not expose secrets. For requests to save a note or set a reminder, use the matching function and wait for owner confirmation; never say the action is complete before confirmation.\n\nLOCAL SNAPSHOT:\n" . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $contents = [];
    foreach (array_slice($history, -20) as $index => $message) {
        $role = ($message['role'] ?? '') === 'assistant' ? 'model' : 'user';
        if (!in_array($message['role'] ?? '', ['user', 'assistant'], true)) continue;
        $text = (string)($message['content'] ?? '');
        if ($index === 0 && $role === 'user') $text = $system . "\n\nCONVERSATION:\n" . $text;
        $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
    }
    $contents[] = ['role' => 'user', 'parts' => [['text' => $contents ? $prompt : $system . "\n\nOWNER MESSAGE:\n" . $prompt]]];
    $payload = ['contents' => $contents, 'generationConfig' => ['temperature' => 0.25, 'maxOutputTokens' => $maxOutputTokens]];
    if ($enableTools) $payload['tools'] = os_gemini_tools();
    $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!is_string($encoded)) throw new RuntimeException('Gemini request could not be encoded.');
    return $encoded;
}

function os_gemini_reply(string $prompt, array $context, array $history = [], bool $enableTools = true): array
{
    $maxOutputTokens = 5000;
    if (PHP_SAPI !== 'cli') set_time_limit(100);
    if (!defined('GEMINI_API_KEY') || trim((string)GEMINI_API_KEY) === '') {
        return [
            'content' => 'Gemini is not configured. Flox is still available: use Today, Goals and Projects to work with your local records.',
            'model' => null,
            'response_truncated' => false,
            'max_output_tokens' => $maxOutputTokens,
        ];
    }

    $model = defined('GEMINI_MODEL') && GEMINI_MODEL !== '' ? GEMINI_MODEL : 'gemini-3.6-flash';
    $payload = os_gemini_request_payload($prompt, $context, $history, $maxOutputTokens, $enableTools);
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode((string)$model) . ':generateContent?key=' . rawurlencode((string)GEMINI_API_KEY);
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 90]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($raw === false || $status < 200 || $status >= 300) {
        $decodedError = is_string($raw) ? json_decode($raw, true) : null;
        $apiMessage = trim((string)($decodedError['error']['message'] ?? ''));
        $detail = $error !== '' ? $error : ($apiMessage !== '' ? $apiMessage : 'Gemini returned no error detail.');
        throw new RuntimeException('Gemini HTTP ' . $status . ': ' . mb_substr($detail, 0, 500));
    }
    $decoded = json_decode($raw, true);
    $response=os_gemini_decode_response(is_array($decoded)?$decoded:[],$maxOutputTokens);
    return [
        'content' => $response['content'],
        'tool_calls' => $response['tool_calls'],
        'model' => (string)$model,
        'finish_reason' => $response['finish_reason'],
        'response_truncated' => $response['response_truncated'],
        'max_output_tokens' => $response['max_output_tokens'],
    ];
}

function os_gemini_stream_reply(string $prompt, array $context, array $history, callable $onDelta, bool $enableTools = true): array
{
    $maxOutputTokens = 5000;
    if (PHP_SAPI !== 'cli') set_time_limit(100);
    if (!defined('GEMINI_API_KEY') || trim((string)GEMINI_API_KEY) === '') throw new RuntimeException('Gemini is not configured.');
    $model = defined('GEMINI_MODEL') && GEMINI_MODEL !== '' ? GEMINI_MODEL : 'gemini-3.6-flash';
    $payload = os_gemini_request_payload($prompt, $context, $history, $maxOutputTokens, $enableTools);
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode((string)$model) . ':streamGenerateContent?alt=sse&key=' . rawurlencode((string)GEMINI_API_KEY);
    $content = '';
    $buffer = '';
    $finishReason = '';
    $toolCalls = [];
    $streamError = null;
    $processLine = static function (string $line) use (&$content, &$finishReason, &$toolCalls, &$streamError, $onDelta): void {
        if (!str_starts_with($line, 'data:')) return;
        $rawEvent = trim(substr($line, 5));
        if ($rawEvent === '' || $rawEvent === '[DONE]') return;
        try {
            $decodedEvent = os_gemini_decode_stream_event($rawEvent);
        } catch (RuntimeException $error) {
            $streamError = 'Gemini sent an invalid stream event.';
            return;
        }
        $finishReason = $decodedEvent['finish_reason'] ?: $finishReason;
        if ($decodedEvent['text'] !== '') {
            $content .= $decodedEvent['text'];
            $onDelta($decodedEvent['text']);
        }
        foreach ($decodedEvent['tool_calls'] as $call) {
            $key=$call['name'].':'.hash('sha256',(string)json_encode($call['args'],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
            $toolCalls[$key] = $call;
        }
    };
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: text/event-stream'],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$buffer, &$streamError, $processLine): int {
            $buffer .= $chunk;
            while (($newline = strpos($buffer, "\n")) !== false) {
                $line = rtrim(substr($buffer, 0, $newline), "\r");
                $buffer = substr($buffer, $newline + 1);
                $processLine($line);
                if ($streamError !== null) return 0;
            }
            return strlen($chunk);
        },
    ]);
    $ok = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($buffer !== '') $processLine(rtrim($buffer, "\r"));
    if ($streamError !== null) throw new RuntimeException($streamError);
    if ($ok === false || $status < 200 || $status >= 300) {
        throw new RuntimeException('Gemini stream HTTP ' . $status . ': ' . mb_substr($error !== '' ? $error : 'Gemini returned no stream detail.', 0, 500));
    }
    if ($content === '' && !$toolCalls) throw new RuntimeException('Gemini returned an empty stream.');
    if ($content === '' && $toolCalls) $content = 'Review the proposed action below before it is applied.';
    return [
        'content' => trim($content),
        'tool_calls' => array_values($toolCalls),
        'model' => (string)$model,
        'finish_reason' => $finishReason,
        'response_truncated' => $finishReason === 'MAX_TOKENS',
        'max_output_tokens' => $maxOutputTokens,
    ];
}
