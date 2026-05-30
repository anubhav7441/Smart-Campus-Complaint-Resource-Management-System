<?php
/**
 * Smart Campus — New Complaint Form
 * File: /student/new-complaint.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once INCLUDES_PATH . '/auth.php';
require_once ROOT_PATH . '/modules/User.php';
require_once ROOT_PATH . '/modules/Complaint.php';

Auth::requireStudent();
$errors     = [];
$categories = Complaint::allCategories();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $title      = sanitize_string($_POST['title']       ?? '');
    $categoryId = sanitize_int($_POST['category_id']    ?? 0);
    $priority   = $_POST['priority']                    ?? 'medium';
    $desc       = sanitize_string($_POST['description'] ?? '');
    $location   = sanitize_string($_POST['location']    ?? '');
    $attachment = null;

    if (strlen($title) < 5)   $errors[] = 'Title must be at least 5 characters.';
    if (!$categoryId)         $errors[] = 'Please select a category.';
    if (strlen($desc) < 10)   $errors[] = 'Description must be at least 10 characters.';
    if (!in_array($priority,['low','medium','high','critical'])) $priority = 'medium';

    if (!empty($_FILES['attachment']['name'])) {
        $chk = validate_upload($_FILES['attachment'], ALLOWED_UPLOAD_TYPES);
        if (!$chk['ok']) { $errors[] = $chk['message']; }
        else {
            $path = move_upload($_FILES['attachment'], 'complaints');
            if ($path) $attachment = $path;
            else $errors[] = 'Could not save file. Check uploads/complaints/ is writable.';
        }
    }

    if (empty($errors)) {
        $id = Complaint::create([
            'user_id'=>current_user_id(),'category_id'=>$categoryId,
            'title'=>$title,'description'=>$desc,
            'priority'=>$priority,'location'=>$location,'attachment'=>$attachment,
        ]);
        $c      = Complaint::findById($id);
        $ticket = $c['ticket_no'] ?? "CMP-{$id}";
        create_notification(current_user_id(),"Complaint Submitted — {$ticket}",
            "Your complaint '{$title}' has been received and is under review.",'complaint',$id);
        $admins = db_fetch_all("SELECT id FROM users WHERE role IN ('admin','staff') AND is_active=1");
        foreach ($admins as $adm)
            create_notification($adm['id'],"New Complaint: {$ticket}",
                "A new {$priority}-priority complaint: {$title}",'complaint',$id);
        log_activity('complaint_created',"Complaint {$ticket} submitted",current_user_id());
        // Fire email notifications (non-blocking — errors are logged, not shown)
        require_once ROOT_PATH . '/includes/email_triggers.php';
        EmailTriggers::onComplaintSubmit($id);
        flash('success',"Complaint submitted! Ticket: <strong>{$ticket}</strong>");
        redirect('/student/complaint-detail.php?id='.$id);
    }
}
$pageTitle='New Complaint'; $activePage='new_complaint';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= csrf_token() ?>"/>
  <title>New Complaint | Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    .category-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.75rem}
    .cat-opt{display:none}
    .cat-lbl{display:flex;flex-direction:column;align-items:center;gap:.5rem;padding:.875rem .5rem;
      border-radius:12px;cursor:pointer;border:2px solid var(--border);background:rgba(255,255,255,.6);
      transition:all .2s;text-align:center;font-size:.78rem;font-weight:600;color:var(--text-muted)}
    .cat-lbl .ci{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;
      justify-content:center;font-size:1.25rem;background:rgba(100,116,139,.1);transition:all .2s}
    .cat-opt:checked+.cat-lbl{border-color:var(--primary);background:rgba(79,70,229,.06);color:var(--primary)}
    .cat-opt:checked+.cat-lbl .ci{background:var(--primary);color:#fff}
    .prio-tabs{display:flex;gap:.5rem}
    .po{display:none}
    .pl{flex:1;padding:.5rem;text-align:center;border-radius:8px;cursor:pointer;
      border:2px solid var(--border);font-size:.78rem;font-weight:700;transition:all .2s;color:var(--text-muted)}
    .po[value="low"]:checked+.pl{border-color:#06b6d4;background:rgba(6,182,212,.08);color:#06b6d4}
    .po[value="medium"]:checked+.pl{border-color:#4f46e5;background:rgba(79,70,229,.08);color:#4f46e5}
    .po[value="high"]:checked+.pl{border-color:#f59e0b;background:rgba(245,158,11,.08);color:#f59e0b}
    .po[value="critical"]:checked+.pl{border-color:#ef4444;background:rgba(239,68,68,.08);color:#ef4444}
    .drop-zone{border:2px dashed var(--border);border-radius:12px;padding:2rem 1rem;text-align:center;
      cursor:pointer;transition:all .2s;background:rgba(255,255,255,.5)}
    .drop-zone:hover,.drop-zone.drag-over{border-color:var(--primary);background:rgba(79,70,229,.04)}
  </style>
</head>
<body data-logged-in="1">
<div class="app-wrapper">
  <?php include ROOT_PATH.'/templates/sidebar_student.php'; ?>
  <div class="main-content">
    <?php include ROOT_PATH.'/templates/topnav.php'; ?>
    <div class="page-content">
      <div class="page-header">
        <h1 class="page-title"><i class="bi bi-plus-circle me-2 text-primary"></i>Submit New Complaint</h1>
        <p class="page-subtitle">Fill in the details below. We'll notify you of every update.</p>
      </div>

      <?php if(!empty($errors)): ?>
      <div class="alert alert-danger mb-3" style="border-radius:12px;font-size:.875rem">
        <strong><i class="bi bi-exclamation-circle me-1"></i>Please fix:</strong>
        <ul class="mb-0 mt-1 ps-3"><?php foreach($errors as $e): ?><li><?=e($e)?></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" id="cForm">
        <?= csrf_field() ?>
        <div class="row g-4">
          <!-- LEFT -->
          <div class="col-lg-8">
            <div class="card mb-4">
              <div class="card-header"><i class="bi bi-type me-2 text-primary"></i>Complaint Details</div>
              <div class="card-body">
                <div class="mb-3">
                  <label class="form-label">Title <span class="text-danger">*</span></label>
                  <input type="text" name="title" class="form-control"
                         placeholder="Brief title of your issue"
                         value="<?=e($_POST['title']??'')?>" maxlength="255" required/>
                </div>
                <div class="mb-3">
                  <label class="form-label">Location <span class="text-muted fw-normal">(optional)</span></label>
                  <div style="position:relative">
                    <i class="bi bi-geo-alt" style="position:absolute;left:.875rem;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2"></i>
                    <input type="text" name="location" class="form-control" style="padding-left:2.75rem"
                           placeholder="e.g. Block A, Room 204" value="<?=e($_POST['location']??'')?>"/>
                  </div>
                </div>
                <div>
                  <label class="form-label d-flex justify-content-between">
                    Description <span class="text-danger">*</span>
                    <span id="cc" style="font-size:.75rem;color:var(--text-muted)">0 / 2000</span>
                  </label>
                  <textarea name="description" id="dArea" class="form-control" rows="6"
                            maxlength="2000" required
                            placeholder="Describe the issue in detail — what happened, when, and how it affects you..."
                            oninput="document.getElementById('cc').textContent=this.value.length+' / 2000'"
                            ><?=e($_POST['description']??'')?></textarea>
                </div>
              </div>
            </div>

            <div class="card mb-4">
              <div class="card-header"><i class="bi bi-tag me-2 text-primary"></i>Category <span class="text-danger">*</span></div>
              <div class="card-body">
                <div class="category-grid">
                  <?php foreach($categories as $cat): ?>
                  <div>
                    <input type="radio" name="category_id" id="cat<?=$cat['id']?>"
                           class="cat-opt" value="<?=$cat['id']?>"
                           <?=(int)($_POST['category_id']??0)===(int)$cat['id']?'checked':''?>/>
                    <label for="cat<?=$cat['id']?>" class="cat-lbl">
                      <div class="ci" style="color:<?=e($cat['color'])?>"><i class="bi <?=e($cat['icon'])?>"></i></div>
                      <?=e($cat['name'])?>
                    </label>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><i class="bi bi-paperclip me-2 text-primary"></i>Attachment <span class="text-muted fw-normal" style="font-size:.8rem">(optional — max 5 MB)</span></div>
              <div class="card-body">
                <div class="drop-zone" id="dz" onclick="document.getElementById('aInput').click()">
                  <div id="dtxt">
                    <i class="bi bi-cloud-upload" style="font-size:2rem;color:var(--primary-light);display:block;margin-bottom:.5rem"></i>
                    <div style="font-weight:600;font-size:.9rem">Drop file here or click to browse</div>
                    <div style="font-size:.78rem;color:var(--text-muted);margin-top:.25rem">JPG, PNG, PDF, DOC, DOCX — max 5 MB</div>
                  </div>
                  <div id="dprev" style="display:none"></div>
                </div>
                <input type="file" name="attachment" id="aInput" style="display:none"
                       accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx" onchange="showPrev(this)"/>
              </div>
            </div>
          </div>

          <!-- RIGHT -->
          <div class="col-lg-4">
            <div class="card mb-4">
              <div class="card-header"><i class="bi bi-flag me-2 text-primary"></i>Priority Level</div>
              <div class="card-body">
                <div class="prio-tabs">
                  <?php $sel=$_POST['priority']??'medium';
                  foreach(['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'] as $v=>$l): ?>
                  <input type="radio" name="priority" id="p_<?=$v?>" class="po" value="<?=$v?>" <?=$sel===$v?'checked':''?>/>
                  <label for="p_<?=$v?>" class="pl"><?=$l?></label>
                  <?php endforeach; ?>
                </div>
                <div class="mt-3" style="font-size:.78rem;color:var(--text-muted);line-height:1.8">
                  <div><span class="badge bg-info text-dark me-1">Low</span> Minor inconvenience</div>
                  <div><span class="badge bg-primary me-1">Medium</span> Affects daily routine</div>
                  <div><span class="badge bg-warning text-dark me-1">High</span> Significant disruption</div>
                  <div><span class="badge bg-danger me-1">Critical</span> Safety / emergency</div>
                </div>
              </div>
            </div>

            <div class="card mb-4" style="background:linear-gradient(135deg,rgba(79,70,229,.06),rgba(14,165,233,.04))">
              <div class="card-body">
                <div style="font-weight:700;font-size:.875rem;margin-bottom:.75rem;color:var(--primary)">
                  <i class="bi bi-lightbulb me-2"></i>Tips for a faster response
                </div>
                <ul style="font-size:.8rem;color:var(--text-muted);padding-left:1.25rem;margin:0;line-height:2">
                  <li>Be specific about the location</li>
                  <li>Include date &amp; time of issue</li>
                  <li>Attach a photo if possible</li>
                  <li>Select the correct category</li>
                  <li>Set priority honestly</li>
                </ul>
              </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 mb-2" style="font-size:.9375rem">
              <i class="bi bi-send me-2"></i>Submit Complaint
            </button>
            <a href="<?=BASE_URL?>/student/complaints.php"
               class="btn btn-outline-secondary w-100 py-2" style="font-size:.875rem">Cancel</a>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
const dz=document.getElementById('dz');
['dragenter','dragover'].forEach(e=>dz.addEventListener(e,ev=>{ev.preventDefault();dz.classList.add('drag-over')}));
['dragleave','drop'].forEach(e=>dz.addEventListener(e,ev=>{ev.preventDefault();dz.classList.remove('drag-over')}));
dz.addEventListener('drop',ev=>{
  const f=ev.dataTransfer.files[0];
  if(f){const dt=new DataTransfer();dt.items.add(f);
    document.getElementById('aInput').files=dt.files;showPrev(document.getElementById('aInput'));}
});
function showPrev(input){
  if(!input.files?.[0])return;
  const f=input.files[0],isImg=f.type.startsWith('image/');
  document.getElementById('dtxt').style.display='none';
  const p=document.getElementById('dprev');p.style.display='block';
  if(isImg){const r=new FileReader();
    r.onload=e=>{p.innerHTML=`<img src="${e.target.result}" style="max-height:120px;border-radius:8px;margin-bottom:.5rem"/><div style="font-size:.8rem;font-weight:600">${f.name}</div><div style="font-size:.73rem;color:var(--text-muted)">${(f.size/1024).toFixed(1)} KB</div><button type="button" onclick="clearF()" class="btn btn-sm btn-outline-danger mt-2">Remove</button>`};
    r.readAsDataURL(f);
  }else{
    p.innerHTML=`<i class="bi bi-file-earmark-text" style="font-size:2.5rem;color:var(--primary-light)"></i><div style="font-size:.8rem;font-weight:600;margin-top:.5rem">${f.name}</div><div style="font-size:.73rem;color:var(--text-muted)">${(f.size/1024).toFixed(1)} KB</div><button type="button" onclick="clearF()" class="btn btn-sm btn-outline-danger mt-2">Remove</button>`;
  }
}
function clearF(){
  document.getElementById('aInput').value='';
  document.getElementById('dtxt').style.display='block';
  document.getElementById('dprev').style.display='none';
}
const da=document.getElementById('dArea');
if(da)document.getElementById('cc').textContent=da.value.length+' / 2000';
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
