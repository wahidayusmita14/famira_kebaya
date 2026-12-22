<?php require 'config.php'; $err=''; $daftar=isset($_GET['daftar']);
if($_SERVER['REQUEST_METHOD']==='POST'){ cek_csrf();
  $email=trim($_POST['email']??''); $pw=$_POST['password']??'';
  if($daftar){
    $nama=trim($_POST['nama']??''); $hp=trim($_POST['hp']??'');
    if(!$nama||!$hp||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pw)<8) $err='Isi semua data; password minimal 8 karakter.';
    elseif(q('SELECT 1 FROM pelanggan WHERE email=?',[$email])->fetch()) $err='Email sudah terdaftar. Silakan masuk.';
    else q('INSERT INTO pelanggan(nama_lengkap,email,no_hp,password) VALUES(?,?,?,?)',[$nama,$email,$hp,password_hash($pw,PASSWORD_DEFAULT)]);
  }
  if ($u && password_verify($pw, $u['password'])) {

    session_regenerate_id(true);

    $_SESSION['id_pelanggan'] = (int) $u['id_pelanggan'];
    $_SESSION['user_id'] = (int) $u['id_pelanggan'];
    $_SESSION['nama_pelanggan'] = $u['nama_lengkap'];
    $_SESSION['nama_lengkap'] = $u['nama_lengkap'];
    $_SESSION['email'] = $u['email'];
    $_SESSION['role'] = 'pelanggan';

    // Pastikan session tersimpan sebelum pindah halaman
    session_write_close();

    header('Location: pelanggan_sdh_login/beranda.php');
    exit;
}
    $err='Email atau password salah.';
  }
} ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Masuk | Famira Kebaya</title><link rel="stylesheet" href="assets/app.css"></head>
<body class="fk-auth"><form method="post" class="fk-card fk-in">
<h1><?= $daftar?'Buat akun':'Masuk' ?></h1><?php if($err): ?><p class="fk-err" role="alert"><?= e($err) ?></p><?php endif ?>
<input type="hidden" name="csrf" value="<?= csrf() ?>">
<?php if($daftar): ?><label>Nama lengkap<input name="nama" required maxlength="100"></label><label>No. handphone<input name="hp" required maxlength="15"></label><?php endif ?>
<label>Email<input type="email" name="email" required maxlength="50"></label>
<label>Password<input type="password" name="password" required <?= $daftar?'minlength="8"':'' ?>></label>
<button class="fk-btn"><?= $daftar?'Daftar':'Masuk' ?></button>
<a href="login.php<?= $daftar?'':'?daftar' ?>"><?= $daftar?'Sudah punya akun? Masuk':'Belum punya akun? Daftar' ?></a>
</form></body></html>
