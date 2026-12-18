<?php
require __DIR__ . '/_init.php';
admin_required();
$pdo = db();
$idp = (int) ($_GET['id_produk'] ?? 0);
$p = $pdo->prepare('SELECT * FROM produk WHERE id_produk = ?'); $p->execute([$idp]);
$produk = $p->fetch();
if (!$produk) { http_response_code(404); exit('Produk tidak ditemukan.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $aksi = $_POST['aksi'] ?? '';
        if ($aksi === 'tambah') {
            $warna = trim((string) $_POST['warna']); $uk = (string) $_POST['ukuran']; $stok = (int) $_POST['stok_total'];
            if ($warna === '' || mb_strlen($warna) > 20)  throw new RuntimeException('Warna wajib diisi (maks 20 karakter).');
            if (!in_array($uk, UKURAN_LIST, true))        throw new RuntimeException('Ukuran tidak valid.');
            if ($stok < 0)                                throw new RuntimeException('Stok tidak boleh negatif.');
            $c = $pdo->prepare('SELECT 1 FROM varian_produk WHERE id_produk = ? AND warna = ? AND ukuran = ?'); $c->execute([$idp, $warna, $uk]);
            if ($c->fetchColumn()) throw new RuntimeException('Varian warna & ukuran itu sudah ada. Ubah stoknya saja.');
            $pdo->prepare('INSERT INTO varian_produk (id_produk, warna, ukuran, stok_total, stok_tersedia) VALUES (?, ?, ?, ?, ?)')->execute([$idp, $warna, $uk, $stok, $stok]);
            flash('Varian ditambahkan.');
        } elseif ($aksi === 'stok') {
            // stok_total baru tidak boleh lebih kecil dari yang sedang disewa; stok_tersedia ikut menyesuaikan
            $pdo->beginTransaction();
            $v = $pdo->prepare('SELECT stok_total, stok_tersedia FROM varian_produk WHERE id_varian = ? AND id_produk = ? FOR UPDATE');
            $v->execute([(int) $_POST['id_varian'], $idp]); $row = $v->fetch();
            $baru = (int) $_POST['stok_total'];
            if (!$row) { $pdo->rollBack(); throw new RuntimeException('Varian tidak ditemukan.'); }
            $dipakai = $row['stok_total'] - $row['stok_tersedia'];
            if ($baru < $dipakai) { $pdo->rollBack(); throw new RuntimeException("Stok total tidak boleh di bawah $dipakai (sedang disewa/dipesan)."); }
            $pdo->prepare('UPDATE varian_produk SET stok_total = ?, stok_tersedia = ? WHERE id_varian = ?')->execute([$baru, $baru - $dipakai, (int) $_POST['id_varian']]);
            $pdo->commit();
            flash('Stok diperbarui.');
        } elseif ($aksi === 'hapus') {
            $pdo->prepare('DELETE FROM varian_produk WHERE id_varian = ? AND id_produk = ?')->execute([(int) $_POST['id_varian'], $idp]);
            flash('Varian dihapus.');
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e->getCode() !== '23000') throw $e;
        flash('Varian tidak bisa dihapus karena sudah pernah dipesan.', 'err');
    }
    redirect('varian.php?id_produk=' . $idp);
}

$list = $pdo->prepare("SELECT * FROM varian_produk WHERE id_produk = ? ORDER BY warna, FIELD(ukuran,'S','M','L','XL','XXL')");
$list->execute([$idp]);

page_head('Varian · ' . $produk['nama_produk'], 'produk.php'); ?>
<p><a href="produk.php">← Kembali ke produk</a></p>
<form method="post" class="row card"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
  <label>Warna<input name="warna" maxlength="20" required placeholder="mis. Navy"></label>
  <label>Ukuran<select name="ukuran"><?php foreach (UKURAN_LIST as $u) echo "<option>$u</option>"; ?></select></label>
  <label>Stok<input name="stok_total" type="number" min="0" value="1" style="width:90px"></label><button>Tambah varian</button></form>
<table><tr><th>Warna</th><th>Ukuran</th><th>Tersedia</th><th>Stok total</th><th></th></tr>
<?php foreach ($list as $v): ?>
<tr><td><i style="display:inline-block;width:12px;height:12px;border-radius:50%;border:1px solid #999;background:<?= hex_warna($v['warna']) ?>"></i> <?= esc($v['warna']) ?></td><td><?= esc($v['ukuran']) ?></td><td><?= $v['stok_tersedia'] ?></td>
<td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="aksi" value="stok"><input type="hidden" name="id_varian" value="<?= $v['id_varian'] ?>">
<input name="stok_total" type="number" min="0" value="<?= $v['stok_total'] ?>" style="width:90px"><button class="s">Simpan</button></form></td>
<td><form method="post" onsubmit="return confirm('Hapus varian ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_varian" value="<?= $v['id_varian'] ?>"><button class="d">Hapus</button></form></td></tr>
<?php endforeach; ?></table>
<?php page_foot();
