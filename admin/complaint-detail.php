<?php
/**
 * Smart Campus — Admin Complaint Detail
 * File: /admin/complaint-detail.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Complaint.php';

Auth::requireStaff();

$id        = sanitize_int($_GET['id'] ?? 0);
$complaint = $id ? Complaint::findById($id) : null;
if (!$complaint) { flash('danger','Complaint not found.'); redirect('/admin/complaints.php'); }

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    // Update status
    if ($action === 'update_status') {
        $status  = $_POST['status']  ?? '';
        $remarks = sanitize_string($_POST['remarks'] ?? '');
        $allowed = ['open','in_progress','resolved','closed','rejected'];
        if (in_array($status, $allowed)) {
            Complaint::updateStatus($id, $status, $remarks);
            create_notification($complaint['user_id'],
                "Complaint {$complaint['ticket_no']} Updated",
                "Your complaint status changed to: " . label($status) .
                ($remarks ? " — {$remarks}" : ''),
                'complaint', $id);
            // Email notification
            require_once INCLUDES_PATH . '/email_triggers.php';
            EmailTriggers::onStatusUpdate($id);
            log_activity('complaint_status_updated',
                "#{$id} status → {$status}", current_user_id());
            flash('success', 'Status updated to ' . label($status) . '.');
        }
        redirect("/admin/complaint-detail.php?id={$id}");
    }

    // Assign to staff
    if ($action === 'assign') {
        $staffId = sanitize_int($_POST['staff_id'] ?? 0);
        if ($staffId) {
            Complaint::assign($id, $staffId);
            $staff = db_fetch("SELECT name FROM users WHERE id=?", [$staffId]);
            create_notification($complaint['user_id'],
                "Complaint {$complaint['ticket_no']} Assigned",
                "Your complaint has been assigned to {$staff['name']}.",
                'complaint', $id);
            create_notification($staffId,
                "Complaint Assigned to You — {$complaint['ticket_no']}",
                "You have been assigned complaint: {$complaint['title']}",
                'complaint', $id);
            log_activity('complaint_assigned',
                "#{$id} assigned to staff #{$staffId}", current_user_id());
            flash('success', "Assigned to {$staff['name']}.");
        }
        redirect("/admin/complaint-detail.php?id={$id}");
    }

    // Add comment
    if ($action === 'add_comment') {
        $comment  = sanitize_string($_POST['comment'] ?? '');
        $internal = !empty($_POST['is_internal']);
        if (strlen($comment) > 1) {
            Complaint::addComment($id, current_user_id(), $comment, $internal);
            if (!$internal) {
                create_notification($complaint['user_id'],
                    "New Reply — {$complaint['ticket_no']}",
                    "Staff replied to your complaint.",
                    'complaint', $id);
            }
        }
        redirect("/admin/complaint-detail.php?id={$id}");
    }
}

// Refresh after any updates
$complaint = Complaint::findById($id);
$comments  = Complaint::getComments($id);
$staffList = db_fetch_all(
    "SELECT id, name, role FROM users WHERE role IN ('staff','admin') AND is_active=1 ORDER BY name"
);

$pageTitle  = 'Complaint: ' . $complaint['ticket_no'];
$activePage = 'complaints';
$statusOrder = ['open','in_progress','resolved','closed'];
$currentIdx  = array_search($complaint['status'], $statusOrder);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title><?= e($pageTitle) ?> | Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    .tl-track{display:flex;align-items:center}
    .tl-step{display:flex;flex-direction:column;align-items:center;flex:1;position:relative}
    .tl-step:not(:last-child)::after{content:'';position:absolute;top:18px;left:50%;width:100%;height:2px;background:var(--border);z-index:0}
    .tl-step.done::after,.tl-step.active::after{background:var(--success)}
    .tl-dot{width:36px;height:36px;border-radius:50%;border:2px solid var(--border);background:#fff;
      display:flex;align-items:center;justify-content:center;font-size:.9rem;position:relative;z-index:1;color:var(--text-light)}
    .tl-step.done .tl-dot{border-color:var(--success);background:var(--success);color:#fff}
    .tl-step.active .tl-dot{border-color:var(--primary);background:var(--primary);color:#fff;box-shadow:0 0 0 4px rgba(79,70,229,.2)}
    .tl-label{font-size:.7rem;font-weight:600;margin-top:.4rem;color:var(--text-muted);text-align:center}
    .tl-step.active .tl-label{color:var(--primary)}
    .tl-step.done  .tl-label{color:var(--success)}
    .comment-bubble{background:rgba(255,255,255,.8);border:1px solid var(--border);border-radius:12px;padding:1rem 1.125rem;margin-bottom:.875rem}
    .comment-bubble.staff-b{background:rgba(79,70,229,.04);border-color:rgba(79,70,229,.15)}
    .comment-bubble.internal-b{background:rgba(245,158,11,.04);border-color:rgba(245,158,11,.2)}
    .avatar-xs{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;color:#fff;flex-shrink:0}
  </style>
</head>
<body data-logged-in="1">
<div class="app-wrapper">
  <?php include ROOT_PATH . '/templates/sidebar_admin.php'; ?>
  <div class="main-content">
    <?php include ROOT_PATH . '/templates/topnav.php'; ?>
    <div class="page-content">

      <div class="mb-3">
        <a href="<?= BASE_URL ?>/admin/complaints.php"
           style="font-size:.85rem;color:var(--primary);font-weight:600;text-decoration:none">
          <i class="bi bi-arrow-left me-1"></i>Back to Complaints
        </a>
      </div>

      <!-- Title bar -->
      <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
          <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
            <span style="font-family:var(--font-mono);font-size:.9rem;color:var(--primary);font-weight:700">
              <?= e($complaint['ticket_no']) ?>
            </span>
            <span class="badge <?= status_badge($complaint['status'])   ?>"><?= label($complaint['status'])   ?></span>
            <span class="badge <?= priority_badge($complaint['priority'])?>"><?= label($complaint['priority']) ?></span>
          </div>
          <h1 class="page-title"><?= e($complaint['title']) ?></h1>
          <p class="page-subtitle">
            By <strong><?= e($complaint['student_name']) ?></strong>
            (<?= e($complaint['student_id'] ?? 'N/A') ?>) &middot;
            <?= format_date($complaint['created_at'], DATETIME_FORMAT) ?>
          </p>
        </div>
      </div>

      <div class="row g-4">

        <!-- LEFT: content + comments -->
        <div class="col-lg-8">

          <!-- Timeline -->
          <?php if ($complaint['status'] !== 'rejected'): ?>
          <div class="card mb-4">
            <div class="card-body pb-2">
              <div class="tl-track">
                <?php
                $steps = [
                  ['open','bi-circle','Open'],
                  ['in_progress','bi-arrow-repeat','In Progress'],
                  ['resolved','bi-check-circle','Resolved'],
                  ['closed','bi-lock','Closed'],
                ];
                foreach ($steps as $idx => [$key,$icon,$lbl]):
                  $cls = $idx < $currentIdx ? 'done' : ($idx === $currentIdx ? 'active' : '');
                ?>
                <div class="tl-step <?= $cls ?>">
                  <div class="tl-dot"><i class="bi <?= $icon ?>"></i></div>
                  <div class="tl-label"><?= $lbl ?></div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <!-- Description -->
          <div class="card mb-4">
            <div class="card-header"><i class="bi bi-file-text me-2 text-primary"></i>Description</div>
            <div class="card-body" style="font-size:.9rem;line-height:1.8">
              <?= nl2br(e($complaint['description'])) ?>
            </div>
            <?php if ($complaint['attachment']): ?>
            <div class="card-footer d-flex align-items-center gap-2">
              <i class="bi bi-paperclip text-primary"></i>
              <a href="<?= UPLOADS_URL.'/'.$complaint['attachment'] ?>" target="_blank"
                 class="btn btn-sm btn-outline-primary">
                <i class="bi bi-download me-1"></i>View Attachment
              </a>
            </div>
            <?php endif; ?>
          </div>

          <!-- Comments -->
          <div class="card">
            <div class="card-header">
              <i class="bi bi-chat-dots me-2 text-primary"></i>Comments (<?= count($comments) ?>)
            </div>
            <div class="card-body">
              <?php if (empty($comments)): ?>
              <div class="text-center py-3" style="color:var(--text-light);font-size:.875rem">No comments yet.</div>
              <?php endif; ?>
              <?php foreach ($comments as $cm):
                $isStaff = in_array($cm['author_role'], ['staff','admin']);
                $isMe    = (int)$cm['user_id'] === current_user_id();
                $bClass  = $cm['is_internal'] ? 'internal-b' : ($isStaff ? 'staff-b' : '');
                $bg      = $isStaff ? 'linear-gradient(135deg,var(--primary),var(--secondary))' : 'linear-gradient(135deg,#64748b,#94a3b8)';
              ?>
              <div class="comment-bubble <?= $bClass ?>">
                <div class="d-flex align-items-start gap-2 mb-2">
                  <div class="avatar-xs" style="background:<?= $bg ?>">
                    <?= e(User::initials($cm['author_name'])) ?>
                  </div>
                  <div>
                    <div style="font-size:.82rem;font-weight:700">
                      <?= e($cm['author_name']) ?>
                      <?php if ($isStaff): ?><span class="badge bg-primary ms-1" style="font-size:.63rem">Staff</span><?php endif; ?>
                      <?php if ($cm['is_internal']): ?><span class="badge bg-warning text-dark ms-1" style="font-size:.63rem">Internal</span><?php endif; ?>
                      <?php if ($isMe): ?><span class="badge bg-secondary ms-1" style="font-size:.63rem">You</span><?php endif; ?>
                    </div>
                    <div style="font-size:.72rem;color:var(--text-light)"><?= format_date($cm['created_at'], DATETIME_FORMAT) ?></div>
                  </div>
                </div>
                <div style="font-size:.875rem;line-height:1.7;padding-left:40px">
                  <?= nl2br(e($cm['comment'])) ?>
                </div>
              </div>
              <?php endforeach; ?>

              <!-- Add comment -->
              <?php if (!in_array($complaint['status'], ['closed','rejected'])): ?>
              <hr style="border-color:var(--border)"/>
              <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_comment"/>
                <div class="mb-2">
                  <textarea name="comment" class="form-control" rows="3"
                            placeholder="Reply to student or add internal note…" required></textarea>
                </div>
                <div class="d-flex align-items-center justify-content-between">
                  <div class="d-flex align-items-center gap-2">
                    <input type="checkbox" name="is_internal" id="internalChk" class="form-check-input mt-0"/>
                    <label for="internalChk" style="font-size:.8rem;color:var(--text-muted)">
                      Internal note (hidden from student)
                    </label>
                  </div>
                  <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="bi bi-send me-1"></i>Post
                  </button>
                </div>
              </form>
              <?php endif; ?>
            </div>
          </div>

        </div>

        <!-- RIGHT: actions panel -->
        <div class="col-lg-4">

          <!-- Update Status -->
          <div class="card mb-4">
            <div class="card-header"><i class="bi bi-sliders me-2 text-primary"></i>Update Status</div>
            <div class="card-body">
              <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_status"/>
                <div class="mb-3">
                  <label class="form-label">New Status</label>
                  <select name="status" class="form-select">
                    <?php foreach (['open','in_progress','resolved','closed','rejected'] as $s): ?>
                    <option value="<?= $s ?>" <?= $complaint['status']===$s?'selected':'' ?>>
                      <?= label($s) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Remarks <span class="text-muted fw-normal">(optional)</span></label>
                  <textarea name="remarks" class="form-control" rows="2"
                            placeholder="Reason or resolution note…"><?= e($complaint['admin_remarks'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="bi bi-check-lg me-1"></i>Update Status
                </button>
              </form>
            </div>
          </div>

          <!-- Assign Staff -->
          <div class="card mb-4">
            <div class="card-header"><i class="bi bi-person-badge me-2 text-primary"></i>Assign to Staff</div>
            <div class="card-body">
              <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="assign"/>
                <div class="mb-3">
                  <select name="staff_id" class="form-select">
                    <option value="">— Select staff member —</option>
                    <?php foreach ($staffList as $s): ?>
                    <option value="<?= $s['id'] ?>"
                      <?= (int)$complaint['assigned_to']===(int)$s['id']?'selected':'' ?>>
                      <?= e($s['name']) ?> (<?= e($s['role']) ?>)
                    </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <button type="submit" class="btn btn-outline-primary w-100">
                  <i class="bi bi-person-check me-1"></i>Assign
                </button>
              </form>
            </div>
          </div>

          <!-- Meta info -->
          <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-2 text-primary"></i>Details</div>
            <div class="card-body p-0">
              <?php $rows = [
                ['bi-tag',          'Category',   '<span style="color:'.$complaint['cat_color'].'"><i class="bi '.$complaint['cat_icon'].' me-1"></i>'.e($complaint['category_name']).'</span>'],
                ['bi-flag',         'Priority',   '<span class="badge '.priority_badge($complaint['priority']).'">'.label($complaint['priority']).'</span>'],
                ['bi-geo-alt',      'Location',   e($complaint['location'] ?: '—')],
                ['bi-person',       'Student',    e($complaint['student_name'])],
                ['bi-envelope',     'Email',      e($complaint['student_email'])],
                ['bi-person-badge', 'Assigned to',e($complaint['assigned_name'] ?: 'Unassigned')],
                ['bi-calendar3',    'Created',    format_date($complaint['created_at'],DATETIME_FORMAT)],
                ['bi-arrow-clockwise','Updated',  format_date($complaint['updated_at'],DATETIME_FORMAT)],
              ];
              if ($complaint['resolved_at'])
                $rows[] = ['bi-check2-all','Resolved',format_date($complaint['resolved_at'],DATETIME_FORMAT)];
              ?>
              <?php foreach ($rows as $r): ?>
              <div class="d-flex align-items-start gap-3 px-3 py-2" style="border-bottom:1px solid var(--border)">
                <i class="bi <?= $r[0] ?>" style="color:var(--primary-light);margin-top:2px;font-size:.875rem;flex-shrink:0"></i>
                <div>
                  <div style="font-size:.7rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.04em"><?= $r[1] ?></div>
                  <div style="font-size:.83rem;margin-top:.1rem"><?= $r[2] ?></div>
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
