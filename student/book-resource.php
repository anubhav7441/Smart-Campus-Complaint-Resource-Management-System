<?php
/**
 * Smart Campus — Browse Resources
 * File: /student/book-resource.php
 *
 * Step 1: Student browses all available resources.
 * Clicking a resource opens the booking form.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Booking.php';

Auth::requireStudent();

// Filters
$typeFilter   = sanitize_string($_GET['type']   ?? '');
$searchFilter = sanitize_string($_GET['search'] ?? '');

$where  = ['is_available = 1'];
$params = [];
if ($typeFilter) { $where[] = 'type = ?'; $params[] = $typeFilter; }
if ($searchFilter) {
    $where[]  = '(name LIKE ? OR location LIKE ?)';
    $like     = '%'.$searchFilter.'%';
    $params[] = $like; $params[] = $like;
}

$resources = db_fetch_all(
    "SELECT * FROM resources WHERE " . implode(' AND ', $where) . " ORDER BY type, name",
    $params
);

$types = db_fetch_all("SELECT DISTINCT type FROM resources WHERE is_available=1 ORDER BY type");

$typeIcons = [
    'lab'             => ['icon'=>'bi-pc-display',       'color'=>'#4f46e5', 'label'=>'Lab'],
    'classroom'       => ['icon'=>'bi-easel',            'color'=>'#0ea5e9', 'label'=>'Classroom'],
    'seminar_hall'    => ['icon'=>'bi-people',           'color'=>'#10b981', 'label'=>'Seminar Hall'],
    'sports_facility' => ['icon'=>'bi-trophy',           'color'=>'#f59e0b', 'label'=>'Sports'],
    'equipment'       => ['icon'=>'bi-tools',            'color'=>'#ef4444', 'label'=>'Equipment'],
    'other'           => ['icon'=>'bi-building',         'color'=>'#6b7280', 'label'=>'Other'],
];

$pageTitle  = 'Book a Resource';
$activePage = 'book_resource';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Book a Resource | Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    .resource-card {
      border-radius: var(--radius);
      border: 1px solid var(--border);
      background: rgba(255,255,255,.8);
      backdrop-filter: blur(8px);
      overflow: hidden;
      transition: transform .2s, box-shadow .2s;
      cursor: pointer;
      text-decoration: none;
      display: block;
      color: inherit;
    }
    .resource-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg);
      color: inherit;
    }
    .resource-card .rc-header {
      height: 110px;
      display: flex; align-items: center; justify-content: center;
      font-size: 2.75rem;
      position: relative;
      overflow: hidden;
    }
    .resource-card .rc-header::after {
      content: '';
      position: absolute; inset: 0;
      background: inherit;
      opacity: .08;
    }
    .resource-card .rc-body { padding: 1rem 1.125rem; }
    .resource-card .rc-name {
      font-weight: 700; font-size: .925rem;
      margin-bottom: .25rem; color: var(--text-primary);
    }
    .resource-card .rc-loc {
      font-size: .78rem; color: var(--text-muted);
      margin-bottom: .625rem;
    }
    .resource-card .rc-footer {
      display: flex; align-items: center; justify-content: space-between;
      padding: .625rem 1.125rem;
      border-top: 1px solid var(--border);
      background: rgba(0,0,0,.015);
    }
    .amenity-pill {
      display: inline-block;
      font-size: .67rem; font-weight: 600;
      padding: .2em .55em;
      border-radius: 5px;
      background: rgba(79,70,229,.08);
      color: var(--primary);
      margin: .15rem .1rem;
    }
    .type-pill {
      display: inline-flex; align-items: center; gap: .35rem;
      padding: .35rem .875rem; border-radius: 20px; cursor: pointer;
      border: 2px solid var(--border); font-size: .8rem; font-weight: 600;
      color: var(--text-muted); background: rgba(255,255,255,.7);
      transition: all .2s; text-decoration: none;
    }
    .type-pill:hover, .type-pill.active {
      border-color: var(--primary);
      background: rgba(79,70,229,.08);
      color: var(--primary);
    }
  </style>
</head>
<body data-logged-in="1">
<div class="app-wrapper">
  <?php include ROOT_PATH . '/templates/sidebar_student.php'; ?>
  <div class="main-content">
    <?php include ROOT_PATH . '/templates/topnav.php'; ?>
    <div class="page-content">

      <div class="page-header">
        <h1 class="page-title"><i class="bi bi-calendar-plus me-2 text-primary"></i>Book a Resource</h1>
        <p class="page-subtitle">Choose from <?= count($resources) ?> available campus resources.</p>
      </div>

      <!-- Search + type filter -->
      <div class="card mb-4">
        <div class="card-body">
          <form method="GET" class="row g-2 align-items-center">
            <div class="col-sm-6 col-md-5">
              <div style="position:relative">
                <i class="bi bi-search" style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2;font-size:.875rem"></i>
                <input type="text" name="search" class="form-control form-control-sm"
                       style="padding-left:2.25rem"
                       placeholder="Search by name or location…"
                       value="<?= e($searchFilter) ?>"/>
              </div>
            </div>
            <div class="col-sm-4 col-md-3">
              <select name="type" class="form-select form-select-sm">
                <option value="">All Types</option>
                <?php foreach ($types as $t): ?>
                <option value="<?= e($t['type']) ?>" <?= $typeFilter===$t['type']?'selected':'' ?>>
                  <?= e(label($t['type'])) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-auto d-flex gap-2">
              <button type="submit" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-funnel me-1"></i>Filter
              </button>
              <a href="<?= BASE_URL ?>/student/book-resource.php"
                 class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
          </form>
        </div>
      </div>

      <!-- Type quick-filter pills -->
      <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="<?= BASE_URL ?>/student/book-resource.php"
           class="type-pill <?= !$typeFilter ? 'active' : '' ?>">
          <i class="bi bi-grid-3x3-gap"></i> All
        </a>
        <?php foreach ($typeIcons as $tKey => $ti): ?>
        <a href="?type=<?= $tKey ?>"
           class="type-pill <?= $typeFilter===$tKey ? 'active' : '' ?>">
          <i class="bi <?= $ti['icon'] ?>"></i> <?= $ti['label'] ?>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- Resource grid -->
      <?php if (empty($resources)): ?>
      <div class="text-center py-5" style="color:var(--text-light)">
        <i class="bi bi-building-x" style="font-size:3rem;display:block;margin-bottom:.75rem"></i>
        <div style="font-weight:600;font-size:1rem">No resources found</div>
        <div style="font-size:.875rem">Try adjusting your search or filter.</div>
      </div>
      <?php else: ?>
      <div class="row g-3">
        <?php foreach ($resources as $r):
          $ti       = $typeIcons[$r['type']] ?? $typeIcons['other'];
          $amenities= $r['amenities'] ? json_decode($r['amenities'], true) : [];
        ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 fade-in-up">
          <a href="<?= BASE_URL ?>/student/booking-form.php?resource_id=<?= $r['id'] ?>"
             class="resource-card h-100">

            <!-- Header with icon -->
            <div class="rc-header"
                 style="background:<?= $ti['color'] ?>20">
              <i class="bi <?= $ti['icon'] ?>"
                 style="color:<?= $ti['color'] ?>;position:relative;z-index:1"></i>
            </div>

            <div class="rc-body">
              <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                <div class="rc-name"><?= e($r['name']) ?></div>
                <span class="badge" style="font-size:.65rem;background:<?= $ti['color'] ?>20;color:<?= $ti['color'] ?>;flex-shrink:0">
                  <?= e(label($r['type'])) ?>
                </span>
              </div>
              <div class="rc-loc">
                <i class="bi bi-geo-alt me-1"></i><?= e($r['location'] ?? 'Campus') ?>
              </div>

              <!-- Amenities -->
              <?php if (!empty($amenities)): ?>
              <div>
                <?php foreach (array_slice($amenities, 0, 4) as $am): ?>
                <span class="amenity-pill"><?= e($am) ?></span>
                <?php endforeach; ?>
                <?php if (count($amenities) > 4): ?>
                <span class="amenity-pill">+<?= count($amenities)-4 ?> more</span>
                <?php endif; ?>
              </div>
              <?php endif; ?>
            </div>

            <div class="rc-footer">
              <div style="font-size:.78rem;color:var(--text-muted)">
                <?php if ($r['capacity']): ?>
                <i class="bi bi-people me-1"></i><?= $r['capacity'] ?> seats
                <?php endif; ?>
              </div>
              <div style="font-size:.78rem;font-weight:600;color:var(--primary)">
                <?= $r['requires_approval'] ? '<i class="bi bi-shield-check me-1"></i>Needs approval' : '<i class="bi bi-lightning me-1"></i>Instant booking' ?>
              </div>
            </div>

          </a>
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
