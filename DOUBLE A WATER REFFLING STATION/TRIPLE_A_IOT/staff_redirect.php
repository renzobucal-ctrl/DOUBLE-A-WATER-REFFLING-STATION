<?php
require_once __DIR__ . '/auth.php';
requireStaff();

$role = (string)($_SESSION['staff_role'] ?? '');
$dashboard = in_array($role, ['Delivery Rider', 'Partner Rider'], true)
    ? 'delivery.php'
    : 'staff.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex" />
  <title>Checking account | Triple A Water Station</title>
  <style>
    body { min-height:100vh; margin:0; display:grid; place-items:center; background:#f4f6fb; color:#1e293b; font-family:Arial,sans-serif; }
    main { padding:32px; text-align:center; }
    .spinner { width:38px; height:38px; margin:0 auto 18px; border:4px solid #dbeafe; border-top-color:#2563eb; border-radius:50%; animation:spin .8s linear infinite; }
    p { color:#64748b; }
    @keyframes spin { to { transform:rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { .spinner { animation:none; border-top-color:#2563eb; } }
  </style>
</head>
<body>
  <main>
    <div class="spinner" aria-hidden="true"></div>
    <h1>Checking your account</h1>
    <p role="status" aria-live="polite">Checking your role: <?= htmlspecialchars($role !== '' ? $role : 'Staff', ENT_QUOTES, 'UTF-8') ?>…</p>
    <p>If you are not redirected, <a href="<?= htmlspecialchars($dashboard, ENT_QUOTES, 'UTF-8') ?>">continue to your dashboard</a>.</p>
  </main>
  <script>
    window.setTimeout(function () {
      window.location.replace(<?= json_encode($dashboard, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
    }, 700);
  </script>
</body>
</html>
