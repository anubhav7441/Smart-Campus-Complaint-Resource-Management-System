<?php
/**
 * Smart Campus — Top Navbar
 * File: /templates/topnav.php
 *
 * Variables expected:
 *   $pageTitle     — string, shown in breadcrumb
 *   $breadcrumb    — array of ['label'=>'', 'url'=>''] (optional)
 */
$notifCount = is_logged_in() ? unread_notification_count(current_user_id()) : 0;
$user       = current_user();
$avatarSrc  = ($user && $user['profile_pic'] && $user['profile_pic'] !== 'default.png')
              ? UPLOADS_URL . '/' . $user['profile_pic']
              : null;
$initials   = $user ? User::initials($user['name']) : 'U';
?>
<nav class="top-navbar">

  <!-- Mobile toggle -->
  <button class="navbar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
    <i class="bi bi-list"></i>
  </button>

  <!-- Breadcrumb -->
  <div class="navbar-breadcrumb d-none d-sm-block">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">
          <a href="<?= BASE_URL ?>/<?= is_admin() ? 'admin' : 'student' ?>/index.php"
             style="color:var(--primary);text-decoration:none;font-weight:600">
            <i class="bi bi-house-door me-1"></i>Home
          </a>
        </li>
        <?php if (!empty($breadcrumb)): ?>
          <?php foreach ($breadcrumb as $i => $crumb): ?>
            <?php if ($i === count($breadcrumb) - 1): ?>
              <li class="breadcrumb-item active"><?= e($crumb['label']) ?></li>
            <?php else: ?>
              <li class="breadcrumb-item">
                <a href="<?= BASE_URL . $crumb['url'] ?>"
                   style="color:var(--primary);text-decoration:none"><?= e($crumb['label']) ?></a>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php else: ?>
          <li class="breadcrumb-item active"><?= e($pageTitle ?? 'Dashboard') ?></li>
        <?php endif; ?>
      </ol>
    </nav>
  </div>

  <div class="navbar-spacer"></div>

  <!-- Actions -->
  <div class="navbar-actions">

    <!-- Notifications bell -->
    <a href="<?= BASE_URL ?>/<?= is_admin() ? 'admin' : 'student' ?>/notifications.php"
       class="btn-icon" title="Notifications">
      <i class="bi bi-bell"></i>
      <?php if ($notifCount > 0): ?>
        <span class="notif-dot"></span>
      <?php endif; ?>
    </a>

    <!-- Notification count badge (hidden span updated by JS) -->
    <span class="notif-count" style="display:none"><?= $notifCount ?></span>

    <!-- Avatar dropdown -->
    <div class="dropdown">
      <button class="d-flex align-items-center gap-2 bg-transparent border-0 p-1 rounded-3"
              style="cursor:pointer;transition:background .2s"
              data-bs-toggle="dropdown" aria-expanded="false"
              onmouseover="this.style.background='rgba(79,70,229,.07)'"
              onmouseout="this.style.background=''">
        <div style="width:34px;height:34px;border-radius:50%;overflow:hidden;
                    border:2px solid rgba(79,70,229,.2);background:linear-gradient(135deg,var(--primary),var(--secondary));
                    display:flex;align-items:center;justify-content:center;
                    color:#fff;font-weight:700;font-size:.8rem;flex-shrink:0">
          <?php if ($avatarSrc): ?>
            <img src="<?= e($avatarSrc) ?>" style="width:100%;height:100%;object-fit:cover" alt=""/>
          <?php else: ?>
            <?= e($initials) ?>
          <?php endif; ?>
        </div>
        <div class="d-none d-md-block text-start" style="line-height:1.2">
          <div style="font-size:.8rem;font-weight:700;color:var(--text-primary)"><?= e($user['name'] ?? '') ?></div>
          <div style="font-size:.7rem;color:var(--text-muted);text-transform:capitalize"><?= e($user['role'] ?? '') ?></div>
        </div>
        <i class="bi bi-chevron-down d-none d-md-block" style="font-size:.65rem;color:var(--text-light)"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow border-0"
          style="border-radius:12px;min-width:200px;padding:.5rem;font-size:.85rem">
        <li>
          <a class="dropdown-item rounded-2 py-2" href="<?= BASE_URL ?>/auth/profile.php">
            <i class="bi bi-person-circle me-2 text-primary"></i>My Profile
          </a>
        </li>
        <li>
          <a class="dropdown-item rounded-2 py-2"
             href="<?= BASE_URL ?>/<?= is_admin() ? 'admin' : 'student' ?>/notifications.php">
            <i class="bi bi-bell me-2 text-warning"></i>Notifications
            <?php if ($notifCount > 0): ?>
              <span class="badge bg-danger ms-1 notif-count"><?= $notifCount ?></span>
            <?php endif; ?>
          </a>
        </li>
        <li><hr class="dropdown-divider my-1"></li>
        <li>
          <a class="dropdown-item rounded-2 py-2 text-danger" href="<?= BASE_URL ?>/auth/logout.php">
            <i class="bi bi-box-arrow-right me-2"></i>Sign Out
          </a>
        </li>
      </ul>
    </div>

  </div>
</nav>
