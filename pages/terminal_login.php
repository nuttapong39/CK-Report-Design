<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_terminal.php';

if (ck_terminal_authed()) {
    header('Location: terminal.php');
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = (string)($_POST['password'] ?? '');
    if (ck_terminal_login($pass)) {
        header('Location: terminal.php');
        exit;
    }
    $err = 'รหัสผ่านไม่ถูกต้อง';
}

$APP = ck_app_config();
?><!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SQL Terminal · Login | <?= ck_e($APP['app_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined">
<style>
  body { font-family: 'Kanit', sans-serif; background: #0f172a; color: #e2e8f0; }
  .login-box {
    max-width: 420px; width: 100%;
    background: #1e293b; border: 1px solid #334155;
    border-radius: 16px; padding: 32px;
    box-shadow: 0 20px 60px rgba(0,0,0,.5);
  }
  .login-icon {
    width: 64px; height: 64px; border-radius: 16px;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    display: grid; place-items: center;
    margin: 0 auto 16px; color: #fff;
    font-family: 'Material Symbols Outlined'; font-size: 2rem;
  }
  .form-control { background: #0f172a; color: #f1f5f9; border-color: #334155; }
  .form-control:focus { background: #0f172a; color: #f1f5f9; border-color: #7c3aed; box-shadow: 0 0 0 .2rem rgba(124,58,237,.25); }
  .btn-primary { background: linear-gradient(135deg,#4f46e5,#7c3aed); border: none; }
  .btn-primary:hover { filter: brightness(1.1); }
</style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
  <div class="login-box">
    <div class="login-icon">terminal</div>
    <h4 class="text-center mb-1">SQL Terminal</h4>
    <p class="text-center text-secondary small mb-4">
      <?= ck_e($APP['app_name']) ?> · Developer Access
    </p>

    <?php if ($err): ?>
      <div class="alert alert-danger py-2 small">
        <span class="material-symbols-outlined align-middle">error</span> <?= ck_e($err) ?>
      </div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <div class="mb-3">
        <label class="form-label small">รหัสผ่าน</label>
        <input type="password" class="form-control form-control-lg"
               name="password" required autofocus placeholder="••••••••">
      </div>
      <button class="btn btn-primary w-100 btn-lg" type="submit">
        <span class="material-symbols-outlined align-middle me-1">login</span>เข้าใช้งาน
      </button>
    </form>

    <div class="text-center mt-4">
      <a href="../index.php" class="text-secondary small text-decoration-none">
        ← กลับหน้าหลัก
      </a>
    </div>
  </div>
</body>
</html>
