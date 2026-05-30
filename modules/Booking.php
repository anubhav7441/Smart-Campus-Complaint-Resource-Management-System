<?php
/**
 * Smart Campus — Booking Model
 * File: /modules/Booking.php
 */
class Booking {

    public static function findById(int $id): array|false {
        return db_fetch(
            "SELECT b.*, r.name AS resource_name, r.type AS resource_type,
                    r.location AS resource_location, r.capacity,
                    u.name AS student_name, u.email AS student_email, u.student_id,
                    a.name AS approved_by_name
             FROM bookings b
             JOIN resources r ON b.resource_id = r.id
             JOIN users u ON b.user_id = u.id
             LEFT JOIN users a ON b.approved_by = a.id
             WHERE b.id = ?", [$id]);
    }

    public static function list(array $f = [], int $limit = ITEMS_PER_PAGE, int $offset = 0): array {
        [$where, $params] = self::buildWhere($f);
        $params[] = $limit; $params[] = $offset;
        return db_fetch_all(
            "SELECT b.*, r.name AS resource_name, r.type AS resource_type,
                    u.name AS student_name
             FROM bookings b
             JOIN resources r ON b.resource_id = r.id
             JOIN users u ON b.user_id = u.id
             WHERE $where ORDER BY b.created_at DESC LIMIT ? OFFSET ?", $params);
    }

    public static function count(array $f = []): int {
        [$where, $params] = self::buildWhere($f);
        $row = db_fetch(
            "SELECT COUNT(*) AS cnt FROM bookings b WHERE $where", $params);
        return (int)($row['cnt'] ?? 0);
    }

    private static function buildWhere(array $f): array {
        $w = ['1=1']; $p = [];
        if (!empty($f['user_id']))    { $w[] = 'b.user_id = ?';    $p[] = $f['user_id']; }
        if (!empty($f['status']))     { $w[] = 'b.status = ?';     $p[] = $f['status']; }
        if (!empty($f['resource_id'])){ $w[] = 'b.resource_id = ?';$p[] = $f['resource_id']; }
        if (!empty($f['date']))       { $w[] = 'b.booking_date = ?';$p[] = $f['date']; }
        if (!empty($f['search'])) {
            $w[] = '(b.title LIKE ? OR b.booking_ref LIKE ?)';
            $like = '%'.$f['search'].'%'; $p[] = $like; $p[] = $like;
        }
        return [implode(' AND ', $w), $p];
    }

    /**
     * Detect time conflicts for a resource on a given date.
     * Returns true if there IS a conflict (booking blocked).
     */
    public static function hasConflict(
        int $resourceId, string $date,
        string $startTime, string $endTime,
        int $excludeId = 0
    ): bool {
        $row = db_fetch(
            "SELECT COUNT(*) AS cnt FROM bookings
             WHERE resource_id = ?
               AND booking_date = ?
               AND status IN ('pending','approved')
               AND id != ?
               AND start_time < ?
               AND end_time   > ?",
            [$resourceId, $date, $excludeId, $endTime, $startTime]
        );
        return (int)($row['cnt'] ?? 0) > 0;
    }

    /**
     * Return all approved/pending slots for a resource on a date (for calendar display).
     */
    public static function getSlotsForDate(int $resourceId, string $date): array {
        return db_fetch_all(
            "SELECT b.start_time, b.end_time, b.status, u.name AS booked_by
             FROM bookings b JOIN users u ON b.user_id = u.id
             WHERE b.resource_id = ? AND b.booking_date = ?
               AND b.status IN ('pending','approved')
             ORDER BY b.start_time",
            [$resourceId, $date]
        );
    }

    public static function create(array $data): int {
        $ref = generate_booking_ref();
        return (int)db_insert(
            "INSERT INTO bookings
             (booking_ref,user_id,resource_id,title,description,
              booking_date,start_time,end_time,attendees,status)
             VALUES (?,?,?,?,?,?,?,?,?,'pending')",
            [$ref, $data['user_id'], $data['resource_id'],
             sanitize_string($data['title']),
             sanitize_string($data['description'] ?? ''),
             $data['date'], $data['start_time'], $data['end_time'],
             $data['attendees'] ?? null]);
    }

    public static function updateStatus(
        int $id, string $status,
        string $note = '', int $adminId = 0
    ): bool {
        return db_execute(
            "UPDATE bookings
             SET status=?, admin_note=?, approved_by=?, updated_at=NOW()
             WHERE id=?",
            [$status, $note ?: null, $adminId ?: null, $id]) > 0;
    }

    public static function cancel(int $id, int $userId): bool {
        return db_execute(
            "UPDATE bookings SET status='cancelled', updated_at=NOW()
             WHERE id=? AND user_id=? AND status IN ('pending','approved')",
            [$id, $userId]) > 0;
    }

    /* ── Analytics ── */
    public static function statsByStatus(): array {
        return db_fetch_all(
            "SELECT status, COUNT(*) AS cnt FROM bookings GROUP BY status");
    }

    public static function statsByResource(): array {
        return db_fetch_all(
            "SELECT r.name, COUNT(b.id) AS cnt
             FROM resources r LEFT JOIN bookings b ON b.resource_id=r.id
             GROUP BY r.id ORDER BY cnt DESC LIMIT 10");
    }

    public static function canView(array $booking): bool {
        if (is_staff()) return true;
        return (int)$booking['user_id'] === current_user_id();
    }
}
