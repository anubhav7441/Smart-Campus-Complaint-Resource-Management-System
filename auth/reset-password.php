<?php
/**
 * Smart Campus — Reset Password
 * File: /auth/reset-password.php
 *
 * Reached via: /auth/reset-password.php?token=XXXX
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';

Auth::redirectIfAuthenticated();

$token   = sanitize_string($_GET['token'] ?? '');
$user    = $token ? User::findByResetToken($token) : null;
$errors  = [];
$success = false;

if (!$token || !$user) {
    // Invalid or expired token — show error state
    $invalidToken = true;
} else {
    $invalidToken = false;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();

        $pw1 = $_POST['password']         ?? '';
        $pw2 = $_POST['confirm_password'] ?? '';

        if (strlen($pw1) < 8)   $errors[] = 'Password must be at least 8 characters.';
        if ($pw1 !== $pw2)      $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            User::resetPassword($token, $pw1);
            log_activity('password_reset', 'Password reset completed', $user['id']);
            flash('success', 'Password updated! Please sign in with your new password.');
            redirect('/auth/login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Reset Password | Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card fade-in-up" style="max-width:420px">

    <div class="auth-logo mx-auto mb-3">
      <i class="bi bi-key"></i>
    </div>

    <?php if ($invalidToken): ?>
    <!-- ── Invalid / expired token ─────────────────────── -->
    <div class="text-center">
      <h2 style="font-size:1.4rem;font-weight:800;margin:0 0 .5rem;color:var(--text-primary)">
        Link Expired or Invalid
      </h2>
      <p style="color:var(--text-muted);font-size:.875rem;margin-bottom:1.5rem">
        This password reset link is invalid or has expired.<br>
        Reset links are valid for <strong>1 hour</strong>.
      </p>
      <a href="<?= BASE_URL ?>/auth/forgot-password.php" class="btn btn-primary w-100 py-2">
        <i class="bi bi-arrow-repeat me-2"></i>Request New Link
      </a>
      <a href="<?= BASE_URL ?>/auth/login.php"
         style="display:block;margin-top:1rem;font-size:.85rem;color:var(--primary);
                font-weight:600;text-decoration:none">
        <i class="bi bi-arrow-left me-1"></i>Back to Sign In
      </a>
    </div>

    <?php else: ?>
    <!-- ── Reset form ───────────────────────────────────── -->
    <div class="text-center mb-4">
      <h2 style="font-size:1.4rem;font-weight:800;margin:0;color:var(--text-primary)">Set New Password</h2>
      <p style="color:var(--text-muted);font-size:.875rem;margin:.35rem 0 0">
        Choose a strong password for <strong><?= e($user['email']) ?></strong>
      </p>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2 mb-3" style="font-size:.83rem;border-radius:10px">
      <?php foreach ($errors as $err): ?>
        <div><i class="bi bi-x-circle me-1"></i><?= e($err) ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>"/>

      <!-- New password -->
      <div class="mb-3">
        <label class="form-label">New Password</label>
        <div style="position:relative">
          <i class="bi bi-lock" style="position:absolute;left:.875rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2"></i>
          <input type="password" name="password" id="pw1" class="form-control"
                 style="padding-left:2.75rem;padding-right:2.75rem"
                 placeholder="Min 8 characters" required
                 oninput="checkStr(this.value)"/>
          <button type="button" onclick="tgl('pw1','e1')" tabindex="-1"
                  style="position:absolute;right:.875rem;top:50%;transform:translateY(-50%);
                         background:none;border:none;color:#94a3b8;cursor:pointer;z-index:5;padding:0">
            <i class="bi bi-eye" id="e1"></i>
          </button>
        </div>
        <div style="height:4px;border-radius:2px;background:var(--border);overflow:hidden;margin-top:.4rem">
          <div id="sBar" style="height:100%;border-radius:2px;width:0%;transition:width .3s,background .3s"></div>
        </div>
        <div id="sHint" style="font-size:.7rem;color:var(--text-light);margin-top:.25rem">Enter a password</div>
      </div>

      <!-- Confirm password -->
      <div class="mb-4">
        <label class="form-label">Confirm New Password</label>
        <div style="position:relative">
          <i class="bi bi-lock-fill" style="position:absolute;left:.875rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2"></i>
          <input type="password" name="confirm_password" id="pw2" class="form-control"
                 style="padding-left:2.75rem;padding-right:2.75rem"
                 placeholder="Re-enter new password" required/>
          <button type="button" onclick="tgl('pw2','e2')" tabindex="-1"
                  style="position:absolute;right:.875rem;top:50%;transform:translateY(-50%);
                         background:none;border:none;color:#94a3b8;cursor:pointer;z-index:5;padding:0">
            <i class="bi bi-eye" id="e2"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2">
        <i class="bi bi-check-lg me-2"></i>Update Password
      </button>
    </form>

    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function tgl(id,eid){
  const i=document.getElementById(id),e=document.getElementById(eid);
  i.type=i.type==='password'?'text':'password';
  e.className=i.type==='password'?'bi bi-eye':'bi bi-eye-slash';
}
function checkStr(pw){
  let s=0;
  if(pw.length>=8) s++;
  if(/[A-Z]/.test(pw)) s++;
  if(/[0-9]/.test(pw)) s++;
  if(/[^A-Za-z0-9]/.test(pw)) s++;
  const lvl=[
    {p:'15%',c:'#ef4444',l:'Too weak'},
    {p:'35%',c:'#f59e0b',l:'Weak'},
    {p:'65%',c:'#3b82f6',l:'Fair'},
    {p:'85%',c:'#10b981',l:'Good'},
    {p:'100%',c:'#059669',l:'Strong ✓'},
  ][Math.min(s,4)];
  const b=document.getElementById('sBar'),h=document.getElementById('sHint');
  b.style.width=lvl.p; b.style.background=lvl.c;
  h.textContent=lvl.l; h.style.color=lvl.c;
}
</script>
</body>
</html>
