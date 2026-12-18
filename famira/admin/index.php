<?php
require __DIR__ . '/_init.php';
admin_required();
$pdo = db();
$n = fn(string $sql) => (int) $pdo->query($sql)->fetchColumn();

$menunggu = $n("SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'Belum Lunas'");
$belum    = $n("SELECT COUNT(*) FROM pemesanan WHERE status_pemesanan = 'Belum Bayar'");
$aktif    = $n("SELECT COALESCE(SUM(jumlah),0) FROM detail_pemesanan WHERE status_kebaya = 'Berlangsung'");
$telat    = $n("SELECT COUNT(DISTINCT o.id_pemesanan) FROM pemesanan o JOIN detail_pemesanan d USING(id_pemesanan)
                WHERE d.status_kebaya <> 'Selesai' AND o.tgl_pengembalian < CURDATE() AND o.status_pemesanan <> 'Belum Bayar'");
$tipis    = $n("SELECT COUNT(*) FROM varian_produk WHERE stok_tersedia <= 1");
$omzet    = $n("SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE status_pembayaran = 'Lunas'");

page_head('Dashboard', 'index.php');
$kartu = [
    ['Pembayaran menunggu verifikasi', $menunggu, 'pemesanan.php?bayar=pending'],
    ['Pesanan belum bayar', $belum, 'pemesanan.php?status=Belum+Bayar'],
    ['Kebaya sedang disewa (pcs)', $aktif, 'pemesanan.php'],
    ['Lewat tanggal kembali', $telat, 'pemesanan.php?telat=1'],
    ['Varian stok ≤ 1', $tipis, 'produk.php'],
    ['Pemasukan terverifikasi', rupiah($omzet), 'pemesanan.php'],
];
echo '<div class="grid">';
foreach ($kartu as [$t, $v, $u]) echo '<a href="' . $u . '"><div class="card"><span class="muted">' . esc($t) . '</span><strong>' . esc($v) . '</strong></div></a>';
echo '</div><h2>Pembayaran terbaru yang perlu diverifikasi</h2><table><tr><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Jumlah</th><th></th></tr>';
$q = $pdo->query("SELECT b.*, c.nama_lengkap FROM pembayaran b JOIN pemesanan o USING(id_pemesanan) JOIN pelanggan c USING(id_pelanggan)
                  WHERE b.status_pembayaran = 'Belum Lunas' ORDER BY b.id_pembayaran DESC LIMIT 8");
$ada = false;
foreach ($q as $r) {
    $ada = true;
    echo '<tr><td>#' . $r['id_pemesanan'] . '</td><td>' . esc($r['nama_lengkap']) . '</td><td>' . esc($r['jenis_pembayaran']) . '</td><td>' . rupiah($r['jumlah_bayar'])
       . '</td><td><a class="btn s" href="detail.php?id=' . $r['id_pemesanan'] . '">Periksa</a></td></tr>';
}
if (!$ada) echo '<tr><td colspan="5" class="muted">Tidak ada.</td></tr>';
echo '</table>';
page_foot();
