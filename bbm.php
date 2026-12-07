<?php
require_once __DIR__ . '/includes/auth.php';
require_direktur();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id    = (int)($_POST['id'] ?? 0);
        $nama  = trim($_POST['nama'] ?? '');
        $harga = (float)($_POST['harga'] ?? 0);
        $tmin  = (float)($_POST['tera_min'] ?? 10);
        $tmax  = (float)($_POST['tera_max'] ?? 20);
        $aktif = isset($_POST['aktif']) ? 1 : 0;
        if ($nama === '' || $harga <= 0 || $tmin < 0 || $tmax < $tmin) {
            flash('Data tidak valid. Pastikan nama terisi, harga > 0, dan kuota Tera maksimum >= minimum.', 'err');
        } elseif ($id) {
            $pdo->prepare('UPDATE bbm SET nama=?, harga_per_liter=?, tera_min=?, tera_max=?, aktif=? WHERE id=?')
                ->execute([$nama, $harga, $tmin, $tmax, $aktif, $id]);
            flash('Data BBM diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO bbm (nama, harga_per_liter, tera_min, tera_max, aktif) VALUES (?,?,?,?,?)')
                ->execute([$nama, $harga, $tmin, $tmax, $aktif]);
            flash('Data BBM ditambahkan.');
        }
    } elseif ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $c = $pdo->prepare('SELECT COUNT(*) FROM shift_log WHERE bbm_id=?');
        $c->execute([$id]);
        if ($c->fetchColumn() > 0) {
            flash('BBM sudah dipakai di transaksi, tidak bisa dihapus. Nonaktifkan saja.', 'err');
        } else {
            $pdo->prepare('DELETE FROM bbm WHERE id=?')->execute([$id]);
            flash('Data BBM dihapus.');
        }
    }
    redirect('bbm.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM bbm WHERE id=?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$rows = $pdo->query('SELECT * FROM bbm ORDER BY nama')->fetchAll();

$title = 'Data BBM & Tera';
require __DIR__ . '/includes/header.php';
?>
<h1>Data BBM &amp; Kuota Tera</h1>
<p class="muted">Tera adalah pembuangan/penyesuaian volume saat pergantian shift (penguapan akibat cuaca panas). Kuota di bawah menjadi batas input pada transaksi shift.</p>

<div class="card">
  <h2><?= $edit ? 'Ubah BBM' : 'Tambah BBM' ?></h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <label>Nama BBM
      <input type="text" name="nama" required value="<?= e($edit['nama'] ?? '') ?>">
    </label>
    <label>Harga per Liter (Rp)
      <input type="number" name="harga" min="1" step="1" required value="<?= e($edit['harga_per_liter'] ?? '') ?>">
    </label>
    <label>Kuota Tera Minimum (L)
      <input type="number" name="tera_min" min="0" step="0.01" required value="<?= e($edit['tera_min'] ?? 10) ?>">
    </label>
    <label>Kuota Tera Maksimum (L)
      <input type="number" name="tera_max" min="0" step="0.01" required value="<?= e($edit['tera_max'] ?? 20) ?>">
    </label>
    <label class="check"><input type="checkbox" name="aktif" <?= !$edit || $edit['aktif'] ? 'checked' : '' ?>> Aktif</label>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <?php if ($edit): ?><a class="btn" href="bbm.php">Batal</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <h2>Daftar BBM</h2>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Nama</th><th class="num">Harga/Liter</th><th class="num">Kuota Tera</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['nama']) ?></td>
        <td class="num"><?= rupiah($r['harga_per_liter']) ?></td>
        <td class="num"><?= e((float)$r['tera_min']) ?> &ndash; <?= e((float)$r['tera_max']) ?> L</td>
        <td><?= $r['aktif'] ? '<span class="tag tag-ok">Aktif</span>' : '<span class="tag">Nonaktif</span>' ?></td>
        <td class="actions">
          <a class="btn btn-sm" href="bbm.php?edit=<?= (int)$r['id'] ?>">Ubah</a>
          <form method="post" data-confirm="Hapus BBM ini?" style="display:inline">
            <?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; if (!$rows): ?>
      <tr><td colspan="5" class="muted">Belum ada data.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
