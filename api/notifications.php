<?php
/**
 * Smart Campus — Notifications API
 * File: /api/notifications.php
 *
 * GET  ?action=count          → { count: N }
 * GET  ?action=list           → { notifications: [...] }
 * POST ?action=mark_read      → { success: true }
 * POST ?action=mark_all_read  → { success: true }
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';

// Must be logged in
Auth::guard();

header('Content-Type: application/json');
$action = $_GET['action'] ?? $_POST['action'] ?? 'count';
$uid    = current_user_id();

switch ($action) {

    // ── Unread count (used by JS polling) ────────────────────
    case 'count':
        $row = db_fetch(
            "SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0",
            [$uid]
        );
        json_response(['count' => (int)($row['cnt'] ?? 0)]);

    // ── Paginated list ───────────────────────────────────────
    case 'list':
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = 20;
        $offset = ($page - 1) * $limit;

        $rows = db_fetch_all(
            "SELECT * FROM notifications WHERE user_id = ?
             ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$uid, $limit, $offset]
        );

        // Humanise timestamps
        foreach ($rows as &$r) {
            $r['time_ago']   = time_ago($r['created_at']);
            $r['created_fmt']= format_date($r['created_at'], DATETIME_FORMAT);
        }
        unset($r);

        $total = db_fetch(
            "SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ?",
            [$uid]
        );

        json_response([
            'notifications' => $rows,
            'total'         => (int)$total['cnt'],
            'page'          => $page,
        ]);

    // ── Mark single notification as read ────────────────────
    case 'mark_read':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['error' => true, 'message' => 'POST required.'], 405);
        }
        csrf_verify();
        $id = sanitize_int($_POST['id'] ?? 0);
        if (!$id) json_response(['error' => true, 'message' => 'Missing id.'], 422);

        db_execute(
            "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?",
            [$id, $uid]
        );
        json_response(['success' => true,
                       'count'   => unread_notification_count($uid)]);

    // ── Mark all as read ─────────────────────────────────────
    case 'mark_all_read':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['error' => true, 'message' => 'POST required.'], 405);
        }
        csrf_verify();
        db_execute(
            "UPDATE notifications SET is_read = 1 WHERE user_id = ?",
            [$uid]
        );
        json_response(['success' => true, 'count' => 0]);

    default:
        json_response(['error' => true, 'message' => 'Unknown action.'], 400);
}
