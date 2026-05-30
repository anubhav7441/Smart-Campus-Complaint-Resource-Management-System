<?php
/**
 * Smart Campus — Student Dashboard
 * File: /student/index.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';

Auth::requireStudent();

$uid = current_user_id();

// ── Dashboard Statistics ──────────────────────────────────────

// Complaint counts
$cStats = db_fetch(
    "SELECT
        COUNT(*)                                    AS total,
        SUM(status = 'open')                        AS open,
        SUM(status = 'in_progress')                 AS in_progress,
        SUM(status = 'resolved' OR status='closed') AS resolved
     FROM complaints WHERE user_id = ?",
    [$uid]
);

// Booking counts
$bStats = db_fetch(
    "SELECT
        COUNT(*)                        AS total,
        SUM(status = 'pending')         AS pending,
        SUM(status = 'approved')        AS approved,
        SUM(status = 'rejected')        AS rejected
     FROM bookings WHERE user_id = ?",
    [$uid]
);

// Recent complaints (last 5)
$recentComplaints = db_fetch_all(
    "SELECT c.*, cc.name AS category_name, cc.icon AS cat_icon, cc.color AS cat_color
     FROM complaints c
     JOIN complaint_categories cc ON c.category_id = cc.id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC LIMIT 5",
    [$uid]
);

// Recent bookings (last 3)
$recentBookings = db_fetch_all(
    "SELECT b.*, r.name AS resource_name, r.type AS resource_type
     FROM bookings b
     JOIN resources r ON b.resource_id = r.id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC LIMIT 3",
    [$uid]
);

// Active announcements
$announcements = db_fetch_all(
    "SELECT a.*, u.name AS author_name
     FROM announcements a
     JOIN users u ON a.author_id = u.id
     WHERE a.is_active = 1
       AND (a.expires_at IS NULL OR a.expires_at > NOW())
     ORDER BY a.created_at DESC LIMIT 3"
);

// Recent notifications (last 5)
$notifications = db_fetch_all(
    "SELECT * FROM notifications WHERE user_id = ?
     ORDER BY created_at DESC LIMIT 5",
    [$uid]
);

// Chart data: complaints per month (last 6 months)
$chartData = db_fetch_all(
    "SELECT DATE_FORMAT(created_at,'%b') AS month, COUNT(*) AS cnt
     FROM complaints
     WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY YEAR(created_at), MONTH(created_at)
     ORDER BY created_at ASC",
    [$uid]
);

$chartLabels = array_column($chartData, 'month');
$chartValues = array_column($chartData, 'cnt');

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title>Dashboard | Smart Campus</title>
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

      <!-- ── Welcome header ───────────────────────────────── -->
      <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
          <h1 class="page-title">
            Good <?= date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening') ?>,
            <?= e(explode(' ', current_user()['name'])[0]) ?> 👋
          </h1>
          <p class="page-subtitle">Here's what's happening with your campus activity today.</p>
        </div>
        <div class="d-flex gap-2">
          <a href="<?= BASE_URL ?>/student/new-complaint.php"
             class="btn btn-primary btn-sm px-3">
            <i class="bi bi-plus-circle me-1"></i>New Complaint
          </a>
          <a href="<?= BASE_URL ?>/student/book-resource.php"
             class="btn btn-outline-primary btn-sm px-3">
            <i class="bi bi-calendar-plus me-1"></i>Book Resource
          </a>
        </div>
      </div>

      <!-- ── Announcements banner ──────────────────────────── -->
      <?php foreach ($announcements as $ann): ?>
      <div class="alert alert-<?= e($ann['type']) ?> alert-dismissible d-flex align-items-start gap-2 mb-3 fade-in-up"
           style="border-radius:12px;font-size:.875rem;border:none;
                  box-shadow:0 2px 8px rgba(0,0,0,.07)">
        <i class="bi bi-megaphone-fill mt-1 flex-shrink-0"></i>
        <div>
          <strong><?= e($ann['title']) ?></strong> — <?= e(truncate($ann['content'], 150)) ?>
          <span class="ms-2" style="opacity:.6;font-size:.75rem"><?= time_ago($ann['created_at']) ?></span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endforeach; ?>

      <!-- ── Stat Cards ────────────────────────────────────── -->
      <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3 fade-in-up delay-1">
          <div class="stat-card stat-card-primary">
            <div class="stat-icon"><i class="bi bi-chat-left-text-fill"></i></div>
            <div class="stat-value"><?= (int)($cStats['total'] ?? 0) ?></div>
            <div class="stat-label">Total Complaints</div>
            <div class="stat-change">
              <i class="bi bi-arrow-up-short"></i>All time
            </div>
          </div>
        </div>

        <div class="col-6 col-xl-3 fade-in-up delay-2">
          <div class="stat-card stat-card-danger">
            <div class="stat-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
            <div class="stat-value"><?= (int)($cStats['open'] ?? 0) ?></div>
            <div class="stat-label">Open Complaints</div>
            <div class="stat-change">
              <i class="bi bi-clock"></i>Awaiting action
            </div>
          </div>
        </div>

        <div class="col-6 col-xl-3 fade-in-up delay-3">
          <div class="stat-card stat-card-success">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-value"><?= (int)($cStats['resolved'] ?? 0) ?></div>
            <div class="stat-label">Resolved</div>
            <div class="stat-change">
              <i class="bi bi-check2-all"></i>Closed tickets
            </div>
          </div>
        </div>

        <div class="col-6 col-xl-3 fade-in-up delay-4">
          <div class="stat-card stat-card-info">
            <div class="stat-icon"><i class="bi bi-calendar-check-fill"></i></div>
            <div class="stat-value"><?= (int)($bStats['approved'] ?? 0) ?></div>
            <div class="stat-label">Approved Bookings</div>
            <div class="stat-change">
              <i class="bi bi-buildings"></i><?= (int)($bStats['pending'] ?? 0) ?> pending
            </div>
          </div>
        </div>

      </div><!-- /stat cards -->

      <!-- ── Main Grid ─────────────────────────────────────── -->
      <div class="row g-4">

        <!-- Recent Complaints -->
        <div class="col-lg-8">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span><i class="bi bi-chat-left-text me-2 text-primary"></i>Recent Complaints</span>
              <a href="<?= BASE_URL ?>/student/complaints.php"
                 class="btn btn-sm btn-outline-primary" style="font-size:.75rem">View All</a>
            </div>
            <div class="card-body p-0">
              <?php if (empty($recentComplaints)): ?>
                <div class="text-center py-5" style="color:var(--text-light)">
                  <i class="bi bi-inbox" style="font-size:2.5rem;display:block;margin-bottom:.75rem"></i>
                  No complaints yet.
                  <br>
                  <a href="<?= BASE_URL ?>/student/new-complaint.php"
                     class="btn btn-primary btn-sm mt-3">
                    <i class="bi bi-plus-circle me-1"></i>Submit your first complaint
                  </a>
                </div>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table table-modern mb-0">
                    <thead>
                      <tr>
                        <th>Ticket</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Date</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($recentComplaints as $c): ?>
                      <tr style="cursor:pointer"
                          onclick="window.location='<?= BASE_URL ?>/student/complaint-detail.php?id=<?= $c['id'] ?>'">
                        <td>
                          <span style="font-family:var(--font-mono);font-size:.78rem;
                                       color:var(--primary);font-weight:600">
                            <?= e($c['ticket_no']) ?>
                          </span>
                        </td>
                        <td style="max-width:180px">
                          <div style="font-weight:600;font-size:.85rem"><?= e(truncate($c['title'], 35)) ?></div>
                        </td>
                        <td>
                          <span style="font-size:.78rem;color:<?= e($c['cat_color']) ?>">
                            <i class="bi <?= e($c['cat_icon']) ?> me-1"></i><?= e($c['category_name']) ?>
                          </span>
                        </td>
                        <td>
                          <span class="badge <?= priority_badge($c['priority']) ?>">
                            <?= label($c['priority']) ?>
                          </span>
                        </td>
                        <td>
                          <span class="badge <?= status_badge($c['status']) ?>">
                            <?= label($c['status']) ?>
                          </span>
                        </td>
                        <td style="font-size:.78rem;color:var(--text-muted)">
                          <?= time_ago($c['created_at']) ?>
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

        <!-- Right column -->
        <div class="col-lg-4 d-flex flex-column gap-4">

          <!-- Activity chart -->
          <div class="card">
            <div class="card-header">
              <i class="bi bi-bar-chart me-2 text-primary"></i>Complaint Activity
            </div>
            <div class="card-body">
              <canvas id="activityChart" height="160"></canvas>
              <?php if (empty($chartData)): ?>
                <p class="text-center text-muted mt-2" style="font-size:.8rem">
                  Submit complaints to see trends here.
                </p>
              <?php endif; ?>
            </div>
          </div>

          <!-- Recent bookings -->
          <div class="card flex-grow-1">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span><i class="bi bi-calendar-check me-2 text-primary"></i>Recent Bookings</span>
              <a href="<?= BASE_URL ?>/student/bookings.php"
                 class="btn btn-sm btn-outline-primary" style="font-size:.75rem">All</a>
            </div>
            <div class="card-body p-0">
              <?php if (empty($recentBookings)): ?>
                <div class="text-center py-4" style="color:var(--text-light);font-size:.85rem">
                  <i class="bi bi-calendar-x" style="font-size:2rem;display:block;margin-bottom:.5rem"></i>
                  No bookings yet.
                </div>
              <?php else: ?>
                <?php foreach ($recentBookings as $b): ?>
                <div class="d-flex align-items-start gap-3 p-3"
                     style="border-bottom:1px solid var(--border)">
                  <div style="width:38px;height:38px;border-radius:10px;flex-shrink:0;
                               background:linear-gradient(135deg,var(--primary),var(--secondary));
                               display:flex;align-items:center;justify-content:center;color:#fff;font-size:1rem">
                    <i class="bi bi-buildings"></i>
                  </div>
                  <div style="min-width:0;flex:1">
                    <div style="font-weight:600;font-size:.83rem"><?= e(truncate($b['resource_name'],28)) ?></div>
                    <div style="font-size:.75rem;color:var(--text-muted)">
                      <?= format_date($b['booking_date']) ?> &middot;
                      <?= date('h:i A', strtotime($b['start_time'])) ?>
                    </div>
                  </div>
                  <span class="badge <?= booking_badge($b['status']) ?>" style="font-size:.68rem;flex-shrink:0">
                    <?= label($b['status']) ?>
                  </span>
                </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

        </div>
      </div><!-- /main grid -->

      <!-- ── Notifications ─────────────────────────────────── -->
      <?php if (!empty($notifications)): ?>
      <div class="card mt-4">
        <div class="card-header d-flex align-items-center justify-content-between">
          <span><i class="bi bi-bell me-2 text-primary"></i>Recent Notifications</span>
          <a href="<?= BASE_URL ?>/student/notifications.php"
             class="btn btn-sm btn-outline-primary" style="font-size:.75rem">View All</a>
        </div>
        <div class="card-body p-0">
          <?php foreach ($notifications as $n): ?>
          <div class="d-flex align-items-start gap-3 p-3"
               style="border-bottom:1px solid var(--border);
                      <?= !$n['is_read'] ? 'background:rgba(79,70,229,.03)' : '' ?>">
            <div style="width:8px;height:8px;border-radius:50%;margin-top:6px;flex-shrink:0;
                         background:<?= $n['is_read'] ? 'var(--border)' : 'var(--primary)' ?>"></div>
            <div style="flex:1;min-width:0">
              <div style="font-weight:<?= $n['is_read'] ? '500' : '700' ?>;font-size:.85rem">
                <?= e($n['title']) ?>
              </div>
              <div style="font-size:.78rem;color:var(--text-muted)"><?= e(truncate($n['message'],80)) ?></div>
            </div>
            <div style="font-size:.72rem;color:var(--text-light);flex-shrink:0">
              <?= time_ago($n['created_at']) ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

    </div><!-- /page-content -->
  </div><!-- /main-content -->
</div><!-- /app-wrapper -->

<!-- Toast container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>
<?php $flash = get_flash(); if (!empty($flash)): ?>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  showToast(<?= json_encode($flash['message']) ?>,<?= json_encode($flash['type']) ?>);
});
</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
// ── Activity Chart ─────────────────────────────────────────
const labels = <?= json_encode($chartLabels ?: ['No data']) ?>;
const values = <?= json_encode($chartValues ?: [0]) ?>;

new Chart(document.getElementById('activityChart'), {
  type: 'bar',
  data: {
    labels,
    datasets: [{
      label: 'Complaints',
      data: values,
      backgroundColor: 'rgba(79,70,229,.15)',
      borderColor: 'rgba(79,70,229,.8)',
      borderWidth: 2,
      borderRadius: 6,
      borderSkipped: false,
    }]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { display: false },
      tooltip: {
        backgroundColor: '#1e1b4b',
        titleFont: { family: 'Plus Jakarta Sans', weight: '700' },
        bodyFont:  { family: 'Plus Jakarta Sans' },
        padding: 10, cornerRadius: 8,
      }
    },
    scales: {
      x: { grid: { display: false }, ticks: { font: { family: 'Plus Jakarta Sans', size: 11 } } },
      y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.04)' },
           ticks: { stepSize: 1, font: { family: 'Plus Jakarta Sans', size: 11 } } }
    }
  }
});

// ── Sidebar toggle (mobile) ──────────────────────────────
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
  document.getElementById('appSidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('open');
});
document.getElementById('sidebarOverlay')?.addEventListener('click', () => {
  document.getElementById('appSidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('open');
});
</script>
</body>
</html>
