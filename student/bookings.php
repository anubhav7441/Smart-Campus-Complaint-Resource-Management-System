<?php
/**
 * Smart Campus — My Bookings
 * File: /student/bookings.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Booking.php';

Auth::requireStudent();
$uid = current_user_id();

// ── Cancel booking ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    csrf_verify();
    $bid = sanitize_int($_POST['booking_id'] ?? 0);
    if ($bid && Booking::cancel($bid, $uid)) {
        log_activity('booking_cancelled', "Booking #{$bid} cancelled", $uid);
        flash('success', 'Booking cancelled successfully.');
    } else {
        flash('danger', 'Could not cancel this booking.');
    }
    redirect('/student/bookings.php');
}

// ── Filters + Pagination ──────────────────────────────────────
$filters = [
    'user_id' => $uid,
    'status'  => $_GET['status'] ?? '',
    'search'  => sanitize_string($_GET['search'] ?? ''),
];
$filters = array_filter($filters, fn($v) => $v !== '');
$filters['user_id'] = $uid;

$total    = Booking::count($filters);
$page     = max(1, (int)($_GET['page'] ?? 1));
$pag      = paginate($total, $page);
$bookings = Booking::list($filters, $pag['per_page'], $pag['offset']);
$queryStr = http_build_query(array_diff_key($_GET, ['page'=>'']));

$pageTitle  = 'My Bookings';
$activePage = 'bookings';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title>My Bookings | Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head>
<body data-logged-in="1">
<div class="app-wrapper">
  <?php include ROOT_PATH . '/templates/sidebar_student.php'; ?>
  <div class="main-content">
    <?php include ROOT_PATH . '/templates/topnav.php'; ?>
    <div class="page-content">

      <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
          <h1 class="page-title"><i class="bi bi-calendar-check me-2 text-primary"></i>My Bookings</h1>
          <p class="page-subtitle"><?= $total ?> booking<?= $total!=1?'s':'' ?> found</p>
        </div>
        <a href="<?= BASE_URL ?>/student/book-resource.php" class="btn btn-primary">
          <i class="bi bi-plus-circle me-2"></i>New Booking
        </a>
      </div>

      <!-- Filters -->
      <div class="card mb-4">
        <div class="card-body">
          <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-5">
              <div style="position:relative">
                <i class="bi bi-search" style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2;font-size:.875rem"></i>
                <input type="text" name="search" class="form-control form-control-sm"
                       style="padding-left:2.25rem" placeholder="Reference or title…"
                       value="<?= e($_GET['search'] ?? '') ?>"/>
              </div>
            </div>
            <div class="col-sm-3">
              <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <?php foreach (['pending','approved','rejected','cancelled','completed'] as $s): ?>
                <option value="<?= $s ?>" <?= ($_GET['status']??'')===$s?'selected':'' ?>><?= label($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-auto d-flex gap-2">
              <button type="submit" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-funnel me-1"></i>Filter
              </button>
              <a href="<?= BASE_URL ?>/student/bookings.php"
                 class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
          </form>
        </div>
      </div>

      <!-- Bookings list (card layout on mobile, table on desktop) -->
      <?php if (empty($bookings)): ?>
      <div class="card">
        <div class="card-body text-center py-5" style="color:var(--text-light)">
          <i class="bi bi-calendar-x" style="font-size:3rem;display:block;margin-bottom:.75rem"></i>
          <div style="font-weight:600;font-size:1rem;margin-bottom:.35rem">No bookings found</div>
          <div style="font-size:.875rem">
            <?= !empty($queryStr) ? 'Try adjusting your filters.' : 'You haven\'t made any bookings yet.' ?>
          </div>
          <?php if (empty($queryStr)): ?>
          <a href="<?= BASE_URL ?>/student/book-resource.php" class="btn btn-primary btn-sm mt-3">
            <i class="bi bi-plus-circle me-1"></i>Book a resource
          </a>
          <?php endif; ?>
        </div>
      </div>
      <?php else: ?>

      <!-- Desktop table -->
      <div class="card d-none d-md-block">
        <div class="table-responsive">
          <table class="table table-modern mb-0">
            <thead>
              <tr>
                <th>Reference</th>
                <th>Resource</th>
                <th>Purpose</th>
                <th>Date &amp; Time</th>
                <th>Status</th>
                <th style="width:80px"></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bookings as $b): ?>
              <tr>
                <td>
                  <span style="font-family:var(--font-mono);font-size:.78rem;color:var(--primary);font-weight:600">
                    <?= e($b['booking_ref']) ?>
                  </span>
                </td>
                <td>
                  <div style="font-weight:600;font-size:.875rem"><?= e($b['resource_name']) ?></div>
                  <div style="font-size:.73rem;color:var(--text-muted)"><?= label($b['resource_type']) ?></div>
                </td>
                <td style="max-width:160px">
                  <div style="font-size:.875rem"><?= e(truncate($b['title'],35)) ?></div>
                </td>
                <td style="font-size:.82rem">
                  <div style="font-weight:600"><?= format_date($b['booking_date']) ?></div>
                  <div style="color:var(--text-muted)">
                    <?= date('h:i A', strtotime($b['start_time'])) ?>
                    – <?= date('h:i A', strtotime($b['end_time'])) ?>
                  </div>
                </td>
                <td>
                  <span class="badge <?= booking_badge($b['status']) ?>"><?= label($b['status']) ?></span>
                  <?php if ($b['admin_note']): ?>
                  <i class="bi bi-chat-dots ms-1 text-muted" title="<?= e($b['admin_note']) ?>"
                     data-bs-toggle="tooltip"></i>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (in_array($b['status'], ['pending','approved'])): ?>
                  <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel"/>
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>"/>
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            style="font-size:.75rem;border-radius:8px"
                            onclick="confirmCancel(this)">
                      <i class="bi bi-x-lg"></i>
                    </button>
                  </form>
                  <?php endif; ?>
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
            Showing <?= $pag['offset']+1 ?>–<?= min($pag['offset']+$pag['per_page'],$total) ?>
            of <?= $total ?>
          </span>
          <nav><ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $pag['page']<=1?'disabled':'' ?>">
              <a class="page-link" href="?<?= $queryStr ?>&page=<?= $pag['page']-1 ?>">
                <i class="bi bi-chevron-left"></i></a></li>
            <?php for($i=max(1,$pag['page']-2);$i<=min($pag['total_pages'],$pag['page']+2);$i++): ?>
            <li class="page-item <?= $i===$pag['page']?'active':'' ?>">
              <a class="page-link" href="?<?= $queryStr ?>&page=<?= $i ?>"><?= $i ?></a></li>
            <?php endfor; ?>
            <li class="page-item <?= $pag['page']>=$pag['total_pages']?'disabled':'' ?>">
              <a class="page-link" href="?<?= $queryStr ?>&page=<?= $pag['page']+1 ?>">
                <i class="bi bi-chevron-right"></i></a></li>
          </ul></nav>
        </div>
        <?php endif; ?>
      </div>

      <!-- Mobile cards -->
      <div class="d-md-none">
        <?php foreach ($bookings as $b): ?>
        <div class="card mb-3">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span style="font-family:var(--font-mono);font-size:.8rem;color:var(--primary);font-weight:600">
                <?= e($b['booking_ref']) ?>
              </span>
              <span class="badge <?= booking_badge($b['status']) ?>"><?= label($b['status']) ?></span>
            </div>
            <div style="font-weight:700;font-size:.925rem;margin-bottom:.25rem">
              <?= e($b['resource_name']) ?>
            </div>
            <div style="font-size:.82rem;color:var(--text-muted);margin-bottom:.5rem">
              <?= e(truncate($b['title'],50)) ?>
            </div>
            <div class="d-flex align-items-center gap-3" style="font-size:.8rem;color:var(--text-muted)">
              <span><i class="bi bi-calendar3 me-1"></i><?= format_date($b['booking_date']) ?></span>
              <span><i class="bi bi-clock me-1"></i>
                <?= date('h:i A',strtotime($b['start_time'])) ?>–<?= date('h:i A',strtotime($b['end_time'])) ?>
              </span>
            </div>
            <?php if (in_array($b['status'],['pending','approved'])): ?>
            <form method="POST" class="mt-2">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cancel"/>
              <input type="hidden" name="booking_id" value="<?= $b['id'] ?>"/>
              <button type="button" class="btn btn-sm btn-outline-danger w-100"
                      onclick="confirmCancel(this)">
                <i class="bi bi-x-circle me-1"></i>Cancel Booking
              </button>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <?php endif; ?>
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
async function confirmCancel(btn) {
  const ok = await confirmDialog(
    'Are you sure you want to cancel this booking? This cannot be undone.',
    'Cancel Booking'
  );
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
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el=>new bootstrap.Tooltip(el));
</script>
</body>
</html>
