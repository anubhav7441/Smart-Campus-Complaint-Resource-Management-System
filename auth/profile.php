<?php
/**
 * Smart Campus — My Profile
 * File: /auth/profile.php
 *
 * Accessible to all logged-in roles.
 * Handles: profile update, password change, avatar upload.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';

Auth::requireLogin();

$user    = current_user();
$errors  = [];
$tab     = $_GET['tab'] ?? 'profile';   // profile | password

// ── Handle Profile Update ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    csrf_verify();

    $data = [
        'name'       => sanitize_string($_POST['name']       ?? ''),
        'phone'      => sanitize_string($_POST['phone']      ?? ''),
        'department' => sanitize_string($_POST['department'] ?? ''),
    ];

    if (strlen($data['name']) < 3) $errors[] = 'Name must be at least 3 characters.';

    // Avatar upload
    if (!empty($_FILES['avatar']['name'])) {
        $check = validate_upload($_FILES['avatar'], ALLOWED_IMAGE_TYPES, 2 * 1024 * 1024);
        if (!$check['ok']) {
            $errors[] = $check['message'];
        } else {
            $path = move_upload($_FILES['avatar'], 'profiles');
            if ($path) {
                User::updateAvatar(current_user_id(), $path);
                $_SESSION['user_avatar'] = $path;
            } else {
                $errors[] = 'Failed to save avatar. Check uploads/profiles/ is writable.';
            }
        }
    }

    if (empty($errors)) {
        User::updateProfile(current_user_id(), $data);
        $_SESSION['user_name'] = $data['name'];
        flash('success', 'Profile updated successfully.');
        redirect('/auth/profile.php?tab=profile');
    }
    $tab = 'profile';
}

// ── Handle Password Change ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    csrf_verify();

    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $user['password']))
        $errors[] = 'Current password is incorrect.';
    if (strlen($new) < 8)
        $errors[] = 'New password must be at least 8 characters.';
    if ($new !== $confirm)
        $errors[] = 'New passwords do not match.';

    if (empty($errors)) {
        User::updatePassword(current_user_id(), $new);
        log_activity('password_changed', 'User changed their password', current_user_id());
        flash('success', 'Password changed successfully.');
        redirect('/auth/profile.php?tab=password');
    }
    $tab = 'password';
}

// Refresh user after possible updates
$user        = current_user();
$departments = User::departments();
$pageTitle   = 'My Profile';

// Determine avatar src
$avatarSrc = ($user['profile_pic'] && $user['profile_pic'] !== 'default.png')
    ? UPLOADS_URL . '/' . $user['profile_pic']
    : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Profile | Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    .profile-wrapper {
      min-height:100vh; background:
        radial-gradient(ellipse 80% 60% at 10% 5%,  rgba(79,70,229,.08) 0%,transparent 55%),
        radial-gradient(ellipse 60% 50% at 90% 90%, rgba(14,165,233,.06) 0%,transparent 55%),
        #f0f2f8;
      padding:2.5rem 1rem;
    }
    .profile-grid { max-width:860px; margin:0 auto; }

    /* Avatar card */
    .avatar-card {
      background:rgba(255,255,255,.85);
      backdrop-filter:blur(12px);
      border:1px solid rgba(255,255,255,.7);
      border-radius:20px;
      box-shadow:0 4px 20px rgba(79,70,229,.10);
      padding:2rem 1.5rem;
      text-align:center;
    }
    .avatar-wrap {
      width:100px; height:100px;
      border-radius:50%; margin:0 auto .875rem;
      position:relative; cursor:pointer;
    }
    .avatar-wrap img, .avatar-wrap .avatar-initials {
      width:100%; height:100%; border-radius:50%; object-fit:cover;
      border:3px solid rgba(79,70,229,.2);
    }
    .avatar-initials {
      background:linear-gradient(135deg,var(--primary),var(--secondary));
      display:flex; align-items:center; justify-content:center;
      font-size:2rem; font-weight:800; color:#fff;
    }
    .avatar-overlay {
      position:absolute; inset:0; border-radius:50%;
      background:rgba(0,0,0,.45);
      display:flex; align-items:center; justify-content:center;
      opacity:0; transition:opacity .2s;
      color:#fff; font-size:1.25rem;
    }
    .avatar-wrap:hover .avatar-overlay { opacity:1; }

    /* Nav tabs */
    .profile-tabs { border:none; gap:.375rem; margin-bottom:1.5rem; }
    .profile-tabs .nav-link {
      border-radius:10px !important; border:none;
      font-size:.85rem; font-weight:600; color:var(--text-muted);
      padding:.5rem 1rem; transition:all .2s;
    }
    .profile-tabs .nav-link:hover  { background:rgba(79,70,229,.07); color:var(--primary); }
    .profile-tabs .nav-link.active { background:var(--primary); color:#fff; }
  </style>
</head>
<body>
<div class="profile-wrapper">

  <!-- Back bar -->
  <div style="max-width:860px;margin:0 auto 1.25rem">
    <a href="<?= BASE_URL ?>/<?= is_admin() ? 'admin' : 'student' ?>/index.php"
       style="font-size:.85rem;color:var(--primary);font-weight:600;text-decoration:none">
      <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
    </a>
  </div>

  <div class="profile-grid">
    <div class="row g-4">

      <!-- ── Left: Avatar + info card ── -->
      <div class="col-lg-3">
        <div class="avatar-card">

          <form method="POST" enctype="multipart/form-data" id="avatarForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile"/>
            <!-- Hidden fields so profile form still works when only avatar changes -->
            <input type="hidden" name="name"       value="<?= e($user['name']) ?>"/>
            <input type="hidden" name="phone"      value="<?= e($user['phone']) ?>"/>
            <input type="hidden" name="department" value="<?= e($user['department']) ?>"/>

            <!-- Avatar -->
            <div class="avatar-wrap" onclick="document.getElementById('avatarInput').click()" title="Change photo">
              <?php if ($avatarSrc): ?>
                <img src="<?= e($avatarSrc) ?>" alt="Avatar" id="avatarPreview"/>
              <?php else: ?>
                <div class="avatar-initials" id="avatarPreview" style="display:flex">
                  <?= e(User::initials($user['name'])) ?>
                </div>
              <?php endif; ?>
              <div class="avatar-overlay"><i class="bi bi-camera"></i></div>
            </div>
            <input type="file" name="avatar" id="avatarInput" accept="image/*"
                   style="display:none" onchange="previewAvatar(this)"/>
          </form>

          <div style="font-weight:700;font-size:1rem;margin-bottom:.2rem">
            <?= e($user['name']) ?>
          </div>
          <div style="color:var(--text-muted);font-size:.8rem;margin-bottom:.5rem">
            <?= e($user['email']) ?>
          </div>
          <span class="badge bg-primary" style="text-transform:capitalize;font-size:.72rem">
            <?= e($user['role']) ?>
          </span>

          <hr style="border-color:var(--border);margin:1rem 0"/>

          <div style="font-size:.8rem;color:var(--text-muted);text-align:left">
            <?php if ($user['student_id']): ?>
            <div class="d-flex gap-2 mb-1">
              <i class="bi bi-credit-card-2-front" style="color:var(--primary-light)"></i>
              <?= e($user['student_id']) ?>
            </div>
            <?php endif; ?>
            <?php if ($user['department']): ?>
            <div class="d-flex gap-2 mb-1">
              <i class="bi bi-building" style="color:var(--primary-light)"></i>
              <?= e($user['department']) ?>
            </div>
            <?php endif; ?>
            <?php if ($user['phone']): ?>
            <div class="d-flex gap-2 mb-1">
              <i class="bi bi-phone" style="color:var(--primary-light)"></i>
              <?= e($user['phone']) ?>
            </div>
            <?php endif; ?>
            <div class="d-flex gap-2">
              <i class="bi bi-calendar3" style="color:var(--primary-light)"></i>
              Joined <?= format_date($user['created_at']) ?>
            </div>
          </div>

          <a href="<?= BASE_URL ?>/auth/logout.php"
             class="btn btn-outline-danger btn-sm w-100 mt-3"
             style="font-size:.78rem;border-radius:8px">
            <i class="bi bi-box-arrow-right me-1"></i>Sign Out
          </a>
        </div>
      </div>

      <!-- ── Right: Forms ── -->
      <div class="col-lg-9">
        <div style="background:rgba(255,255,255,.85);backdrop-filter:blur(12px);
                    border:1px solid rgba(255,255,255,.7);border-radius:20px;
                    box-shadow:0 4px 20px rgba(79,70,229,.10);padding:1.75rem">

          <!-- Tabs -->
          <ul class="nav profile-tabs">
            <li class="nav-item">
              <a class="nav-link <?= $tab==='profile' ? 'active' : '' ?>"
                 href="?tab=profile">
                <i class="bi bi-person me-1"></i>Profile Info
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $tab==='password' ? 'active' : '' ?>"
                 href="?tab=password">
                <i class="bi bi-lock me-1"></i>Change Password
              </a>
            </li>
          </ul>

          <?php if (!empty($errors)): ?>
          <div class="alert alert-danger py-2 mb-3" style="font-size:.83rem;border-radius:10px">
            <?php foreach ($errors as $err): ?>
              <div><i class="bi bi-x-circle me-1"></i><?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <!-- ── Profile Info Tab ───────────────────────── -->
          <?php if ($tab === 'profile'): ?>
          <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile"/>
            <div class="row g-3">

              <div class="col-sm-6">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control"
                       value="<?= e($user['name']) ?>" required/>
              </div>

              <div class="col-sm-6">
                <label class="form-label">Email Address</label>
                <input type="email" class="form-control"
                       value="<?= e($user['email']) ?>" disabled
                       title="Email cannot be changed"/>
              </div>

              <div class="col-sm-6">
                <label class="form-label">Enrollment / Roll No.</label>
                <input type="text" class="form-control"
                       value="<?= e($user['student_id'] ?? '—') ?>" disabled/>
              </div>

              <div class="col-sm-6">
                <label class="form-label">Phone Number</label>
                <input type="tel" name="phone" class="form-control"
                       value="<?= e($user['phone'] ?? '') ?>"
                       placeholder="+91 98765 43210"/>
              </div>

              <div class="col-12">
                <label class="form-label">Department</label>
                <select name="department" class="form-select">
                  <option value="">— Select —</option>
                  <?php foreach ($departments as $dept): ?>
                    <option value="<?= e($dept) ?>"
                      <?= ($user['department'] ?? '') === $dept ? 'selected' : '' ?>>
                      <?= e($dept) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-12 pt-1">
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-check-lg me-2"></i>Save Changes
                </button>
              </div>
            </div>
          </form>

          <!-- ── Change Password Tab ────────────────────── -->
          <?php else: ?>
          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password"/>
            <div class="row g-3">

              <div class="col-12">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" class="form-control"
                       placeholder="Enter current password" required/>
              </div>

              <div class="col-sm-6">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-control"
                       placeholder="Min 8 characters" required/>
              </div>

              <div class="col-sm-6">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control"
                       placeholder="Re-enter new password" required/>
              </div>

              <div class="col-12 pt-1">
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-shield-lock me-2"></i>Update Password
                </button>
              </div>
            </div>
          </form>
          <?php endif; ?>

        </div>
      </div>

    </div><!-- /row -->
  </div><!-- /profile-grid -->
</div><!-- /wrapper -->

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>
<?php $flash = get_flash(); if (!empty($flash)): ?>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  showToast(<?= json_encode($flash['message']) ?>,<?= json_encode($flash['type']) ?>);
});
</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
function previewAvatar(input) {
  if (!input.files?.[0]) return;
  const reader = new FileReader();
  reader.onload = e => {
    const prev = document.getElementById('avatarPreview');
    if (prev.tagName === 'DIV') {
      // Replace initials div with <img>
      const img = document.createElement('img');
      img.id = 'avatarPreview';
      img.style.cssText = prev.style.cssText;
      img.src = e.target.result;
      prev.replaceWith(img);
    } else {
      prev.src = e.target.result;
    }
    // Auto-submit avatar form
    document.getElementById('avatarForm').submit();
  };
  reader.readAsDataURL(input.files[0]);
}
</script>
</body>
</html>
