<?php
require __DIR__ . '/_init.php';
$adm = admin_required();
$pdo = db();
$id  = (int) ($_GET['id'] ?? 0);

$s = $pdo->prepare('SELECT o.*, c.nama_lengkap, c.no_hp, c.alamat, c.tinggi_badan, c.berat_badan, c.rekomendasi_ukuran
                    FROM pemesanan o JOIN pelanggan c USING(id_pelanggan) WHERE o.id_pemesanan = ?');
$s->execute([$id]);
$o = $s->fetch();
if (!$o) { http_response_code(404); exit('Pemesanan tidak ditemukan.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        switch ($_POST['aksi'] ?? '') {
            case 'status_kebaya':
                ubah_status_kebaya($pdo, (int) $_POST['id_detail'], (string) $_POST['status']);
                flash('Status kebaya diperbarui.');
                break;
            case 'verifikasi':
                // pastikan pembayaran milik pesanan ini
                $c = $pdo->prepare('SELECT 1 FROM pembayaran WHERE id_pembayaran = ? AND id_pemesanan = ?');
                $c->execute([(int) $_POST['id_pembayaran'], $id]);
                if (!$c->fetchColumn()) throw new RuntimeException('Pembayaran tidak ditemukan.');
                verifikasi_pembayaran($pdo, (int) $_POST['id_pembayaran'], $adm['id']);
                flash('Pembayaran diverifikasi & nota diterbitkan.');
                break;
            case 'tolak':
                $d = $pdo->prepare("DELETE FROM pembayaran WHERE id_pembayaran = ? AND id_pemesanan = ? AND status_pembayaran = 'Belum Lunas'");
                $d->execute([(int) $_POST['id_pembayaran'], $id]);
                flash($d->rowCount() ? 'Pembayaran ditolak. Pelanggan dapat mengunggah ulang bukti.' : 'Tidak ada yang dihapus.', $d->rowCount() ? 'ok' : 'err');
                break;
            case 'cash':
                $jenis = $_POST['jenis'] === 'DP 50%' ? 'DP 50%' : 'Pelunasan';
                $idB = buat_pembayaran($pdo, $id, $jenis, 'cash', null);
                verifikasi_pembayaran($pdo, $idB, $adm['id']);
                flash('Pembayaran tunai dicatat & nota diterbitkan.');
                break;
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('detail.php?id=' . $id);
}

$det = $pdo->prepare('SELECT d.*, p.nama_produk, v.warna, v.ukuran FROM detail_pemesanan d
                      JOIN varian_produk v USING(id_varian) JOIN produk p USING(id_produk) WHERE d.id_pemesanan = ?');
$det->execute([$id]);
$pay = $pdo->prepare('SELECT b.*, n.id_nota FROM pembayaran b LEFT JOIN nota n USING(id_pembayaran) WHERE b.id_pemesanan = ? ORDER BY b.id_pembayaran');
$pay->execute([$id]);
$paid = total_terbayar($pdo, $id);
$next = ['Belum Diambil' => 'Berlangsung', 'Berlangsung' => 'Selesai'];
$nextLabel = ['Berlangsung' => 'Tandai diambil', 'Selesai' => 'Tandai dikembalikan'];

page_head('Pemesanan #' . $id, 'pemesanan.php'); ?>
<div class="card">
  <b><?= esc($o['nama_lengkap']) ?></b> · <?= esc($o['no_hp']) ?><br><?= esc($o['alamat']) ?><br>
  <span class="muted">TB <?= esc($o['tinggi_badan']) ?> cm · BB <?= esc($o['berat_badan']) ?> kg · saran ukuran <?= esc($o['rekomendasi_ukuran'] ?: '-') ?></span><br><br>
  Dipesan <?= esc($o['tgl_pemesanan']) ?> · Sewa <b><?= esc($o['tgl_mulai_sewa']) ?></b> s/d <b><?= esc($o['tgl_pengembalian']) ?></b> · <?= badge($o['status_pemesanan']) ?>
  <?php if ($o['foto_ktp']): ?> · <a href="file.php?t=ktp&id=<?= $id ?>" target="_blank">Lihat KTP</a><?php endif; ?>
</div>

<h2>Kebaya</h2>
<table><tr><th>Kebaya</th><th>Jml</th><th class="r2">Subtotal</th><th>Status</th><th></th></tr>
<?php foreach ($det as $d): ?>
<tr><td><?= esc($d['nama_produk']) ?> — <?= esc($d['warna']) ?> (<?= esc($d['ukuran']) ?>)</td><td><?= $d['jumlah'] ?></td><td class="r2"><?= rupiah($d['subtotal']) ?></td>
<td><?= badge($d['status_kebaya']) ?></td><td>
<?php if (isset($next[$d['status_kebaya']])): ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="status_kebaya"><input type="hidden" name="id_detail" value="<?= $d['id_detail'] ?>">
<input type="hidden" name="status" value="<?= $next[$d['status_kebaya']] ?>"><button class="s"><?= $nextLabel[$next[$d['status_kebaya']]] ?></button></form>
<?php endif; ?></td></tr>
<?php endforeach; ?>
<tr><td colspan="2"><b>Total</b></td><td class="r2"><b><?= rupiah($o['total_harga']) ?></b></td><td colspan="2" class="muted">DP 50% = <?= rupiah($o['total_dp']) ?> · terbayar <?= rupiah($paid) ?> · sisa <?= rupiah(max(0, $o['total_harga'] - $paid)) ?></td></tr></table>

<h2>Pembayaran</h2>
<table><tr><th>#</th><th>Jenis</th><th>Metode</th><th class="r2">Jumlah</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($pay as $b): ?>
<tr><td><?= $b['id_pembayaran'] ?></td><td><?= esc($b['jenis_pembayaran']) ?></td><td><?= esc($b['metode']) ?>
<?php if ($b['bukti_pembayaran']): ?> · <a href="file.php?t=bukti&id=<?= $b['id_pembayaran'] ?>" target="_blank">bukti</a><?php endif; ?></td>
<td class="r2"><?= rupiah($b['jumlah_bayar']) ?></td><td><?= badge($b['status_pembayaran']) ?></td><td>
<?php if ($b['status_pembayaran'] === 'Belum Lunas'): ?>
<form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id_pembayaran" value="<?= $b['id_pembayaran'] ?>">
<button name="aksi" value="verifikasi">Verifikasi</button> <button name="aksi" value="tolak" class="d" onclick="return confirm('Tolak & hapus pembayaran ini?')">Tolak</button></form>
<?php elseif ($b['id_nota']): ?><a class="btn s" href="nota.php?id=<?= $b['id_nota'] ?>" target="_blank">Nota</a><?php endif; ?></td></tr>
<?php endforeach; ?></table>

<?php if ($paid < $o['total_harga']): ?>
<form method="post" class="row card" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="aksi" value="cash">
  <label>Catat pembayaran tunai (langsung terverifikasi)<select name="jenis">
    <?php if ($paid == 0): ?><option>DP 50%</option><?php endif; ?><option>Pelunasan</option></select></label>
  <button>Catat & terbitkan nota</button></form>
<?php endif; ?>
<?php page_foot();
