<?php
/**
 * Smart Campus — Complaint Model
 * File: /modules/Complaint.php
 */
class Complaint {

    public static function findById(int $id): array|false {
        return db_fetch(
            "SELECT c.*, cc.name AS category_name, cc.icon AS cat_icon, cc.color AS cat_color,
                    u.name AS student_name, u.email AS student_email, u.student_id,
                    a.name AS assigned_name
             FROM complaints c
             JOIN complaint_categories cc ON c.category_id = cc.id
             JOIN users u ON c.user_id = u.id
             LEFT JOIN users a ON c.assigned_to = a.id
             WHERE c.id = ?", [$id]);
    }

    public static function list(array $f = [], int $limit = ITEMS_PER_PAGE, int $offset = 0): array {
        [$where, $params] = self::buildWhere($f);
        $params[] = $limit; $params[] = $offset;
        return db_fetch_all(
            "SELECT c.*, cc.name AS category_name, cc.icon AS cat_icon, cc.color AS cat_color,
                    u.name AS student_name
             FROM complaints c
             JOIN complaint_categories cc ON c.category_id = cc.id
             JOIN users u ON c.user_id = u.id
             WHERE $where ORDER BY c.created_at DESC LIMIT ? OFFSET ?", $params);
    }

    public static function count(array $f = []): int {
        [$where, $params] = self::buildWhere($f);
        $row = db_fetch("SELECT COUNT(*) AS cnt FROM complaints c WHERE $where", $params);
        return (int)($row['cnt'] ?? 0);
    }

    private static function buildWhere(array $f): array {
        $w = ['1=1']; $p = [];
        if (!empty($f['user_id']))     { $w[] = 'c.user_id = ?';     $p[] = $f['user_id']; }
        if (!empty($f['status']))      { $w[] = 'c.status = ?';      $p[] = $f['status']; }
        if (!empty($f['priority']))    { $w[] = 'c.priority = ?';    $p[] = $f['priority']; }
        if (!empty($f['category_id'])) { $w[] = 'c.category_id = ?'; $p[] = $f['category_id']; }
        if (!empty($f['assigned_to'])) { $w[] = 'c.assigned_to = ?'; $p[] = $f['assigned_to']; }
        if (!empty($f['search'])) {
            $w[] = '(c.title LIKE ? OR c.ticket_no LIKE ?)';
            $like = '%'.$f['search'].'%'; $p[] = $like; $p[] = $like;
        }
        return [implode(' AND ', $w), $p];
    }

    public static function create(array $data): int {
        $id = db_insert(
            "INSERT INTO complaints
             (ticket_no,user_id,category_id,title,description,priority,location,attachment,status)
             VALUES (?,?,?,?,?,?,?,?,'open')",
            [generate_ticket_no(), $data['user_id'], $data['category_id'],
             sanitize_string($data['title']), sanitize_string($data['description']),
             $data['priority'] ?? 'medium',
             sanitize_string($data['location'] ?? ''), $data['attachment'] ?? null]);
        return (int)$id;
    }

    public static function updateStatus(int $id, string $status, string $remarks = ''): bool {
        $resolved = in_array($status, ['resolved','closed']) ? date(DB_DATETIME_FORMAT) : null;
        return db_execute(
            "UPDATE complaints SET status=?,admin_remarks=?,resolved_at=?,updated_at=NOW() WHERE id=?",
            [$status, $remarks ?: null, $resolved, $id]) > 0;
    }

    public static function assign(int $id, int $staffId): bool {
        return db_execute(
            "UPDATE complaints SET assigned_to=?,status='in_progress',updated_at=NOW() WHERE id=?",
            [$staffId, $id]) > 0;
    }

    public static function getComments(int $complaintId): array {
        return db_fetch_all(
            "SELECT cc.*, u.name AS author_name, u.role AS author_role, u.profile_pic
             FROM complaint_comments cc JOIN users u ON cc.user_id = u.id
             WHERE cc.complaint_id = ? ORDER BY cc.created_at ASC", [$complaintId]);
    }

    public static function addComment(int $complaintId, int $userId, string $comment, bool $internal = false): int {
        return (int)db_insert(
            "INSERT INTO complaint_comments (complaint_id,user_id,comment,is_internal) VALUES (?,?,?,?)",
            [$complaintId, $userId, sanitize_string($comment), (int)$internal]);
    }

    public static function statsByStatus(): array {
        return db_fetch_all("SELECT status, COUNT(*) AS cnt FROM complaints GROUP BY status");
    }

    public static function statsByCategory(): array {
        return db_fetch_all(
            "SELECT cc.name, cc.color, COUNT(c.id) AS cnt
             FROM complaint_categories cc LEFT JOIN complaints c ON c.category_id=cc.id
             GROUP BY cc.id ORDER BY cnt DESC");
    }

    public static function monthlyTrend(int $months = 6): array {
        return db_fetch_all(
            "SELECT DATE_FORMAT(created_at,'%b') AS month, COUNT(*) AS total,
                    SUM(status='resolved' OR status='closed') AS resolved
             FROM complaints WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
             GROUP BY YEAR(created_at),MONTH(created_at) ORDER BY created_at ASC", [$months]);
    }

    public static function allCategories(): array {
        return db_fetch_all("SELECT * FROM complaint_categories WHERE is_active=1 ORDER BY name");
    }

    public static function canView(array $complaint): bool {
        if (is_staff()) return true;
        return (int)$complaint['user_id'] === current_user_id();
    }
}
