<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function is_post(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string {
    if (empty($_SESSION[CSRF_TOKEN_KEY])) {
        $_SESSION[CSRF_TOKEN_KEY] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_KEY];
}

function csrf_validate(string $token): bool {
    return isset($_SESSION[CSRF_TOKEN_KEY]) && hash_equals($_SESSION[CSRF_TOKEN_KEY], $token);
}

function flash_set(string $key, string $message, string $type = 'success'): void {
    $_SESSION['flash'][$key] = ['message' => $message, 'type' => $type];
}

function flash_display(): void {
    if (!empty($_SESSION['flash'])) {
        foreach ($_SESSION['flash'] as $key => $data) {
            $type = e($data['type'] ?? 'info');
            $message = e($data['message'] ?? '');
            echo "<div class=\"alert alert-$type alert-dismissible fade show\" role=\"alert\">$message<button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\" aria-label=\"Close\"></button></div>";
        }
        unset($_SESSION['flash']);
    }
}

function get_setting(string $key, $default = null) {
    try {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            require_once __DIR__ . '/db.php';
            $pdo = Database::getConnection();
            $stmt = $pdo->query('SELECT `key`, `value` FROM settings');
            foreach ($stmt as $row) {
                $cache[$row['key']] = $row['value'];
            }
        }
        return $cache[$key] ?? $default;
    } catch (Throwable $e) {
        return $default; // Graceful fallback if DB not ready yet
    }
}

function upload_file(array $file, array $allowedMimeTypes, int $maxSizeBytes, string $destDir, string $newBaseName): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed or no file uploaded'];
    }
    if (($file['size'] ?? 0) > $maxSizeBytes) {
        return ['ok' => false, 'error' => 'File too large'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMimeTypes, true)) {
        return ['ok' => false, 'error' => 'Invalid file type'];
    }
    if (!is_dir($destDir)) {
        mkdir($destDir, 0775, true);
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'bin';
    $safeBase = preg_replace('/[^A-Za-z0-9_-]/', '_', $newBaseName);
    $filename = $safeBase . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $destPath = rtrim($destDir, '/').'/'.$filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Failed to save file'];
    }
    return ['ok' => true, 'path' => $destPath];
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function user_role(): ?string {
    return $_SESSION['user']['role'] ?? null;
}

function notifications_count_for_current_user(): int {
    try {
        require_once __DIR__ . '/db.php';
        $user = current_user();
        if (!$user) return 0;
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND role = ? AND is_read = 0');
        $stmt->execute([$user['id'], $user['role']]);
        $row = $stmt->fetch();
        return (int)($row['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}
