<?php
/**
 * Smart Campus — My Complaints List
 * File: /student/complaints.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Complaint.php';

Auth::requireStudent();

$uid = current_user_id();

// ── Filters ───────────────────────────────────────────────────
$filters = [
    'user_id'     => $uid,
    'status'      => $_GET['status']      ?? '',
    'priority'    => $_GET['priority']    ?? '',
    'category_id' => sanitize_int($_GET['category_id'] ?? 0),
    'search'      => sanitize_string($_GET['search']   ?? ''),
];
// Remove empty filters
$filters = array_filter($filters, fn($v) => $v !== '' && $v !== 0);
$filters['user_id'] = $uid; // always keep

$total      = Complaint::count($filters);
$page       = max(1, (int)($_GET['page'] ?? 1));
$pag        = paginate($total, $page);
$complaints = Complaint::list($filters, $pag['per_page'], $pag['offset']);
$categories = Complaint::allCategories();

$pageTitle  = 'My Complaints';
$activePage = 'complaints';
$queryStr   = http_build_query(array_diff_key($_GET, ['page' => '']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>My Complaints | Smart Campus</title>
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

      <!-- Header -->
      <div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
          <h1 class="page-title"><i class="bi bi-chat-left-text me-2 text-primary"></i>My Complaints</h1>
          <p class="page-subtitle"><?= $total ?> complaint<?= $total != 1 ? 's' : '' ?> found</p>
        </div>
        <a href="<?= BASE_URL ?>/student/new-complaint.php" class="btn btn-primary">
          <i class="bi bi-plus-circle me-2"></i>New Complaint
        </a>
      </div>

      <!-- Filters -->
      <div class="card mb-4">
        <div class="card-body">
          <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-4 col-md-3">
              <label class="form-label" style="font-size:.78rem">Search</label>
              <div style="position:relative">
                <i class="bi bi-search" style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2;font-size:.875rem"></i>
                <input type="text" name="search" class="form-control form-control-sm"
                       style="padding-left:2.25rem" placeholder="Title or ticket…"
                       value="<?= e($_GET['search'] ?? '') ?>"/>
              </div>
            </div>
            <div class="col-sm-4 col-md-2">
              <label class="form-label" style="font-size:.78rem">Status</label>
              <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <?php foreach (['open','in_progress','resolved','closed','rejected'] as $s): ?>
                <option value="<?= $s ?>" <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>>
                  <?= label($s) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-4 col-md-2">
              <label class="form-label" style="font-size:.78rem">Priority</label>
              <select name="priority" class="form-select form-select-sm">
                <option value="">All Priority</option>
                <?php foreach (['low','medium','high','critical'] as $p): ?>
                <option value="<?= $p ?>" <?= ($_GET['priority'] ?? '') === $p ? 'selected' : '' ?>>
                  <?= label($p) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-6 col-md-3">
              <label class="form-label" style="font-size:.78rem">Category</label>
              <select name="category_id" class="form-select form-select-sm">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"
                  <?= (int)($_GET['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-6 col-md-2 d-flex gap-2">
              <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                <i class="bi bi-funnel me-1"></i>Filter
              </button>
              <a href="<?= BASE_URL ?>/student/complaints.php"
                 class="btn btn-outline-secondary btn-sm" title="Clear filters">
                <i class="bi bi-x-lg"></i>
              </a>
            </div>
          </form>
        </div>
      </div>

      <!-- Table -->
      <div class="card">
        <?php if (empty($complaints)): ?>
          <div class="card-body text-center py-5" style="color:var(--text-light)">
            <i class="bi bi-inbox" style="font-size:3rem;display:block;margin-bottom:.75rem"></i>
            <div style="font-weight:600;font-size:1rem;margin-bottom:.35rem">No complaints found</div>
            <div style="font-size:.875rem">
              <?= !empty($queryStr) ? 'Try adjusting your filters.' : 'You haven\'t submitted any complaints yet.' ?>
            </div>
            <?php if (empty($queryStr)): ?>
            <a href="<?= BASE_URL ?>/student/new-complaint.php" class="btn btn-primary btn-sm mt-3">
              <i class="bi bi-plus-circle me-1"></i>Submit your first complaint
            </a>
            <?php endif; ?>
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
                  <th>Submitted</th>
                  <th style="width:60px"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($complaints as $c): ?>
                <tr>
                  <td>
                    <span style="font-family:var(--font-mono);font-size:.78rem;color:var(--primary);font-weight:600">
                      <?= e($c['ticket_no']) ?>
                    </span>
                  </td>
                  <td style="max-width:200px">
                    <div style="font-weight:600;font-size:.875rem"><?= e(truncate($c['title'], 40)) ?></div>
                    <?php if ($c['location']): ?>
                    <div style="font-size:.73rem;color:var(--text-muted)">
                      <i class="bi bi-geo-alt me-1"></i><?= e(truncate($c['location'], 30)) ?>
                    </div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span style="font-size:.8rem;color:<?= e($c['cat_color']) ?>">
                      <i class="bi <?= e($c['cat_icon']) ?> me-1"></i><?= e($c['category_name']) ?>
                    </span>
                  </td>
                  <td><span class="badge <?= priority_badge($c['priority']) ?>"><?= label($c['priority']) ?></span></td>
                  <td><span class="badge <?= status_badge($c['status']) ?>"><?= label($c['status']) ?></span></td>
                  <td style="font-size:.78rem;color:var(--text-muted)"><?= time_ago($c['created_at']) ?></td>
                  <td>
                    <a href="<?= BASE_URL ?>/student/complaint-detail.php?id=<?= $c['id'] ?>"
                       class="btn btn-sm btn-outline-primary" style="font-size:.75rem;border-radius:8px"
                       title="View details">
                      <i class="bi bi-eye"></i>
                    </a>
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
              Showing <?= $pag['offset'] + 1 ?>–<?= min($pag['offset'] + $pag['per_page'], $total) ?>
              of <?= $total ?>
            </span>
            <nav>
              <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $pag['page'] <= 1 ? 'disabled' : '' ?>">
                  <a class="page-link" href="?<?= $queryStr ?>&page=<?= $pag['page'] - 1 ?>">
                    <i class="bi bi-chevron-left"></i>
                  </a>
                </li>
                <?php for ($i = max(1, $pag['page']-2); $i <= min($pag['total_pages'], $pag['page']+2); $i++): ?>
                <li class="page-item <?= $i === $pag['page'] ? 'active' : '' ?>">
                  <a class="page-link" href="?<?= $queryStr ?>&page=<?= $i ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= $pag['page'] >= $pag['total_pages'] ? 'disabled' : '' ?>">
                  <a class="page-link" href="?<?= $queryStr ?>&page=<?= $pag['page'] + 1 ?>">
                    <i class="bi bi-chevron-right"></i>
                  </a>
                </li>
              </ul>
            </nav>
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
