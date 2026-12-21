<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__.'/api/lib.php';
$isHttps=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off';session_name('famira_sid');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax']);if(session_status()!==PHP_SESSION_ACTIVE)session_start();
$userId=(int)($_SESSION['user_id']??0);if($userId<1){header('Location: login.html');exit;}$pdo=db();
$s=$pdo->prepare('SELECT id_pelanggan,nama_lengkap,email,no_hp,alamat,berat_badan,tinggi_badan,rekomendasi_ukuran FROM pelanggan WHERE id_pelanggan=? LIMIT 1');$s->execute([$userId]);$user=$s->fetch();if(!$user){$_SESSION=[];session_destroy();header('Location: login.html');exit;}
$stats=$pdo->prepare("SELECT COUNT(*) total,COALESCE(SUM(CASE WHEN status_pemesanan='Lunas' THEN total_harga ELSE 0 END),0) lunas,COALESCE(SUM(CASE WHEN status_pemesanan<>'Lunas' THEN GREATEST(total_harga-(SELECT COALESCE(SUM(b.jumlah_bayar),0) FROM pembayaran b WHERE b.id_pemesanan=p.id_pemesanan AND b.status_pembayaran='Lunas'),0) ELSE 0 END),0) sisa FROM pemesanan p WHERE id_pelanggan=?");$stats->execute([$userId]);$activity=$stats->fetch();
$activePage='';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Profil | Famira Kebaya</title><link rel="stylesheet" href="assets/css/akun.css"></head><body>
<?php include __DIR__.'/includes/navbar.php'; ?>
<main class="page"><div class="breadcrumb">Profil</div><h1 class="page-heading">Profil</h1><div class="profile-grid">
<section class="panel"><h2>♟ &nbsp;Informasi Akun</h2><div class="profile-avatar">♟</div>
<div class="profile-row"><span class="profile-icon">♟</span><span>Nama Lengkap</span><b>:</b><span><?= esc($user['nama_lengkap']) ?></span></div>
<div class="profile-row"><span class="profile-icon">✉</span><span>Email</span><b>:</b><span><?= esc($user['email']) ?></span></div>
<a class="edit-button" href="edit_profil.php">Edit Profil</a></section>
<div><section class="panel"><h2>⌁ &nbsp;Riwayat Aktivitas</h2><div class="stats"><div class="stat"><div class="stat-icon">●</div><span>Lunas</span><strong><?= rupiah($activity['lunas']) ?></strong></div><div class="stat"><div class="stat-icon">◷</div><span>Belum lunas</span><strong><?= rupiah($activity['sisa']) ?></strong></div><div class="stat"><div class="stat-icon">▣</div><span>Total Booking</span><strong><?= (int)$activity['total'] ?></strong></div></div></section>
<section class="panel info-box"><div class="info-line"><span>☎</span><span>No. Handphone</span><b>:</b><span><?= esc($user['no_hp']) ?></span></div><div class="info-line"><span>⌖</span><span>Password</span><b>:</b><span>••••••••</span></div><div class="info-line"><span>♙</span><span>Alamat</span><b>:</b><span><?= nl2br(esc($user['alamat']??'Belum diisi')) ?></span></div><?php if($user['berat_badan']!==null||$user['tinggi_badan']!==null): ?><div class="info-line"><span>↕</span><span>BB / TB</span><b>:</b><span><?= esc($user['berat_badan']??'-') ?> kg / <?= esc($user['tinggi_badan']??'-') ?> cm</span></div><?php endif; ?></section></div></div></main>
<?php include __DIR__.'/includes/footer.php'; ?><script src="assets/js/akun.js"></script></body></html>
