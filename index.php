<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

function ringkas(PDO $pdo, string $dari, string $sampai): array {
    $st = $pdo->prepare('SELECT COALESCE(SUM(liter_terjual),0) liter, COALESCE(SUM(tera_liter),0) tera,
        COALESCE(SUM(total_seharusnya),0) seharusnya, COALESCE(SUM(uang_masuk),0) uang,
        COALESCE(SUM(selisih),0) selisih, COUNT(*) n
        FROM shift_log WHERE tanggal BETWEEN ? AND ?');
    $st->execute([$dari, $sampai]);
    return $st->fetch();
}

$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('monday this week'));
$monthStart = date('Y-m-01');

$periods = [
    'Hari Ini'   => ringkas($pdo, $today, $today),
    'Minggu Ini' => ringkas($pdo, $weekStart, $today),
    'Bulan Ini'  => ringkas($pdo, $monthStart, $today),
];

// Grafik 14 hari terakhir
$from = date('Y-m-d', strtotime('-13 days'));
$st = $pdo->prepare('SELECT tanggal, SUM(uang_masuk) uang FROM shift_log WHERE tanggal BETWEEN ? AND ? GROUP BY tanggal');
$st->execute([$from, $today]);
$byDay = array_column($st->fetchAll(), 'uang', 'tanggal');
$chart = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chart[] = ['label' => date('d/m', strtotime($d)), 'val' => (float)($byDay[$d] ?? 0)];
}
$max = max(1, max(array_column($chart, 'val')));

$latest = $pdo->query('SELECT s.*, b.nama AS bbm_nama FROM shift_log s JOIN bbm b ON b.id=s.bbm_id
                       ORDER BY s.tanggal DESC, s.id DESC LIMIT 6')->fetchAll();

$title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Dashboard</h1>
<p class="muted">Halo, <?= e(user()['nama']) ?>. Ringkasan penjualan Pertashop per <?= e(date('d/m/Y')) ?>.</p>

<div class="stats">
<?php foreach ($periods as $label => $p): ?>
  <div class="card stat">
    <h3><?= e($label) ?></h3>
    <div class="big"><?= rupiah($p['uang']) ?></div>
    <div class="muted">uang masuk &middot; <?= (int)$p['n'] ?> shift</div>
    <dl>
      <dt>Liter terjual</dt><dd><?= liter($p['liter']) ?></dd>
      <dt>Total Tera</dt><dd><?= liter($p['tera']) ?></dd>
      <dt>Seharusnya</dt><dd><?= rupiah($p['seharusnya']) ?></dd>
      <dt>Selisih</dt><dd class="<?= abs($p['selisih']) > 0.5 ? 'neg' : 'pos' ?>"><?= rupiah($p['selisih']) ?></dd>
    </dl>
  </div>
<?php endforeach; ?>
</div>

<div class="card">
  <h2>Uang Masuk 14 Hari Terakhir</h2>
  <div class="bars">
    <?php foreach ($chart as $c): ?>
      <div class="bar-col" title="<?= e($c['label']) ?>: <?= e(rupiah($c['val'])) ?>">
        <div class="bar" style="height: <?= round($c['val'] / $max * 100) ?>%"></div>
        <span><?= e($c['label']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <h2>Transaksi Terbaru</h2>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Tanggal</th><th>Shift</th><th>BBM</th><th>Petugas</th><th class="num">Terjual</th><th class="num">Uang Masuk</th><th class="num">Selisih</th></tr></thead>
    <tbody>
    <?php foreach ($latest as $r): ?>
      <tr>
        <td><?= e(date('d/m/Y', strtotime($r['tanggal']))) ?></td>
        <td><?= e($r['shift']) ?></td>
        <td><?= e($r['bbm_nama']) ?></td>
        <td><?= e($r['petugas']) ?></td>
        <td class="num"><?= liter($r['liter_terjual']) ?></td>
        <td class="num"><?= rupiah($r['uang_masuk']) ?></td>
        <td class="num <?= abs($r['selisih']) > 0.5 ? 'neg' : '' ?>"><?= rupiah($r['selisih']) ?></td>
      </tr>
    <?php endforeach; if (!$latest): ?>
      <tr><td colspan="7" class="muted">Belum ada transaksi. <a href="shift.php">Input shift pertama</a>.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
