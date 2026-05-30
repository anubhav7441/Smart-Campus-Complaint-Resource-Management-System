<?php
/**
 * Smart Campus — Complaint Detail
 * File: /student/complaint-detail.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Complaint.php';

Auth::requireLogin();

$id        = sanitize_int($_GET['id'] ?? 0);
$complaint = $id ? Complaint::findById($id) : null;

if (!$complaint || !Complaint::canView($complaint)) {
    flash('danger', 'Complaint not found or access denied.');
    redirect(is_staff() ? '/admin/complaints.php' : '/student/complaints.php');
}

// ── Add comment ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_comment') {
    csrf_verify();
    $comment  = sanitize_string($_POST['comment'] ?? '');
    $internal = is_staff() && !empty($_POST['is_internal']);

    if (strlen($comment) < 2) {
        flash('danger', 'Comment cannot be empty.');
    } else {
        Complaint::addComment($id, current_user_id(), $comment, $internal);

        // Notify the other party
        if (is_staff()) {
            create_notification($complaint['user_id'],
                "New reply on {$complaint['ticket_no']}",
                "Staff replied to your complaint: {$complaint['title']}",
                'complaint', $id);
        } else {
            if ($complaint['assigned_to']) {
                create_notification($complaint['assigned_to'],
                    "Student replied — {$complaint['ticket_no']}",
                    "{$complaint['student_name']} added a comment.",
                    'complaint', $id);
            }
        }
        flash('success', 'Comment added.');
    }
    redirect('/student/complaint-detail.php?id=' . $id);
}

$comments  = Complaint::getComments($id);
$pageTitle = 'Complaint: ' . $complaint['ticket_no'];
$activePage= is_staff() ? '' : 'complaints';

// Status timeline steps
$timeline = [
    'open'        => ['Open',        'bi-circle',            '#ef4444'],
    'in_progress' => ['In Progress', 'bi-arrow-repeat',      '#f59e0b'],
    'resolved'    => ['Resolved',    'bi-check-circle',      '#10b981'],
    'closed'      => ['Closed',      'bi-lock',              '#6b7280'],
];
$statusOrder = ['open','in_progress','resolved','closed'];
$currentIdx  = array_search($complaint['status'], $statusOrder);
if ($complaint['status'] === 'rejected') $currentIdx = -1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title><?= e($pageTitle) ?> | Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    .timeline-track{display:flex;align-items:center;gap:0;margin:.5rem 0 1.5rem}
    .tl-step{display:flex;flex-direction:column;align-items:center;flex:1;position:relative}
    .tl-step:not(:last-child)::after{content:'';position:absolute;top:18px;left:50%;width:100%;height:2px;background:var(--border);z-index:0}
    .tl-step.done::after,.tl-step.active::after{background:var(--success)}
    .tl-dot{width:36px;height:36px;border-radius:50%;border:2px solid var(--border);
      background:#fff;display:flex;align-items:center;justify-content:center;
      font-size:.9rem;position:relative;z-index:1;transition:all .3s;color:var(--text-light)}
    .tl-step.done .tl-dot{border-color:var(--success);background:var(--success);color:#fff}
    .tl-step.active .tl-dot{border-color:var(--primary);background:var(--primary);color:#fff;
      box-shadow:0 0 0 4px rgba(79,70,229,.2)}
    .tl-label{font-size:.7rem;font-weight:600;margin-top:.4rem;color:var(--text-muted);text-align:center}
    .tl-step.active .tl-label{color:var(--primary)}
    .tl-step.done .tl-label{color:var(--success)}
    .comment-bubble{background:rgba(255,255,255,.8);border:1px solid var(--border);
      border-radius:12px;padding:1rem 1.125rem;margin-bottom:.875rem;transition:box-shadow .2s}
    .comment-bubble:hover{box-shadow:var(--shadow-sm)}
    .comment-bubble.staff-bubble{background:rgba(79,70,229,.04);border-color:rgba(79,70,229,.15)}
    .comment-bubble.internal-bubble{background:rgba(245,158,11,.05);border-color:rgba(245,158,11,.2)}
    .avatar-xs{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;
      justify-content:center;font-size:.75rem;font-weight:700;color:#fff;flex-shrink:0}
  </style>
</head>
<body data-logged-in="1">
<div class="app-wrapper">
  <?php if (is_student()): ?>
    <?php include ROOT_PATH . '/templates/sidebar_student.php'; ?>
  <?php else: ?>
    <?php include ROOT_PATH . '/templates/sidebar_admin.php'; ?>
  <?php endif; ?>

  <div class="main-content">
    <?php include ROOT_PATH . '/templates/topnav.php'; ?>

    <div class="page-content">

      <!-- Back + Header -->
      <div class="mb-3">
        <a href="<?= BASE_URL ?>/<?= is_staff() ? 'admin/complaints.php' : 'student/complaints.php' ?>"
           style="font-size:.85rem;color:var(--primary);font-weight:600;text-decoration:none">
          <i class="bi bi-arrow-left me-1"></i>Back to Complaints
        </a>
      </div>

      <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
          <div class="d-flex align-items-center gap-2 mb-1">
            <span style="font-family:var(--font-mono);font-size:.9rem;color:var(--primary);font-weight:700">
              <?= e($complaint['ticket_no']) ?>
            </span>
            <span class="badge <?= status_badge($complaint['status']) ?>"><?= label($complaint['status']) ?></span>
            <span class="badge <?= priority_badge($complaint['priority']) ?>"><?= label($complaint['priority']) ?></span>
          </div>
          <h1 class="page-title"><?= e($complaint['title']) ?></h1>
          <p class="page-subtitle">
            Submitted by <strong><?= e($complaint['student_name']) ?></strong>
            &middot; <?= format_date($complaint['created_at'], DATETIME_FORMAT) ?>
          </p>
        </div>
      </div>

      <div class="row g-4">

        <!-- Left: Details + Comments -->
        <div class="col-lg-8">

          <!-- Status timeline -->
          <?php if ($complaint['status'] !== 'rejected'): ?>
          <div class="card mb-4">
            <div class="card-body pb-2">
              <div class="timeline-track">
                <?php foreach ($statusOrder as $idx => $step):
                  $tl    = $timeline[$step];
                  $class = $idx < $currentIdx ? 'done' : ($idx === $currentIdx ? 'active' : '');
                ?>
                <div class="tl-step <?= $class ?>">
                  <div class="tl-dot"><i class="bi <?= $tl[1] ?>"></i></div>
                  <div class="tl-label"><?= $tl[0] ?></div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <?php else: ?>
          <div class="alert alert-danger mb-4" style="border-radius:12px;font-size:.875rem">
            <i class="bi bi-x-circle-fill me-2"></i>
            <strong>This complaint was rejected.</strong>
            <?php if ($complaint['admin_remarks']): ?>
              Reason: <?= e($complaint['admin_remarks']) ?>
            <?php endif; ?>
          </div>
          <?php endif; ?>

          <!-- Description -->
          <div class="card mb-4">
            <div class="card-header"><i class="bi bi-file-text me-2 text-primary"></i>Description</div>
            <div class="card-body" style="font-size:.9rem;line-height:1.8;color:var(--text-primary)">
              <?= nl2br(e($complaint['description'])) ?>
            </div>
            <?php if ($complaint['admin_remarks'] && $complaint['status'] !== 'rejected'): ?>
            <div class="card-footer" style="background:rgba(16,185,129,.05);border-top:1px solid rgba(16,185,129,.15)">
              <div style="font-size:.8rem;font-weight:700;color:var(--success);margin-bottom:.25rem">
                <i class="bi bi-check-circle me-1"></i>Admin Remarks
              </div>
              <div style="font-size:.875rem"><?= e($complaint['admin_remarks']) ?></div>
            </div>
            <?php endif; ?>
          </div>

          <!-- Attachment -->
          <?php if ($complaint['attachment']): ?>
          <?php $ext = strtolower(pathinfo($complaint['attachment'], PATHINFO_EXTENSION)); ?>
          <div class="card mb-4">
            <div class="card-header"><i class="bi bi-paperclip me-2 text-primary"></i>Attachment</div>
            <div class="card-body">
              <?php if (in_array($ext, ['jpg','jpeg','png','gif','webp'])): ?>
              <a href="<?= UPLOADS_URL . '/' . e($complaint['attachment']) ?>" target="_blank">
                <img src="<?= UPLOADS_URL . '/' . e($complaint['attachment']) ?>"
                     style="max-width:100%;max-height:300px;border-radius:8px;border:1px solid var(--border)"/>
              </a>
              <?php else: ?>
              <a href="<?= UPLOADS_URL . '/' . e($complaint['attachment']) ?>"
                 class="btn btn-outline-primary btn-sm" target="_blank">
                <i class="bi bi-download me-1"></i>Download Attachment
              </a>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>

          <!-- Comments -->
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span><i class="bi bi-chat-dots me-2 text-primary"></i>Comments (<?= count($comments) ?>)</span>
            </div>
            <div class="card-body">
              <?php if (empty($comments)): ?>
              <div class="text-center py-3" style="color:var(--text-light);font-size:.875rem">
                <i class="bi bi-chat-square-dots" style="font-size:2rem;display:block;margin-bottom:.5rem"></i>
                No comments yet. Be the first to add one.
              </div>
              <?php else: ?>
              <?php foreach ($comments as $cm):
                $isStaff   = in_array($cm['author_role'], ['staff','admin']);
                $isMe      = (int)$cm['user_id'] === current_user_id();
                $bubbleClass = $cm['is_internal'] ? 'internal-bubble' : ($isStaff ? 'staff-bubble' : '');
                $bgColor   = $isStaff
                    ? 'linear-gradient(135deg,var(--primary),var(--secondary))'
                    : 'linear-gradient(135deg,#64748b,#94a3b8)';
              ?>
              <div class="comment-bubble <?= $bubbleClass ?>">
                <div class="d-flex align-items-start gap-2 mb-2">
                  <div class="avatar-xs" style="background:<?= $bgColor ?>">
                    <?= e(User::initials($cm['author_name'])) ?>
                  </div>
                  <div style="flex:1;min-width:0">
                    <div style="font-size:.82rem;font-weight:700">
                      <?= e($cm['author_name']) ?>
                      <?php if ($isStaff): ?>
                        <span class="badge bg-primary ms-1" style="font-size:.63rem">Staff</span>
                      <?php endif; ?>
                      <?php if ($cm['is_internal']): ?>
                        <span class="badge bg-warning text-dark ms-1" style="font-size:.63rem">Internal</span>
                      <?php endif; ?>
                      <?php if ($isMe): ?>
                        <span class="badge bg-secondary ms-1" style="font-size:.63rem">You</span>
                      <?php endif; ?>
                    </div>
                    <div style="font-size:.72rem;color:var(--text-light)">
                      <?= format_date($cm['created_at'], DATETIME_FORMAT) ?>
                    </div>
                  </div>
                </div>
                <div style="font-size:.875rem;line-height:1.7;padding-left:40px">
                  <?= nl2br(e($cm['comment'])) ?>
                </div>
              </div>
              <?php endforeach; ?>
              <?php endif; ?>

              <!-- Add comment form -->
              <?php if ($complaint['status'] !== 'closed' && $complaint['status'] !== 'rejected'): ?>
              <hr style="border-color:var(--border)"/>
              <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_comment"/>
                <div class="mb-2">
                  <textarea name="comment" class="form-control" rows="3"
                            placeholder="Add a comment or update…"
                            style="resize:vertical" required></textarea>
                </div>
                <?php if (is_staff()): ?>
                <div class="mb-2 d-flex align-items-center gap-2">
                  <input type="checkbox" name="is_internal" id="internalChk" class="form-check-input mt-0"/>
                  <label for="internalChk" style="font-size:.8rem;color:var(--text-muted)">
                    Internal note (only visible to staff)
                  </label>
                </div>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary btn-sm px-4">
                  <i class="bi bi-send me-1"></i>Post Comment
                </button>
              </form>
              <?php else: ?>
              <div class="text-center py-2" style="font-size:.82rem;color:var(--text-light)">
                This complaint is <?= $complaint['status'] ?>. Comments are disabled.
              </div>
              <?php endif; ?>
            </div>
          </div>

        </div>

        <!-- Right: Meta info -->
        <div class="col-lg-4">

          <div class="card mb-4">
            <div class="card-header"><i class="bi bi-info-circle me-2 text-primary"></i>Complaint Info</div>
            <div class="card-body p-0">
              <?php $rows = [
                ['icon'=>'bi-tag',           'label'=>'Category',  'value'=>'<span style="color:'.$complaint['cat_color'].'"><i class="bi '.$complaint['cat_icon'].' me-1"></i>'.e($complaint['category_name']).'</span>'],
                ['icon'=>'bi-flag',          'label'=>'Priority',  'value'=>'<span class="badge '.priority_badge($complaint['priority']).'">'.label($complaint['priority']).'</span>'],
                ['icon'=>'bi-circle-fill',   'label'=>'Status',    'value'=>'<span class="badge '.status_badge($complaint['status']).'">'.label($complaint['status']).'</span>'],
                ['icon'=>'bi-geo-alt',       'label'=>'Location',  'value'=>e($complaint['location'] ?: '—')],
                ['icon'=>'bi-person-circle', 'label'=>'Submitted by','value'=>e($complaint['student_name'])],
                ['icon'=>'bi-person-badge',  'label'=>'Assigned to','value'=>e($complaint['assigned_name'] ?: 'Unassigned')],
                ['icon'=>'bi-calendar3',     'label'=>'Created',   'value'=>format_date($complaint['created_at'],DATETIME_FORMAT)],
                ['icon'=>'bi-arrow-clockwise','label'=>'Updated',  'value'=>format_date($complaint['updated_at'],DATETIME_FORMAT)],
              ];
              if ($complaint['resolved_at'])
                $rows[] = ['icon'=>'bi-check2-all','label'=>'Resolved','value'=>format_date($complaint['resolved_at'],DATETIME_FORMAT)];
              ?>
              <?php foreach ($rows as $r): ?>
              <div class="d-flex align-items-start gap-3 px-3 py-2"
                   style="border-bottom:1px solid var(--border)">
                <i class="bi <?= $r['icon'] ?>"
                   style="color:var(--primary-light);margin-top:2px;font-size:.9rem;flex-shrink:0"></i>
                <div>
                  <div style="font-size:.72rem;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.04em">
                    <?= $r['label'] ?>
                  </div>
                  <div style="font-size:.85rem;margin-top:.1rem"><?= $r['value'] ?></div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

        </div>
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
