<?php
/**
 * Smart Campus — Forgot Password
 * File: /auth/forgot-password.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';

Auth::redirectIfAuthenticated();

$msg   = '';
$type  = 'info';
$sent  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = sanitize_email($_POST['email'] ?? '');

    if (!$email || !validate_email($email)) {
        $msg  = 'Please enter a valid email address.';
        $type = 'danger';
    } else {
        $user = User::findByEmail($email);
        // Always show success to prevent email enumeration
        $sent = true;
        $msg  = 'If that email exists, a reset link has been sent.';
        $type = 'success';

        if ($user) {
            $token    = User::setResetToken($user['id']);
            $resetUrl = BASE_URL . '/auth/reset-password.php?token=' . $token;

            // Log the action
            log_activity('password_reset_request', 'Reset requested for: ' . $email, $user['id']);

            // ── Send email via Mailer (PHPMailer) ──────────────
            Mailer::sendPasswordReset($user, $resetUrl);
            error_log("PASSWORD RESET LINK for {$email}: {$resetUrl}"); // always log

            // Development: store token in session so tester can click it directly
            if (APP_DEBUG) {
                $_SESSION['_dev_reset_url'] = $resetUrl;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Forgot Password | Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card fade-in-up" style="max-width:420px">

    <!-- Icon -->
    <div class="auth-logo mx-auto mb-3">
      <i class="bi bi-shield-lock"></i>
    </div>

    <div class="text-center mb-4">
      <h2 style="font-size:1.4rem;font-weight:800;margin:0;color:var(--text-primary)">Forgot your password?</h2>
      <p style="color:var(--text-muted);font-size:.875rem;margin:.35rem 0 0">
        Enter your college email and we&rsquo;ll send you a reset link.
      </p>
    </div>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $type ?> d-flex align-items-center gap-2 py-2 mb-3"
         style="font-size:.85rem;border-radius:10px">
      <i class="bi bi-<?= $type==='success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
      <?= e($msg) ?>
    </div>
    <?php endif; ?>

    <?php if (APP_DEBUG && !empty($_SESSION['_dev_reset_url'])): ?>
    <div class="alert alert-warning py-2 mb-3" style="font-size:.78rem;border-radius:10px;word-break:break-all">
      <strong><i class="bi bi-bug me-1"></i>Dev mode — reset link:</strong><br>
      <a href="<?= e($_SESSION['_dev_reset_url']) ?>"><?= e($_SESSION['_dev_reset_url']) ?></a>
    </div>
    <?php unset($_SESSION['_dev_reset_url']); endif; ?>

    <?php if (!$sent): ?>
    <form method="POST" novalidate>
      <?= csrf_field() ?>

      <div class="mb-3">
        <label class="form-label">Email Address</label>
        <div style="position:relative">
          <i class="bi bi-envelope" style="position:absolute;left:.875rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2"></i>
          <input type="email" name="email" class="form-control"
                 style="padding-left:2.75rem"
                 placeholder="you@campus.edu"
                 value="<?= e($_POST['email'] ?? '') ?>" required/>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
        <i class="bi bi-send me-2"></i>Send Reset Link
      </button>
    </form>
    <?php else: ?>
    <div class="text-center py-3">
      <div style="font-size:3rem;margin-bottom:.75rem">📬</div>
      <p style="color:var(--text-muted);font-size:.875rem">
        Check your inbox (and spam folder).<br>The link expires in <strong>1 hour</strong>.
      </p>
      <a href="<?= BASE_URL ?>/auth/forgot-password.php"
         class="btn btn-outline-primary btn-sm mt-2">
        <i class="bi bi-arrow-counterclockwise me-1"></i>Try again
      </a>
    </div>
    <?php endif; ?>

    <div class="text-center mt-2">
      <a href="<?= BASE_URL ?>/auth/login.php"
         style="font-size:.85rem;color:var(--primary);font-weight:600;text-decoration:none">
        <i class="bi bi-arrow-left me-1"></i>Back to Sign In
      </a>
    </div>

  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
