<?php
declare(strict_types=1);

/** Shared files, notifications and audit primitives for Xinng products. */

function xinng_audit_event(PDO $pdo, ?int $actorUserId, string $action, string $entityType, ?string $entityId = null, ?int $organizationId = null, array $metadata = []): int {
    if (!preg_match('/^[a-z0-9_.-]{2,80}$/', $action) || !preg_match('/^[a-z0-9_.-]{2,80}$/', $entityType)) {
        throw new InvalidArgumentException('Invalid audit action or entity type.');
    }
    $stmt = $pdo->prepare('INSERT INTO audit_logs (organization_id, actor_user_id, action, entity_type, entity_id, ip_hash, user_agent, metadata, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    $ipHash = $ip === '' ? null : hash_hmac('sha256', $ip, xinng_env('AUDIT_HASH_KEY', xinng_env('APP_KEY', 'xinng-audit')));
    $stmt->execute([
        $organizationId ?: null,
        $actorUserId ?: null,
        $action,
        $entityType,
        $entityId,
        $ipHash,
        mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
        $metadata ? json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
    ]);
    return (int)$pdo->lastInsertId();
}

function xinng_file_policies(): array {
    return [
        'qr_logo' => ['max' => 5 * 1024 * 1024, 'visibility' => 'public', 'directory' => 'qr-logos', 'mimes' => ['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/svg+xml'=>'svg']],
        'bank_receipt' => ['max' => 5 * 1024 * 1024, 'visibility' => 'private', 'directory' => 'bank-receipts', 'mimes' => ['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf']],
        'page_media' => ['max' => 10 * 1024 * 1024, 'visibility' => 'public', 'directory' => 'page-media', 'mimes' => ['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif']],
    ];
}

function xinng_store_uploaded_file(PDO $pdo, array $upload, int $userId, string $purpose, ?int $organizationId = null, array $metadata = []): array {
    $policies = xinng_file_policies();
    if (!isset($policies[$purpose])) throw new InvalidArgumentException('Unsupported file purpose.');
    $policy = $policies[$purpose];
    $error = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) throw new RuntimeException('The upload did not complete successfully.');
    $temporaryPath = (string)($upload['tmp_name'] ?? '');
    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) throw new RuntimeException('The uploaded file could not be verified.');
    $size = (int)($upload['size'] ?? 0);
    if ($size < 1 || $size > $policy['max']) throw new RuntimeException('The uploaded file has an invalid size.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath) ?: '';
    if (!isset($policy['mimes'][$mime])) throw new RuntimeException('The uploaded file type is not allowed.');

    // SVG is accepted only as inert image markup: scripts, event handlers and external references are forbidden.
    if ($mime === 'image/svg+xml') {
        $svg = file_get_contents($temporaryPath);
        if ($svg === false || preg_match('/<(?:script|foreignObject)\b|\bon[a-z]+\s*=|(?:href|src)\s*=\s*["\']\s*(?:https?:|data:|javascript:)/i', $svg)) {
            throw new RuntimeException('The SVG contains unsafe content.');
        }
    }

    $root = dirname(__DIR__) . '/uploads';
    $directory = $root . '/' . $policy['directory'];
    if (!is_dir($directory) && !mkdir($directory, $policy['visibility'] === 'private' ? 0750 : 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The upload directory is unavailable.');
    }
    $extension = $policy['mimes'][$mime];
    $storedName = $purpose . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(12)) . '.' . $extension;
    $absolutePath = $directory . '/' . $storedName;
    if (!move_uploaded_file($temporaryPath, $absolutePath)) throw new RuntimeException('The uploaded file could not be stored.');
    $relativePath = 'uploads/' . $policy['directory'] . '/' . $storedName;
    $sha256 = hash_file('sha256', $absolutePath);
    try {
        $stmt = $pdo->prepare('INSERT INTO files (organization_id, user_id, purpose, visibility, original_name, storage_path, mime_type, extension, byte_size, sha256, metadata, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([
            $organizationId ?: null, $userId, $purpose, $policy['visibility'],
            mb_substr(basename((string)($upload['name'] ?? 'upload')), 0, 255), $relativePath,
            $mime, $extension, $size, $sha256,
            $metadata ? json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
        ]);
        $fileId = (int)$pdo->lastInsertId();
        xinng_audit_event($pdo, $userId, 'file.created', 'file', (string)$fileId, $organizationId, ['purpose'=>$purpose,'visibility'=>$policy['visibility'],'mime'=>$mime,'bytes'=>$size]);
        return ['id'=>$fileId,'path'=>$relativePath,'absolute_path'=>$absolutePath,'mime'=>$mime,'size'=>$size,'sha256'=>$sha256,'visibility'=>$policy['visibility']];
    } catch (Throwable $e) {
        @unlink($absolutePath);
        throw $e;
    }
}

