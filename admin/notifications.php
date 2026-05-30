<?php
/**
 * Smart Campus — Admin Notifications
 * File: /admin/notifications.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';

Auth::requireStaff();

$uid = current_user_id();
db_execute("UPDATE notifications SET is_read=1 WHERE user_id=?", [$uid]);

$page     = max(1,(int)($_GET['page'] ?? 1));
$totalRow = db_fetch("SELECT COUNT(*) AS cnt FROM notifications WHERE user_id=?", [$uid]);
$pag      = paginate((int)$totalRow['cnt'], $page);

$notifications = db_fetch_all(
    "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT ? OFFSET ?",
    [$uid, $pag['per_page'], $pag['offset']]
);

$typeIcons = [
    'complaint'    => ['icon'=>'bi-chat-left-text','bg'=>'rgba(79,70,229,.1)', 'color'=>'var(--primary)'],
    'booking'      => ['icon'=>'bi-calendar-check','bg'=>'rgba(16,185,129,.1)','color'=>'var(--success)'],
    'system'       => ['icon'=>'bi-gear',           'bg'=>'rgba(14,165,233,.1)','color'=>'var(--info)'],
    'announcement' => ['icon'=>'bi-megaphone',      'bg'=>'rgba(245,158,11,.1)','color'=>'var(--warning)'],
];

$pageTitle  = 'Notifications';
$activePage = 'notifications';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Notifications | Admin — Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head>
<body data-logged-in="1">
<div class="app-wrapper">
  <?php include ROOT_PATH . '/templates/sidebar_admin.php'; ?>
  <div class="main-content">
    <?php include ROOT_PATH . '/templates/topnav.php'; ?>
    <div class="page-content">
      <div class="page-header">
        <h1 class="page-title"><i class="bi bi-bell me-2 text-primary"></i>Notifications</h1>
        <p class="page-subtitle"><?= (int)$totalRow['cnt'] ?> total</p>
      </div>
      <div class="card">
        <?php if (empty($notifications)): ?>
        <div class="card-body text-center py-5" style="color:var(--text-light)">
          <i class="bi bi-bell-slash" style="font-size:3rem;display:block;margin-bottom:1rem"></i>
          <div style="font-weight:600">No notifications</div>
        </div>
        <?php else: ?>
        <?php foreach ($notifications as $n):
          $ti = $typeIcons[$n['type']] ?? $typeIcons['system']; ?>
        <div class="d-flex align-items-start gap-3 p-3"
             style="border-bottom:1px solid var(--border)">
          <div style="width:42px;height:42px;border-radius:12px;flex-shrink:0;
                       background:<?= $ti['bg'] ?>;display:flex;align-items:center;
                       justify-content:center;font-size:1.1rem;color:<?= $ti['color'] ?>">
            <i class="bi <?= $ti['icon'] ?>"></i>
          </div>
          <div style="flex:1;min-width:0">
            <div style="font-weight:600;font-size:.875rem"><?= e($n['title']) ?></div>
            <div style="font-size:.82rem;color:var(--text-muted)"><?= e($n['message']) ?></div>
            <div style="font-size:.73rem;color:var(--text-light);margin-top:.25rem">
              <?= format_date($n['created_at'], DATETIME_FORMAT) ?>
            </div>
          </div>
          <span class="badge" style="font-size:.68rem;background:<?= $ti['bg'] ?>;color:<?= $ti['color'] ?>;text-transform:capitalize;flex-shrink:0">
            <?= e($n['type']) ?>
          </span>
        </div>
        <?php endforeach; ?>
        <?php if ($pag['total_pages'] > 1): ?>
        <div class="card-footer d-flex justify-content-between align-items-center">
          <span style="font-size:.8rem;color:var(--text-muted)">Page <?= $pag['page'] ?> of <?= $pag['total_pages'] ?></span>
          <div class="d-flex gap-2">
            <?php if ($pag['page']>1): ?>
            <a href="?page=<?= $pag['page']-1 ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-chevron-left"></i></a>
            <?php endif; ?>
            <?php if ($pag['page']<$pag['total_pages']): ?>
            <a href="?page=<?= $pag['page']+1 ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-chevron-right"></i></a>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
document.getElementById('sidebarToggle')?.addEventListener('click',()=>{document.getElementById('appSidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('open');});
document.getElementById('sidebarOverlay')?.addEventListener('click',()=>{document.getElementById('appSidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('open');});
</script>
</body>
</html>
