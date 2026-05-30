<?php
/**
 * Smart Campus — Admin Announcements
 * File: /admin/announcements.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';

Auth::requireStaff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title   = sanitize_string($_POST['title']   ?? '');
        $content = sanitize_string($_POST['content'] ?? '');
        $type    = $_POST['type'] ?? 'info';
        $expires = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;

        if (strlen($title) < 3 || strlen($content) < 5) {
            flash('danger', 'Title and content are required.');
        } else {
            $id = db_insert(
                "INSERT INTO announcements (author_id,title,content,type,expires_at)
                 VALUES (?,?,?,?,?)",
                [current_user_id(), $title, $content, $type, $expires]
            );
            // Notify all students
            $students = db_fetch_all("SELECT id FROM users WHERE role='student' AND is_active=1");
            foreach ($students as $s)
                create_notification($s['id'], $title,
                    truncate($content, 120), 'announcement', (int)$id);
            log_activity('announcement_created', "Created: {$title}", current_user_id());
            flash('success', 'Announcement published to all students.');
        }
        redirect('/admin/announcements.php');
    }

    if ($action === 'toggle') {
        $aid = sanitize_int($_POST['ann_id'] ?? 0);
        $cur = db_fetch("SELECT is_active FROM announcements WHERE id=?", [$aid]);
        if ($cur) {
            db_execute("UPDATE announcements SET is_active=? WHERE id=?",
                [($cur['is_active'] ? 0 : 1), $aid]);
            flash('success', 'Announcement updated.');
        }
        redirect('/admin/announcements.php');
    }

    if ($action === 'delete' && is_admin()) {
        $aid = sanitize_int($_POST['ann_id'] ?? 0);
        db_execute("DELETE FROM announcements WHERE id=?", [$aid]);
        flash('success', 'Announcement deleted.');
        redirect('/admin/announcements.php');
    }
}

$announcements = db_fetch_all(
    "SELECT a.*, u.name AS author_name FROM announcements a
     JOIN users u ON a.author_id=u.id
     ORDER BY a.created_at DESC"
);

$typeColors = ['info'=>'bg-info','warning'=>'bg-warning text-dark','success'=>'bg-success','danger'=>'bg-danger'];

$pageTitle  = 'Announcements';
$activePage = 'announcements';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title>Announcements | Admin</title>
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

      <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
          <h1 class="page-title"><i class="bi bi-megaphone me-2 text-primary"></i>Announcements</h1>
          <p class="page-subtitle">Broadcast messages to all students</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
          <i class="bi bi-plus-circle me-2"></i>New Announcement
        </button>
      </div>

      <div class="card">
        <?php if (empty($announcements)): ?>
        <div class="card-body text-center py-5" style="color:var(--text-light)">
          <i class="bi bi-megaphone" style="font-size:3rem;display:block;margin-bottom:.75rem"></i>
          <div style="font-weight:600">No announcements yet</div>
          <div style="font-size:.875rem">Create your first announcement to notify all students.</div>
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-modern mb-0">
            <thead>
              <tr><th>Title</th><th>Type</th><th>Author</th><th>Status</th><th>Expires</th><th>Created</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($announcements as $a): ?>
              <tr>
                <td>
                  <div style="font-weight:600;font-size:.875rem"><?= e($a['title']) ?></div>
                  <div style="font-size:.75rem;color:var(--text-muted)"><?= e(truncate($a['content'],60)) ?></div>
                </td>
                <td>
                  <span class="badge <?= $typeColors[$a['type']] ?? 'bg-secondary' ?>" style="font-size:.7rem;text-transform:capitalize">
                    <?= e($a['type']) ?>
                  </span>
                </td>
                <td style="font-size:.82rem"><?= e($a['author_name']) ?></td>
                <td>
                  <span class="badge <?= $a['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $a['is_active'] ? 'Active' : 'Inactive' ?>
                  </span>
                </td>
                <td style="font-size:.78rem;color:var(--text-muted)">
                  <?= $a['expires_at'] ? format_date($a['expires_at']) : '—' ?>
                </td>
                <td style="font-size:.78rem;color:var(--text-muted)"><?= time_ago($a['created_at']) ?></td>
                <td>
                  <div class="d-flex gap-1">
                    <!-- Toggle active -->
                    <form method="POST" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle"/>
                      <input type="hidden" name="ann_id" value="<?= $a['id'] ?>"/>
                      <button type="submit"
                              class="btn btn-sm <?= $a['is_active'] ? 'btn-outline-secondary' : 'btn-outline-success' ?>"
                              style="font-size:.72rem;border-radius:7px"
                              title="<?= $a['is_active'] ? 'Deactivate' : 'Activate' ?>">
                        <i class="bi <?= $a['is_active'] ? 'bi-pause-fill' : 'bi-play-fill' ?>"></i>
                      </button>
                    </form>
                    <!-- Delete (admin only) -->
                    <?php if (is_admin()): ?>
                    <form method="POST" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete"/>
                      <input type="hidden" name="ann_id" value="<?= $a['id'] ?>"/>
                      <button type="button" onclick="confirmDel(this)"
                              class="btn btn-sm btn-outline-danger"
                              style="font-size:.72rem;border-radius:7px" title="Delete">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="bi bi-megaphone me-2 text-primary"></i>New Announcement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create"/>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Title <span class="text-danger">*</span></label>
              <input type="text" name="title" class="form-control" placeholder="Announcement title" required/>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Type</label>
              <select name="type" class="form-select">
                <option value="info">Info</option>
                <option value="warning">Warning</option>
                <option value="success">Success</option>
                <option value="danger">Alert</option>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Expires On <span class="text-muted fw-normal">(optional)</span></label>
              <input type="date" name="expires_at" class="form-control"
                     min="<?= date('Y-m-d', strtotime('+1 day')) ?>"/>
            </div>
            <div class="col-12">
              <label class="form-label">Content <span class="text-danger">*</span></label>
              <textarea name="content" class="form-control" rows="4"
                        placeholder="Write your announcement…" required></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-send me-1"></i>Publish
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>
<?php $flash = get_flash(); if (!empty($flash)): ?>
<script>document.addEventListener('DOMContentLoaded',()=>showToast(<?= json_encode($flash['message']) ?>,<?= json_encode($flash['type']) ?>));</script>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
async function confirmDel(btn){
  const ok = await confirmDialog('Delete this announcement permanently?','Delete Announcement');
  if (ok) btn.closest('form').submit();
}
document.getElementById('sidebarToggle')?.addEventListener('click',()=>{
  document.getElementById('appSidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('open');
});
document.getElementById('sidebarOverlay')?.addEventListener('click',()=>{
  document.getElementById('appSidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('open');
});
</script>
</body>
</html>
