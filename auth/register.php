<?php
/**
 * Smart Campus — Registration Page
 * File: /auth/register.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';

Auth::redirectIfAuthenticated();

$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $data = [
        'name'       => sanitize_string($_POST['name']             ?? ''),
        'email'      => sanitize_email($_POST['email']             ?? ''),
        'student_id' => sanitize_string($_POST['student_id']       ?? ''),
        'department' => sanitize_string($_POST['department']       ?? ''),
        'phone'      => sanitize_string($_POST['phone']            ?? ''),
        'password'   => $_POST['password']                         ?? '',
        'confirm'    => $_POST['confirm_password']                 ?? '',
    ];

    if (strlen($data['name']) < 3)
        $errors[] = 'Full name must be at least 3 characters.';
    if (!$data['email'] || !validate_email($data['email']))
        $errors[] = 'A valid email address is required.';
    if (empty($data['student_id']))
        $errors[] = 'Enrollment / Roll number is required.';
    if (empty($data['department']))
        $errors[] = 'Please select your department.';
    if (strlen($data['password']) < 8)
        $errors[] = 'Password must be at least 8 characters.';
    if ($data['password'] !== $data['confirm'])
        $errors[] = 'Passwords do not match.';
    if (empty($_POST['terms']))
        $errors[] = 'You must agree to the Terms of Service.';

    if (empty($errors)) {
        $id = User::register($data);
        if ($id === false) {
            $errors[] = 'This email address is already registered.';
        } else {
            log_activity('register', 'New student registered: ' . $data['email'], $id);
            create_notification($id,
                'Welcome to Smart Campus!',
                'Your account is ready. Submit complaints or book resources anytime.',
                'system');
            // Send welcome email
            require_once ROOT_PATH . '/includes/email_triggers.php';
            EmailTriggers::onRegister((int)$id);
            flash('success', 'Account created successfully! Please sign in.');
            redirect('/auth/login.php');
        }
    }
}

$departments = User::departments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Create Account | Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    .reg-wrapper {
      min-height:100vh; display:flex; align-items:center; justify-content:center;
      padding:2rem 1rem;
      background:
        radial-gradient(ellipse 80% 70% at 10% 5%,  rgba(79,70,229,.1)  0%,transparent 55%),
        radial-gradient(ellipse 60% 60% at 90% 90%, rgba(14,165,233,.08) 0%,transparent 55%),
        #f0f2f8;
    }
    .reg-card {
      width:100%; max-width:560px;
      background:rgba(255,255,255,.88);
      backdrop-filter:blur(20px); -webkit-backdrop-filter:blur(20px);
      border:1px solid rgba(255,255,255,.7);
      border-radius:20px;
      box-shadow:0 10px 40px rgba(79,70,229,.14);
      padding:2.5rem 2.25rem;
    }
    .iw { position:relative; }
    .iw .ii {
      position:absolute; left:.875rem; top:50%; transform:translateY(-50%);
      color:#94a3b8; font-size:1rem; pointer-events:none; z-index:2;
    }
    .iw input, .iw select { padding-left:2.75rem !important; }
    .iw .tpw {
      position:absolute; right:.875rem; top:50%; transform:translateY(-50%);
      background:none; border:none; color:#94a3b8; cursor:pointer; z-index:5; padding:0;
    }
    .tpw:hover { color:var(--primary); }
    .strength-track { height:4px; border-radius:2px; background:var(--border); overflow:hidden; margin-top:.4rem; }
    .strength-fill  { height:100%; border-radius:2px; width:0%; transition:width .3s,background .3s; }
  </style>
</head>
<body>
<div class="reg-wrapper">
  <div class="reg-card fade-in-up">

    <!-- Header -->
    <div class="d-flex align-items-center gap-3 mb-4">
      <a href="<?= BASE_URL ?>/auth/login.php"
         class="btn-icon" style="text-decoration:none" title="Back to login">
        <i class="bi bi-arrow-left"></i>
      </a>
      <div>
        <h2 style="font-size:1.35rem;font-weight:800;margin:0;color:var(--text-primary)">Create Account</h2>
        <p style="margin:0;font-size:.8rem;color:var(--text-muted)">Join Smart Campus &mdash; it&apos;s free</p>
      </div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2 mb-3" style="font-size:.83rem;border-radius:10px">
      <strong><i class="bi bi-exclamation-circle me-1"></i>Please fix the following:</strong>
      <ul class="mb-0 mt-1 ps-3">
        <?php foreach ($errors as $e): ?>
          <li><?= e($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <form method="POST" novalidate id="regForm">
      <?= csrf_field() ?>
      <div class="row g-3">

        <!-- Full Name -->
        <div class="col-12">
          <label class="form-label">Full Name <span class="text-danger">*</span></label>
          <div class="iw">
            <i class="bi bi-person ii"></i>
            <input type="text" name="name" class="form-control"
                   placeholder="e.g. Arjun Sharma"
                   value="<?= e($data['name'] ?? '') ?>" required/>
          </div>
        </div>

        <!-- Email -->
        <div class="col-12">
          <label class="form-label">College Email <span class="text-danger">*</span></label>
          <div class="iw">
            <i class="bi bi-envelope ii"></i>
            <input type="email" name="email" class="form-control"
                   placeholder="you@campus.edu"
                   value="<?= e($data['email'] ?? '') ?>" required/>
          </div>
        </div>

        <!-- Student ID + Phone -->
        <div class="col-sm-6">
          <label class="form-label">Enrollment / Roll No. <span class="text-danger">*</span></label>
          <div class="iw">
            <i class="bi bi-credit-card-2-front ii"></i>
            <input type="text" name="student_id" class="form-control"
                   placeholder="e.g. 21CS001"
                   value="<?= e($data['student_id'] ?? '') ?>" required/>
          </div>
        </div>

        <div class="col-sm-6">
          <label class="form-label">Phone Number</label>
          <div class="iw">
            <i class="bi bi-phone ii"></i>
            <input type="tel" name="phone" class="form-control"
                   placeholder="+91 98765 43210"
                   value="<?= e($data['phone'] ?? '') ?>"/>
          </div>
        </div>

        <!-- Department -->
        <div class="col-12">
          <label class="form-label">Department <span class="text-danger">*</span></label>
          <div class="iw">
            <i class="bi bi-building ii"></i>
            <select name="department" class="form-select" required>
              <option value="">&#8212; Select your department &#8212;</option>
              <?php foreach ($departments as $dept): ?>
                <option value="<?= e($dept) ?>"
                  <?= ($data['department'] ?? '') === $dept ? 'selected' : '' ?>>
                  <?= e($dept) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Password -->
        <div class="col-sm-6">
          <label class="form-label">Password <span class="text-danger">*</span></label>
          <div class="iw" style="position:relative">
            <i class="bi bi-lock ii"></i>
            <input type="password" name="password" id="pw1" class="form-control"
                   placeholder="Min 8 characters" required
                   oninput="checkStr(this.value)"/>
            <button type="button" class="tpw" onclick="tgl('pw1','e1')" tabindex="-1">
              <i class="bi bi-eye" id="e1"></i>
            </button>
          </div>
          <div class="strength-track"><div class="strength-fill" id="sBar"></div></div>
          <div style="font-size:.7rem;margin-top:.25rem;color:var(--text-light)" id="sHint">Enter a password</div>
        </div>

        <!-- Confirm Password -->
        <div class="col-sm-6">
          <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
          <div class="iw" style="position:relative">
            <i class="bi bi-lock-fill ii"></i>
            <input type="password" name="confirm_password" id="pw2" class="form-control"
                   placeholder="Re-enter password" required/>
            <button type="button" class="tpw" onclick="tgl('pw2','e2')" tabindex="-1">
              <i class="bi bi-eye" id="e2"></i>
            </button>
          </div>
        </div>

        <!-- Terms -->
        <div class="col-12">
          <div class="d-flex align-items-start gap-2">
            <input class="form-check-input mt-1" type="checkbox" id="terms" name="terms"
                   style="width:1rem;height:1rem;flex-shrink:0"
                   <?= !empty($_POST['terms']) ? 'checked' : '' ?>/>
            <label for="terms" style="font-size:.82rem;color:var(--text-muted)">
              I agree to the
              <a href="#" style="color:var(--primary);text-decoration:none;font-weight:600">Terms of Service</a>
              and
              <a href="#" style="color:var(--primary);text-decoration:none;font-weight:600">Privacy Policy</a>
            </label>
          </div>
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-primary w-100 py-2" style="font-size:.9375rem">
            <i class="bi bi-person-plus me-2"></i>Create My Account
          </button>
        </div>

      </div>
    </form>

    <p class="text-center mt-3 mb-0" style="font-size:.85rem;color:var(--text-muted)">
      Already have an account?
      <a href="<?= BASE_URL ?>/auth/login.php"
         style="color:var(--primary);font-weight:700;text-decoration:none">Sign in</a>
    </p>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function tgl(id, eid) {
  const i = document.getElementById(id), e = document.getElementById(eid);
  i.type = i.type==='password' ? 'text' : 'password';
  e.className = i.type==='password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
function checkStr(pw) {
  let s=0;
  if(pw.length>=8)           s++;
  if(/[A-Z]/.test(pw))       s++;
  if(/[0-9]/.test(pw))       s++;
  if(/[^A-Za-z0-9]/.test(pw))s++;
  const lvl=[
    {p:'15%',c:'#ef4444',l:'Too weak'},
    {p:'35%',c:'#f59e0b',l:'Weak'},
    {p:'65%',c:'#3b82f6',l:'Fair'},
    {p:'85%',c:'#10b981',l:'Good'},
    {p:'100%',c:'#059669',l:'Strong ✓'},
  ][Math.min(s,4)];
  const b=document.getElementById('sBar'), h=document.getElementById('sHint');
  b.style.width=lvl.p; b.style.background=lvl.c;
  h.textContent=lvl.l; h.style.color=lvl.c;
}
document.getElementById('regForm').addEventListener('submit',function(ev){
  if(document.getElementById('pw1').value!==document.getElementById('pw2').value){
    ev.preventDefault();
    document.getElementById('pw2').classList.add('is-invalid');
  }
});
</script>
</body>
</html>
