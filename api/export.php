<?php
/**
 * Smart Campus — CSV Export API
 * File: /api/export.php
 *
 * GET ?type=complaints  → download complaints as CSV
 * GET ?type=bookings    → download bookings as CSV
 * GET ?type=users       → download users as CSV (admin only)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';

Auth::guard([ROLE_ADMIN, ROLE_STAFF]);

$type = sanitize_string($_GET['type'] ?? 'complaints');

/**
 * Stream a 2D array as a CSV download.
 */
function streamCsv(array $headers, array $rows, string $filename): void {
    // Prevent output buffering
    while (ob_get_level()) ob_end_clean();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    // UTF-8 BOM for Excel compatibility
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $row) fputcsv($out, $row);
    fclose($out);
    exit;
}

$date = date('Y-m-d');

switch ($type) {

    case 'complaints':
        $rows = db_fetch_all(
            "SELECT c.ticket_no, u.name AS student, u.student_id,
                    cc.name AS category, c.title, c.priority, c.status,
                    c.location, c.created_at, c.resolved_at,
                    a.name AS assigned_to, c.admin_remarks
             FROM complaints c
             JOIN users u ON c.user_id=u.id
             JOIN complaint_categories cc ON c.category_id=cc.id
             LEFT JOIN users a ON c.assigned_to=a.id
             ORDER BY c.created_at DESC"
        );
        $headers = [
            'Ticket No','Student Name','Enrollment ID','Category',
            'Title','Priority','Status','Location',
            'Submitted On','Resolved On','Assigned To','Admin Remarks'
        ];
        $export = array_map(fn($r) => [
            $r['ticket_no'], $r['student'], $r['student_id'] ?? '',
            $r['category'], $r['title'], $r['priority'], $r['status'],
            $r['location'] ?? '', $r['created_at'], $r['resolved_at'] ?? '',
            $r['assigned_to'] ?? 'Unassigned', $r['admin_remarks'] ?? ''
        ], $rows);
        streamCsv($headers, $export, "complaints_export_{$date}.csv");
        break;

    case 'bookings':
        $rows = db_fetch_all(
            "SELECT b.booking_ref, u.name AS student, u.student_id,
                    r.name AS resource, r.type AS resource_type,
                    b.title AS purpose, b.booking_date, b.start_time, b.end_time,
                    b.attendees, b.status, b.created_at, a.name AS approved_by,
                    b.admin_note
             FROM bookings b
             JOIN users u ON b.user_id=u.id
             JOIN resources r ON b.resource_id=r.id
             LEFT JOIN users a ON b.approved_by=a.id
             ORDER BY b.created_at DESC"
        );
        $headers = [
            'Booking Ref','Student Name','Enrollment ID','Resource','Resource Type',
            'Purpose','Date','Start Time','End Time','Attendees',
            'Status','Submitted On','Approved By','Admin Note'
        ];
        $export = array_map(fn($r) => [
            $r['booking_ref'], $r['student'], $r['student_id'] ?? '',
            $r['resource'], $r['resource_type'], $r['purpose'],
            $r['booking_date'], $r['start_time'], $r['end_time'],
            $r['attendees'] ?? '', $r['status'], $r['created_at'],
            $r['approved_by'] ?? '', $r['admin_note'] ?? ''
        ], $rows);
        streamCsv($headers, $export, "bookings_export_{$date}.csv");
        break;

    case 'users':
        // Admin only
        Auth::guard([ROLE_ADMIN]);
        $rows = db_fetch_all(
            "SELECT id, name, email, role, student_id, department,
                    phone, is_active, email_verified, last_login, created_at
             FROM users ORDER BY created_at DESC"
        );
        $headers = [
            'ID','Name','Email','Role','Enrollment ID','Department',
            'Phone','Active','Email Verified','Last Login','Registered On'
        ];
        $export = array_map(fn($r) => [
            $r['id'], $r['name'], $r['email'], $r['role'],
            $r['student_id'] ?? '', $r['department'] ?? '',
            $r['phone'] ?? '', $r['is_active'] ? 'Yes' : 'No',
            $r['email_verified'] ? 'Yes' : 'No',
            $r['last_login'] ?? 'Never', $r['created_at']
        ], $rows);
        streamCsv($headers, $export, "users_export_{$date}.csv");
        break;

    default:
        json_response(['error' => true, 'message' => 'Invalid export type.'], 400);
}
