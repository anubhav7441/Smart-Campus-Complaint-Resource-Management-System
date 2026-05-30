<?php
/**
 * Smart Campus — Admin Complaints
 * File: /admin/complaints.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Complaint.php';

Auth::requireStaff();

// ── Quick status update (AJAX or form POST) ───────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $cid     = sanitize_int($_POST['complaint_id'] ?? 0);
        $status  = $_POST['status']  ?? '';
        $remarks = sanitize_string($_POST['remarks'] ?? '');

        $validStatuses = ['open','in_progress','resolved','closed','rejected'];
        if ($cid && in_array($status, $validStatuses)) {
            Complaint::updateStatus($cid, $status, $remarks);
            $c = Complaint::findById($cid);
            if ($c) {
                create_notification($c['user_id'],
                    "Complaint {$c['ticket_no']} Updated",
                    "Your complaint status changed to: " . label($status) . ($remarks ? " — {$remarks}" : ''),
                    'complaint', $cid);
            }
            log_activity('complaint_status_updated', "Complaint #{$cid} → {$status}", current_user_id());
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                json_response(['success'=>true,'status'=>$status]);
            }
            flash('success', 'Complaint status updated.');
        }
    } elseif ($action === 'assign') {
        $cid     = sanitize_int($_POST['complaint_id'] ?? 0);
        $staffId = sanitize_int($_POST['staff_id'] ?? 0);
        if ($cid && $staffId) {
            Complaint::assign($cid, $staffId);
            $c = Complaint::findById($cid);
            if ($c) {
                create_notification($c['user_id'],
                    "Complaint {$c['ticket_no']} Assigned",
                    "Your complaint has been assigned to a staff member.",
                    'complaint', $cid);
                create_notification($staffId,
                    "Complaint Assigned to You",
                    "You've been assigned complaint {$c['ticket_no']}: {$c['title']}",
                    'complaint', $cid);
            }
            flash('success', 'Complaint assigned successfully.');
        }
    }
    redirect('/admin/complaints.php?' . http_build_query(array_diff_key($_GET, ['_'=>''])));
}

// ── Filters ───────────────────────────────────────────────────
$filters = [
    'status'      => $_GET['status']      ?? '',
    'priority'    => $_GET['priority']    ?? '',
    'category_id' => sanitize_int($_GET['category_id'] ?? 0),
    'search'      => sanitize_string($_GET['search']   ?? ''),
    'assigned_to' => sanitize_int($_GET['assigned_to'] ?? 0),
];
$filters = array_filter($filters, fn($v) => $v !== '' && $v !== 0);

$total      = Complaint::count($filters);
$page       = max(1,(int)($_GET['page'] ?? 1));
$pag        = paginate($total, $page);
$complaints = Complaint::list($filters, $pag['per_page'], $pag['offset']);
$categories = Complaint::allCategories();
$staffList  = db_fetch_all("SELECT id,name FROM users WHERE role IN ('staff','admin') AND is_active=1 ORDER BY name");
$queryStr   = http_build_query(array_diff_key($_GET,['page'=>'']));

$pageTitle  = 'Manage Complaints';
$activePage = 'complaints';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title>Complaints | Admin — Smart Campus</title>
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
          <h1 class="page-title"><i class="bi bi-chat-left-text me-2 text-primary"></i>Manage Complaints</h1>
          <p class="page-subtitle"><?= $total ?> complaint<?= $total!=1?'s':'' ?> found</p>
        </div>
      </div>

      <!-- Quick status filter pills -->
      <div class="d-flex flex-wrap gap-2 mb-3">
        <?php
        $qFilters = [''=>'All','open'=>'Open','in_progress'=>'In Progress','resolved'=>'Resolved','closed'=>'Closed','rejected'=>'Rejected'];
        $qColors  = [''=>'secondary','open'=>'danger','in_progress'=>'warning','resolved'=>'success','closed'=>'secondary','rejected'=>'dark'];
        foreach ($qFilters as $val => $lbl):
          $active = ($_GET['status'] ?? '') === $val;
          $cnt    = $val ? Complaint::count(['status'=>$val]) : $total;
        ?>
        <a href="?<?= http_build_query(array_merge($_GET,['status'=>$val,'page'=>1])) ?>"
           class="btn btn-sm <?= $active ? 'btn-'.$qColors[$val] : 'btn-outline-'.$qColors[$val] ?>">
          <?= $lbl ?> <span class="badge <?= $active?'bg-white text-dark':'bg-secondary' ?> ms-1"><?= $cnt ?></span>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- Filter form -->
      <div class="card mb-4">
        <div class="card-body">
          <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="<?= e($_GET['status'] ?? '') ?>"/>
            <div class="col-sm-4 col-md-3">
              <div style="position:relative">
                <i class="bi bi-search" style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2;font-size:.875rem"></i>
                <input type="text" name="search" class="form-control form-control-sm"
                       style="padding-left:2.25rem" placeholder="Ticket or title…"
                       value="<?= e($_GET['search'] ?? '') ?>"/>
              </div>
            </div>
            <div class="col-sm-4 col-md-2">
              <select name="priority" class="form-select form-select-sm">
                <option value="">All Priority</option>
                <?php foreach (['low','medium','high','critical'] as $p): ?>
                <option value="<?= $p ?>" <?= ($_GET['priority']??'')===$p?'selected':'' ?>><?= label($p) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-4 col-md-2">
              <select name="category_id" class="form-select form-select-sm">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= (int)($_GET['category_id']??0)===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-4 col-md-2">
              <select name="assigned_to" class="form-select form-select-sm">
                <option value="">Any Staff</option>
                <?php foreach ($staffList as $s): ?>
                <option value="<?= $s['id'] ?>" <?= (int)($_GET['assigned_to']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-auto d-flex gap-2">
              <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-funnel me-1"></i>Filter</button>
              <a href="<?= BASE_URL ?>/admin/complaints.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
          </form>
        </div>
      </div>

      <!-- Table -->
      <div class="card">
        <?php if (empty($complaints)): ?>
        <div class="card-body text-center py-5" style="color:var(--text-light)">
          <i class="bi bi-inbox" style="font-size:3rem;display:block;margin-bottom:.75rem"></i>
          <div style="font-weight:600">No complaints found</div>
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-modern mb-0">
            <thead>
              <tr>
                <th>Ticket</th>
                <th>Student</th>
                <th>Title</th>
                <th>Category</th>
                <th>Priority</th>
                <th>Assigned</th>
                <th>Status</th>
                <th>Date</th>
                <th style="width:100px">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($complaints as $c): ?>
              <tr>
                <td>
                  <a href="<?= BASE_URL ?>/admin/complaint-detail.php?id=<?= $c['id'] ?>"
                     style="font-family:var(--font-mono);font-size:.78rem;color:var(--primary);font-weight:600;text-decoration:none">
                    <?= e($c['ticket_no']) ?>
                  </a>
                </td>
                <td style="font-size:.82rem"><?= e(truncate($c['student_name'],16)) ?></td>
                <td style="max-width:160px;font-size:.85rem"><?= e(truncate($c['title'],32)) ?></td>
                <td>
                  <span style="font-size:.78rem;color:<?= e($c['cat_color']) ?>">
                    <i class="bi <?= e($c['cat_icon']) ?> me-1"></i><?= e(truncate($c['category_name'],12)) ?>
                  </span>
                </td>
                <td><span class="badge <?= priority_badge($c['priority']) ?>"><?= label($c['priority']) ?></span></td>
                <td style="font-size:.78rem;color:var(--text-muted)">
                  <?= e(truncate($c['assigned_name'] ?? 'Unassigned',14)) ?>
                </td>
                <td>
                  <select class="form-select form-select-sm status-select"
                          style="font-size:.75rem;border-radius:7px;min-width:110px"
                          data-id="<?= $c['id'] ?>" onchange="updateStatus(this)">
                    <?php foreach (['open','in_progress','resolved','closed','rejected'] as $s): ?>
                    <option value="<?= $s ?>" <?= $c['status']===$s?'selected':'' ?>><?= label($s) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td style="font-size:.78rem;color:var(--text-muted)"><?= time_ago($c['created_at']) ?></td>
                <td>
                  <div class="d-flex gap-1">
                    <a href="<?= BASE_URL ?>/admin/complaint-detail.php?id=<?= $c['id'] ?>"
                       class="btn btn-sm btn-outline-primary" style="font-size:.72rem;border-radius:7px" title="View">
                      <i class="bi bi-eye"></i>
                    </a>
                    <button class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;border-radius:7px"
                            title="Assign" onclick="openAssign(<?= $c['id'] ?>,'<?= e($c['ticket_no']) ?>')">
                      <i class="bi bi-person-plus"></i>
                    </button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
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

<!-- Assign Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Assign Complaint</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="assign"/>
        <input type="hidden" name="complaint_id" id="assignComplaintId"/>
        <div class="modal-body">
          <p style="font-size:.82rem;color:var(--text-muted)" id="assignTicketLabel"></p>
          <label class="form-label">Assign to Staff</label>
          <select name="staff_id" class="form-select form-select-sm" required>
            <option value="">— Select —</option>
            <?php foreach ($staffList as $s): ?>
            <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-primary">Assign</button>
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
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

// Inline status update via AJAX
async function updateStatus(sel) {
  const id     = sel.dataset.id;
  const status = sel.value;
  try {
    const fd = new FormData();
    fd.append('action','update_status');
    fd.append('complaint_id', id);
    fd.append('status', status);
    fd.append('csrf_token', CSRF);
    const r = await fetch('<?= BASE_URL ?>/admin/complaints.php', {
      method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}
    });
    const d = await r.json();
    if (d.success) showToast('Status updated to: '+status.replace('_',' '),'success');
    else showToast(d.message||'Update failed','danger');
  } catch(e) { showToast('Request failed','danger'); }
}

function openAssign(id, ticket) {
  document.getElementById('assignComplaintId').value = id;
  document.getElementById('assignTicketLabel').textContent = 'Complaint: ' + ticket;
  new bootstrap.Modal(document.getElementById('assignModal')).show();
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
