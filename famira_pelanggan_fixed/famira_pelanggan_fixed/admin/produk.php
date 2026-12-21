<?php
require __DIR__ . '/_init.php';
admin_required();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $idp  = (int) ($_POST['id_produk'] ?? 0);
    try {
        if ($aksi === 'simpan') {
            $nama  = trim((string) $_POST['nama_produk']);
            $harga = (int) $_POST['harga_sewa'];
            if ($nama === '' || mb_strlen($nama) > 50) throw new RuntimeException('Nama produk wajib diisi (maks 50 karakter).');
            if ($harga < 1) throw new RuntimeException('Harga sewa harus lebih dari 0.');
            $img = save_upload($_FILES['gambar'] ?? null, 'produk', false);
            if ($idp) {
                $old = $pdo->prepare('SELECT gambar FROM produk WHERE id_produk = ?'); $old->execute([$idp]); $oldImg = $old->fetchColumn();
                $pdo->prepare('UPDATE produk SET nama_produk = ?, harga_sewa = ?, gambar = COALESCE(?, gambar) WHERE id_produk = ?')->execute([$nama, $harga, $img, $idp]);
                if ($img && $oldImg) @unlink(UPLOAD_ROOT . '/' . $oldImg);
            } else {
                $pdo->prepare('INSERT INTO produk (nama_produk, harga_sewa, gambar) VALUES (?, ?, ?)')->execute([$nama, $harga, $img]);
            }
            flash('Produk disimpan.');
        } elseif ($aksi === 'hapus') {
            $old = $pdo->prepare('SELECT gambar FROM produk WHERE id_produk = ?'); $old->execute([$idp]); $oldImg = $old->fetchColumn();
            $pdo->prepare('DELETE FROM produk WHERE id_produk = ?')->execute([$idp]);
            if ($oldImg) @unlink(UPLOAD_ROOT . '/' . $oldImg);
            flash('Produk dihapus.');
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') throw $e;
        flash('Produk tidak bisa dihapus: masih punya varian/riwayat pesanan. Hapus varian yang belum dipakai, atau biarkan stoknya 0.', 'err');
    }
    redirect('produk.php');
}

$edit = null;
if (!empty($_GET['edit'])) { $e = $pdo->prepare('SELECT * FROM produk WHERE id_produk = ?'); $e->execute([(int) $_GET['edit']]); $edit = $e->fetch() ?: null; }
$list = $pdo->query('SELECT p.*, COUNT(v.id_varian) AS n_varian, COALESCE(SUM(v.stok_tersedia),0) AS tersedia, COALESCE(SUM(v.stok_total),0) AS total
                     FROM produk p LEFT JOIN varian_produk v USING(id_produk) GROUP BY p.id_produk ORDER BY p.id_produk');

page_head('Produk', 'produk.php'); ?>
<form method="post" enctype="multipart/form-data" class="row card"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_produk" value="<?= $edit['id_produk'] ?? 0 ?>">
  <label>Nama produk<input name="nama_produk" maxlength="50" required value="<?= esc($edit['nama_produk'] ?? '') ?>"></label>
  <label>Harga sewa (per <?= DURASI_HARI ?> hari)<input name="harga_sewa" type="number" min="1" required value="<?= esc($edit['harga_sewa'] ?? 75000) ?>"></label>
  <label>Gambar (JPG/PNG/WebP, maks 4 MB)<input name="gambar" type="file" accept="image/*"></label>
  <button><?= $edit ? 'Simpan perubahan' : 'Tambah produk' ?></button><?php if ($edit) echo '<a class="btn s" href="produk.php">Batal</a>'; ?></form>
<table><tr><th></th><th>Produk</th><th class="r2">Harga</th><th>Stok (tersedia/total)</th><th></th></tr>
<?php foreach ($list as $p): ?>
<tr><td><?= $p['gambar'] ? '<img class="th" src="../uploads/' . esc($p['gambar']) . '" alt="">' : '' ?></td><td><b><?= esc($p['nama_produk']) ?></b><br><span class="muted"><?= $p['n_varian'] ?> varian</span></td>
<td class="r2"><?= rupiah($p['harga_sewa']) ?></td><td><?= $p['tersedia'] ?> / <?= $p['total'] ?></td>
<td><a class="btn" href="varian.php?id_produk=<?= $p['id_produk'] ?>">Varian & stok</a> <a class="btn s" href="?edit=<?= $p['id_produk'] ?>">Ubah</a>
<form method="post" style="display:inline" onsubmit="return confirm('Hapus produk ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_produk" value="<?= $p['id_produk'] ?>"><button class="d">Hapus</button></form></td></tr>
<?php endforeach; ?></table>
<?php page_foot();
