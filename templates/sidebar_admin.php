<?php
/**
 * Smart Campus — Admin Sidebar
 * File: /templates/sidebar_admin.php
 */
$activePage = $activePage ?? 'dashboard';
$notifCount = is_logged_in() ? unread_notification_count(current_user_id()) : 0;
$user       = current_user();
$initials   = $user ? User::initials($user['name']) : 'A';
$avatarSrc  = ($user && $user['profile_pic'] && $user['profile_pic'] !== 'default.png')
              ? UPLOADS_URL . '/' . $user['profile_pic'] : null;

$_openRow = db_fetch("SELECT COUNT(*) AS c FROM complaints WHERE status='open'");
$_pendRow = db_fetch("SELECT COUNT(*) AS c FROM bookings  WHERE status='pending'");
$openC = (int)(($_openRow !== false) ? $_openRow['c'] : 0);
$pendB = (int)(($_pendRow !== false) ? $_pendRow['c'] : 0);
?>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="sidebar" id="appSidebar">

  <div class="sidebar-brand d-flex align-items-center gap-3">
    <div class="brand-icon"><i class="bi bi-buildings"></i></div>
    <div>
      <div class="brand-text">Smart Campus</div>
      <div class="brand-sub">Admin Panel</div>
    </div>
  </div>

  <ul class="sidebar-nav">

    <li class="nav-section-label">Overview</li>
    <li>
      <a href="<?= BASE_URL ?>/admin/index.php"
         class="nav-link <?= $activePage==='dashboard'?'active':'' ?>">
        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
      </a>
    </li>

    <li class="nav-section-label">Complaints</li>
    <li>
      <a href="<?= BASE_URL ?>/admin/complaints.php"
         class="nav-link <?= $activePage==='complaints'?'active':'' ?>">
        <i class="bi bi-chat-left-text"></i><span>All Complaints</span>
        <?php if ($openC > 0): ?>
          <span class="badge bg-danger rounded-pill"><?= $openC ?></span>
        <?php endif; ?>
      </a>
    </li>

    <li class="nav-section-label">Bookings</li>
    <li>
      <a href="<?= BASE_URL ?>/admin/bookings.php"
         class="nav-link <?= $activePage==='bookings'?'active':'' ?>">
        <i class="bi bi-calendar-check"></i><span>All Bookings</span>
        <?php if ($pendB > 0): ?>
          <span class="badge bg-warning text-dark rounded-pill"><?= $pendB ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li>
      <a href="<?= BASE_URL ?>/admin/resources.php"
         class="nav-link <?= $activePage==='resources'?'active':'' ?>">
        <i class="bi bi-building-gear"></i><span>Manage Resources</span>
      </a>
    </li>

    <li class="nav-section-label">Users</li>
    <li>
      <a href="<?= BASE_URL ?>/admin/users.php"
         class="nav-link <?= $activePage==='users'?'active':'' ?>">
        <i class="bi bi-people"></i><span>All Users</span>
      </a>
    </li>

    <li class="nav-section-label">Analytics</li>
    <li>
      <a href="<?= BASE_URL ?>/admin/reports.php"
         class="nav-link <?= $activePage==='reports'?'active':'' ?>">
        <i class="bi bi-bar-chart-line"></i><span>Reports</span>
      </a>
    </li>
    <li>
      <a href="<?= BASE_URL ?>/admin/announcements.php"
         class="nav-link <?= $activePage==='announcements'?'active':'' ?>">
        <i class="bi bi-megaphone"></i><span>Announcements</span>
      </a>
    </li>

    <li class="nav-section-label">Account</li>
    <li>
      <a href="<?= BASE_URL ?>/admin/notifications.php"
         class="nav-link <?= $activePage==='notifications'?'active':'' ?>">
        <i class="bi bi-bell"></i><span>Notifications</span>
        <?php if ($notifCount > 0): ?>
          <span class="badge bg-danger rounded-pill notif-count"><?= $notifCount ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li>
      <a href="<?= BASE_URL ?>/auth/profile.php"
         class="nav-link <?= $activePage==='profile'?'active':'' ?>">
        <i class="bi bi-person-circle"></i><span>My Profile</span>
      </a>
    </li>

  </ul>

  <div class="sidebar-footer">
    <a href="<?= BASE_URL ?>/auth/profile.php" class="sidebar-user text-decoration-none">
      <div class="avatar">
        <?php if ($avatarSrc): ?>
          <img src="<?= e($avatarSrc) ?>" alt="avatar"
               style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>
        <?php else: ?>
          <?= e($initials) ?>
        <?php endif; ?>
      </div>
      <div style="min-width:0">
        <div class="user-name"><?= e($user['name'] ?? 'Admin') ?></div>
        <div class="user-role"><?= e($user['role'] ?? 'admin') ?></div>
      </div>
    </a>
    <a href="<?= BASE_URL ?>/auth/logout.php"
       class="nav-link mt-1" style="color:rgba(255,100,100,.7);font-size:.8rem">
      <i class="bi bi-box-arrow-right"></i><span>Sign Out</span>
    </a>
  </div>

</aside>
