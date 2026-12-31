<?php require_once __DIR__ . '/guard.php';
$id = (int)($_GET['id'] ?? 0); $u = (int)$_SESSION['user_id'];
$s = $conn->prepare("SELECT p.*, CASE p.status_pemesanan WHEN 'Lunas' THEN p.total_harga WHEN 'DP 50%' THEN p.total_dp ELSE 0 END AS dibayar FROM pemesanan p WHERE id_pemesanan = ? AND id_pelanggan = ?");
$s->bind_param('ii', $id, $u); $s->execute(); $o = $s->get_result()->fetch_assoc();
if (!$o) { header('Location: riwayat.php'); exit; }
$rp = fn($n) => 'Rp ' . number_format((float)$n, 0, ',', '.');
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Detail Pesanan</title>
<link href="https://fonts.googleapis.com/css2?family=Cardo:wght@400;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="asset/detail_pesanan.css?v=<?= (int) @filemtime(__DIR__ . '/asset/detail_pesanan.css') ?>"></head><body><main>
<header><div><small>Detail pesanan</small><h1>FMR-<?= str_pad($id, 6, '0', STR_PAD_LEFT) ?></h1></div>
<span class="status"><?= htmlspecialchars($o['status_pemesanan']) ?></span></header>
<div class="isi">
<div class="tanggal">
<div><span>Mulai sewa</span><b><?= date('d M Y', strtotime($o['tgl_mulai_sewa'])) ?></b></div>
<div><span>Pengembalian</span><b><?= date('d M Y', strtotime($o['tgl_pengembalian'])) ?></b></div>
</div>
<h2>Kebaya yang disewa</h2>
<?php $q = $conn->query("SELECT pr.nama_produk, v.warna, v.ukuran, d.jumlah, d.subtotal FROM detail_pemesanan d JOIN varian_produk v USING(id_varian) JOIN produk pr ON pr.id_produk = v.id_produk WHERE d.id_pemesanan = $id");
foreach ($q as $d): preg_match('/#[0-9a-fA-F]{6}$/', $d['warna'], $m); ?>
<div class="item">
<i class="warna"<?= $m ? ' style="background:' . $m[0] . '"' : '' ?>></i>
<div class="nama"><b><?= htmlspecialchars($d['nama_produk']) ?></b><span>Ukuran <?= htmlspecialchars($d['ukuran']) ?>, jumlah <?= (int)$d['jumlah'] ?></span></div>
<div class="harga"><?= $rp($d['subtotal']) ?></div>
</div>
<?php endforeach; ?>
<div class="total">
<p><span>Total</span><span><?= $rp($o['total_harga']) ?></span></p>
<?php $tambahan = $o['total_harga'] - (int)$conn->query("SELECT COALESCE(SUM(subtotal),0) FROM detail_pemesanan WHERE id_pemesanan = $id")->fetch_row()[0];
if ($tambahan > 0): ?><p><span>Termasuk biaya tambahan hari</span><span><?= $rp($tambahan) ?></span></p><?php endif; ?>
<p><span>Sudah dibayar</span><span><?= $rp($o['dibayar']) ?></span></p>
</div>
<a class="no" href="riwayat.php">Kembali ke riwayat</a>
</div></main></body></html>