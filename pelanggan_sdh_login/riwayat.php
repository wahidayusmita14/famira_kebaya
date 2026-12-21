<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/api/lib.php';
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('famira_sid');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId < 1) { header('Location: login.html'); exit; }
$pdo = db();
$filter = trim((string)($_GET['status'] ?? 'Semua'));
$allowed = ['Semua','Lunas','DP 50%','Belum Bayar'];
if (!in_array($filter,$allowed,true)) $filter='Semua';
$sql = "SELECT p.id_pemesanan,p.tgl_pemesanan,p.tgl_mulai_sewa,p.tgl_pengembalian,p.total_harga,p.total_dp,p.status_pemesanan
        FROM pemesanan p WHERE p.id_pelanggan = ?";
$args=[$userId];
if($filter!=='Semua'){$sql.=' AND p.status_pemesanan = ?';$args[]=$filter;}
$sql.=' ORDER BY p.id_pemesanan DESC';
$stmt=$pdo->prepare($sql);$stmt->execute($args);$orders=$stmt->fetchAll();
$detailStmt=$pdo->prepare("SELECT d.id_detail,d.jumlah,d.harga_sewa,d.subtotal,d.status_kebaya,v.warna,v.ukuran,pr.nama_produk,pr.gambar
 FROM detail_pemesanan d JOIN varian_produk v ON v.id_varian=d.id_varian JOIN produk pr ON pr.id_produk=v.id_produk WHERE d.id_pemesanan=? ORDER BY d.id_detail");
$payStmt=$pdo->prepare("SELECT b.id_pembayaran,b.jenis_pembayaran,b.metode,b.jumlah_bayar,b.bukti_pembayaran,b.status_pembayaran,n.id_nota,n.jenis_nota,n.file_nota
 FROM pembayaran b LEFT JOIN nota n ON n.id_pembayaran=b.id_pembayaran WHERE b.id_pemesanan=? ORDER BY b.id_pembayaran DESC");
foreach($orders as &$o){$detailStmt->execute([$o['id_pemesanan']]);$o['detail']=$detailStmt->fetchAll();$payStmt->execute([$o['id_pemesanan']]);$o['payments']=$payStmt->fetchAll();}unset($o);
function tanggal_id(string $date): string {return date('d M Y',strtotime($date));}
function warna_hex(string $warna): string {return hex_warna($warna);}
$activePage='riwayat';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Riwayat Booking | Famira Kebaya</title><link rel="stylesheet" href="assets/css/akun.css"></head><body>
<?php include __DIR__.'/includes/navbar.php'; ?>
<section class="hero-banner"><img src="sakura (1).png" alt="Dekorasi bunga sakura"><div class="hero-copy"><h1>Riwayat Booking</h1><p>Lihat kembali pesanan kebaya Anda di sini.</p></div></section>
<main class="page"><div class="breadcrumb">Beranda / Riwayat / Riwayat Booking</div><h2 class="section-title">Riwayat Booking</h2>
<div class="filter-list" aria-label="Filter status booking">
<?php foreach($allowed as $s): ?><a class="filter-btn <?= $filter===$s?'active':'' ?>" href="?status=<?= rawurlencode($s) ?>"><?= esc($s==='DP 50%'?'Down Payment':$s) ?></a><?php endforeach; ?>
</div>
<?php if(!$orders): ?><div class="empty-state"><strong>Belum ada riwayat booking</strong>Pesanan yang kamu buat akan muncul di halaman ini.<br><a class="outline-btn" style="display:inline-block;margin-top:18px" href="koleksi.php">Lihat Koleksi</a></div><?php endif; ?>
<?php foreach($orders as $index=>$o): $first=$o['detail'][0]??null; $image=$first && !empty($first['gambar']) ? 'uploads/'.ltrim($first['gambar'],'/') : 'kebaya.png'; ?>
<article class="booking-card" style="animation-delay:<?= min($index*70,350) ?>ms"><div class="booking-layout"><img class="booking-photo" src="<?= esc($image) ?>" alt="<?= esc($first['nama_produk']??'Kebaya') ?>" onerror="this.onerror=null;this.src='kebaya.png'"><div class="booking-info">
<div class="booking-head"><div><h2><?= esc($first['nama_produk']??'Pesanan Kebaya') ?></h2><span class="booking-id">Pesanan #<?= (int)$o['id_pemesanan'] ?></span></div><div class="status-list"><span class="pill pill-neutral"><?= esc($o['payments'][0]['metode']??'Belum ada pembayaran') ?></span><span class="pill <?= $o['status_pemesanan']==='Lunas'?'pill-lunas':($o['status_pemesanan']==='DP 50%'?'pill-dp':'pill-pending') ?>"><?= esc($o['status_pemesanan']) ?></span></div></div>
<div class="date-row"><span>▦ &nbsp;Tanggal sewa: <?= tanggal_id($o['tgl_mulai_sewa']) ?> – <?= tanggal_id($o['tgl_pengembalian']) ?></span><span>◷ &nbsp;Dipesan pada: <?= tanggal_id($o['tgl_pemesanan']) ?></span></div>
<h3 class="variant-heading">Variasi kebaya</h3>
<?php foreach($o['detail'] as $d): ?><div class="variant-line"><div class="variant-name"><span class="swatch" style="background:<?= esc(warna_hex($d['warna'])) ?>"></span><span><strong><?= esc($d['warna']) ?></strong><small>Ukuran: <?= esc($d['ukuran']) ?> | <?= (int)$d['jumlah'] ?> buah · <?= esc($d['status_kebaya']) ?></small></span></div><span class="variant-price"><?= rupiah($d['subtotal']) ?></span></div><?php endforeach; ?>
<div class="total-line"><span>Total Booking</span><span><?= rupiah($o['total_harga']) ?></span></div>
<div class="booking-actions"><a href="file_pesanan.php?type=ktp&id=<?= (int)$o['id_pemesanan'] ?>" target="_blank" rel="noopener">Lihat foto KTP</a>
<?php foreach($o['payments'] as $pay): if(!empty($pay['bukti_pembayaran'])): ?><a href="file_pesanan.php?type=bukti&id=<?= (int)$pay['id_pembayaran'] ?>" target="_blank" rel="noopener">Bukti <?= esc($pay['jenis_pembayaran']) ?></a><?php endif; if(!empty($pay['id_nota'])): ?><a href="api/nota.php?id=<?= (int)$pay['id_nota'] ?>" target="_blank" rel="noopener">Cetak Nota (<?= esc($pay['jenis_nota']) ?>)</a><?php endif; endforeach; ?></div>
</div></div></article>
<?php endforeach; ?>
</main><?php include __DIR__.'/includes/footer.php'; ?><script src="assets/js/akun.js"></script></body></html>
