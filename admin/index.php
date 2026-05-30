<?php
/**
 * Smart Campus — Admin Dashboard
 * File: /admin/index.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Complaint.php';
require_once ROOT_PATH . '/modules/Booking.php';

Auth::requireStaff();

// ── Stats ─────────────────────────────────────────────────────
$cTotal    = db_fetch("SELECT COUNT(*) AS c FROM complaints")['c'] ?? 0;
$cOpen     = db_fetch("SELECT COUNT(*) AS c FROM complaints WHERE status='open'")['c'] ?? 0;
$cProgress = db_fetch("SELECT COUNT(*) AS c FROM complaints WHERE status='in_progress'")['c'] ?? 0;
$cResolved = db_fetch("SELECT COUNT(*) AS c FROM complaints WHERE status IN ('resolved','closed')")['c'] ?? 0;

$bTotal    = db_fetch("SELECT COUNT(*) AS c FROM bookings")['c'] ?? 0;
$bPending  = db_fetch("SELECT COUNT(*) AS c FROM bookings WHERE status='pending'")['c'] ?? 0;
$bApproved = db_fetch("SELECT COUNT(*) AS c FROM bookings WHERE status='approved'")['c'] ?? 0;

$uTotal    = db_fetch("SELECT COUNT(*) AS c FROM users WHERE role='student' AND is_active=1")['c'] ?? 0;

// ── Chart data ────────────────────────────────────────────────
// Monthly complaints trend (last 6 months)
$trend = Complaint::monthlyTrend(6);
$tLabels   = array_column($trend, 'month');
$tTotal    = array_column($trend, 'total');
$tResolved = array_column($trend, 'resolved');

// Complaints by status (doughnut)
$byStatus   = Complaint::statsByStatus();
$statusLabels = array_column($byStatus, 'status');
$statusCounts = array_column($byStatus, 'cnt');

// Complaints by category (bar)
$byCat      = Complaint::statsByCategory();
$catLabels  = array_map(fn($r)=>$r['name'], $byCat);
$catCounts  = array_map(fn($r)=>$r['cnt'],  $byCat);
$catColors  = array_map(fn($r)=>$r['color'] ?? '#4f46e5', $byCat);

// ── Recent data ───────────────────────────────────────────────
$recentComplaints = Complaint::list([], 5, 0);
$recentBookings   = Booking::list([], 5, 0);

$pageTitle  = 'Admin Dashboard';
$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title>Admin Dashboard | Smart Campus</title>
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

      <!-- Header -->
      <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
          <h1 class="page-title">
            Good <?= date('H')<12?'Morning':(date('H')<17?'Afternoon':'Evening') ?>,
            <?= e(explode(' ', current_user()['name'])[0]) ?> 👋
          </h1>
          <p class="page-subtitle">Campus system overview — <?= date('l, d F Y') ?></p>
        </div>
        <div class="d-flex gap-2">
          <a href="<?= BASE_URL ?>/admin/complaints.php?status=open"
             class="btn btn-sm btn-outline-danger px-3">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= $cOpen ?> Open
          </a>
          <a href="<?= BASE_URL ?>/admin/bookings.php?status=pending"
             class="btn btn-sm btn-outline-warning px-3">
            <i class="bi bi-clock me-1"></i>
            <?= $bPending ?> Pending
          </a>
        </div>
      </div>

      <!-- ── Stat Cards ──────────────────────────────────────── -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3 fade-in-up delay-1">
          <div class="stat-card stat-card-primary">
            <div class="stat-icon"><i class="bi bi-chat-left-text-fill"></i></div>
            <div class="stat-value"><?= $cTotal ?></div>
            <div class="stat-label">Total Complaints</div>
            <div class="stat-change"><i class="bi bi-arrow-up-short"></i><?= $cOpen ?> open · <?= $cProgress ?> in progress</div>
          </div>
        </div>
        <div class="col-6 col-xl-3 fade-in-up delay-2">
          <div class="stat-card stat-card-success">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-value"><?= $cResolved ?></div>
            <div class="stat-label">Complaints Resolved</div>
            <div class="stat-change">
              <i class="bi bi-percent"></i>
              <?= $cTotal > 0 ? round(($cResolved/$cTotal)*100) : 0 ?>% resolution rate
            </div>
          </div>
        </div>
        <div class="col-6 col-xl-3 fade-in-up delay-3">
          <div class="stat-card stat-card-warning">
            <div class="stat-icon"><i class="bi bi-calendar-check-fill"></i></div>
            <div class="stat-value"><?= $bTotal ?></div>
            <div class="stat-label">Total Bookings</div>
            <div class="stat-change"><i class="bi bi-clock"></i><?= $bPending ?> pending approval</div>
          </div>
        </div>
        <div class="col-6 col-xl-3 fade-in-up delay-4">
          <div class="stat-card stat-card-info">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= $uTotal ?></div>
            <div class="stat-label">Active Students</div>
            <div class="stat-change"><i class="bi bi-buildings"></i>Registered users</div>
          </div>
        </div>
      </div>

      <!-- ── Charts Row ──────────────────────────────────────── -->
      <div class="row g-4 mb-4">

        <!-- Monthly trend -->
        <div class="col-lg-8">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span><i class="bi bi-bar-chart me-2 text-primary"></i>Monthly Complaint Trend</span>
              <span style="font-size:.75rem;color:var(--text-muted)">Last 6 months</span>
            </div>
            <div class="card-body">
              <canvas id="trendChart" height="120"></canvas>
            </div>
          </div>
        </div>

        <!-- Status doughnut -->
        <div class="col-lg-4">
          <div class="card h-100">
            <div class="card-header">
              <i class="bi bi-pie-chart me-2 text-primary"></i>By Status
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
              <canvas id="statusChart" style="max-height:180px"></canvas>
              <div class="mt-3 w-100" id="statusLegend"></div>
            </div>
          </div>
        </div>

      </div>

      <!-- ── Category bar + recent activity ─────────────────── -->
      <div class="row g-4 mb-4">

        <!-- Category bar chart -->
        <div class="col-lg-5">
          <div class="card h-100">
            <div class="card-header">
              <i class="bi bi-tags me-2 text-primary"></i>Complaints by Category
            </div>
            <div class="card-body">
              <canvas id="catChart" height="220"></canvas>
            </div>
          </div>
        </div>

        <!-- Recent complaints -->
        <div class="col-lg-7">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span><i class="bi bi-chat-left-text me-2 text-primary"></i>Recent Complaints</span>
              <a href="<?= BASE_URL ?>/admin/complaints.php"
                 class="btn btn-sm btn-outline-primary" style="font-size:.75rem">View All</a>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-modern mb-0">
                  <thead>
                    <tr>
                      <th>Ticket</th>
                      <th>Student</th>
                      <th>Title</th>
                      <th>Priority</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recentComplaints as $c): ?>
                    <tr style="cursor:pointer"
                        onclick="location.href='<?= BASE_URL ?>/admin/complaint-detail.php?id=<?= $c['id'] ?>'">
                      <td>
                        <span style="font-family:var(--font-mono);font-size:.75rem;color:var(--primary);font-weight:600">
                          <?= e($c['ticket_no']) ?>
                        </span>
                      </td>
                      <td style="font-size:.82rem"><?= e(truncate($c['student_name'],18)) ?></td>
                      <td style="font-size:.82rem;max-width:160px"><?= e(truncate($c['title'],28)) ?></td>
                      <td><span class="badge <?= priority_badge($c['priority']) ?>"><?= label($c['priority']) ?></span></td>
                      <td><span class="badge <?= status_badge($c['status']) ?>"><?= label($c['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

      </div>

      <!-- ── Recent Bookings ─────────────────────────────────── -->
      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
          <span><i class="bi bi-calendar-check me-2 text-primary"></i>Recent Booking Requests</span>
          <a href="<?= BASE_URL ?>/admin/bookings.php"
             class="btn btn-sm btn-outline-primary" style="font-size:.75rem">View All</a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-modern mb-0">
              <thead>
                <tr>
                  <th>Ref</th>
                  <th>Student</th>
                  <th>Resource</th>
                  <th>Date</th>
                  <th>Time</th>
                  <th>Status</th>
                  <th style="width:120px">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentBookings as $b): ?>
                <tr>
                  <td>
                    <span style="font-family:var(--font-mono);font-size:.75rem;color:var(--primary);font-weight:600">
                      <?= e($b['booking_ref']) ?>
                    </span>
                  </td>
                  <td style="font-size:.82rem"><?= e(truncate($b['student_name'],18)) ?></td>
                  <td style="font-size:.82rem"><?= e(truncate($b['resource_name'],22)) ?></td>
                  <td style="font-size:.82rem"><?= format_date($b['booking_date']) ?></td>
                  <td style="font-size:.78rem;color:var(--text-muted)">
                    <?= date('h:i A',strtotime($b['start_time'])) ?>–<?= date('h:i A',strtotime($b['end_time'])) ?>
                  </td>
                  <td><span class="badge <?= booking_badge($b['status']) ?>"><?= label($b['status']) ?></span></td>
                  <td>
                    <?php if ($b['status'] === 'pending'): ?>
                    <div class="d-flex gap-1">
                      <button class="btn btn-xs btn-success"
                              style="font-size:.72rem;padding:.2rem .55rem;border-radius:6px"
                              onclick="quickAction(<?= $b['id'] ?>,'approved')">
                        <i class="bi bi-check-lg"></i> Approve
                      </button>
                      <button class="btn btn-xs btn-danger"
                              style="font-size:.72rem;padding:.2rem .55rem;border-radius:6px"
                              onclick="quickAction(<?= $b['id'] ?>,'rejected')">
                        <i class="bi bi-x-lg"></i>
                      </button>
                    </div>
                    <?php else: ?>
                    <a href="<?= BASE_URL ?>/admin/bookings.php?id=<?= $b['id'] ?>"
                       class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;border-radius:6px">
                      View
                    </a>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div><!-- /page-content -->
  </div><!-- /main-content -->
</div><!-- /app-wrapper -->

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>
<?php $flash = get_flash(); if (!empty($flash)): ?>
<script>document.addEventListener('DOMContentLoaded',()=>showToast(<?= json_encode($flash['message']) ?>,<?= json_encode($flash['type']) ?>));</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
const FONT = 'Plus Jakarta Sans';
Chart.defaults.font.family = FONT;

// ── Monthly trend chart ─────────────────────────────────────
new Chart(document.getElementById('trendChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($tLabels ?: ['No data']) ?>,
    datasets: [
      {
        label: 'Total',
        data: <?= json_encode($tTotal ?: [0]) ?>,
        backgroundColor: 'rgba(79,70,229,.15)',
        borderColor: 'rgba(79,70,229,.8)',
        borderWidth: 2, borderRadius: 6, borderSkipped: false,
      },
      {
        label: 'Resolved',
        data: <?= json_encode($tResolved ?: [0]) ?>,
        backgroundColor: 'rgba(16,185,129,.15)',
        borderColor: 'rgba(16,185,129,.8)',
        borderWidth: 2, borderRadius: 6, borderSkipped: false,
      }
    ]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { position: 'top', labels: { font: { family: FONT, size: 12 } } },
      tooltip: { backgroundColor:'#1e1b4b', cornerRadius:8, padding:10 }
    },
    scales: {
      x: { grid:{display:false}, ticks:{font:{family:FONT,size:11}} },
      y: { beginAtZero:true, grid:{color:'rgba(0,0,0,.04)'}, ticks:{stepSize:1,font:{family:FONT,size:11}} }
    }
  }
});

// ── Status doughnut ─────────────────────────────────────────
const statusColors = {
  open:'#ef4444', in_progress:'#f59e0b',
  resolved:'#10b981', closed:'#6b7280', rejected:'#1e1b4b'
};
const sLabels = <?= json_encode($statusLabels ?: ['none']) ?>;
const sCounts = <?= json_encode($statusCounts ?: [0]) ?>;
const sColors = sLabels.map(l => statusColors[l] || '#94a3b8');

new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: sLabels.map(l => l.replace('_',' ').replace(/\b\w/g,c=>c.toUpperCase())),
    datasets: [{ data: sCounts, backgroundColor: sColors, borderWidth: 2, borderColor: '#fff' }]
  },
  options: {
    cutout: '65%',
    plugins: {
      legend: { display: false },
      tooltip: { backgroundColor:'#1e1b4b', cornerRadius:8, padding:10 }
    }
  }
});

// Inline legend
const leg = document.getElementById('statusLegend');
sLabels.forEach((l,i) => {
  leg.insertAdjacentHTML('beforeend',
    `<div class="d-flex align-items-center justify-content-between mb-1" style="font-size:.78rem">
      <div class="d-flex align-items-center gap-2">
        <span style="width:10px;height:10px;border-radius:50%;background:${sColors[i]};flex-shrink:0"></span>
        ${l.replace('_',' ').replace(/\b\w/g,c=>c.toUpperCase())}
      </div>
      <strong>${sCounts[i]}</strong>
    </div>`
  );
});

// ── Category bar ────────────────────────────────────────────
new Chart(document.getElementById('catChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($catLabels ?: ['No data']) ?>,
    datasets: [{
      label: 'Complaints',
      data: <?= json_encode($catCounts ?: [0]) ?>,
      backgroundColor: <?= json_encode(array_map(fn($c)=>$c.'33', $catColors)) ?>,
      borderColor:     <?= json_encode($catColors) ?>,
      borderWidth: 2, borderRadius: 5, borderSkipped: false,
    }]
  },
  options: {
    indexAxis: 'y',
    responsive: true,
    plugins: {
      legend: { display:false },
      tooltip: { backgroundColor:'#1e1b4b', cornerRadius:8, padding:10 }
    },
    scales: {
      x: { beginAtZero:true, grid:{color:'rgba(0,0,0,.04)'}, ticks:{font:{family:FONT,size:10}} },
      y: { grid:{display:false}, ticks:{font:{family:FONT,size:10}} }
    }
  }
});

// ── Quick booking approve / reject ──────────────────────────
async function quickAction(id, status) {
  const label = status === 'approved' ? 'approve' : 'reject';
  const ok = await confirmDialog(`Are you sure you want to ${label} this booking?`);
  if (!ok) return;
  try {
    const fd = new FormData();
    fd.append('action', 'update_status');
    fd.append('booking_id', id);
    fd.append('status', status);
    fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
    const r = await fetch('<?= BASE_URL ?>/api/admin_actions.php', { method:'POST', body:fd,
      headers:{'X-Requested-With':'XMLHttpRequest'} });
    const d = await r.json();
    if (d.success) { showToast('Booking ' + status + ' successfully.', 'success'); setTimeout(()=>location.reload(),1200); }
    else showToast(d.message || 'Action failed.', 'danger');
  } catch(e) { showToast('Request failed.', 'danger'); }
}

// Sidebar toggle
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
