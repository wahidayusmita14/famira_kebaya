<?php
require __DIR__ . '/_init.php';
if (admin()) redirect('index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim((string) ($_POST['username'] ?? ''));
    $s = db()->prepare('SELECT id_admin, username, password, role FROM admin WHERE username = ?');
    $s->execute([$u]);
    $a = $s->fetch();
    if ($a && password_verify((string) ($_POST['password'] ?? ''), $a['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = ['id' => (int) $a['id_admin'], 'username' => $a['username'], 'role' => $a['role']];
        redirect('index.php');
    }
    sleep(1);                       // perlambat tebak-tebakan password
    flash('Username atau password salah.', 'err');
    redirect('login.php');
}
page_head('Login Admin');
?>
<form method="post" class="card" style="max-width:340px;display:grid;gap:10px">
  <?= csrf_field() ?>
  <input name="username" placeholder="Username" autocomplete="username" required autofocus>
  <input name="password" type="password" placeholder="Password" autocomplete="current-password" required>
  <button>Masuk</button>
</form>
<?php page_foot();
