<?php
require __DIR__ . '/_init.php';
admin_required();
$q = '%' . trim((string) ($_GET['q'] ?? '')) . '%';
$s = db()->prepare('SELECT c.*, COUNT(o.id_pemesanan) AS n_pesanan FROM pelanggan c LEFT JOIN pemesanan o USING(id_pelanggan)
                    WHERE c.nama_lengkap LIKE ? OR c.email LIKE ? OR c.no_hp LIKE ? GROUP BY c.id_pelanggan ORDER BY c.id_pelanggan DESC LIMIT 200');
$s->execute([$q, $q, $q]);
page_head('Pelanggan', 'pelanggan.php'); ?>
<form class="row card" method="get"><label>Cari<input name="q" value="<?= esc($_GET['q'] ?? '') ?>"></label><button>Cari</button></form>
<table><tr><th>Nama</th><th>Kontak</th><th>Alamat</th><th>TB/BB</th><th>Ukuran</th><th>Pesanan</th></tr>
<?php foreach ($s as $c): ?>
<tr><td><?= esc($c['nama_lengkap']) ?></td><td><?= esc($c['email']) ?><br><?= esc($c['no_hp']) ?></td><td><?= esc($c['alamat']) ?></td>
<td><?= esc($c['tinggi_badan']) ?> / <?= esc($c['berat_badan']) ?></td><td><?= esc($c['rekomendasi_ukuran'] ?: '-') ?></td>
<td><a href="pemesanan.php?q=<?= urlencode($c['nama_lengkap']) ?>"><?= $c['n_pesanan'] ?></a></td></tr>
<?php endforeach; ?></table>
<?php page_foot();
