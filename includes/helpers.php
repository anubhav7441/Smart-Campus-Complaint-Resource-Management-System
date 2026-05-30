<?php
/**
 * Smart Campus - General Helpers
 * File: /includes/helpers.php
 *
 * Reusable utility functions available everywhere.
 */

// ── Database Helpers ─────────────────────────────────────────

/**
 * Fetch a single row from the DB.
 *
 * @param string $sql   Parameterised SQL
 * @param array  $params Bind parameters
 */
function db_fetch(string $sql, array $params = []): array|false {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

/**
 * Fetch multiple rows from the DB.
 */
function db_fetch_all(string $sql, array $params = []): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Execute an INSERT/UPDATE/DELETE and return affected rows.
 */
function db_execute(string $sql, array $params = []): int {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Insert a row and return the new auto-increment ID.
 */
function db_insert(string $sql, array $params = []): string {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return db()->lastInsertId();
}

/**
 * Get a single setting value from the settings table.
 */
function get_setting(string $key, string $default = ''): string {
    static $cache = [];
    if (!isset($cache[$key])) {
        $row = db_fetch("SELECT setting_val FROM settings WHERE setting_key = ?", [$key]);
        $cache[$key] = $row ? $row['setting_val'] : $default;
    }
    return $cache[$key] ?? $default;
}

// ── Ticket / Reference Number Generators ─────────────────────

/**
 * Generate a unique complaint ticket number: CMP-YYYYXXXX
 */
function generate_ticket_no(): string {
    $year = date('Y');
    $row  = db_fetch("SELECT COUNT(*) AS cnt FROM complaints WHERE YEAR(created_at) = ?", [$year]);
    $seq  = str_pad((int)($row['cnt'] ?? 0) + 1, 4, '0', STR_PAD_LEFT);
    return "CMP-{$year}{$seq}";
}

/**
 * Generate a unique booking reference: BK-YYYYXXXX
 */
function generate_booking_ref(): string {
    $year = date('Y');
    $row  = db_fetch("SELECT COUNT(*) AS cnt FROM bookings WHERE YEAR(created_at) = ?", [$year]);
    $seq  = str_pad((int)($row['cnt'] ?? 0) + 1, 4, '0', STR_PAD_LEFT);
    return "BK-{$year}{$seq}";
}

// ── Notification Helper ───────────────────────────────────────

/**
 * Create an in-app notification for a user.
 */
function create_notification(int $userId, string $title, string $message, string $type = 'system', int $refId = 0): void {
    db_execute(
        "INSERT INTO notifications (user_id, title, message, type, reference_id) VALUES (?,?,?,?,?)",
        [$userId, $title, $message, $type, $refId ?: null]
    );
}

/**
 * Count unread notifications for a user.
 */
function unread_notification_count(int $userId): int {
    $row = db_fetch("SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0", [$userId]);
    return (int)($row['cnt'] ?? 0);
}

// ── Activity Logger ───────────────────────────────────────────

/**
 * Write to the activity_logs table.
 */
function log_activity(string $action, string $description = '', ?int $userId = null): void {
    $userId = $userId ?? (is_logged_in() ? current_user_id() : null);
    db_execute(
        "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) VALUES (?,?,?,?,?)",
        [
            $userId,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR']     ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        ]
    );
}

// ── Date / Time Helpers ───────────────────────────────────────

/**
 * Format a MySQL datetime string for display.
 */
function format_date(string $datetime, string $format = DATE_FORMAT): string {
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') return '—';
    return date($format, strtotime($datetime));
}

/**
 * Return a "time ago" string like "3 hours ago".
 */
function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' hr ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return format_date($datetime);
}

// ── String Helpers ────────────────────────────────────────────

/**
 * Truncate text to a given character count.
 */
function truncate(string $text, int $limit = 80, string $suffix = '…'): string {
    $text = strip_tags($text);
    return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit) . $suffix : $text;
}

/**
 * Convert snake_case or enum values to Title Case for display.
 */
function label(string $val): string {
    return ucwords(str_replace('_', ' ', $val));
}

/**
 * Return the Bootstrap badge colour class for a complaint status.
 */
function status_badge(string $status): string {
    return match($status) {
        'open'        => 'bg-danger',
        'in_progress' => 'bg-warning text-dark',
        'resolved'    => 'bg-success',
        'closed'      => 'bg-secondary',
        'rejected'    => 'bg-dark',
        default       => 'bg-secondary',
    };
}

/**
 * Return the Bootstrap badge colour class for a priority level.
 */
function priority_badge(string $priority): string {
    return match($priority) {
        'low'      => 'bg-info text-dark',
        'medium'   => 'bg-primary',
        'high'     => 'bg-warning text-dark',
        'critical' => 'bg-danger',
        default    => 'bg-secondary',
    };
}

/**
 * Return the Bootstrap badge colour class for a booking status.
 */
function booking_badge(string $status): string {
    return match($status) {
        'pending'   => 'bg-warning text-dark',
        'approved'  => 'bg-success',
        'rejected'  => 'bg-danger',
        'cancelled' => 'bg-secondary',
        'completed' => 'bg-info text-dark',
        default     => 'bg-secondary',
    };
}

/**
 * Get the currently logged-in user's full record from DB.
 */
function current_user(): array|false {
    if (!is_logged_in()) return false;
    return db_fetch("SELECT * FROM users WHERE id = ?", [current_user_id()]);
}

/**
 * Pagination helper — returns offset and total pages.
 */
function paginate(int $total, int $page = 1, int $perPage = ITEMS_PER_PAGE): array {
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page       = max(1, min($page, $totalPages));
    $offset     = ($page - 1) * $perPage;
    return ['page' => $page, 'total_pages' => $totalPages, 'offset' => $offset, 'per_page' => $perPage, 'total' => $total];
}
