<?php
/**
 * Smart Campus — Email Event Triggers
 * File: /includes/email_triggers.php
 *
 * Call these functions AFTER the DB write in each action handler.
 * Each function is safe to call even if PHPMailer is not installed —
 * it will fall back to error_log().
 *
 * Usage example:
 *   require_once INCLUDES_PATH . '/email_triggers.php';
 *   EmailTriggers::onComplaintSubmit($complaintId);
 */

class EmailTriggers {

    /**
     * Fired when a student submits a new complaint.
     */
    public static function onComplaintSubmit(int $complaintId): void {
        try {
            $complaint = db_fetch(
                "SELECT c.*, u.name, u.email FROM complaints c
                 JOIN users u ON c.user_id=u.id WHERE c.id=?",
                [$complaintId]
            );
            if (!$complaint) return;

            $user = ['name' => $complaint['name'], 'email' => $complaint['email']];
            Mailer::sendComplaintConfirm($user, $complaint);

            // Notify admin/staff by email too
            $admins = db_fetch_all(
                "SELECT name, email FROM users WHERE role IN ('admin','staff') AND is_active=1"
            );
            foreach ($admins as $admin) {
                Mailer::send(
                    $admin['email'], $admin['name'],
                    "New Complaint: {$complaint['ticket_no']}",
                    Mailer::renderTemplate(
                        "New Complaint Submitted",
                        "A student has submitted a new complaint requiring your attention.",
                        [
                            "Ticket: <strong>{$complaint['ticket_no']}</strong>",
                            "From: <strong>{$complaint['name']}</strong>",
                            "Priority: <strong>" . ucfirst($complaint['priority']) . "</strong>",
                            "Title: <strong>" . htmlspecialchars($complaint['title']) . "</strong>",
                        ],
                        ['url' => BASE_URL . '/admin/complaint-detail.php?id=' . $complaintId,
                         'text' => 'Review Complaint']
                    )
                );
            }
        } catch (\Throwable $e) {
            error_log("[EmailTrigger] onComplaintSubmit error: " . $e->getMessage());
        }
    }

    /**
     * Fired when admin changes complaint status.
     */
    public static function onStatusUpdate(int $complaintId): void {
        try {
            $complaint = db_fetch(
                "SELECT c.*, u.name, u.email FROM complaints c
                 JOIN users u ON c.user_id=u.id WHERE c.id=?",
                [$complaintId]
            );
            if (!$complaint) return;
            $user = ['name' => $complaint['name'], 'email' => $complaint['email']];
            Mailer::sendStatusUpdate($user, $complaint);
        } catch (\Throwable $e) {
            error_log("[EmailTrigger] onStatusUpdate error: " . $e->getMessage());
        }
    }

    /**
     * Fired when a student submits a booking request.
     */
    public static function onBookingSubmit(int $bookingId): void {
        try {
            $booking = db_fetch(
                "SELECT b.*, u.name, u.email, r.name AS resource_name
                 FROM bookings b
                 JOIN users u ON b.user_id=u.id
                 JOIN resources r ON b.resource_id=r.id
                 WHERE b.id=?",
                [$bookingId]
            );
            if (!$booking) return;
            $user = ['name' => $booking['name'], 'email' => $booking['email']];
            Mailer::sendBookingConfirm($user, $booking);
        } catch (\Throwable $e) {
            error_log("[EmailTrigger] onBookingSubmit error: " . $e->getMessage());
        }
    }

    /**
     * Fired when admin approves or rejects a booking.
     */
    public static function onBookingDecision(int $bookingId): void {
        try {
            $booking = db_fetch(
                "SELECT b.*, u.name, u.email, r.name AS resource_name
                 FROM bookings b
                 JOIN users u ON b.user_id=u.id
                 JOIN resources r ON b.resource_id=r.id
                 WHERE b.id=?",
                [$bookingId]
            );
            if (!$booking) return;
            $user = ['name' => $booking['name'], 'email' => $booking['email']];
            Mailer::sendBookingDecision($user, $booking);
        } catch (\Throwable $e) {
            error_log("[EmailTrigger] onBookingDecision error: " . $e->getMessage());
        }
    }

    /**
     * Fired on new student registration.
     */
    public static function onRegister(int $userId): void {
        try {
            $user = db_fetch("SELECT * FROM users WHERE id=?", [$userId]);
            if (!$user) return;
            Mailer::sendWelcome($user);
        } catch (\Throwable $e) {
            error_log("[EmailTrigger] onRegister error: " . $e->getMessage());
        }
    }
}
