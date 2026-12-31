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
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pembayaran</title>
<link href="https://fonts.googleapis.com/css2?family=Cardo:wght@400;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="asset/pembayaran.css?v=<?= (int) @filemtime(__DIR__ . '/asset/pembayaran.css') ?>"></head><body><main>
<header><div><small>Pembayaran pesanan</small><h1>FMR-<?= str_pad($id, 6, '0', STR_PAD_LEFT) ?></h1></div>
<span class="status"><?= htmlspecialchars($o['status_pemesanan']) ?></span></header>
<div class="isi">
<div class="kolom">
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
<p class="sisa"><span>Sisa tagihan</span><span><?= $rp($sisa) ?></span></p>
</div>
</div>
<div class="kolom">
<?php if ($err): ?><p class="galat" role="alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>
<?php if ($bisa): ?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= $_SESSION['csrf_bayar'] ?>">
<h2>Jumlah bayar</h2>
<div class="pilih">
<?php if ($o['dibayar'] == 0): ?><label><input type="radio" name="pilihan" value="dp" checked><span>DP 50%<small><?= $rp(ceil($o['total_harga'] / 2)) ?></small></span></label><?php endif; ?>
<label><input type="radio" name="pilihan" value="lunas"<?= $o['dibayar'] > 0 ? ' checked' : '' ?>><span><?= $o['dibayar'] > 0 ? 'Pelunasan' : 'Bayar penuh' ?><small><?= $rp($sisa) ?></small></span></label>
</div>
<h2>Metode pembayaran</h2>
<div class="pilih">
<label><input type="radio" name="metode" value="transfer" checked><span>Transfer bank<small>Lihat rekening, lalu unggah bukti</small></span></label>
<label><input type="radio" name="metode" value="cash"><span>Tunai di toko<small>Bayar langsung di toko</small></span></label>
</div>
<label class="upload" id="boxBukti">Bukti transfer (JPG atau PNG, maksimal 4 MB)
<input type="file" name="bukti" id="bukti" accept="image/jpeg,image/png" required></label>
<button class="kirim">Kirim pembayaran</button>
</form>
<dialog class="rek" id="popupRek" aria-labelledby="judulRek">
<h2 id="judulRek">Transfer bank</h2>
<p>Nominal transfer: <b id="nominalRek"></b></p>
<ul>
<li><b><i class="fa-solid fa-building-columns" aria-hidden="true"></i> BCA</b><span>0000000000 (CONTOH)</span><button type="button" class="salin" data-salin="0000000000" aria-label="Salin nomor BCA">Salin</button></li>
<li><b><i class="fa-solid fa-wallet" aria-hidden="true"></i> DANA</b><span>0812 0000 0000 (CONTOH)</span><button type="button" class="salin" data-salin="081200000000" aria-label="Salin nomor DANA">Salin</button></li>
<li><b><i class="fa-solid fa-building-columns" aria-hidden="true"></i> BRI</b><span>1111111111 (CONTOH)</span><button type="button" class="salin" data-salin="1111111111" aria-label="Salin nomor BRI">Salin</button></li>
<li><b><i class="fa-solid fa-building-columns" aria-hidden="true"></i> mandiri</b><span>2222222222 (CONTOH)</span><button type="button" class="salin" data-salin="2222222222" aria-label="Salin nomor mandiri">Salin</button></li>
</ul>
<p class="catatan">Nomor rekening di atas hanya contoh untuk tampilan tugas, bukan rekening aktif. Jangan melakukan transfer ke nomor tersebut.</p>
<button type="button" class="kirim" id="tutupRek">Tutup dan unggah bukti</button>
</dialog>
<script src="asset/pembayaran.js?v=<?= (int) @filemtime(__DIR__ . '/asset/pembayaran.js') ?>"></script>
<?php else: ?><p class="info"><?= $menunggu ? 'Pembayaran sedang menunggu konfirmasi admin.' : 'Tidak ada tagihan yang perlu dibayar.' ?></p><?php endif; ?>
<a class="no" href="riwayat.php">Kembali ke riwayat</a>
</div></div></main></body></html>