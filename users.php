<?php
require_once __DIR__ . '/includes/auth.php';
require_direktur();
$pdo = db();
$me = user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id    = (int)($_POST['id'] ?? 0);
        $nama  = trim($_POST['nama'] ?? '');
        $uname = trim($_POST['username'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $role  = ($_POST['role'] ?? '') === 'direktur' ? 'direktur' : 'admin';
        $aktif = isset($_POST['aktif']) ? 1 : 0;
        if ($id === $me) { $role = 'direktur'; $aktif = 1; } // cegah mengunci diri sendiri

        $dup = $pdo->prepare('SELECT id FROM users WHERE username=? AND id<>?');
        $dup->execute([$uname, $id]);

        if ($nama === '' || !preg_match('/^[A-Za-z0-9_.]{3,50}$/', $uname)) {
            flash('Nama wajib diisi; username 3-50 karakter (huruf, angka, titik, garis bawah).', 'err');
        } elseif ($dup->fetch()) {
            flash('Username sudah dipakai.', 'err');
        } elseif (!$id && strlen($pass) < 6) {
            flash('Password minimal 6 karakter.', 'err');
        } elseif ($pass !== '' && strlen($pass) < 6) {
            flash('Password minimal 6 karakter.', 'err');
        } elseif ($id) {
            if ($pass !== '') {
                $pdo->prepare('UPDATE users SET nama=?, username=?, role=?, aktif=?, password=? WHERE id=?')
                    ->execute([$nama, $uname, $role, $aktif, password_hash($pass, PASSWORD_DEFAULT), $id]);
            } else {
                $pdo->prepare('UPDATE users SET nama=?, username=?, role=?, aktif=? WHERE id=?')
                    ->execute([$nama, $uname, $role, $aktif, $id]);
            }
            flash('Pengguna diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO users (nama, username, password, role, aktif) VALUES (?,?,?,?,?)')
                ->execute([$nama, $uname, password_hash($pass, PASSWORD_DEFAULT), $role, $aktif]);
            flash('Pengguna ditambahkan.');
        }
    } elseif ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $c = $pdo->prepare('SELECT COUNT(*) FROM shift_log WHERE dibuat_oleh=?');
        $c->execute([$id]);
        if ($id === $me) {
            flash('Anda tidak dapat menghapus akun sendiri.', 'err');
        } elseif ($c->fetchColumn() > 0) {
            flash('Pengguna sudah punya transaksi. Nonaktifkan saja.', 'err');
        } else {
            $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
            flash('Pengguna dihapus.');
        }
    }
    redirect('users.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM users WHERE id=?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$rows = $pdo->query('SELECT * FROM users ORDER BY role, nama')->fetchAll();

$title = 'Kelola Pengguna';
require __DIR__ . '/includes/header.php';
?>
<h1>Kelola Pengguna</h1>
<p class="muted"><b>Direktur</b>: akses penuh (BBM &amp; Tera, pengguna, hapus transaksi). <b>Admin</b>: input transaksi shift, dashboard, dan laporan.</p>

<div class="card">
  <h2><?= $edit ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h2>
  <form method="post" class="form-grid" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <label>Nama Lengkap
      <input type="text" name="nama" required value="<?= e($edit['nama'] ?? '') ?>">
    </label>
    <label>Username
      <input type="text" name="username" required value="<?= e($edit['username'] ?? '') ?>">
    </label>
    <label>Password <?= $edit ? '(kosongkan jika tidak diubah)' : '' ?>
      <input type="password" name="password" <?= $edit ? '' : 'required' ?> minlength="6">
    </label>
    <label>Peran
      <select name="role">
        <option value="admin" <?= ($edit['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
        <option value="direktur" <?= ($edit['role'] ?? '') === 'direktur' ? 'selected' : '' ?>>Direktur</option>
      </select>
    </label>
    <label class="check"><input type="checkbox" name="aktif" <?= !$edit || $edit['aktif'] ? 'checked' : '' ?>> Aktif</label>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <?php if ($edit): ?><a class="btn" href="users.php">Batal</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <h2>Daftar Pengguna</h2>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['username']) ?></td>
        <td><span class="badge"><?= e($r['role']) ?></span></td>
        <td><?= $r['aktif'] ? '<span class="tag tag-ok">Aktif</span>' : '<span class="tag">Nonaktif</span>' ?></td>
        <td class="actions">
          <a class="btn btn-sm" href="users.php?edit=<?= (int)$r['id'] ?>">Ubah</a>
          <?php if ((int)$r['id'] !== $me): ?>
          <form method="post" data-confirm="Hapus pengguna ini?" style="display:inline">
            <?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
