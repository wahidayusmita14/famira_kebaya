<?php
require __DIR__ . '/_init.php';
admin_required();
$where = ['1=1']; $args = [];
if (!empty($_GET['status'])) { $where[] = 'o.status_pemesanan = ?'; $args[] = $_GET['status']; }
if (!empty($_GET['q']))      { $where[] = 'c.nama_lengkap LIKE ?';  $args[] = '%' . $_GET['q'] . '%'; }
if (!empty($_GET['bayar']))  { $where[] = "EXISTS (SELECT 1 FROM pembayaran b WHERE b.id_pemesanan = o.id_pemesanan AND b.status_pembayaran = 'Belum Lunas')"; }
if (!empty($_GET['telat']))  { $where[] = "o.tgl_pengembalian < CURDATE() AND o.status_pemesanan <> 'Belum Bayar' AND EXISTS (SELECT 1 FROM detail_pemesanan d WHERE d.id_pemesanan = o.id_pemesanan AND d.status_kebaya <> 'Selesai')"; }

$s = db()->prepare("SELECT o.*, c.nama_lengkap, c.no_hp,
        (SELECT COUNT(*) FROM pembayaran b WHERE b.id_pemesanan = o.id_pemesanan AND b.status_pembayaran = 'Belum Lunas') AS pending
        FROM pemesanan o JOIN pelanggan c USING(id_pelanggan) WHERE " . implode(' AND ', $where) . ' ORDER BY o.id_pemesanan DESC LIMIT 200');
$s->execute($args);

page_head('Pemesanan', 'pemesanan.php'); ?>
<form class="row card" method="get">
  <label>Cari pelanggan<input name="q" value="<?= esc($_GET['q'] ?? '') ?>"></label>
  <label>Status<select name="status"><option value="">Semua</option>
    <?php foreach (['Belum Bayar', 'DP 50%', 'Lunas'] as $o) echo '<option' . (($_GET['status'] ?? '') === $o ? ' selected' : '') . '>' . $o . '</option>'; ?></select></label>
  <button>Filter</button> <a class="btn s" href="pemesanan.php">Reset</a>
</form>
<table><tr><th>#</th><th>Pelanggan</th><th>Sewa</th><th class="r2">Total</th><th>Status</th><th></th></tr>
<?php foreach ($s as $r): ?>
<tr><td>#<?= $r['id_pemesanan'] ?></td><td><?= esc($r['nama_lengkap']) ?><br><span class="muted"><?= esc($r['no_hp']) ?></span></td>
<td><?= esc($r['tgl_mulai_sewa']) ?> → <?= esc($r['tgl_pengembalian']) ?></td><td class="r2"><?= rupiah($r['total_harga']) ?></td>
<td><?= badge($r['status_pemesanan']) ?><?= $r['pending'] ? ' <span class="b r">verifikasi</span>' : '' ?></td>
<td><a class="btn s" href="detail.php?id=<?= $r['id_pemesanan'] ?>">Detail</a></td></tr>
<?php endforeach; ?></table>
<?php page_foot();
