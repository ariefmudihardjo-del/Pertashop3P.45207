<?php
require_once __DIR__ . '/includes/auth.php';
if (user()) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (attempt_login($u, $p)) redirect('index.php');
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
<form class="login-card" method="post" autocomplete="off">
  <div class="login-logo">&#9981;</div>
  <h1>Pertashop 3P.45207</h1>
  <p class="muted">Sistem Pembukuan Digital</p>
  <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>Username
    <input type="text" name="username" required autofocus>
  </label>
  <label>Password
    <input type="password" name="password" required>
  </label>
  <button class="btn btn-primary btn-block" type="submit">Masuk</button>
</form>
</body>
</html>
