<?php require_once __DIR__ . '/guard.php';
$id = (int)($_GET['id'] ?? 0); $u = (int)$_SESSION['user_id'];
$s = $conn->prepare("SELECT p.*, CASE p.status_pemesanan WHEN 'Lunas' THEN p.total_harga WHEN 'DP 50%' THEN p.total_dp ELSE 0 END AS dibayar FROM pemesanan p WHERE id_pemesanan = ? AND id_pelanggan = ?");
$s->bind_param('ii', $id, $u); $s->execute(); $o = $s->get_result()->fetch_assoc();
if (!$o) { header('Location: riwayat.php'); exit; }
$rp = fn($n) => 'Rp ' . number_format((float)$n, 0, ',', '.');
$sisa = max(0, $o['total_harga'] - $o['dibayar']);
$menunggu = $o['status_pemesanan'] === 'Menunggu Konfirmasi'; $err = '';
$bisa = $sisa > 0 && !$menunggu && $o['status_pemesanan'] !== 'Gagal';
$_SESSION['csrf_bayar'] ??= bin2hex(random_bytes(16));
if ($bisa && $_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['csrf_bayar'], $_POST['csrf'] ?? '')) {
    $metode = ($_POST['metode'] ?? '') === 'cash' ? 'cash' : 'transfer';
    $jumlah = ($_POST['pilihan'] ?? '') === 'dp' && $o['dibayar'] == 0 ? (int)ceil($o['total_harga'] / 2) : (int)$sisa;
    $lunas = $jumlah >= $sisa; $bukti = null;
    if ($metode === 'transfer') {
        $f = $_FILES['bukti'] ?? null;
        $ext = ($f && $f['error'] === 0 && $f['size'] <= 4194304) ? (['image/jpeg'=>'jpg','image/png'=>'png'][(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])] ?? null) : null;
        $dir = __DIR__ . '/../uploads/bukti_pembayaran/';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $nama = 'bukti_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if ($ext && move_uploaded_file($f['tmp_name'], $dir . $nama)) $bukti = 'uploads/bukti_pembayaran/' . $nama;
        else $err = 'Unggah bukti transfer (JPG/PNG, maksimal 4 MB).';
    }
    if (!$err) {
        $jenis = ($lunas ? 'Pelunasan' : 'DP 50%') . ($metode === 'cash' ? ' - Cash' : ' - Transfer Bank');
        $st = 'Belum Bayar';
        $s = $conn->prepare('INSERT INTO pembayaran (id_pemesanan, jenis_pembayaran, metode, jumlah_bayar, bukti_pembayaran, status_pembayaran) VALUES (?,?,?,?,?,?)');
        $s->bind_param('ississ', $id, $jenis, $metode, $jumlah, $bukti, $st); $s->execute();
        $conn->query("UPDATE pemesanan SET status_pemesanan = 'Menunggu Konfirmasi' WHERE id_pemesanan = $id");
        header('Location: riwayat.php'); exit;
    }
}
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>body{font:15px Poppins,sans-serif;background:#ffe4e4;color:#5c3147;margin:0;padding:24px}main{max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:24px}table{width:100%;border-collapse:collapse}td{padding:8px 0;border-bottom:1px solid #eee}i{display:inline-block;width:14px;height:14px;border-radius:50%;border:1px solid #0003}button,select,input{font:inherit;padding:8px}button{background:#8f4f6f;color:#fff;border:0;border-radius:8px}a{color:#8f4f6f}@media print{.no{display:none}}</style><main>
<h2>Pesanan FMR-<?= str_pad($id, 6, '0', STR_PAD_LEFT) ?></h2>
<p>Sewa: <?= htmlspecialchars($o['tgl_mulai_sewa']) ?> s.d. <?= htmlspecialchars($o['tgl_pengembalian']) ?><br>Status: <?= htmlspecialchars($o['status_pemesanan']) ?></p>
<table><?php $q = $conn->query("SELECT pr.nama_produk, v.warna, v.ukuran, d.jumlah, d.subtotal FROM detail_pemesanan d JOIN varian_produk v USING(id_varian) JOIN produk pr ON pr.id_produk = v.id_produk WHERE d.id_pemesanan = $id");
foreach ($q as $d): preg_match('/#[0-9a-fA-F]{6}$/', $d['warna'], $m); ?>
<tr><td><?= htmlspecialchars($d['nama_produk']) ?> <?= $m ? '<i style="background:' . $m[0] . '"></i>' : '' ?> <?= htmlspecialchars($d['ukuran']) ?> × <?= (int)$d['jumlah'] ?></td><td><?= $rp($d['subtotal']) ?></td></tr>
<?php endforeach; ?></table>
<p>Total: <b><?= $rp($o['total_harga']) ?></b><br>Sudah dibayar: <?= $rp($o['dibayar']) ?></p>
<p><?= htmlspecialchars($err) ?></p>
<?php if ($bisa): ?><form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= $_SESSION['csrf_bayar'] ?>">
<p><select name="pilihan"><?php if ($o['dibayar'] == 0): ?><option value="dp">DP 50%</option><?php endif; ?><option value="lunas">Bayar penuh (<?= $rp($sisa) ?>)</option></select>
<select name="metode"><option value="transfer">Transfer bank</option><option value="cash">Tunai di toko</option></select></p>
<p>Bukti transfer: <input type="file" name="bukti" accept="image/jpeg,image/png"></p><button>Kirim pembayaran</button></form>
<?php else: ?><p><?= $menunggu ? 'Pembayaran sedang menunggu konfirmasi admin.' : 'Tidak ada tagihan yang perlu dibayar.' ?></p><?php endif; ?>
<p><a href="riwayat.php">Kembali ke riwayat</a></p></main></html>
