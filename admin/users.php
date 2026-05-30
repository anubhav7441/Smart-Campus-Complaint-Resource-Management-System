<?php
/**
 * Smart Campus — Admin Users
 * File: /admin/users.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';

Auth::requireAdmin();

// ── Toggle user active status ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_active') {
        $uid    = sanitize_int($_POST['user_id'] ?? 0);
        $active = sanitize_int($_POST['is_active'] ?? 0);
        if ($uid && $uid !== current_user_id()) {
            db_execute("UPDATE users SET is_active=?, updated_at=NOW() WHERE id=?", [$active, $uid]);
            log_activity('user_status_toggled', "User #{$uid} set active={$active}", current_user_id());
            flash('success', 'User status updated.');
        }
    } elseif ($action === 'change_role') {
        $uid  = sanitize_int($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? '';
        if ($uid && in_array($role, ['student','staff','admin']) && $uid !== current_user_id()) {
            db_execute("UPDATE users SET role=?, updated_at=NOW() WHERE id=?", [$role, $uid]);
            log_activity('user_role_changed', "User #{$uid} role → {$role}", current_user_id());
            flash('success', 'User role updated.');
        }
    }
    redirect('/admin/users.php?' . http_build_query(array_diff_key($_GET,['_'=>''])));
}

// ── Filters ───────────────────────────────────────────────────
$roleFilter   = $_GET['role']   ?? '';
$searchFilter = sanitize_string($_GET['search'] ?? '');
$statusFilter = $_GET['active'] ?? '';

$where  = ['1=1']; $params = [];
if ($roleFilter)                { $where[] = 'role = ?';       $params[] = $roleFilter; }
if ($searchFilter)              { $where[] = '(name LIKE ? OR email LIKE ? OR student_id LIKE ?)';
                                  $like = '%'.$searchFilter.'%'; $params[]=$like;$params[]=$like;$params[]=$like; }
if ($statusFilter !== '')       { $where[] = 'is_active = ?';  $params[] = (int)$statusFilter; }

$whereStr = implode(' AND ', $where);
$totalRow = db_fetch("SELECT COUNT(*) AS cnt FROM users WHERE $whereStr", $params);
$total    = (int)($totalRow['cnt'] ?? 0);
$page     = max(1,(int)($_GET['page'] ?? 1));
$pag      = paginate($total, $page);
$queryStr = http_build_query(array_diff_key($_GET,['page'=>'']));

$users = db_fetch_all(
    "SELECT u.*,
       (SELECT COUNT(*) FROM complaints c WHERE c.user_id=u.id) AS complaint_count,
       (SELECT COUNT(*) FROM bookings b WHERE b.user_id=u.id) AS booking_count
     FROM users u WHERE $whereStr ORDER BY u.created_at DESC LIMIT ? OFFSET ?",
    array_merge($params, [$pag['per_page'], $pag['offset']])
);

$pageTitle  = 'Manage Users';
$activePage = 'users';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title>Users | Admin — Smart Campus</title>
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
          <h1 class="page-title"><i class="bi bi-people me-2 text-primary"></i>Manage Users</h1>
          <p class="page-subtitle"><?= $total ?> user<?= $total!=1?'s':'' ?> found</p>
        </div>
      </div>

      <!-- Filters -->
      <div class="card mb-4">
        <div class="card-body">
          <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-5 col-md-4">
              <div style="position:relative">
                <i class="bi bi-search" style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2;font-size:.875rem"></i>
                <input type="text" name="search" class="form-control form-control-sm"
                       style="padding-left:2.25rem" placeholder="Name, email or ID…"
                       value="<?= e($searchFilter) ?>"/>
              </div>
            </div>
            <div class="col-sm-3 col-md-2">
              <select name="role" class="form-select form-select-sm">
                <option value="">All Roles</option>
                <option value="student" <?= $roleFilter==='student'?'selected':'' ?>>Student</option>
                <option value="staff"   <?= $roleFilter==='staff'?'selected':'' ?>>Staff</option>
                <option value="admin"   <?= $roleFilter==='admin'?'selected':'' ?>>Admin</option>
              </select>
            </div>
            <div class="col-sm-3 col-md-2">
              <select name="active" class="form-select form-select-sm">
                <option value="">Any Status</option>
                <option value="1" <?= $statusFilter==='1'?'selected':'' ?>>Active</option>
                <option value="0" <?= $statusFilter==='0'?'selected':'' ?>>Inactive</option>
              </select>
            </div>
            <div class="col-auto d-flex gap-2">
              <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-funnel me-1"></i>Filter</button>
              <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
          </form>
        </div>
      </div>

      <!-- Table -->
      <div class="card">
        <?php if (empty($users)): ?>
        <div class="card-body text-center py-5" style="color:var(--text-light)">
          <i class="bi bi-person-x" style="font-size:3rem;display:block;margin-bottom:.75rem"></i>
          <div style="font-weight:600">No users found</div>
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-modern mb-0">
            <thead>
              <tr>
                <th>User</th>
                <th>Student ID</th>
                <th>Department</th>
                <th>Role</th>
                <th>Complaints</th>
                <th>Bookings</th>
                <th>Joined</th>
                <th>Status</th>
                <th style="width:100px">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u):
                $isSelf = (int)$u['id'] === current_user_id();
              ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div style="width:34px;height:34px;border-radius:50%;flex-shrink:0;
                                background:linear-gradient(135deg,var(--primary),var(--secondary));
                                display:flex;align-items:center;justify-content:center;
                                color:#fff;font-weight:700;font-size:.75rem">
                      <?= e(User::initials($u['name'])) ?>
                    </div>
                    <div>
                      <div style="font-weight:600;font-size:.85rem"><?= e($u['name']) ?></div>
                      <div style="font-size:.73rem;color:var(--text-muted)"><?= e($u['email']) ?></div>
                    </div>
                  </div>
                </td>
                <td style="font-size:.82rem;font-family:var(--font-mono)"><?= e($u['student_id'] ?? '—') ?></td>
                <td style="font-size:.78rem;color:var(--text-muted)"><?= e(truncate($u['department']??'—',18)) ?></td>
                <td>
                  <?php if (!$isSelf): ?>
                  <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_role"/>
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                    <select name="role" class="form-select form-select-sm"
                            style="font-size:.73rem;border-radius:7px;min-width:80px"
                            onchange="this.form.submit()">
                      <?php foreach(['student','staff','admin'] as $r): ?>
                      <option value="<?= $r ?>" <?= $u['role']===$r?'selected':'' ?>><?= ucfirst($r) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                  <?php else: ?>
                  <span class="badge bg-primary"><?= ucfirst($u['role']) ?> (you)</span>
                  <?php endif; ?>
                </td>
                <td style="text-align:center">
                  <span class="badge bg-light text-dark"><?= $u['complaint_count'] ?></span>
                </td>
                <td style="text-align:center">
                  <span class="badge bg-light text-dark"><?= $u['booking_count'] ?></span>
                </td>
                <td style="font-size:.78rem;color:var(--text-muted)"><?= format_date($u['created_at']) ?></td>
                <td>
                  <span class="badge <?= $u['is_active']?'bg-success':'bg-danger' ?>">
                    <?= $u['is_active']?'Active':'Inactive' ?>
                  </span>
                </td>
                <td>
                  <?php if (!$isSelf): ?>
                  <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_active"/>
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                    <input type="hidden" name="is_active" value="<?= $u['is_active']?0:1 ?>"/>
                    <button type="button" class="btn btn-sm <?= $u['is_active']?'btn-outline-danger':'btn-outline-success' ?>"
                            style="font-size:.72rem;border-radius:7px"
                            title="<?= $u['is_active']?'Deactivate':'Activate' ?>"
                            onclick="confirmToggle(this)">
                      <i class="bi <?= $u['is_active']?'bi-person-x':'bi-person-check' ?>"></i>
                    </button>
                  </form>
                  <?php else: ?>
                  <span style="font-size:.75rem;color:var(--text-light)">—</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <?php if ($pag['total_pages'] > 1): ?>
        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
          <span style="font-size:.8rem;color:var(--text-muted)">
            Showing <?= $pag['offset']+1 ?>–<?= min($pag['offset']+$pag['per_page'],$total) ?> of <?= $total ?>
          </span>
          <nav><ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $pag['page']<=1?'disabled':'' ?>">
              <a class="page-link" href="?<?= $queryStr ?>&page=<?= $pag['page']-1 ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php for($i=max(1,$pag['page']-2);$i<=min($pag['total_pages'],$pag['page']+2);$i++): ?>
            <li class="page-item <?= $i===$pag['page']?'active':'' ?>">
              <a class="page-link" href="?<?= $queryStr ?>&page=<?= $i ?>"><?= $i ?></a></li>
            <?php endfor; ?>
            <li class="page-item <?= $pag['page']>=$pag['total_pages']?'disabled':'' ?>">
              <a class="page-link" href="?<?= $queryStr ?>&page=<?= $pag['page']+1 ?>"><i class="bi bi-chevron-right"></i></a></li>
          </ul></nav>
        </div>
        <?php endif; ?>
        <?php endif; ?>
      </div>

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
async function confirmToggle(btn) {
  const action = btn.title;
  const ok = await confirmDialog(`Are you sure you want to ${action.toLowerCase()} this user?`, action);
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
