<?php
require __DIR__ . '/_init.php';
$me  = admin_required();
$pdo = db();
$super = $me['role'] === 'super_admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $aksi = $_POST['aksi'] ?? '';
        if ($aksi === 'ganti_password') {
            $s = $pdo->prepare('SELECT password FROM admin WHERE id_admin = ?'); $s->execute([$me['id']]);
            if (!password_verify((string) $_POST['lama'], (string) $s->fetchColumn())) throw new RuntimeException('Password lama salah.');
            if (strlen((string) $_POST['baru']) < 8) throw new RuntimeException('Password baru minimal 8 karakter.');
            $pdo->prepare('UPDATE admin SET password = ? WHERE id_admin = ?')->execute([password_hash((string) $_POST['baru'], PASSWORD_DEFAULT), $me['id']]);
            flash('Password diganti.');
        } elseif ($super && $aksi === 'tambah') {
            $u = trim((string) $_POST['username']);
            if ($u === '' || mb_strlen($u) > 50)            throw new RuntimeException('Username wajib (maks 50 karakter).');
            if (strlen((string) $_POST['password']) < 8)    throw new RuntimeException('Password minimal 8 karakter.');
            $role = $_POST['role'] === 'super_admin' ? 'super_admin' : 'admin';
            $pdo->prepare('INSERT INTO admin (username, password, no_hp, role) VALUES (?, ?, ?, ?)')
                ->execute([$u, password_hash((string) $_POST['password'], PASSWORD_DEFAULT), trim((string) $_POST['no_hp']) ?: null, $role]);
            flash('Admin ditambahkan.');
        } elseif ($super && $aksi === 'hapus') {
            if ((int) $_POST['id_admin'] === $me['id']) throw new RuntimeException('Tidak bisa menghapus akun sendiri.');
            $pdo->prepare('DELETE FROM admin WHERE id_admin = ?')->execute([(int) $_POST['id_admin']]);
            flash('Admin dihapus.');
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') throw $e;
        flash('Gagal: username sudah dipakai, atau admin ini sudah menerbitkan nota (tidak bisa dihapus).', 'err');
    }
    redirect('akun.php');
}
page_head('Akun', 'akun.php'); ?>
<form method="post" class="row card"><?= csrf_field() ?><input type="hidden" name="aksi" value="ganti_password">
  <label>Password lama<input type="password" name="lama" required autocomplete="current-password"></label>
  <label>Password baru<input type="password" name="baru" minlength="8" required autocomplete="new-password"></label><button>Ganti password saya</button></form>
<?php if ($super): ?>
<h2>Kelola admin</h2>
<form method="post" class="row card"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
  <label>Username<input name="username" required maxlength="50"></label><label>Password<input type="password" name="password" minlength="8" required></label>
  <label>No HP<input name="no_hp" maxlength="15"></label><label>Role<select name="role"><option>admin</option><option>super_admin</option></select></label><button>Tambah</button></form>
<table><tr><th>Username</th><th>No HP</th><th>Role</th><th></th></tr>
<?php foreach ($pdo->query('SELECT * FROM admin ORDER BY id_admin') as $a): ?>
<tr><td><?= esc($a['username']) ?></td><td><?= esc($a['no_hp']) ?></td><td><?= esc($a['role']) ?></td><td>
<?php if ((int) $a['id_admin'] !== $me['id']): ?><form method="post" onsubmit="return confirm('Hapus admin ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_admin" value="<?= $a['id_admin'] ?>"><button class="d">Hapus</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></table>
<?php endif; page_foot();
