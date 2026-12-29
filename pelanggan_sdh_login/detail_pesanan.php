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
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:32px 16px;background:#ffe4e4;color:#5c3147;font:14px/1.5 Poppins,sans-serif}
main{width:100%;max-width:560px;background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 14px 34px rgba(148,64,106,.18)}
header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding:22px 28px;background:#94406a;color:#fff}
header small{display:block;opacity:.85}
h1{margin:0;font:700 28px/1.3 Cardo,serif}
.status{padding:6px 18px;border-radius:30px;background:#fff;color:#94406a;font-weight:600}
.isi{padding:24px 28px 28px}
.tanggal{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.tanggal div{padding:12px 16px;border:1px solid #f3c3cd;border-radius:12px;background:#fff6f7}
.tanggal span,.item span{display:block;font-size:12px;color:#9b7486}
.tanggal b{font-weight:600}
h2{margin:24px 0 4px;font:700 20px Cardo,serif;color:#94406a}
.item{display:flex;align-items:center;gap:14px;padding:14px 0;border-bottom:1px solid #f6dde2}
.warna{flex:none;width:34px;height:34px;border-radius:50%;border:3px solid #fff;box-shadow:0 0 0 1px #e6a9bb;background:#eee}
.nama{flex:1;min-width:0}
.item b{font-weight:600}
.harga{white-space:nowrap}
.total{margin-top:18px;padding:14px 18px;border-radius:12px;background:#fff0f2}
.total p{display:flex;justify-content:space-between;margin:4px 0}
.total p:first-child{font-size:18px;font-weight:600;color:#94406a}
.no{display:block;margin-top:22px;padding:12px;border:1.5px solid #94406a;border-radius:40px;text-align:center;text-decoration:none;color:#94406a;font-weight:500}
.no:hover{background:#94406a;color:#fff}
@media(max-width:420px){.tanggal{grid-template-columns:1fr}header,.isi{padding-left:18px;padding-right:18px}}
@media print{.no{display:none}body{background:#fff}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style></head><body><main>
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