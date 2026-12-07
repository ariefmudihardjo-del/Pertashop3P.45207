<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

// Endpoint JSON: meteran akhir terakhir untuk BBM tertentu (dipakai sebagai meteran awal)
if (isset($_GET['last_meter'])) {
    $st = $pdo->prepare('SELECT meteran_akhir FROM shift_log WHERE bbm_id=? ORDER BY tanggal DESC, id DESC LIMIT 1');
    $st->execute([(int)$_GET['last_meter']]);
    header('Content-Type: application/json');
    echo json_encode(['meter' => $st->fetchColumn() ?: null]);
    exit;
}

$bbmList = $pdo->query('SELECT * FROM bbm WHERE aktif=1 ORDER BY nama')->fetchAll();
$bbmMap = [];
foreach ($bbmList as $b) $bbmMap[$b['id']] = $b;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? 'save';

    if ($act === 'delete') {
        if (!is_direktur()) { flash('Hanya Direktur yang dapat menghapus transaksi.', 'err'); redirect('shift.php'); }
        $pdo->prepare('DELETE FROM shift_log WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('Transaksi dihapus.');
        redirect('shift.php');
    }

    $tanggal = $_POST['tanggal'] ?? '';
    $shift   = $_POST['shift'] ?? '';
    $bbmId   = (int)($_POST['bbm_id'] ?? 0);
    $petugas = trim($_POST['petugas'] ?? '');
    $awal    = (float)($_POST['meteran_awal'] ?? 0);
    $akhir   = (float)($_POST['meteran_akhir'] ?? 0);
    $tera    = (float)($_POST['tera_liter'] ?? 0);
    $uang    = (float)($_POST['uang_masuk'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');

    $err = null;
    $dt = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$dt || $dt->format('Y-m-d') !== $tanggal) $err = 'Tanggal tidak valid.';
    elseif (!in_array($shift, ['Pagi', 'Siang', 'Malam'], true)) $err = 'Shift tidak valid.';
    elseif (!isset($bbmMap[$bbmId])) $err = 'BBM tidak valid atau nonaktif.';
    elseif ($petugas === '') $err = 'Nama petugas wajib diisi.';
    elseif ($akhir < $awal) $err = 'Meteran akhir tidak boleh lebih kecil dari meteran awal.';
    elseif ($uang < 0) $err = 'Uang masuk tidak boleh negatif.';
    else {
        $b = $bbmMap[$bbmId];
        if ($tera < (float)$b['tera_min'] || $tera > (float)$b['tera_max']) {
            $err = 'Tera harus antara ' . (float)$b['tera_min'] . ' dan ' . (float)$b['tera_max'] . ' liter untuk ' . $b['nama'] . '.';
        } elseif (($akhir - $awal) < $tera) {
            $err = 'Liter pada meteran lebih kecil dari volume Tera.';
        }
    }

    if ($err) {
        flash($err, 'err');
        $_SESSION['old'] = $_POST;
        redirect('shift.php');
    }

    $harga   = (float)$bbmMap[$bbmId]['harga_per_liter'];
    $literM  = round($akhir - $awal, 2);
    $literT  = round($literM - $tera, 2);
    $total   = round($literT * $harga, 2);
    $selisih = round($uang - $total, 2);

    $pdo->prepare('INSERT INTO shift_log
        (tanggal, shift, bbm_id, petugas, meteran_awal, meteran_akhir, liter_meter, tera_liter, liter_terjual,
         harga_per_liter, total_seharusnya, uang_masuk, selisih, catatan, dibuat_oleh)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$tanggal, $shift, $bbmId, $petugas, $awal, $akhir, $literM, $tera, $literT,
                   $harga, $total, $uang, $selisih, $catatan ?: null, user()['id']]);

    if (abs($selisih) > 0.5) {
        flash('Transaksi tersimpan, tetapi ada selisih uang ' . rupiah($selisih) . ' dari yang seharusnya.', 'err');
    } else {
        flash('Transaksi shift tersimpan. Uang sesuai perhitungan.');
    }
    redirect('shift.php');
}

