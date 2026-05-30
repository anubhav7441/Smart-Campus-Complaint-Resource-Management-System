<?php
/**
 * Smart Campus — Admin Manage Resources
 * File: /admin/resources.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';

Auth::requireStaff();

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle') {
        $rid     = sanitize_int($_POST['resource_id'] ?? 0);
        $current = db_fetch("SELECT is_available FROM resources WHERE id=?", [$rid]);
        if ($current) {
            $newVal = $current['is_available'] ? 0 : 1;
            db_execute("UPDATE resources SET is_available=? WHERE id=?", [$newVal, $rid]);
            flash('success', 'Resource availability updated.');
        }
        redirect('/admin/resources.php');
    }

    if ($action === 'add' && is_admin()) {
        $name     = sanitize_string($_POST['name']        ?? '');
        $type     = sanitize_string($_POST['type']        ?? 'other');
        $capacity = sanitize_int($_POST['capacity']       ?? 0);
        $location = sanitize_string($_POST['location']    ?? '');
        $desc     = sanitize_string($_POST['description'] ?? '');
        $approval = !empty($_POST['requires_approval']) ? 1 : 0;

        if (strlen($name) < 2) {
            flash('danger', 'Resource name is required.');
        } else {
            db_insert(
                "INSERT INTO resources (name,type,capacity,location,description,requires_approval)
                 VALUES (?,?,?,?,?,?)",
                [$name,$type,$capacity ?: null,$location,$desc,$approval]
            );
            log_activity('resource_added', "Added resource: {$name}", current_user_id());
            flash('success', "Resource '{$name}' added.");
        }
        redirect('/admin/resources.php');
    }
}

$resources = db_fetch_all(
    "SELECT r.*, COUNT(b.id) AS booking_count
     FROM resources r
     LEFT JOIN bookings b ON b.resource_id=r.id AND b.status IN ('pending','approved')
     GROUP BY r.id ORDER BY r.type, r.name"
);

$typeIcons = [
    'lab'=>'bi-pc-display','classroom'=>'bi-easel','seminar_hall'=>'bi-people',
    'sports_facility'=>'bi-trophy','equipment'=>'bi-tools','other'=>'bi-building',
];

$pageTitle  = 'Manage Resources';
$activePage = 'resources';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title>Resources | Admin</title>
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
          <h1 class="page-title"><i class="bi bi-building-gear me-2 text-primary"></i>Manage Resources</h1>
          <p class="page-subtitle"><?= count($resources) ?> resources configured</p>
        </div>
        <?php if (is_admin()): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
          <i class="bi bi-plus-circle me-2"></i>Add Resource
        </button>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="table-responsive">
          <table class="table table-modern mb-0">
            <thead>
              <tr>
                <th>Resource</th><th>Type</th><th>Location</th>
                <th>Capacity</th><th>Approval</th><th>Active Bookings</th>
                <th>Status</th><th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($resources as $r):
                $ti = $typeIcons[$r['type']] ?? 'bi-building';
              ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div style="width:34px;height:34px;border-radius:9px;flex-shrink:0;
                                 background:rgba(79,70,229,.08);display:flex;align-items:center;
                                 justify-content:center;color:var(--primary)">
                      <i class="bi <?= $ti ?>"></i>
                    </div>
                    <div style="font-weight:600;font-size:.875rem"><?= e($r['name']) ?></div>
                  </div>
                </td>
                <td><span class="badge bg-light text-dark border" style="font-size:.72rem"><?= label($r['type']) ?></span></td>
                <td style="font-size:.82rem;color:var(--text-muted)"><?= e($r['location'] ?: '—') ?></td>
                <td style="font-size:.875rem"><?= $r['capacity'] ? $r['capacity'].' seats' : '—' ?></td>
                <td>
                  <?php if ($r['requires_approval']): ?>
                    <span class="badge bg-warning text-dark" style="font-size:.7rem"><i class="bi bi-shield-check me-1"></i>Required</span>
                  <?php else: ?>
                    <span class="badge bg-success" style="font-size:.7rem"><i class="bi bi-lightning me-1"></i>Instant</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($r['booking_count'] > 0): ?>
                    <span class="badge bg-primary"><?= $r['booking_count'] ?> active</span>
                  <?php else: ?>
                    <span style="font-size:.78rem;color:var(--text-light)">None</span>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge <?= $r['is_available'] ? 'bg-success' : 'bg-danger' ?>">
                    <?= $r['is_available'] ? 'Available' : 'Unavailable' ?>
                  </span>
                </td>
                <td>
                  <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle"/>
                    <input type="hidden" name="resource_id" value="<?= $r['id'] ?>"/>
                    <button type="submit"
                            class="btn btn-sm <?= $r['is_available'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                            style="font-size:.75rem;border-radius:7px">
                      <?= $r['is_available'] ? '<i class="bi bi-pause-circle me-1"></i>Disable' : '<i class="bi bi-play-circle me-1"></i>Enable' ?>
                    </button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Add Resource Modal (admin only) -->
<?php if (is_admin()): ?>
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add New Resource</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add"/>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Resource Name <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" placeholder="e.g. Computer Lab C" required/>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Type</label>
              <select name="type" class="form-select">
                <option value="lab">Lab</option>
                <option value="classroom">Classroom</option>
                <option value="seminar_hall">Seminar Hall</option>
                <option value="sports_facility">Sports Facility</option>
                <option value="equipment">Equipment</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Capacity</label>
              <input type="number" name="capacity" class="form-control" min="1" placeholder="Number of seats"/>
            </div>
            <div class="col-12">
              <label class="form-label">Location</label>
              <input type="text" name="location" class="form-control" placeholder="e.g. Block C, 2nd Floor"/>
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" class="form-control" rows="2" placeholder="Brief description…"></textarea>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input type="checkbox" name="requires_approval" id="reqApproval"
                       class="form-check-input" checked/>
                <label for="reqApproval" class="form-check-label" style="font-size:.875rem">
                  Require admin approval for bookings
                </label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Add Resource</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>
<?php $flash = get_flash(); if (!empty($flash)): ?>
<script>document.addEventListener('DOMContentLoaded',()=>showToast(<?= json_encode($flash['message']) ?>,<?= json_encode($flash['type']) ?>));</script>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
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
