<?php
require_once __DIR__ . '/auth.php';
$page = basename($_SERVER['PHP_SELF']);
$flash = flash();
function nav_link(string $file, string $label, string $page): string {
    $cls = $page === $file ? ' class="active"' : '';
    return '<a href="' . $file . '"' . $cls . '>' . $label . '</a>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Dashboard') ?> - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
  <button class="menu-btn" id="menuBtn" aria-label="Menu">&#9776;</button>
  <div class="brand">&#9981; <?= e(APP_NAME) ?></div>
  <div class="who"><?= e(user()['nama']) ?> <span class="badge"><?= e(user()['role']) ?></span></div>
</header>
<div class="layout">
  <nav class="sidebar" id="sidebar">
    <?= nav_link('index.php', 'Dashboard', $page) ?>
    <?= nav_link('shift.php', 'Transaksi Shift', $page) ?>
    <?= nav_link('laporan.php', 'Laporan', $page) ?>
    <?php if (is_direktur()): ?>
      <div class="nav-sep">Direktur</div>
      <?= nav_link('bbm.php', 'Data BBM &amp; Tera', $page) ?>
      <?= nav_link('users.php', 'Kelola Pengguna', $page) ?>
    <?php endif; ?>
    <div class="nav-sep"></div>
    <a href="logout.php">Keluar</a>
  </nav>
  <main class="content">
    <?php if ($flash): ?>
      <div class="alert <?= $flash[1] === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($flash[0]) ?></div>
    <?php endif; ?>
