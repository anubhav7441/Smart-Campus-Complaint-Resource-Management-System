<?php
/**
 * Smart Campus - Security Utilities
 * File: /includes/security.php
 *
 * CSRF protection, input sanitization, XSS prevention.
 */

// ── CSRF ─────────────────────────────────────────────────────

/**
 * Generate (or retrieve) the CSRF token for this session.
 */
function csrf_token(): string {
    if (empty($_SESSION[CSRF_TOKEN_KEY])) {
        $_SESSION[CSRF_TOKEN_KEY] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_KEY];
}

/**
 * Render a hidden CSRF input field.
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Validate the CSRF token from a form submission.
 * Dies with 403 if invalid.
 */
function csrf_verify(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die(json_encode(['error' => true, 'message' => 'CSRF validation failed.']));
    }
}

// ── Input Sanitization ────────────────────────────────────────

/**
 * Sanitize a string for safe HTML output (XSS prevention).
 */
function e(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sanitize a string — strip tags and extra whitespace.
 */
function sanitize_string(string $input): string {
    return trim(strip_tags($input));
}

/**
 * Sanitize an integer.
 */
function sanitize_int(mixed $input): int {
    return (int) filter_var($input, FILTER_SANITIZE_NUMBER_INT);
}

/**
 * Sanitize an email address.
 */
function sanitize_email(string $input): string|false {
    return filter_var(trim($input), FILTER_SANITIZE_EMAIL);
}

/**
 * Validate an email address.
 */
function validate_email(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

// ── File Upload Validation ────────────────────────────────────

/**
 * Validate an uploaded file.
 * Returns ['ok' => true] or ['ok' => false, 'message' => '...']
 */
function validate_upload(array $file, array $allowedMimes = [], int $maxBytes = 0): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form upload limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        ];
        return ['ok' => false, 'message' => $errors[$file['error']] ?? 'Upload error.'];
    }

    $maxBytes = $maxBytes ?: MAX_FILE_SIZE;
    if ($file['size'] > $maxBytes) {
        return ['ok' => false, 'message' => 'File size exceeds limit of ' . ($maxBytes / 1024 / 1024) . ' MB.'];
    }

    // Use finfo for real MIME type check (not just extension)
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $allowed  = $allowedMimes ?: ALLOWED_UPLOAD_TYPES;

    if (!in_array($mimeType, $allowed, true)) {
        return ['ok' => false, 'message' => 'File type not allowed. Allowed: ' . implode(', ', $allowed)];
    }

    return ['ok' => true, 'mime' => $mimeType];
}

/**
 * Move an uploaded file to the uploads directory with a unique name.
 * Returns the relative filename on success, or false on failure.
 */
function move_upload(array $file, string $subDir = 'complaints'): string|false {
    $dir = UPLOADS_PATH . '/' . $subDir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return false;
    }

    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $newName  = uniqid('file_', true) . '.' . $ext;
    $destPath = $dir . '/' . $newName;

    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        return $subDir . '/' . $newName;
    }
    return false;
}

// ── Response Helpers ─────────────────────────────────────────

/**
 * Send a JSON response and exit.
 */
function json_response(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Redirect and exit.
 */
function redirect(string $path): never {
    header('Location: ' . BASE_URL . $path);
    exit;
}

/**
 * Set a flash message in session.
 */
function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Retrieve and clear the flash message.
 */
function get_flash(): array {
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}
