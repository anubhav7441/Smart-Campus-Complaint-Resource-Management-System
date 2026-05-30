<?php
/**
 * Smart Campus — Reports & Analytics
 * File: /admin/reports.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Complaint.php';
require_once ROOT_PATH . '/modules/Booking.php';

Auth::requireStaff();

// ── Date range filter ─────────────────────────────────────────
$rangeMonths = max(1, min(12, (int)($_GET['months'] ?? 6)));

// ── Complaint analytics ───────────────────────────────────────
$totalComplaints = db_fetch("SELECT COUNT(*) AS c FROM complaints")['c'] ?? 0;
$totalResolved   = db_fetch("SELECT COUNT(*) AS c FROM complaints WHERE status IN ('resolved','closed')")['c'] ?? 0;
$totalOpen       = db_fetch("SELECT COUNT(*) AS c FROM complaints WHERE status='open'")['c'] ?? 0;
$avgResolutionHrs= db_fetch(
    "SELECT ROUND(AVG(TIMESTAMPDIFF(HOUR,created_at,resolved_at)),1) AS avg_hrs
     FROM complaints WHERE resolved_at IS NOT NULL"
)['avg_hrs'] ?? 0;

// Monthly trend
$trend = Complaint::monthlyTrend($rangeMonths);

// By status
$byStatus = Complaint::statsByStatus();
$statusMap = [];
foreach ($byStatus as $r) $statusMap[$r['status']] = (int)$r['cnt'];

// By category (top 8)
$byCategory = Complaint::statsByCategory();

// By priority
$byPriority = db_fetch_all(
    "SELECT priority, COUNT(*) AS cnt FROM complaints GROUP BY priority ORDER BY FIELD(priority,'critical','high','medium','low')"
);

// Resolution rate by month
$resolutionRate = db_fetch_all(
    "SELECT DATE_FORMAT(created_at,'%b') AS month,
            COUNT(*) AS total,
            SUM(status IN ('resolved','closed')) AS resolved,
            ROUND(SUM(status IN ('resolved','closed'))/COUNT(*)*100,1) AS rate
     FROM complaints
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
     GROUP BY YEAR(created_at), MONTH(created_at)
     ORDER BY created_at ASC",
    [$rangeMonths]
);

// ── Booking analytics ─────────────────────────────────────────
$totalBookings   = db_fetch("SELECT COUNT(*) AS c FROM bookings")['c'] ?? 0;
$approvedBookings= db_fetch("SELECT COUNT(*) AS c FROM bookings WHERE status='approved'")['c'] ?? 0;
$pendingBookings = db_fetch("SELECT COUNT(*) AS c FROM bookings WHERE status='pending'")['c'] ?? 0;

$bookingsByResource = Booking::statsByResource();

$bookingsByMonth = db_fetch_all(
    "SELECT DATE_FORMAT(booking_date,'%b') AS month, COUNT(*) AS cnt
     FROM bookings
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
       AND status IN ('approved','completed')
     GROUP BY YEAR(booking_date), MONTH(booking_date)
     ORDER BY booking_date ASC",
    [$rangeMonths]
);

// ── User stats ────────────────────────────────────────────────
$totalUsers    = db_fetch("SELECT COUNT(*) AS c FROM users WHERE is_active=1")['c'] ?? 0;
$newThisMonth  = db_fetch(
    "SELECT COUNT(*) AS c FROM users WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())"
)['c'] ?? 0;

// Top complainants
$topStudents = db_fetch_all(
    "SELECT u.name, u.student_id, COUNT(c.id) AS cnt
     FROM users u JOIN complaints c ON c.user_id=u.id
     GROUP BY u.id ORDER BY cnt DESC LIMIT 5"
);

// ── Prepare chart data ────────────────────────────────────────
$trendLabels   = array_column($trend, 'month');
$trendTotal    = array_column($trend, 'total');
$trendResolved = array_column($trend, 'resolved');

$catLabels  = array_column($byCategory, 'name');
$catData    = array_column($byCategory, 'cnt');
$catColors  = array_column($byCategory, 'color');

$prioLabels = array_column($byPriority, 'priority');
$prioData   = array_column($byPriority, 'cnt');
$prioColors = ['critical'=>'#ef4444','high'=>'#f59e0b','medium'=>'#4f46e5','low'=>'#06b6d4'];

$bkResLabels = array_column($bookingsByResource, 'name');
$bkResData   = array_column($bookingsByResource, 'cnt');
$bkMonLabels = array_column($bookingsByMonth, 'month');
$bkMonData   = array_column($bookingsByMonth, 'cnt');

$rateLabels  = array_column($resolutionRate, 'month');
$rateData    = array_column($resolutionRate, 'rate');

$pageTitle  = 'Reports & Analytics';
$activePage = 'reports';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Reports | Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    .kpi-card {
      background:rgba(255,255,255,.85);backdrop-filter:blur(10px);
      border:1px solid var(--border);border-radius:var(--radius);
      padding:1.25rem;text-align:center;transition:box-shadow .2s;
    }
    .kpi-card:hover { box-shadow:var(--shadow); }
    .kpi-value { font-size:2.25rem;font-weight:800;line-height:1;color:var(--text-primary); }
    .kpi-label { font-size:.78rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.06em;margin-top:.4rem; }
    .kpi-sub   { font-size:.75rem;color:var(--text-light);margin-top:.2rem; }
    .section-heading {
      font-size:1rem;font-weight:700;color:var(--text-primary);
      margin:2rem 0 1rem;padding-bottom:.5rem;
      border-bottom:2px solid var(--border);
      display:flex;align-items:center;gap:.5rem;
    }
  </style>
</head>
<body data-logged-in="1">
<div class="app-wrapper">
  <?php include ROOT_PATH . '/templates/sidebar_admin.php'; ?>
  <div class="main-content">
    <?php include ROOT_PATH . '/templates/topnav.php'; ?>
    <div class="page-content">

      <!-- Header + range filter -->
      <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
          <h1 class="page-title"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Reports &amp; Analytics</h1>
          <p class="page-subtitle">Campus activity summary — last <?= $rangeMonths ?> months</p>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2">
          <label class="form-label mb-0" style="font-size:.82rem;white-space:nowrap">Show:</label>
          <select name="months" class="form-select form-select-sm" style="width:auto"
                  onchange="this.form.submit()">
            <?php foreach ([3,6,9,12] as $m): ?>
            <option value="<?= $m ?>" <?= $rangeMonths===$m?'selected':'' ?>><?= $m ?> months</option>
            <?php endforeach; ?>
          </select>
          <button type="button" onclick="window.print()"
                  class="btn btn-outline-primary btn-sm">
            <i class="bi bi-printer me-1"></i>Print
          </button>
          <a href="<?= BASE_URL ?>/api/export.php?type=complaints"
             class="btn btn-outline-success btn-sm">
            <i class="bi bi-download me-1"></i>Export CSV
          </a>
        </form>
      </div>

      <!-- ── KPI row ─────────────────────────────────────────── -->
      <div class="row g-3 mb-2">
        <div class="col-6 col-lg-3">
          <div class="kpi-card fade-in-up delay-1">
            <div class="kpi-value text-primary"><?= number_format((int)$totalComplaints) ?></div>
            <div class="kpi-label">Total Complaints</div>
            <div class="kpi-sub"><?= $totalOpen ?> currently open</div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="kpi-card fade-in-up delay-2">
            <div class="kpi-value" style="color:var(--success)"><?= $totalResolved ?></div>
            <div class="kpi-label">Resolved</div>
            <div class="kpi-sub">
              <?= $totalComplaints > 0 ? round($totalResolved/$totalComplaints*100) : 0 ?>% resolution rate
            </div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="kpi-card fade-in-up delay-3">
            <div class="kpi-value" style="color:var(--warning)"><?= $avgResolutionHrs ?><span style="font-size:1rem">h</span></div>
            <div class="kpi-label">Avg. Resolution Time</div>
            <div class="kpi-sub">Hours from open to resolved</div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="kpi-card fade-in-up delay-4">
            <div class="kpi-value" style="color:var(--info)"><?= number_format((int)$totalBookings) ?></div>
            <div class="kpi-label">Total Bookings</div>
            <div class="kpi-sub"><?= $approvedBookings ?> approved &middot; <?= $pendingBookings ?> pending</div>
          </div>
        </div>
      </div>

      <!-- ── Complaints section ─────────────────────────────── -->
      <div class="section-heading">
        <i class="bi bi-chat-left-text text-primary"></i> Complaint Analytics
      </div>

      <div class="row g-4 mb-4">

        <!-- Monthly trend -->
        <div class="col-lg-8">
          <div class="card h-100">
            <div class="card-header"><i class="bi bi-graph-up me-2 text-primary"></i>Monthly Trend</div>
            <div class="card-body"><canvas id="trendChart" height="180"></canvas></div>
          </div>
        </div>

        <!-- By status doughnut -->
        <div class="col-lg-4">
          <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart me-2 text-primary"></i>By Status</div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
              <canvas id="statusChart" style="max-width:200px"></canvas>
              <!-- Legend -->
              <div class="mt-3 w-100" style="font-size:.75rem">
                <?php
                $sColors = ['open'=>'#ef4444','in_progress'=>'#f59e0b','resolved'=>'#10b981','closed'=>'#6b7280','rejected'=>'#1e1b4b'];
                foreach ($byStatus as $s):
                  $col = $sColors[$s['status']] ?? '#94a3b8';
                ?>
                <div class="d-flex align-items-center justify-content-between mb-1">
                  <div class="d-flex align-items-center gap-2">
                    <div style="width:10px;height:10px;border-radius:3px;background:<?= $col ?>;flex-shrink:0"></div>
                    <span style="color:var(--text-muted)"><?= label($s['status']) ?></span>
                  </div>
                  <strong><?= $s['cnt'] ?></strong>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- By category bar -->
        <div class="col-lg-6">
          <div class="card h-100">
            <div class="card-header"><i class="bi bi-tag me-2 text-primary"></i>By Category</div>
            <div class="card-body"><canvas id="catChart" height="220"></canvas></div>
          </div>
        </div>

        <!-- By priority + resolution rate -->
        <div class="col-lg-6">
          <div class="row g-4 h-100">
            <div class="col-12">
              <div class="card">
                <div class="card-header"><i class="bi bi-flag me-2 text-primary"></i>By Priority</div>
                <div class="card-body"><canvas id="prioChart" height="130"></canvas></div>
              </div>
            </div>
            <div class="col-12">
              <div class="card">
                <div class="card-header"><i class="bi bi-percent me-2 text-primary"></i>Monthly Resolution Rate (%)</div>
                <div class="card-body"><canvas id="rateChart" height="130"></canvas></div>
              </div>
            </div>
          </div>
        </div>

      </div>

      <!-- ── Bookings section ───────────────────────────────── -->
      <div class="section-heading">
        <i class="bi bi-calendar-check text-primary"></i> Booking Analytics
      </div>

      <div class="row g-4 mb-4">

        <div class="col-lg-6">
          <div class="card h-100">
            <div class="card-header"><i class="bi bi-buildings me-2 text-primary"></i>Bookings by Resource</div>
            <div class="card-body"><canvas id="bkResChart" height="220"></canvas></div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card h-100">
            <div class="card-header"><i class="bi bi-calendar3 me-2 text-primary"></i>Approved Bookings per Month</div>
            <div class="card-body"><canvas id="bkMonChart" height="220"></canvas></div>
          </div>
        </div>

      </div>

      <!-- ── Top students + Users ───────────────────────────── -->
      <div class="section-heading">
        <i class="bi bi-people text-primary"></i> User Summary
      </div>

      <div class="row g-4 mb-4">

        <div class="col-lg-4">
          <div class="card">
            <div class="card-header"><i class="bi bi-person-badge me-2 text-primary"></i>User Stats</div>
            <div class="card-body p-0">
              <?php foreach ([
                ['Total Active Users', $totalUsers,   'bi-people',       'var(--primary)'],
                ['New This Month',     $newThisMonth, 'bi-person-plus',  'var(--success)'],
                ['Total Bookings',     $totalBookings,'bi-calendar-check','var(--info)'],
                ['Pending Approvals',  $pendingBookings,'bi-hourglass',  'var(--warning)'],
              ] as $stat): ?>
              <div class="d-flex align-items-center gap-3 px-3 py-2" style="border-bottom:1px solid var(--border)">
                <div style="width:36px;height:36px;border-radius:10px;flex-shrink:0;
                             background:rgba(79,70,229,.07);display:flex;align-items:center;
                             justify-content:center;font-size:1rem;color:<?= $stat[3] ?>">
                  <i class="bi <?= $stat[2] ?>"></i>
                </div>
                <div style="flex:1">
                  <div style="font-size:.78rem;color:var(--text-muted)"><?= $stat[0] ?></div>
                </div>
                <div style="font-size:1.25rem;font-weight:800;color:var(--text-primary)"><?= $stat[1] ?></div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="col-lg-8">
          <div class="card">
            <div class="card-header"><i class="bi bi-award me-2 text-primary"></i>Most Active Students (by complaints)</div>
            <div class="card-body p-0">
              <?php if (empty($topStudents)): ?>
              <div class="text-center py-4" style="color:var(--text-light);font-size:.875rem">No data yet.</div>
              <?php else: ?>
              <table class="table table-modern mb-0">
                <thead><tr><th>#</th><th>Student</th><th>Enrollment</th><th>Complaints</th></tr></thead>
                <tbody>
                  <?php foreach ($topStudents as $i => $s): ?>
                  <tr>
                    <td style="font-weight:700;color:var(--primary);font-size:.875rem"><?= $i+1 ?></td>
                    <td style="font-weight:600;font-size:.875rem"><?= e($s['name']) ?></td>
                    <td style="font-size:.82rem;color:var(--text-muted)"><?= e($s['student_id'] ?? '—') ?></td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <div style="height:6px;border-radius:3px;background:var(--primary);
                                     width:<?= min(100, (int)$s['cnt'] * 15) ?>px"></div>
                        <span style="font-weight:700;font-size:.875rem"><?= $s['cnt'] ?></span>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
              <?php endif; ?>
            </div>
          </div>
        </div>

      </div>

    </div><!-- /page-content -->
  </div><!-- /main-content -->
</div><!-- /app-wrapper -->

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
Chart.defaults.font.family = 'Plus Jakarta Sans';
const TT = { backgroundColor:'#1e1b4b', padding:10, cornerRadius:8,
             titleFont:{weight:'700'}, bodyFont:{size:12} };

// ── Trend chart ──────────────────────────────────────────────
new Chart('trendChart', { type:'line', data:{
  labels: <?= json_encode($trendLabels   ?: ['No data']) ?>,
  datasets:[
    { label:'Submitted', data:<?= json_encode($trendTotal    ?: [0]) ?>,
      borderColor:'#4f46e5', backgroundColor:'rgba(79,70,229,.1)',
      borderWidth:2.5, pointRadius:4, fill:true, tension:.4 },
    { label:'Resolved',  data:<?= json_encode($trendResolved ?: [0]) ?>,
      borderColor:'#10b981', backgroundColor:'rgba(16,185,129,.07)',
      borderWidth:2.5, pointRadius:4, fill:true, tension:.4 }
  ]},
  options:{ responsive:true,
    plugins:{ legend:{ position:'bottom', labels:{boxWidth:10,padding:14} }, tooltip:TT },
    scales:{ x:{ grid:{display:false} }, y:{ beginAtZero:true, grid:{color:'rgba(0,0,0,.04)'}, ticks:{stepSize:1} } }
  }
});

// ── Status doughnut ──────────────────────────────────────────
const sColors = { open:'#ef4444', in_progress:'#f59e0b', resolved:'#10b981', closed:'#6b7280', rejected:'#1e1b4b' };
const sLbls = <?= json_encode(array_column($byStatus,'status')) ?>;
const sData = <?= json_encode(array_column($byStatus,'cnt')) ?>;
new Chart('statusChart', { type:'doughnut', data:{
  labels: sLbls.map(l=>l.replace('_',' ').replace(/\b\w/g,c=>c.toUpperCase())),
  datasets:[{ data:sData, backgroundColor:sLbls.map(l=>sColors[l]||'#94a3b8'), borderWidth:0, hoverOffset:5 }]},
  options:{ cutout:'68%', responsive:true, plugins:{ legend:{display:false}, tooltip:TT } }
});

// ── Category horizontal bar ──────────────────────────────────
new Chart('catChart', { type:'bar', data:{
  labels: <?= json_encode($catLabels ?: ['No data']) ?>,
  datasets:[{ label:'Complaints',
    data: <?= json_encode($catData ?: [0]) ?>,
    backgroundColor: <?= json_encode(array_map(fn($c)=>$c.'33',$catColors ?: ['#4f46e5'])) ?>,
    borderColor:     <?= json_encode($catColors ?: ['#4f46e5']) ?>,
    borderWidth:2, borderRadius:6 }]},
  options:{ indexAxis:'y', responsive:true,
    plugins:{ legend:{display:false}, tooltip:TT },
    scales:{ x:{ beginAtZero:true, grid:{color:'rgba(0,0,0,.04)'} }, y:{ grid:{display:false} } }
  }
});

// ── Priority bar ─────────────────────────────────────────────
const prColors = { critical:'#ef4444', high:'#f59e0b', medium:'#4f46e5', low:'#06b6d4' };
const prLbls = <?= json_encode($prioLabels ?: ['No data']) ?>;
new Chart('prioChart', { type:'bar', data:{
  labels: prLbls.map(l=>l.charAt(0).toUpperCase()+l.slice(1)),
  datasets:[{ data:<?= json_encode($prioData ?: [0]) ?>,
    backgroundColor: prLbls.map(l=>prColors[l]||'#94a3b8'),
    borderRadius:6, borderSkipped:false }]},
  options:{ responsive:true,
    plugins:{ legend:{display:false}, tooltip:TT },
    scales:{ x:{ grid:{display:false} }, y:{ beginAtZero:true, ticks:{stepSize:1} } }
  }
});

// ── Resolution rate line ──────────────────────────────────────
new Chart('rateChart', { type:'line', data:{
  labels: <?= json_encode($rateLabels ?: ['No data']) ?>,
  datasets:[{ label:'Resolution %', data:<?= json_encode($rateData ?: [0]) ?>,
    borderColor:'#10b981', backgroundColor:'rgba(16,185,129,.08)',
    borderWidth:2.5, pointRadius:4, fill:true, tension:.4 }]},
  options:{ responsive:true,
    plugins:{ legend:{display:false}, tooltip:TT },
    scales:{ x:{grid:{display:false}}, y:{beginAtZero:true,max:100,ticks:{callback:v=>v+'%'}} }
  }
});

// ── Bookings by resource ──────────────────────────────────────
new Chart('bkResChart', { type:'bar', data:{
  labels: <?= json_encode($bkResLabels ?: ['No data']) ?>,
  datasets:[{ label:'Bookings',
    data: <?= json_encode($bkResData ?: [0]) ?>,
    backgroundColor:'rgba(14,165,233,.15)', borderColor:'rgba(14,165,233,.8)',
    borderWidth:2, borderRadius:6 }]},
  options:{ indexAxis:'y', responsive:true,
    plugins:{ legend:{display:false}, tooltip:TT },
    scales:{ x:{beginAtZero:true,grid:{color:'rgba(0,0,0,.04)'}}, y:{grid:{display:false}} }
  }
});

// ── Bookings by month ─────────────────────────────────────────
new Chart('bkMonChart', { type:'bar', data:{
  labels: <?= json_encode($bkMonLabels ?: ['No data']) ?>,
  datasets:[{ label:'Approved Bookings',
    data: <?= json_encode($bkMonData ?: [0]) ?>,
    backgroundColor:'rgba(16,185,129,.15)', borderColor:'rgba(16,185,129,.8)',
    borderWidth:2, borderRadius:6 }]},
  options:{ responsive:true,
    plugins:{ legend:{display:false}, tooltip:TT },
    scales:{ x:{grid:{display:false}}, y:{beginAtZero:true,ticks:{stepSize:1}} }
  }
});

// ── Sidebar toggle ────────────────────────────────────────────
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
