<?php
/**
 * Smart Campus — Admin Actions API
 * File: /api/admin_actions.php
 *
 * Handles AJAX quick-actions from admin dashboard:
 *   POST action=update_status  → approve/reject bookings
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/Booking.php';
require_once ROOT_PATH . '/modules/Complaint.php';

Auth::guard([ROLE_STAFF, ROLE_ADMIN]);
csrf_verify();

$action = $_POST['action'] ?? '';

switch ($action) {

    case 'update_status':   // booking quick-action from dashboard
        $bid    = sanitize_int($_POST['booking_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!$bid || !in_array($status, ['approved','rejected','completed']))
            json_response(['error'=>true,'message'=>'Invalid parameters.'], 422);

        Booking::updateStatus($bid, $status, '', current_user_id());
        $bk = Booking::findById($bid);
        if ($bk) {
            create_notification($bk['user_id'],
                "Booking {$bk['booking_ref']} {$status}",
                "Your booking for {$bk['resource_name']} on " . format_date($bk['booking_date']) . " was {$status}.",
                'booking', $bid);
        }
        log_activity('booking_quick_action', "Booking #{$bid} → {$status}", current_user_id());
        json_response(['success'=>true, 'status'=>$status]);

    case 'complaint_status':
        $cid    = sanitize_int($_POST['complaint_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $validS = ['open','in_progress','resolved','closed','rejected'];
        if (!$cid || !in_array($status, $validS))
            json_response(['error'=>true,'message'=>'Invalid parameters.'], 422);

        Complaint::updateStatus($cid, $status);
        $c = Complaint::findById($cid);
        if ($c) {
            create_notification($c['user_id'],
                "Complaint {$c['ticket_no']} Updated",
                "Status changed to: " . label($status),
                'complaint', $cid);
        }
        log_activity('complaint_quick_action', "Complaint #{$cid} → {$status}", current_user_id());
        json_response(['success'=>true, 'status'=>$status]);

    default:
        json_response(['error'=>true,'message'=>'Unknown action.'], 400);
}
