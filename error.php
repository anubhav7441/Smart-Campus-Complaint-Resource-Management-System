<?php
/**
 * Smart Campus — Custom Error Page
 * File: /error.php
 */
$code = (int)($_GET['code'] ?? 404);
$http_codes = [
    403 => ['Forbidden',             'You don\'t have permission to access this page.', 'bi-shield-x'],
    404 => ['Page Not Found',        'The page you\'re looking for doesn\'t exist.',    'bi-compass'],
    500 => ['Internal Server Error', 'Something went wrong on our end. Please try again later.', 'bi-exclamation-octagon'],
];
$info = $http_codes[$code] ?? $http_codes[404];
http_response_code($code);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title><?= $code ?> — Smart Campus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    *{box-sizing:border-box}
    body{font-family:'Plus Jakarta Sans',sans-serif;background:#f0f2f8;
         display:flex;align-items:center;justify-content:center;
         min-height:100vh;margin:0;padding:1.5rem;
         background:radial-gradient(ellipse 80% 60% at 20% 10%,rgba(79,70,229,.1) 0%,transparent 60%),
                    radial-gradient(ellipse 60% 50% at 80% 80%,rgba(14,165,233,.08) 0%,transparent 60%),#f0f2f8}
    .err-card{background:rgba(255,255,255,.9);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.7);
              border-radius:20px;box-shadow:0 10px 40px rgba(79,70,229,.12);padding:3rem 2.5rem;
              text-align:center;max-width:480px;width:100%}
    .err-code{font-size:5rem;font-weight:800;
              background:linear-gradient(135deg,#4f46e5,#0ea5e9);
              -webkit-background-clip:text;-webkit-text-fill-color:transparent;
              background-clip:text;line-height:1;margin-bottom:.5rem}
    .err-icon{font-size:3rem;color:#4f46e5;opacity:.3;margin-bottom:1rem}
    .err-title{font-size:1.35rem;font-weight:700;color:#1e1b4b;margin-bottom:.5rem}
    .err-msg{color:#64748b;font-size:.9rem;line-height:1.7;margin-bottom:2rem}
    .btn-home{display:inline-flex;align-items:center;gap:.5rem;padding:.75rem 2rem;
              background:linear-gradient(135deg,#4f46e5,#3730a3);color:#fff;
              border-radius:12px;text-decoration:none;font-weight:700;font-size:.9rem;
              box-shadow:0 4px 14px rgba(79,70,229,.3);transition:all .2s}
    .btn-home:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(79,70,229,.4);color:#fff}
  </style>
</head>
<body>
  <div class="err-card">
    <div class="err-icon"><i class="bi <?= $info[2] ?>"></i></div>
    <div class="err-code"><?= $code ?></div>
    <div class="err-title"><?= $info[0] ?></div>
    <div class="err-msg"><?= $info[1] ?></div>
    <a href="/smart_campus/" class="btn-home">
      <i class="bi bi-house-door"></i> Back to Home
    </a>
    <?php if ($code !== 403): ?>
    <br/><br/>
    <a href="javascript:history.back()"
       style="font-size:.82rem;color:#94a3b8;text-decoration:none">
      ← Go back
    </a>
    <?php endif; ?>
  </div>
</body>
</html>