$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$st = $pdo->prepare('SELECT s.*, b.nama AS bbm_nama FROM shift_log s JOIN bbm b ON b.id=s.bbm_id
                     WHERE s.tanggal BETWEEN ? AND ? ORDER BY s.tanggal DESC, s.id DESC LIMIT 200');
$st->execute([$dari, $sampai]);
$rows = $st->fetchAll();

$title = 'Transaksi Shift';
require __DIR__ . '/includes/header.php';
?>
<h1>Transaksi Pergantian Shift</h1>
<p class="muted">Catat meteran awal &amp; akhir, Tera, dan uang tunai yang masuk saat pergantian shift.</p>

<div class="card">
  <h2>Input Shift Baru</h2>
  <?php if (!$bbmList): ?>
    <div class="alert alert-err">Belum ada BBM aktif. Direktur perlu menambahkan data BBM terlebih dahulu.</div>
  <?php else: ?>
  <form method="post" class="form-grid" id="shiftForm">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save">
    <label>Tanggal
      <input type="date" name="tanggal" required value="<?= e($old['tanggal'] ?? date('Y-m-d')) ?>">
    </label>
    <label>Shift
      <select name="shift">
        <?php foreach (['Pagi', 'Siang', 'Malam'] as $s): ?>
          <option <?= ($old['shift'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>BBM
      <select name="bbm_id" id="bbm_id">
        <?php foreach ($bbmList as $b): ?>
          <option value="<?= (int)$b['id'] ?>"
                  data-harga="<?= e($b['harga_per_liter']) ?>"
                  data-tmin="<?= e($b['tera_min']) ?>" data-tmax="<?= e($b['tera_max']) ?>"
                  <?= (int)($old['bbm_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>>
            <?= e($b['nama']) ?> (<?= rupiah($b['harga_per_liter']) ?>/L)
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Nama Petugas
      <input type="text" name="petugas" required value="<?= e($old['petugas'] ?? '') ?>">
    </label>
    <label>Meteran Awal
      <input type="number" name="meteran_awal" id="awal" step="0.01" min="0" required value="<?= e($old['meteran_awal'] ?? '') ?>">
      <small class="muted" id="awalHint"></small>
    </label>
    <label>Meteran Akhir
      <input type="number" name="meteran_akhir" id="akhir" step="0.01" min="0" required value="<?= e($old['meteran_akhir'] ?? '') ?>">
    </label>
    <label>Tera / Penguapan (L)
      <input type="number" name="tera_liter" id="tera" step="0.01" min="0" required value="<?= e($old['tera_liter'] ?? 10) ?>">
      <small class="muted" id="teraHint"></small>
    </label>
    <label>Uang Tunai Masuk (Rp)
      <input type="number" name="uang_masuk" id="uang" step="1" min="0" required value="<?= e($old['uang_masuk'] ?? '') ?>">
    </label>
    <label class="span-2">Catatan (opsional)
      <input type="text" name="catatan" maxlength="255" value="<?= e($old['catatan'] ?? '') ?>">
    </label>

    <div class="calc span-2" id="calc">
      <div><span>Liter di meteran</span><b id="cLiterM">0,00 L</b></div>
      <div><span>Liter terjual (dikurangi Tera)</span><b id="cLiterT">0,00 L</b></div>
      <div><span>Uang seharusnya</span><b id="cTotal">Rp 0</b></div>
      <div><span>Selisih</span><b id="cSelisih">Rp 0</b></div>
    </div>

    <div class="form-actions span-2">
      <button class="btn btn-primary" type="submit">Simpan Transaksi</button>
    </div>
  </form>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Riwayat Transaksi</h2>
  <form method="get" class="filter">
    <label>Dari <input type="date" name="dari" value="<?= e($dari) ?>"></label>
    <label>Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
    <button class="btn" type="submit">Tampilkan</button>
  </form>
  <div class="table-wrap">
  <table>
    <thead><tr>
      <th>Tanggal</th><th>Shift</th><th>BBM</th><th>Petugas</th>
      <th class="num">Awal</th><th class="num">Akhir</th><th class="num">Tera</th>
      <th class="num">Terjual</th><th class="num">Seharusnya</th><th class="num">Uang Masuk</th><th class="num">Selisih</th>
      <?php if (is_direktur()): ?><th></th><?php endif; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(date('d/m/Y', strtotime($r['tanggal']))) ?></td>
        <td><?= e($r['shift']) ?></td>
        <td><?= e($r['bbm_nama']) ?></td>
        <td><?= e($r['petugas']) ?></td>
        <td class="num"><?= number_format($r['meteran_awal'], 2, ',', '.') ?></td>
        <td class="num"><?= number_format($r['meteran_akhir'], 2, ',', '.') ?></td>
        <td class="num"><?= e((float)$r['tera_liter']) ?></td>
        <td class="num"><?= liter($r['liter_terjual']) ?></td>
        <td class="num"><?= rupiah($r['total_seharusnya']) ?></td>
        <td class="num"><?= rupiah($r['uang_masuk']) ?></td>
        <td class="num <?= abs($r['selisih']) > 0.5 ? 'neg' : '' ?>"><?= rupiah($r['selisih']) ?></td>
        <?php if (is_direktur()): ?>
        <td>
          <form method="post" data-confirm="Hapus transaksi ini?">
            <?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
          </form>
        </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; if (!$rows): ?>
      <tr><td colspan="12" class="muted">Belum ada transaksi pada rentang ini.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
