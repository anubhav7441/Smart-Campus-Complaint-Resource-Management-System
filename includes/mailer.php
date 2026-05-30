<?php
/**
 * Smart Campus — Mailer
 * File: /includes/mailer.php
 *
 * Wraps PHPMailer for easy use throughout the project.
 * Falls back to error_log() if PHPMailer is not installed or MAIL_ENABLED=false.
 *
 * ── SETUP ──────────────────────────────────────────────────────
 * Install PHPMailer via Composer OR manual download:
 *
 * Option A — Composer (recommended):
 *   cd /path/to/smart_campus
 *   composer require phpmailer/phpmailer
 *   This creates /vendor/ automatically.
 *
 * Option B — Manual (no Composer / XAMPP):
 *   1. Download: https://github.com/PHPMailer/PHPMailer/releases
 *   2. Extract the src/ folder to /smart_campus/vendor/phpmailer/phpmailer/src/
 * ──────────────────────────────────────────────────────────────
 */

require_once ROOT_PATH . '/config/mail.php';

// Load PHPMailer — try Composer autoload first, then manual path
$composerAutoload = ROOT_PATH . '/vendor/autoload.php';
$manualPath       = ROOT_PATH . '/vendor/phpmailer/phpmailer/src/';

if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
} elseif (file_exists($manualPath . 'PHPMailer.php')) {
    require_once $manualPath . 'PHPMailer.php';
    require_once $manualPath . 'SMTP.php';
    require_once $manualPath . 'Exception.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailException;

class Mailer {

    /**
     * Send an email.
     *
     * @param string       $toEmail   Recipient email
     * @param string       $toName    Recipient name
     * @param string       $subject   Email subject
     * @param string       $bodyHtml  HTML body (use renderTemplate() for nice emails)
     * @param string|null  $bodyText  Plain-text fallback (auto-stripped if null)
     * @return bool  true on success
     */
    public static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $bodyHtml,
        ?string $bodyText = null
    ): bool {

        // Always log in dev mode or if mail disabled
        if (!MAIL_ENABLED || APP_ENV !== 'production') {
            error_log("[MAIL] To: {$toEmail} | Subject: {$subject}");
            if (!MAIL_ENABLED) return true;  // swallow in dev
        }

        // If PHPMailer class not available, log and return
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            error_log("[MAIL] PHPMailer not installed. To: {$toEmail} | Subject: {$subject}");
            error_log("[MAIL] See /includes/mailer.php for install instructions.");
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = MAIL_ENCRYPTION === 'ssl'
                                ? PHPMailer::ENCRYPTION_SMTPS
                                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int)MAIL_PORT;
            $mail->CharSet    = 'UTF-8';

            // From
            $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $mail->addReplyTo(MAIL_FROM_EMAIL, MAIL_FROM_NAME);

            // To
            $mail->addAddress($toEmail, $toName);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $bodyHtml;
            $mail->AltBody = $bodyText ?? strip_tags(str_replace(['<br>','<br/>','</p>'], "\n", $bodyHtml));

            $mail->send();
            return true;

        } catch (MailException $e) {
            error_log("[MAIL ERROR] {$e->getMessage()} | To: {$toEmail}");
            return false;
        }
    }

    // ── Pre-built email templates ─────────────────────────────

    /**
     * Welcome email after registration.
     */
    public static function sendWelcome(array $user): bool {
        if (!MAIL_ON_REGISTER) return true;
        $html = self::renderTemplate(
            "Welcome to Smart Campus, {$user['name']}!",
            "Your account has been created successfully.",
            [
                "You can now <strong>submit complaints</strong> and <strong>book campus resources</strong> from your student dashboard.",
                "Your registered email is: <strong>{$user['email']}</strong>",
                "If you did not create this account, please contact the admin immediately.",
            ],
            ['url' => BASE_URL . '/auth/login.php', 'text' => 'Sign In Now']
        );
        return self::send($user['email'], $user['name'], 'Welcome to Smart Campus', $html);
    }

    /**
     * Complaint submitted confirmation.
     */
    public static function sendComplaintConfirm(array $user, array $complaint): bool {
        if (!MAIL_ON_COMPLAINT_SUBMIT) return true;
        $html = self::renderTemplate(
            "Complaint Received — {$complaint['ticket_no']}",
            "We have received your complaint and it is under review.",
            [
                "Ticket Number: <strong>{$complaint['ticket_no']}</strong>",
                "Title: <strong>" . htmlspecialchars($complaint['title']) . "</strong>",
                "Priority: <strong>" . ucfirst($complaint['priority']) . "</strong>",
                "You will be notified by email and in-app when the status changes.",
            ],
            ['url' => BASE_URL . '/student/complaint-detail.php?id=' . $complaint['id'], 'text' => 'View Complaint']
        );
        return self::send($user['email'], $user['name'],
            "Complaint Received — {$complaint['ticket_no']}", $html);
    }

    /**
     * Complaint status update notification.
     */
    public static function sendStatusUpdate(array $user, array $complaint): bool {
        if (!MAIL_ON_STATUS_UPDATE) return true;
        $status = ucwords(str_replace('_', ' ', $complaint['status']));
        $lines  = [
            "Your complaint <strong>{$complaint['ticket_no']}</strong> has been updated.",
            "New Status: <strong>{$status}</strong>",
        ];
        if (!empty($complaint['admin_remarks'])) {
            $lines[] = "Admin Note: <em>" . htmlspecialchars($complaint['admin_remarks']) . "</em>";
        }
        $html = self::renderTemplate(
            "Complaint Status Updated",
            "Your complaint status has changed to: <strong>{$status}</strong>",
            $lines,
            ['url' => BASE_URL . '/student/complaint-detail.php?id=' . $complaint['id'], 'text' => 'View Complaint']
        );
        return self::send($user['email'], $user['name'],
            "Complaint {$complaint['ticket_no']} — Status: {$status}", $html);
    }

    /**
     * Booking submission confirmation.
     */
    public static function sendBookingConfirm(array $user, array $booking): bool {
        if (!MAIL_ON_BOOKING_SUBMIT) return true;
        $html = self::renderTemplate(
            "Booking Submitted — {$booking['booking_ref']}",
            "Your resource booking request has been submitted.",
            [
                "Reference: <strong>{$booking['booking_ref']}</strong>",
                "Resource: <strong>" . htmlspecialchars($booking['resource_name'] ?? '') . "</strong>",
                "Date: <strong>" . date('d M Y', strtotime($booking['booking_date'])) . "</strong>",
                "Time: <strong>" . date('h:i A', strtotime($booking['start_time']))
                     . " – " . date('h:i A', strtotime($booking['end_time'])) . "</strong>",
                "Status: <strong>Pending Admin Approval</strong>",
            ],
            ['url' => BASE_URL . '/student/bookings.php', 'text' => 'View My Bookings']
        );
        return self::send($user['email'], $user['name'],
            "Booking Submitted — {$booking['booking_ref']}", $html);
    }

    /**
     * Booking approved or rejected notification.
     */
    public static function sendBookingDecision(array $user, array $booking): bool {
        if (!MAIL_ON_BOOKING_DECISION) return true;
        $approved = $booking['status'] === 'approved';
        $status   = $approved ? 'Approved ✅' : 'Rejected ❌';
        $lines    = [
            "Your booking <strong>{$booking['booking_ref']}</strong> has been <strong>" . ($approved ? 'approved' : 'rejected') . "</strong>.",
            "Resource: <strong>" . htmlspecialchars($booking['resource_name'] ?? '') . "</strong>",
            "Date: <strong>" . date('d M Y', strtotime($booking['booking_date'])) . "</strong>",
        ];
        if (!empty($booking['admin_note'])) {
            $lines[] = "Admin Note: <em>" . htmlspecialchars($booking['admin_note']) . "</em>";
        }
        $html = self::renderTemplate(
            "Booking {$status} — {$booking['booking_ref']}",
            "Your booking request has been reviewed.",
            $lines,
            ['url' => BASE_URL . '/student/bookings.php', 'text' => 'View My Bookings']
        );
        return self::send($user['email'], $user['name'],
            "Booking {$booking['booking_ref']} — {$status}", $html);
    }

    /**
     * Password reset email.
     */
    public static function sendPasswordReset(array $user, string $resetUrl): bool {
        if (!MAIL_ON_PASSWORD_RESET) return true;
        $html = self::renderTemplate(
            "Reset Your Password",
            "We received a request to reset your Smart Campus password.",
            [
                "Click the button below to set a new password.",
                "This link is valid for <strong>1 hour</strong> only.",
                "If you did not request this, you can safely ignore this email.",
            ],
            ['url' => $resetUrl, 'text' => 'Reset Password', 'color' => '#ef4444']
        );
        return self::send($user['email'], $user['name'], 'Reset Your Smart Campus Password', $html);
    }

    // ── HTML email template renderer ──────────────────────────

    /**
     * Renders a clean, responsive HTML email from parts.
     *
     * @param string $heading   Large heading text
     * @param string $intro     Intro paragraph
     * @param array  $points    Bullet-point list items (may contain HTML)
     * @param array  $cta       ['url'=>'...','text'=>'...','color'=>'#4f46e5']
     */
    public static function renderTemplate(
        string $heading,
        string $intro,
        array  $points = [],
        array  $cta    = []
    ): string {
        $college  = get_setting('college_name', 'Smart Campus');
        $year     = date('Y');
        $ctaColor = $cta['color'] ?? '#4f46e5';
        $ctaHtml  = '';

        if (!empty($cta['url']) && !empty($cta['text'])) {
            $ctaHtml = "
            <div style='text-align:center;margin:28px 0'>
              <a href='{$cta['url']}'
                 style='display:inline-block;background:{$ctaColor};color:#fff;
                        text-decoration:none;font-weight:700;font-size:15px;
                        padding:13px 32px;border-radius:10px;
                        box-shadow:0 4px 12px rgba(0,0,0,.15)'>
                {$cta['text']}
              </a>
            </div>";
        }

        $pointsHtml = '';
        foreach ($points as $p) {
            $pointsHtml .= "
            <div style='display:flex;align-items:flex-start;gap:10px;margin-bottom:10px'>
              <span style='color:{$ctaColor};font-weight:700;margin-top:1px'>&#8250;</span>
              <span style='color:#374151;font-size:14px;line-height:1.6'>{$p}</span>
            </div>";
        }

        return "<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'/><meta name='viewport' content='width=device-width,initial-scale=1'/></head>
<body style='margin:0;padding:0;background:#f3f4f6;font-family:\"Segoe UI\",Arial,sans-serif'>
<table width='100%' cellpadding='0' cellspacing='0' style='background:#f3f4f6;padding:32px 16px'>
  <tr><td align='center'>
    <table width='600' cellpadding='0' cellspacing='0' style='max-width:600px;width:100%'>

      <!-- Header -->
      <tr>
        <td style='background:linear-gradient(135deg,#1e1b4b,#3730a3);
                   border-radius:16px 16px 0 0;padding:28px 36px;text-align:center'>
          <div style='font-size:22px;font-weight:800;color:#fff;letter-spacing:-.3px'>
            &#127979; Smart Campus
          </div>
          <div style='font-size:12px;color:rgba(255,255,255,.6);margin-top:4px'>{$college}</div>
        </td>
      </tr>

      <!-- Body -->
      <tr>
        <td style='background:#fff;padding:36px;border:1px solid #e5e7eb'>
          <h2 style='margin:0 0 8px;font-size:20px;font-weight:800;color:#1e1b4b'>{$heading}</h2>
          <p style='margin:0 0 20px;color:#6b7280;font-size:14px;line-height:1.6'>{$intro}</p>
          <div style='background:#f9fafb;border-radius:10px;padding:16px 20px;margin-bottom:8px'>
            {$pointsHtml}
          </div>
          {$ctaHtml}
        </td>
      </tr>

      <!-- Footer -->
      <tr>
        <td style='background:#f9fafb;border:1px solid #e5e7eb;border-top:none;
                   border-radius:0 0 16px 16px;padding:20px 36px;text-align:center'>
          <p style='margin:0;font-size:12px;color:#9ca3af'>
            &copy; {$year} {$college} &nbsp;|&nbsp; Smart Campus System<br/>
            This is an automated message. Please do not reply to this email.
          </p>
        </td>
      </tr>

    </table>
  </td></tr>
</table>
</body>
</html>";
    }
}
