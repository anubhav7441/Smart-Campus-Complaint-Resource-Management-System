<?php
/**
 * Smart Campus — Login Page
 * File: /auth/login.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/rate_limiter.php';
require_once ROOT_PATH . '/modules/User.php';

// Redirect if already logged in
Auth::redirectIfAuthenticated();

$error   = '';
$success = '';

// ── Handle POST ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    // Rate limit: max 5 failed login attempts per 10 minutes
    RateLimiter::check('login', 5, 600);

    $email    = sanitize_email($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    if (!$email || !$password) {
        $error = 'Please enter your email and password.';
    } elseif (!validate_email($email)) {
        $error = 'Invalid email address.';
    } else {
        $user = User::attempt($email, $password);
        if ($user) {
            RateLimiter::reset('login'); // clear attempts on success
            SessionManager::login($user);
            log_activity('login', 'User logged in', $user['id']);

            // Redirect to intended page or role dashboard
            $intended = $_SESSION['redirect_after_login'] ?? '';
            unset($_SESSION['redirect_after_login']);

            if ($intended && strpos($intended, '/auth/') === false) {
                header('Location: ' . $intended);
            } elseif ($user['role'] === ROLE_ADMIN || $user['role'] === ROLE_STAFF) {
                redirect('/admin/index.php');
            } else {
                redirect('/student/index.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password. Please try again.';
            RateLimiter::hit('login');
            log_activity('login_failed', 'Failed login attempt for: ' . $email, null);
        }
    }
}

$pageTitle = 'Sign In';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign In | Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    .auth-split { display:flex; min-height:100vh; }
    .auth-panel-left {
      flex: 1;
      background: linear-gradient(145deg, #1e1b4b 0%, #312e81 40%, #1e40af 100%);
      display: flex; flex-direction: column;
      align-items: center; justify-content: center;
      padding: 3rem 2rem; position: relative; overflow: hidden;
    }
    .auth-panel-left::before {
      content: ''; position: absolute; inset: 0;
      background:
        radial-gradient(ellipse 70% 60% at 30% 20%, rgba(139,92,246,.25) 0%, transparent 60%),
        radial-gradient(ellipse 60% 50% at 70% 75%, rgba(14,165,233,.2)  0%, transparent 60%);
      pointer-events: none;
    }
    .auth-panel-right {
      width: 480px; flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
      background: #f0f2f8; padding: 2rem 1.5rem;
    }
    .feature-item {
      display: flex; align-items: flex-start; gap: 1rem;
      color: rgba(255,255,255,.85); margin-bottom: 1.5rem;
    }
    .feature-icon {
      width: 44px; height: 44px; border-radius: 12px; flex-shrink: 0;
      background: rgba(255,255,255,.15);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.25rem; color: #fff;
    }
    .floating-shapes span {
      position: absolute; border-radius: 50%;
      background: rgba(255,255,255,.04); animation: float 8s ease-in-out infinite;
    }
    .floating-shapes span:nth-child(1) { width:180px;height:180px; top:-40px; left:-40px; animation-delay:0s; }
    .floating-shapes span:nth-child(2) { width:120px;height:120px; bottom:80px; right:40px; animation-delay:3s; }
    .floating-shapes span:nth-child(3) { width:80px; height:80px;  top:40%;   left:10%;   animation-delay:5s; }
    @keyframes float {
      0%,100% { transform: translateY(0)   rotate(0deg); }
      50%     { transform: translateY(-20px) rotate(5deg); }
    }
    @media (max-width: 768px) {
      .auth-panel-left { display: none; }
      .auth-panel-right { width: 100%; }
    }
    .input-group-custom { position: relative; }
    .input-group-custom .form-control { padding-left: 2.75rem; }
    .input-group-custom .input-icon {
      position: absolute; left: .875rem; top: 50%; transform: translateY(-50%);
      color: #94a3b8; font-size: 1rem; z-index: 5;
    }
    .toggle-password {
      position: absolute; right: .875rem; top: 50%; transform: translateY(-50%);
      background: none; border: none; color: #94a3b8; cursor: pointer; z-index: 5;
      font-size: 1rem; padding: 0;
    }
    .toggle-password:hover { color: var(--primary); }
    .divider { display:flex; align-items:center; gap:.75rem; margin:1.25rem 0; }
    .divider::before, .divider::after {
      content:''; flex:1; height:1px; background: var(--border);
    }
    .divider span { font-size:.75rem; color: var(--text-light); white-space:nowrap; }
    .demo-pills { display:flex; flex-wrap:wrap; gap:.5rem; }
    .demo-pill {
      display:inline-flex; align-items:center; gap:.35rem;
      padding:.3rem .7rem; border-radius:6px; font-size:.7rem; font-weight:600;
      background: rgba(79,70,229,.08); color: var(--primary);
      border:1px solid rgba(79,70,229,.15); cursor:pointer;
      transition: all .2s;
    }
    .demo-pill:hover { background: var(--primary); color: #fff; }
  </style>
</head>
<body>
<div class="auth-split">

  <!-- ── Left decorative panel ─────────────────────────────── -->
  <div class="auth-panel-left">
    <div class="floating-shapes">
      <span></span><span></span><span></span>
    </div>

    <!-- Brand -->
    <div class="text-center mb-5" style="position:relative">
      <div class="d-inline-flex align-items-center justify-content-center mb-3"
           style="width:72px;height:72px;background:rgba(255,255,255,.15);
                  border-radius:20px;font-size:2rem;color:#fff;">
        <i class="bi bi-buildings"></i>
      </div>
      <h1 style="font-size:1.75rem;font-weight:800;color:#fff;margin:0;">Smart Campus</h1>
      <p style="color:rgba(255,255,255,.6);font-size:.875rem;margin:.25rem 0 0">
        Complaint &amp; Resource Management
      </p>
    </div>

    <!-- Features -->
    <div style="position:relative;width:100%;max-width:380px">
      <div class="feature-item">
        <div class="feature-icon"><i class="bi bi-chat-left-text"></i></div>
        <div>
          <div style="font-weight:700;font-size:.9rem">Complaint Tracking</div>
          <div style="font-size:.8rem;opacity:.7;margin-top:.2rem">Submit and track campus issues in real time</div>
        </div>
      </div>
      <div class="feature-item">
        <div class="feature-icon"><i class="bi bi-calendar-check"></i></div>
        <div>
          <div style="font-weight:700;font-size:.9rem">Resource Booking</div>
          <div style="font-size:.8rem;opacity:.7;margin-top:.2rem">Reserve labs, halls &amp; classrooms instantly</div>
        </div>
      </div>
      <div class="feature-item">
        <div class="feature-icon"><i class="bi bi-bar-chart-line"></i></div>
        <div>
          <div style="font-weight:700;font-size:.9rem">Live Analytics</div>
          <div style="font-size:.8rem;opacity:.7;margin-top:.2rem">Insights and reports for administrators</div>
        </div>
      </div>
    </div>

    <!-- Footer note -->
    <p style="position:relative;color:rgba(255,255,255,.35);font-size:.72rem;margin-top:3rem;text-align:center">
      &copy; <?= date('Y') ?> Smart Campus &nbsp;·&nbsp; B.Tech Final Year Project
    </p>
  </div>

  <!-- ── Right auth panel ───────────────────────────────────── -->
  <div class="auth-panel-right">
    <div style="width:100%;max-width:380px">

      <div class="mb-4">
        <h2 style="font-size:1.5rem;font-weight:800;color:var(--text-primary);margin:0">Welcome back 👋</h2>
        <p style="color:var(--text-muted);font-size:.875rem;margin:.35rem 0 0">Sign in to your campus account</p>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2 py-2" style="font-size:.85rem;border-radius:10px">
        <i class="bi bi-exclamation-circle-fill"></i>
        <?= e($error) ?>
      </div>
      <?php endif; ?>

      <?php if ($success): ?>
      <div class="alert alert-success d-flex align-items-center gap-2 py-2" style="font-size:.85rem;border-radius:10px">
        <i class="bi bi-check-circle-fill"></i>
        <?= e($success) ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="" novalidate autocomplete="off" id="loginForm">
        <?= csrf_field() ?>

        <!-- Email -->
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <div class="input-group-custom">
            <i class="bi bi-envelope input-icon"></i>
            <input type="email" name="email" class="form-control"
                   placeholder="you@campus.edu"
                   value="<?= e($_POST['email'] ?? '') ?>"
                   required autocomplete="email" id="emailInput"/>
          </div>
        </div>

        <!-- Password -->
        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center">
            <label class="form-label mb-0">Password</label>
            <a href="<?= BASE_URL ?>/auth/forgot-password.php"
               style="font-size:.78rem;color:var(--primary);text-decoration:none;font-weight:600">
              Forgot password?
            </a>
          </div>
          <div class="input-group-custom" style="position:relative">
            <i class="bi bi-lock input-icon"></i>
            <input type="password" name="password" id="passwordInput"
                   class="form-control" placeholder="Enter your password"
                   required autocomplete="current-password"/>
            <button type="button" class="toggle-password" onclick="togglePwd()" tabindex="-1">
              <i class="bi bi-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <!-- Remember me -->
        <div class="mb-4 d-flex align-items-center gap-2">
          <input class="form-check-input mt-0" type="checkbox" name="remember" id="rememberMe" style="width:1rem;height:1rem">
          <label class="form-check-label" for="rememberMe" style="font-size:.85rem;color:var(--text-muted)">
            Keep me signed in
          </label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 mb-3" style="font-size:.9375rem">
          <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
        </button>
      </form>

      <div class="divider"><span>OR SIGN IN WITH DEMO ACCOUNT</span></div>

      <div class="demo-pills mb-4">
        <span class="demo-pill" onclick="fillDemo('admin@campus.edu','password')">
          <i class="bi bi-shield-fill"></i> Admin
        </span>
        <span class="demo-pill" onclick="fillDemo('staff@campus.edu','password')">
          <i class="bi bi-person-badge-fill"></i> Staff
        </span>
        <span class="demo-pill" onclick="fillDemo('student@campus.edu','password')">
          <i class="bi bi-mortarboard-fill"></i> Student
        </span>
      </div>

      <p style="text-align:center;font-size:.85rem;color:var(--text-muted)">
        Don't have an account?
        <a href="<?= BASE_URL ?>/auth/register.php"
           style="color:var(--primary);font-weight:700;text-decoration:none">Create account</a>
      </p>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd() {
  const inp = document.getElementById('passwordInput');
  const ico = document.getElementById('eyeIcon');
  if (inp.type === 'password') { inp.type = 'text'; ico.className = 'bi bi-eye-slash'; }
  else                         { inp.type = 'password'; ico.className = 'bi bi-eye'; }
}
function fillDemo(email, pass) {
  document.getElementById('emailInput').value    = email;
  document.getElementById('passwordInput').value = pass;
  document.getElementById('loginForm').requestSubmit();
}
</script>
</body>
</html>
