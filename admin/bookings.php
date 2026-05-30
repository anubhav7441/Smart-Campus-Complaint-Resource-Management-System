<?php
/**
 * Smart Campus — Admin Bookings
 * File: /admin/bookings.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Booking.php';

Auth::requireStaff();

// ── Status update (form POST) ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $bid    = sanitize_int($_POST['booking_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $note   = sanitize_string($_POST['admin_note'] ?? '');

    if ($bid && in_array($status, ['approved','rejected','completed'])) {
        Booking::updateStatus($bid, $status, $note, current_user_id());
        $bk = Booking::findById($bid);
        if ($bk) {
            create_notification($bk['user_id'],
                "Booking {$bk['booking_ref']} {$status}",
                "Your booking for {$bk['resource_name']} on " . format_date($bk['booking_date'])
                . " was {$status}" . ($note ? ": {$note}" : '.'),
                'booking', $bid);
        }
        // Email notification to student
        require_once ROOT_PATH . '/includes/email_triggers.php';
        EmailTriggers::onBookingDecision($bid);
        log_activity('booking_status_updated', "Booking #{$bid} → {$status}", current_user_id());
        flash('success', "Booking {$status} successfully.");
    }
    redirect('/admin/bookings.php?' . http_build_query(array_diff_key($_GET,['_'=>''])));
}

// ── Filters ───────────────────────────────────────────────────
$filters  = [
    'status'  => $_GET['status']  ?? '',
    'search'  => sanitize_string($_GET['search'] ?? ''),
];
$filters  = array_filter($filters, fn($v) => $v !== '');

$total    = Booking::count($filters);
$page     = max(1,(int)($_GET['page'] ?? 1));
$pag      = paginate($total, $page);
$bookings = Booking::list($filters, $pag['per_page'], $pag['offset']);
$queryStr = http_build_query(array_diff_key($_GET,['page'=>'']));

// Selected booking for detail panel
$selectedId = sanitize_int($_GET['id'] ?? 0);
$selected   = $selectedId ? Booking::findById($selectedId) : null;

$pageTitle  = 'Manage Bookings';
$activePage = 'bookings';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title>Bookings | Admin — Smart Campus</title>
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
          <h1 class="page-title"><i class="bi bi-calendar-check me-2 text-primary"></i>Manage Bookings</h1>
          <p class="page-subtitle"><?= $total ?> booking<?= $total!=1?'s':'' ?> found</p>
        </div>
      </div>

      <!-- Quick filter pills -->
      <div class="d-flex flex-wrap gap-2 mb-3">
        <?php
        $qf = [''=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','cancelled'=>'Cancelled','completed'=>'Completed'];
        $qc = [''=>'secondary','pending'=>'warning','approved'=>'success','rejected'=>'danger','cancelled'=>'secondary','completed'=>'info'];
        foreach ($qf as $val=>$lbl):
          $active = ($_GET['status']??'') === $val;
          $cnt    = $val ? Booking::count(['status'=>$val]) : Booking::count([]);
        ?>
        <a href="?<?= http_build_query(array_merge($_GET,['status'=>$val,'page'=>1])) ?>"
           class="btn btn-sm <?= $active?'btn-'.$qc[$val]:'btn-outline-'.$qc[$val] ?>">
          <?= $lbl ?> <span class="badge <?= $active?'bg-white text-dark':'bg-secondary' ?> ms-1"><?= $cnt ?></span>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- Search -->
      <div class="card mb-4">
        <div class="card-body">
          <form method="GET" class="d-flex gap-2 align-items-center">
            <input type="hidden" name="status" value="<?= e($_GET['status']??'') ?>"/>
            <div style="position:relative;flex:1;max-width:340px">
              <i class="bi bi-search" style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2;font-size:.875rem"></i>
              <input type="text" name="search" class="form-control form-control-sm"
                     style="padding-left:2.25rem" placeholder="Reference or title…"
                     value="<?= e($_GET['search']??'') ?>"/>
            </div>
            <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-funnel me-1"></i>Search</button>
            <a href="<?= BASE_URL ?>/admin/bookings.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
          </form>
        </div>
      </div>

      <div class="row g-4">
        <!-- Table -->
        <div class="<?= $selected?'col-lg-7':'col-12' ?>">
          <div class="card">
            <?php if (empty($bookings)): ?>
            <div class="card-body text-center py-5" style="color:var(--text-light)">
              <i class="bi bi-calendar-x" style="font-size:3rem;display:block;margin-bottom:.75rem"></i>
              <div style="font-weight:600">No bookings found</div>
            </div>
            <?php else: ?>
            <div class="table-responsive">
              <table class="table table-modern mb-0">
                <thead>
                  <tr>
                    <th>Ref</th>
                    <th>Student</th>
                    <th>Resource</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th style="width:80px"></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($bookings as $b): ?>
                  <tr class="<?= $selectedId===$b['id']?'table-active':'' ?>">
                    <td>
                      <span style="font-family:var(--font-mono);font-size:.78rem;color:var(--primary);font-weight:600">
                        <?= e($b['booking_ref']) ?>
                      </span>
                    </td>
                    <td style="font-size:.82rem"><?= e(truncate($b['student_name'],16)) ?></td>
                    <td style="font-size:.82rem"><?= e(truncate($b['resource_name'],18)) ?></td>
                    <td style="font-size:.82rem">
                      <div><?= format_date($b['booking_date']) ?></div>
                      <div style="font-size:.73rem;color:var(--text-muted)">
                        <?= date('h:i A',strtotime($b['start_time'])) ?>–<?= date('h:i A',strtotime($b['end_time'])) ?>
                      </div>
                    </td>
                    <td><span class="badge <?= booking_badge($b['status']) ?>"><?= label($b['status']) ?></span></td>
                    <td>
                      <a href="?<?= $queryStr ?>&id=<?= $b['id'] ?>"
                         class="btn btn-sm btn-outline-primary" style="font-size:.72rem;border-radius:7px">
                        <i class="bi bi-eye"></i>
                      </a>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php if ($pag['total_pages'] > 1): ?>
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
              <span style="font-size:.8rem;color:var(--text-muted)">Page <?= $pag['page'] ?> of <?= $pag['total_pages'] ?></span>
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

        <!-- Detail panel -->
        <?php if ($selected): ?>
        <div class="col-lg-5">
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span><i class="bi bi-info-circle me-2 text-primary"></i>Booking Detail</span>
              <a href="?<?= $queryStr ?>" style="color:var(--text-muted);font-size:1.1rem">
                <i class="bi bi-x-lg"></i>
              </a>
            </div>
            <div class="card-body">
              <div class="d-flex justify-content-between mb-3">
                <span style="font-family:var(--font-mono);color:var(--primary);font-weight:700">
                  <?= e($selected['booking_ref']) ?>
                </span>
                <span class="badge <?= booking_badge($selected['status']) ?>"><?= label($selected['status']) ?></span>
              </div>

              <?php $dRows = [
                ['bi-buildings','Resource',  e($selected['resource_name'])],
                ['bi-geo-alt',  'Location',  e($selected['resource_location']??'—')],
                ['bi-person',   'Student',   e($selected['student_name']).' ('.$selected['student_id'].')'],
                ['bi-envelope', 'Email',     e($selected['student_email'])],
                ['bi-tag',      'Purpose',   e($selected['title'])],
                ['bi-calendar3','Date',      format_date($selected['booking_date'])],
                ['bi-clock',    'Time',      date('h:i A',strtotime($selected['start_time'])).' – '.date('h:i A',strtotime($selected['end_time']))],
                ['bi-people',   'Attendees', $selected['attendees'] ?? '—'],
                ['bi-calendar-plus','Submitted',time_ago($selected['created_at'])],
              ];
              if ($selected['admin_note']) $dRows[] = ['bi-chat','Admin Note',e($selected['admin_note'])];
              ?>

              <?php foreach ($dRows as $dr): ?>
              <div class="d-flex gap-3 mb-2">
                <i class="bi <?= $dr[0] ?>" style="color:var(--primary-light);font-size:.9rem;flex-shrink:0;margin-top:2px"></i>
                <div>
                  <div style="font-size:.7rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.04em"><?= $dr[1] ?></div>
                  <div style="font-size:.85rem"><?= $dr[2] ?></div>
                </div>
              </div>
              <?php endforeach; ?>

              <?php if ($selected['description']): ?>
              <div class="mt-2 p-2" style="background:rgba(79,70,229,.04);border-radius:8px;font-size:.82rem">
                <?= e($selected['description']) ?>
              </div>
              <?php endif; ?>

              <!-- Action form -->
              <?php if ($selected['status'] === 'pending'): ?>
              <form method="POST" class="mt-4">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_id" value="<?= $selected['id'] ?>"/>
                <div class="mb-3">
                  <label class="form-label">Admin Note <span class="text-muted fw-normal">(optional)</span></label>
                  <textarea name="admin_note" class="form-control form-control-sm" rows="2"
                            placeholder="Reason for approval/rejection…"></textarea>
                </div>
                <div class="d-flex gap-2">
                  <button type="submit" name="status" value="approved"
                          class="btn btn-success flex-grow-1">
                    <i class="bi bi-check-lg me-1"></i>Approve
                  </button>
                  <button type="submit" name="status" value="rejected"
                          class="btn btn-danger flex-grow-1">
                    <i class="bi bi-x-lg me-1"></i>Reject
                  </button>
                </div>
              </form>
              <?php elseif ($selected['status'] === 'approved'): ?>
              <form method="POST" class="mt-4">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_id" value="<?= $selected['id'] ?>"/>
                <button type="submit" name="status" value="completed" class="btn btn-info w-100">
                  <i class="bi bi-check2-all me-1"></i>Mark as Completed
                </button>
              </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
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
