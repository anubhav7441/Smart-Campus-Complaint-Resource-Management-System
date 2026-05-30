<?php
/**
 * Smart Campus — Student Sidebar
 * File: /templates/sidebar_student.php
 *
 * Include inside any student page after opening .app-wrapper.
 * Variables expected (set before including):
 *   $activePage  — string key matching a nav item e.g. 'dashboard'
 */

$activePage = $activePage ?? 'dashboard';
$notifCount = is_logged_in() ? unread_notification_count(current_user_id()) : 0;
$user       = current_user();
$initials   = $user ? User::initials($user['name']) : 'U';
$avatarSrc  = ($user && $user['profile_pic'] && $user['profile_pic'] !== 'default.png')
              ? UPLOADS_URL . '/' . $user['profile_pic']
              : null;

$nav = [
    'dashboard'  => ['icon'=>'bi-speedometer2',     'label'=>'Dashboard',         'url'=>'/student/index.php'],
    'complaints' => ['icon'=>'bi-chat-left-text',   'label'=>'My Complaints',     'url'=>'/student/complaints.php'],
    'new_complaint'=>['icon'=>'bi-plus-circle',     'label'=>'New Complaint',     'url'=>'/student/new-complaint.php'],
    'bookings'   => ['icon'=>'bi-calendar-check',   'label'=>'My Bookings',       'url'=>'/student/bookings.php'],
    'book_resource'=>['icon'=>'bi-calendar-plus',   'label'=>'Book a Resource',   'url'=>'/student/book-resource.php'],
    'notifications'=>['icon'=>'bi-bell',            'label'=>'Notifications',     'url'=>'/student/notifications.php'],
    'profile'    => ['icon'=>'bi-person-circle',    'label'=>'My Profile',        'url'=>'/auth/profile.php'],
];
?>
<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="appSidebar">

  <!-- Brand -->
  <div class="sidebar-brand d-flex align-items-center gap-3">
    <div class="brand-icon"><i class="bi bi-buildings"></i></div>
    <div>
      <div class="brand-text">Smart Campus</div>
      <div class="brand-sub">Student Portal</div>
    </div>
  </div>

  <!-- Nav links -->
  <ul class="sidebar-nav">

    <li class="nav-section-label">Main</li>

    <?php foreach (['dashboard','complaints','new_complaint'] as $key):
      $item = $nav[$key]; ?>
    <li>
      <a href="<?= BASE_URL . $item['url'] ?>"
         class="nav-link <?= $activePage === $key ? 'active' : '' ?>">
        <i class="bi <?= $item['icon'] ?>"></i>
        <span><?= $item['label'] ?></span>
        <?php if ($key === 'complaints'): ?>
          <?php
            $openCount = db_fetch(
              "SELECT COUNT(*) AS c FROM complaints WHERE user_id = ? AND status = 'open'",
              [current_user_id()]
            );
            $openCountNum = ($openCount !== false) ? (int)$openCount['c'] : 0;
            if ($openCountNum > 0):
          ?>
          <span class="badge bg-danger rounded-pill"><?= $openCountNum ?></span>
          <?php endif; ?>
        <?php endif; ?>
      </a>
    </li>
    <?php endforeach; ?>

    <li class="nav-section-label">Resources</li>

    <?php foreach (['bookings','book_resource'] as $key):
      $item = $nav[$key]; ?>
    <li>
      <a href="<?= BASE_URL . $item['url'] ?>"
         class="nav-link <?= $activePage === $key ? 'active' : '' ?>">
        <i class="bi <?= $item['icon'] ?>"></i>
        <span><?= $item['label'] ?></span>
      </a>
    </li>
    <?php endforeach; ?>

    <li class="nav-section-label">Account</li>

    <li>
      <a href="<?= BASE_URL . $nav['notifications']['url'] ?>"
         class="nav-link <?= $activePage === 'notifications' ? 'active' : '' ?>">
        <i class="bi bi-bell"></i>
        <span>Notifications</span>
        <?php if ($notifCount > 0): ?>
        <span class="badge bg-danger rounded-pill notif-count"><?= $notifCount ?></span>
        <?php endif; ?>
      </a>
    </li>

    <li>
      <a href="<?= BASE_URL . $nav['profile']['url'] ?>"
         class="nav-link <?= $activePage === 'profile' ? 'active' : '' ?>">
        <i class="bi bi-person-circle"></i>
        <span>My Profile</span>
      </a>
    </li>

  </ul>

  <!-- User footer -->
  <div class="sidebar-footer">
    <a href="<?= BASE_URL ?>/auth/profile.php" class="sidebar-user text-decoration-none">
      <div class="avatar">
        <?php if ($avatarSrc): ?>
          <img src="<?= e($avatarSrc) ?>" alt="avatar" style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>
        <?php else: ?>
          <?= e($initials) ?>
        <?php endif; ?>
      </div>
      <div style="min-width:0">
        <div class="user-name"><?= e($user['name'] ?? 'Student') ?></div>
        <div class="user-role"><?= e($user['role'] ?? 'student') ?></div>
      </div>
      <i class="bi bi-chevron-right ms-auto" style="color:rgba(255,255,255,.3);font-size:.7rem"></i>
    </a>
    <a href="<?= BASE_URL ?>/auth/logout.php"
       class="nav-link mt-1" style="color:rgba(255,100,100,.7);font-size:.8rem">
      <i class="bi bi-box-arrow-right"></i>
      <span>Sign Out</span>
    </a>
  </div>

</aside>
