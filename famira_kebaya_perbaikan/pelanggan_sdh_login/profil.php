<?php require '../config.php'; wajib_login(); $id=$_SESSION['id_pelanggan']; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){ cek_csrf();
  $n=trim($_POST['nama']); $h=trim($_POST['hp']); $a=trim($_POST['alamat']);
  if($n && $h){ q('UPDATE pelanggan SET nama_lengkap=?,no_hp=?,alamat=? WHERE id_pelanggan=?',[$n,$h,$a,$id]); $_SESSION['nama_pelanggan']=$n; header('Location: profil.php'); exit; }
  $err='Nama dan no. handphone wajib diisi.';
}
$u=q('SELECT * FROM pelanggan WHERE id_pelanggan=?',[$id])->fetch();
$s=q("SELECT COUNT(*) n, COALESCE(SUM(IF(status_pemesanan='Lunas',total_harga,0)),0) lunas,
 COALESCE(SUM(CASE status_pemesanan WHEN 'Belum Bayar' THEN total_harga WHEN 'DP 50%' THEN total_harga-total_dp ELSE 0 END),0) sisa
 FROM pemesanan WHERE id_pelanggan=?",[$id])->fetch(); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Profil | Famira Kebaya</title></head>
<body style="margin:0;background:linear-gradient(#fff2f2,#ffd1d1,#fff2f2)"><?php include __DIR__.'/../include_login/header.php'; ?>
<main class="fk-page fk-in"><h1>Profil</h1><?php if($err) echo '<p class="fk-err">'.e($err).'</p>'; ?><div class="fk-grid">
<section class="fk-card"><h2>Informasi Akun</h2><p>Nama lengkap: <?= e($u['nama_lengkap']) ?></p><p>Email: <?= e($u['email']) ?></p><p>No. handphone: <?= e($u['no_hp']) ?></p><p>Alamat: <?= e($u['alamat']?:'Belum diisi') ?></p>
<details><summary class="fk-btn">Edit Profil</summary><form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>">
<label>Nama<input name="nama" maxlength="100" required value="<?= e($u['nama_lengkap']) ?>"></label><label>No. handphone<input name="hp" maxlength="15" required value="<?= e($u['no_hp']) ?>"></label><label>Alamat<input name="alamat" maxlength="150" value="<?= e($u['alamat']) ?>"></label><button class="fk-btn">Simpan</button></form></details></section>
<section class="fk-card"><h2>Riwayat Aktivitas</h2><div class="fk-stats"><div>Lunas<br><b><?= uang($s['lunas']) ?></b></div><div>Belum lunas<br><b><?= uang($s['sisa']) ?></b></div><div>Total booking<br><b><?= (int)$s['n'] ?></b></div></div>
<p><a href="../logout.php">Keluar dari akun</a></p></section></div></main>
<?php include __DIR__.'/../include_login/footer.php'; ?></body></html>
