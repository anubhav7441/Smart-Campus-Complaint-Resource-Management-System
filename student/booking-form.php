<?php
/**
 * Smart Campus — Booking Form
 * File: /student/booking-form.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Booking.php';

Auth::requireStudent();

$resourceId = sanitize_int($_GET['resource_id'] ?? 0);
$resource   = $resourceId
    ? db_fetch("SELECT * FROM resources WHERE id=? AND is_available=1", [$resourceId])
    : null;

if (!$resource) {
    flash('danger', 'Resource not found or unavailable.');
    redirect('/student/book-resource.php');
}

$amenities = $resource['amenities'] ? json_decode($resource['amenities'], true) : [];
$errors    = [];
$minDate   = date('Y-m-d', strtotime('+1 day'));
$maxDate   = date('Y-m-d', strtotime('+' . get_setting('booking_advance_days', '30') . ' days'));

// ── Handle booking submission ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $title     = sanitize_string($_POST['title']       ?? '');
    $desc      = sanitize_string($_POST['description'] ?? '');
    $date      = $_POST['booking_date']                ?? '';
    $startTime = $_POST['start_time']                  ?? '';
    $endTime   = $_POST['end_time']                    ?? '';
    $attendees = sanitize_int($_POST['attendees']      ?? 0);

    // Validate
    if (strlen($title) < 3)           $errors[] = 'Purpose/title must be at least 3 characters.';
    if (!$date)                        $errors[] = 'Please select a booking date.';
    if ($date < $minDate)              $errors[] = 'Booking must be at least 1 day in advance.';
    if ($date > $maxDate)              $errors[] = 'Cannot book more than ' . get_setting('booking_advance_days','30') . ' days in advance.';
    if (!$startTime || !$endTime)      $errors[] = 'Please select start and end times.';
    if ($startTime && $endTime && $endTime <= $startTime)
                                       $errors[] = 'End time must be after start time.';
    if ($resource['capacity'] && $attendees > $resource['capacity'])
                                       $errors[] = "Exceeds resource capacity ({$resource['capacity']} seats).";

    // Conflict check
    if (empty($errors) && Booking::hasConflict($resourceId, $date, $startTime, $endTime)) {
        $errors[] = 'This time slot is already booked. Please choose a different time or date.';
    }

    if (empty($errors)) {
        $id  = Booking::create([
            'user_id'     => current_user_id(),
            'resource_id' => $resourceId,
            'title'       => $title,
            'description' => $desc,
            'date'        => $date,
            'start_time'  => $startTime,
            'end_time'    => $endTime,
            'attendees'   => $attendees ?: null,
        ]);

        $bk  = Booking::findById($id);
        $ref = $bk['booking_ref'] ?? "BK-{$id}";
        $statusMsg = $resource['requires_approval']
            ? "Your booking <strong>{$ref}</strong> is pending admin approval."
            : "Your booking <strong>{$ref}</strong> is confirmed!";

        // Auto-approve if no approval needed
        if (!$resource['requires_approval']) {
            Booking::updateStatus($id, 'approved', 'Auto-approved');
        }

        create_notification(current_user_id(), "Booking {$ref} Submitted",
            "Booking for {$resource['name']} on " . format_date($date) . " submitted.",
            'booking', $id);

        $admins = db_fetch_all("SELECT id FROM users WHERE role IN ('admin','staff') AND is_active=1");
        foreach ($admins as $adm)
            create_notification($adm['id'], "New Booking: {$ref}",
                current_user()['name'] . " booked {$resource['name']} for " . format_date($date),
                'booking', $id);

        log_activity('booking_created', "Booking {$ref} created", current_user_id());
        // Fire email notifications
        require_once ROOT_PATH . '/includes/email_triggers.php';
        EmailTriggers::onBookingSubmit($id);
        flash('success', $statusMsg);
        redirect('/student/bookings.php');
    }
}

$pageTitle  = 'Book: ' . $resource['name'];
$activePage = 'book_resource';

$typeIcons = [
    'lab'=>'bi-pc-display','classroom'=>'bi-easel','seminar_hall'=>'bi-people',
    'sports_facility'=>'bi-trophy','equipment'=>'bi-tools','other'=>'bi-building',
];
$typeIcon = $typeIcons[$resource['type']] ?? 'bi-building';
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
    .slot-taken{background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);
      border-radius:8px;padding:.4rem .75rem;font-size:.78rem;color:#dc2626;
      display:flex;align-items:center;gap:.4rem}
    .slot-free{background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.2);
      border-radius:8px;padding:.4rem .75rem;font-size:.78rem;color:#059669;
      display:flex;align-items:center;gap:.4rem}
    #slotsLoading{display:none}
    .time-row{display:flex;gap:.4rem;align-items:center;margin-bottom:.35rem;font-size:.8rem}
    .time-row .t-badge{padding:.2em .6em;border-radius:5px;font-weight:600;font-size:.73rem}
  </style>
</head>
<body data-logged-in="1">
<div class="app-wrapper">
  <?php include ROOT_PATH . '/templates/sidebar_student.php'; ?>
  <div class="main-content">
    <?php include ROOT_PATH . '/templates/topnav.php'; ?>
    <div class="page-content">

      <div class="mb-3">
        <a href="<?= BASE_URL ?>/student/book-resource.php"
           style="font-size:.85rem;color:var(--primary);font-weight:600;text-decoration:none">
          <i class="bi bi-arrow-left me-1"></i>Back to Resources
        </a>
      </div>

      <div class="page-header">
        <h1 class="page-title">
          <i class="bi <?= $typeIcon ?> me-2 text-primary"></i><?= e($resource['name']) ?>
        </h1>
        <p class="page-subtitle">
          <i class="bi bi-geo-alt me-1"></i><?= e($resource['location'] ?? '') ?>
          <?php if ($resource['capacity']): ?>
          &nbsp;&middot;&nbsp;<i class="bi bi-people me-1"></i>Capacity: <?= $resource['capacity'] ?>
          <?php endif; ?>
        </p>
      </div>

      <?php if (!empty($errors)): ?>
      <div class="alert alert-danger mb-3" style="border-radius:12px;font-size:.875rem">
        <strong><i class="bi bi-exclamation-circle me-1"></i>Please fix:</strong>
        <ul class="mb-0 mt-1 ps-3"><?php foreach($errors as $e): ?><li><?=e($e)?></li><?php endforeach;?></ul>
      </div>
      <?php endif; ?>

      <form method="POST" id="bookingForm">
        <?= csrf_field() ?>
        <div class="row g-4">

          <!-- LEFT: Booking form -->
          <div class="col-lg-7">
            <div class="card mb-4">
              <div class="card-header"><i class="bi bi-pencil-square me-2 text-primary"></i>Booking Details</div>
              <div class="card-body">
                <div class="mb-3">
                  <label class="form-label">Purpose / Event Title <span class="text-danger">*</span></label>
                  <input type="text" name="title" class="form-control"
                         placeholder="e.g. Project presentation practice"
                         value="<?= e($_POST['title'] ?? '') ?>" required/>
                </div>
                <div class="mb-3">
                  <label class="form-label">Description <span class="text-muted fw-normal">(optional)</span></label>
                  <textarea name="description" class="form-control" rows="3"
                            placeholder="Additional details about your booking…"><?= e($_POST['description'] ?? '') ?></textarea>
                </div>
                <?php if ($resource['capacity']): ?>
                <div class="mb-3">
                  <label class="form-label">Number of Attendees</label>
                  <input type="number" name="attendees" class="form-control"
                         min="1" max="<?= $resource['capacity'] ?>"
                         placeholder="Max: <?= $resource['capacity'] ?>"
                         value="<?= e($_POST['attendees'] ?? '') ?>"/>
                </div>
                <?php endif; ?>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><i class="bi bi-calendar3 me-2 text-primary"></i>Date &amp; Time</div>
              <div class="card-body">
                <div class="mb-3">
                  <label class="form-label">Booking Date <span class="text-danger">*</span></label>
                  <input type="date" name="booking_date" id="bookingDate" class="form-control"
                         min="<?= $minDate ?>" max="<?= $maxDate ?>"
                         value="<?= e($_POST['booking_date'] ?? '') ?>"
                         required onchange="loadSlots(this.value)"/>
                  <div class="form-text">Between tomorrow and <?= format_date($maxDate) ?></div>
                </div>

                <div class="row g-3 mb-3">
                  <div class="col-6">
                    <label class="form-label">Start Time <span class="text-danger">*</span></label>
                    <input type="time" name="start_time" id="startTime" class="form-control"
                           value="<?= e($_POST['start_time'] ?? '') ?>"
                           min="08:00" max="20:00" required
                           onchange="checkConflict()"/>
                  </div>
                  <div class="col-6">
                    <label class="form-label">End Time <span class="text-danger">*</span></label>
                    <input type="time" name="end_time" id="endTime" class="form-control"
                           value="<?= e($_POST['end_time'] ?? '') ?>"
                           min="08:00" max="21:00" required
                           onchange="checkConflict()"/>
                  </div>
                </div>

                <!-- Conflict indicator -->
                <div id="conflictMsg" style="display:none"></div>

                <!-- Existing slots for chosen date -->
                <div id="slotsWrap" style="display:none">
                  <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);margin-bottom:.5rem;text-transform:uppercase;letter-spacing:.05em">
                    <i class="bi bi-clock-history me-1"></i>Booked slots on this date
                  </div>
                  <div id="slotsList"></div>
                  <div id="slotsLoading" style="font-size:.78rem;color:var(--text-muted)">
                    <i class="bi bi-hourglass-split me-1"></i>Checking availability…
                  </div>
                  <div id="slotsEmpty" style="display:none;font-size:.78rem;color:var(--success)">
                    <i class="bi bi-check-circle me-1"></i>No bookings yet — all slots are free!
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- RIGHT: Resource info + submit -->
          <div class="col-lg-5">
            <div class="card mb-4">
              <div class="card-header"><i class="bi bi-info-circle me-2 text-primary"></i>Resource Details</div>
              <div class="card-body p-0">
                <?php $infoRows = [
                  ['bi-building',   'Type',     label($resource['type'])],
                  ['bi-geo-alt',    'Location', $resource['location'] ?? '—'],
                  ['bi-people',     'Capacity', $resource['capacity'] ? $resource['capacity'].' persons' : '—'],
                  ['bi-shield-check','Approval', $resource['requires_approval'] ? 'Admin approval required' : 'Instant booking'],
                ]; ?>
                <?php foreach ($infoRows as $ir): ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2" style="border-bottom:1px solid var(--border)">
                  <i class="bi <?= $ir[0] ?>" style="color:var(--primary-light);font-size:.9rem;flex-shrink:0"></i>
                  <div>
                    <div style="font-size:.7rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.04em"><?= $ir[1] ?></div>
                    <div style="font-size:.85rem"><?= e($ir[2]) ?></div>
                  </div>
                </div>
                <?php endforeach; ?>
                <?php if (!empty($amenities)): ?>
                <div class="px-3 py-2">
                  <div style="font-size:.7rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.4rem">Amenities</div>
                  <?php foreach ($amenities as $am): ?>
                  <span style="display:inline-block;font-size:.72rem;font-weight:600;
                               padding:.2em .6em;border-radius:5px;margin:.15rem .1rem;
                               background:rgba(79,70,229,.08);color:var(--primary)">
                    <?= e($am) ?>
                  </span>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if ($resource['description']): ?>
                <div class="px-3 py-2" style="font-size:.82rem;color:var(--text-muted)">
                  <?= e($resource['description']) ?>
                </div>
                <?php endif; ?>
              </div>
            </div>

            <?php if ($resource['requires_approval']): ?>
            <div class="alert alert-warning mb-4" style="border-radius:12px;font-size:.82rem;border:none">
              <i class="bi bi-shield-exclamation me-2"></i>
              <strong>Approval Required.</strong> Your booking will be reviewed by an admin before confirmation.
            </div>
            <?php else: ?>
            <div class="alert alert-success mb-4" style="border-radius:12px;font-size:.82rem;border:none">
              <i class="bi bi-lightning-charge me-2"></i>
              <strong>Instant Booking!</strong> This resource is confirmed immediately upon submission.
            </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary w-100 py-2 mb-2"
                    id="submitBtn" style="font-size:.9375rem">
              <i class="bi bi-calendar-check me-2"></i>Submit Booking Request
            </button>
            <a href="<?= BASE_URL ?>/student/book-resource.php"
               class="btn btn-outline-secondary w-100 py-2" style="font-size:.875rem">
              Cancel
            </a>
          </div>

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
const RESOURCE_ID = <?= $resourceId ?>;
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

// Load existing booked slots for the selected date via API
async function loadSlots(date) {
  if (!date) return;
  const wrap  = document.getElementById('slotsWrap');
  const list  = document.getElementById('slotsList');
  const empty = document.getElementById('slotsEmpty');
  const load  = document.getElementById('slotsLoading');
  wrap.style.display = 'block';
  list.innerHTML = ''; empty.style.display = 'none'; load.style.display = 'block';

  try {
    const r = await fetch(
      `<?= BASE_URL ?>/api/bookings.php?action=slots&resource_id=${RESOURCE_ID}&date=${date}`,
      { headers: { 'X-Requested-With': 'XMLHttpRequest' } }
    );
    const data = await r.json();
    load.style.display = 'none';

    if (!data.slots || data.slots.length === 0) {
      empty.style.display = 'block';
    } else {
      data.slots.forEach(s => {
        const cls = s.status === 'approved' ? 'bg-danger' : 'bg-warning text-dark';
        list.insertAdjacentHTML('beforeend',
          `<div class="time-row">
            <i class="bi bi-clock text-muted"></i>
            <strong>${s.start_time.slice(0,5)} – ${s.end_time.slice(0,5)}</strong>
            <span class="t-badge ${cls}">${s.status}</span>
            <span style="color:var(--text-muted)">${s.booked_by}</span>
          </div>`
        );
      });
    }
  } catch(_) { load.style.display = 'none'; }
  checkConflict();
}

// Live conflict check
async function checkConflict() {
  const date  = document.getElementById('bookingDate').value;
  const start = document.getElementById('startTime').value;
  const end   = document.getElementById('endTime').value;
  const msg   = document.getElementById('conflictMsg');
  const btn   = document.getElementById('submitBtn');
  if (!date || !start || !end || end <= start) { msg.style.display='none'; return; }

  try {
    const r = await fetch(
      `<?= BASE_URL ?>/api/bookings.php?action=check_conflict&resource_id=${RESOURCE_ID}&date=${date}&start=${start}&end=${end}`,
      { headers: { 'X-Requested-With': 'XMLHttpRequest' } }
    );
    const data = await r.json();
    msg.style.display = 'block';
    if (data.conflict) {
      msg.innerHTML = '<div class="slot-taken"><i class="bi bi-x-circle-fill"></i> This slot is already booked. Choose a different time.</div>';
      btn.disabled = true;
    } else {
      msg.innerHTML = '<div class="slot-free"><i class="bi bi-check-circle-fill"></i> Time slot is available!</div>';
      btn.disabled = false;
    }
  } catch(_) { msg.style.display='none'; }
}

// Init on page load if date already selected (e.g. after form re-submission)
document.addEventListener('DOMContentLoaded', () => {
  const d = document.getElementById('bookingDate').value;
  if (d) loadSlots(d);
});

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
