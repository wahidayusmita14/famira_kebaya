<?php require_once __DIR__ . '/guard.php';
$id = (int)($_GET['id'] ?? 0); $u = (int)$_SESSION['user_id'];
$s = $conn->prepare("SELECT p.*, CASE p.status_pemesanan WHEN 'Lunas' THEN p.total_harga WHEN 'DP 50%' THEN p.total_dp ELSE 0 END AS dibayar FROM pemesanan p WHERE id_pemesanan = ? AND id_pelanggan = ?");
$s->bind_param('ii', $id, $u); $s->execute(); $o = $s->get_result()->fetch_assoc();
if (!$o) { header('Location: riwayat.php'); exit; }
$rp = fn($n) => 'Rp ' . number_format((float)$n, 0, ',', '.');
if ($o['status_pemesanan'] !== 'Lunas') { header('Location: riwayat.php'); exit; }
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>body{font:15px Poppins,sans-serif;background:#ffe4e4;color:#5c3147;margin:0;padding:24px}main{max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:24px}table{width:100%;border-collapse:collapse}td{padding:8px 0;border-bottom:1px solid #eee}i{display:inline-block;width:14px;height:14px;border-radius:50%;border:1px solid #0003}button,select,input{font:inherit;padding:8px}button{background:#8f4f6f;color:#fff;border:0;border-radius:8px}a{color:#8f4f6f}@media print{.no{display:none}}</style><main>
<h1>Nota Famira Kebaya</h1>
<h2>Pesanan FMR-<?= str_pad($id, 6, '0', STR_PAD_LEFT) ?></h2>
<p>Sewa: <?= htmlspecialchars($o['tgl_mulai_sewa']) ?> s.d. <?= htmlspecialchars($o['tgl_pengembalian']) ?><br>Status: <?= htmlspecialchars($o['status_pemesanan']) ?></p>
<table><?php $q = $conn->query("SELECT pr.nama_produk, v.warna, v.ukuran, d.jumlah, d.subtotal FROM detail_pemesanan d JOIN varian_produk v USING(id_varian) JOIN produk pr ON pr.id_produk = v.id_produk WHERE d.id_pemesanan = $id");
foreach ($q as $d): preg_match('/#[0-9a-fA-F]{6}$/', $d['warna'], $m); ?>
<tr><td><?= htmlspecialchars($d['nama_produk']) ?> <?= $m ? '<i style="background:' . $m[0] . '"></i>' : '' ?> <?= htmlspecialchars($d['ukuran']) ?> × <?= (int)$d['jumlah'] ?></td><td><?= $rp($d['subtotal']) ?></td></tr>
<?php endforeach; ?></table>
<p>Total: <b><?= $rp($o['total_harga']) ?></b><br>Sudah dibayar: <?= $rp($o['dibayar']) ?></p>
<p class="no"><button onclick="print()">Cetak</button> <a href="riwayat.php">Kembali</a></p></main></html>
