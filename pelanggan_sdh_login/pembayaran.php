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
.pilih{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.pilih label{display:block;cursor:pointer}
.pilih input{position:absolute;opacity:0}
.pilih span{display:block;height:100%;padding:12px 14px;border:1.5px solid #f3c3cd;border-radius:12px;font-weight:600}
.pilih small{display:block;font-weight:400;color:#9b7486}
.pilih input:checked+span{border-color:#94406a;background:#fff0f2;box-shadow:0 0 0 1px #94406a}
.pilih input:focus-visible+span{outline:2px solid #94406a;outline-offset:2px}
.upload{display:block;margin-top:14px;padding:16px;border:2px dashed #e6a9bb;border-radius:12px;background:#fff8f9}
.upload input{display:block;width:100%;margin-top:8px;font:inherit}
.upload input::file-selector-button{margin-right:10px;padding:8px 14px;border:0;border-radius:30px;background:#f8dbe1;color:#94406a;font:600 13px Poppins,sans-serif;cursor:pointer}
.kirim{width:100%;margin-top:18px;padding:14px;border:0;border-radius:40px;background:#94406a;color:#fff;font:600 15px Poppins,sans-serif;cursor:pointer}
.kirim:hover{background:#7d3258}
.info,.galat{padding:12px 16px;border-radius:12px;background:#fff6f7;border:1px solid #f3c3cd}
.galat{background:#fdecec;border-color:#e59a9a;color:#9d2626}
.total p.sisa{margin-top:10px;padding-top:10px;border-top:1px dashed #e6a9bb;font-weight:600}
[hidden]{display:none!important}
@media(max-width:420px){.tanggal{grid-template-columns:1fr}header,.isi{padding-left:18px;padding-right:18px}}
@media print{.no{display:none}body{background:#fff}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
/* tata letak horizontal */
body{padding:16px}
main{max-width:940px}
header{padding:14px 26px}
h1{font-size:24px}
.isi{display:grid;grid-template-columns:1fr 1fr;gap:28px;padding:20px 26px}
.kolom{min-width:0}
h2{margin:14px 0 6px}
.kolom>h2:first-child,form>h2:first-of-type{margin-top:0}
.item{padding:9px 0}
.total{margin-top:12px;padding:10px 16px}
.pilih span{padding:9px 14px}
.upload{margin-top:12px;padding:12px}
.kirim{margin-top:12px;padding:11px}
.no{margin-top:10px;padding:9px}
@media(max-width:760px){.isi{grid-template-columns:1fr}}
/* popup rekening transfer */
.rek{width:min(100% - 32px,540px);max-height:90vh;padding:22px 24px;border:1px solid #f3c3cd;border-radius:16px;background:#fff8f9;color:#5c3147}
.rek::backdrop{background:rgba(55,28,36,.45)}
.rek h2{margin:0;font-size:22px}
.rek p{margin:4px 0 14px}
.rek ul{list-style:none;margin:0;padding:0;display:grid;gap:10px}
.rek li{display:flex;align-items:center;gap:12px;padding:10px 12px;border:1px solid #f3c3cd;border-radius:12px;background:#fff}
.rek li b{min-width:100px;color:#34558b}
.rek li span{flex:1;min-width:0}
.salin{flex:none;min-width:72px;padding:7px 12px;border:1px solid #e6a9bb;border-radius:30px;background:#fff0f2;color:#94406a;font:600 12px Poppins,sans-serif;cursor:pointer}
.salin.ok{border-color:#b9ddc0;background:#edf8ef;color:#36724b}
.rek .catatan{margin:14px 0 0;font-size:12px;color:#9b7486}
.rek .kirim{margin-top:14px}
@media(max-width:420px){.rek li{flex-wrap:wrap}.rek li span{order:3;flex-basis:100%}.rek li b{flex:1}}
</style></head><body><main>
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
<script>
document.querySelectorAll('input[name=metode]').forEach(r => r.addEventListener('change', () => {
  const tunai = r.value === 'cash';
  document.getElementById('boxBukti').hidden = tunai;
  document.getElementById('bukti').required = !tunai;
}));

// Popup rekening. Pakai "click" karena Transfer bank sudah terpilih sejak awal.
const popup = document.getElementById('popupRek');
document.querySelector('input[name=metode][value=transfer]').addEventListener('click', () => {
  if (popup.open) return;
  document.getElementById('nominalRek').textContent =
    document.querySelector('input[name=pilihan]:checked + span small').textContent;
  popup.showModal();
});
document.getElementById('tutupRek').addEventListener('click', () => popup.close());
popup.addEventListener('click', e => {
  const k = popup.getBoundingClientRect();
  if (e.target === popup && (e.clientX < k.left || e.clientX > k.right || e.clientY < k.top || e.clientY > k.bottom)) popup.close();
});
popup.querySelectorAll('.salin').forEach(b => b.addEventListener('click', async () => {
  const nomor = b.dataset.salin;
  let berhasil = false;
  try { await navigator.clipboard.writeText(nomor); berhasil = true; }
  catch (e) { // cadangan jika situs dibuka tanpa HTTPS
    const t = document.createElement('textarea');
    t.value = nomor; popup.appendChild(t); t.select();
    berhasil = document.execCommand('copy'); t.remove();
  }
  b.textContent = berhasil ? 'Tersalin' : 'Gagal';
  b.classList.toggle('ok', berhasil);
  setTimeout(() => { b.textContent = 'Salin'; b.classList.remove('ok'); }, 1500);
}));
</script>
<?php else: ?><p class="info"><?= $menunggu ? 'Pembayaran sedang menunggu konfirmasi admin.' : 'Tidak ada tagihan yang perlu dibayar.' ?></p><?php endif; ?>
<a class="no" href="riwayat.php">Kembali ke riwayat</a>
</div></div></main></body></html>