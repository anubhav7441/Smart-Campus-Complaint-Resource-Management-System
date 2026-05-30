<?php
/**
 * Smart Campus — Bookings API
 * File: /api/bookings.php
 *
 * GET  ?action=slots           → booked time slots for a resource+date
 * GET  ?action=check_conflict  → conflict check for a proposed slot
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/Booking.php';

Auth::guard();

$action = $_GET['action'] ?? '';

switch ($action) {

    case 'slots':
        $resourceId = sanitize_int($_GET['resource_id'] ?? 0);
        $date       = sanitize_string($_GET['date']        ?? '');
        if (!$resourceId || !$date) json_response(['error'=>true,'message'=>'Missing params.'],422);

        $slots = Booking::getSlotsForDate($resourceId, $date);
        json_response(['slots' => $slots]);

    case 'check_conflict':
        $resourceId = sanitize_int($_GET['resource_id'] ?? 0);
        $date       = sanitize_string($_GET['date']        ?? '');
        $start      = sanitize_string($_GET['start']       ?? '');
        $end        = sanitize_string($_GET['end']         ?? '');
        $excludeId  = sanitize_int($_GET['exclude_id']     ?? 0);

        if (!$resourceId || !$date || !$start || !$end)
            json_response(['error'=>true,'message'=>'Missing params.'],422);

        $conflict = Booking::hasConflict($resourceId, $date, $start, $end, $excludeId);
        json_response(['conflict' => $conflict]);

    default:
        json_response(['error'=>true,'message'=>'Unknown action.'],400);
}
