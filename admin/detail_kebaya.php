<?php
require_once __DIR__ . "/kebaya_fungsi.php";

$id = (int) ($_GET["id"] ?? 0);
$v = null; $sewa = []; $galat = false;
try {
    $v = $id > 0 ? ambilVarian($conn, $id) : null;
    if ($v) $sewa = daftarSewa($conn, $id);
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    $galat = true;
}
if (!$v && !$galat) {
    setPesan("Data kebaya tidak ditemukan.", "galat");
    header("Location: kelola_kebaya.php");
    exit;
}

$disewa = 0;
foreach ($sewa as $s) $disewa += (int) $s["jumlah"];
$stok = $v ? (int) $v["stok"] : 0;
$tersedia = max(0, $stok - $disewa);
$namaLengkap = $v ? namaVarian($v) : "";

kepalaHtml("Detail Kebaya");
tampilSidebar();
?>
<main class="halaman-kebaya">
  <?php kepalaHalaman("Detail Kebaya", "Atur data kebaya yang tersedia di toko") ?>
  <?php tampilPesan() ?>
  <a class="btn-kembali" href="kelola_kebaya.php">Kembali ke kelola kebaya <?= ikonK("panah") ?></a>

  <?php if ($galat): ?>
    <p class="pesan-kebaya galat">Data kebaya gagal dimuat. Cek log error PHP.</p>
  <?php else: ?>
  <section class="kotak-detail">
    <h2 class="judul-kotak">Informasi Lengkap Kebaya</h2>
    <div class="isi-detail">
      <div class="kolom-foto">
        <div class="foto-besar">
          <?php if ($v["foto"]): ?><img src="<?= e(fotoUrl($v["foto"])) ?>" alt="<?= e($v["nama_produk"]) ?>"><?php else: ?><?= ikon("baju") ?><?php endif ?>
        </div>
        <div class="aksi-detail">
          <a class="btn-penuh" href="edit_kebaya.php?id=<?= $id ?>">Edit</a>
          <button type="button" class="btn-penuh" data-hapus="<?= $id ?>" data-nama="<?= e($namaLengkap) ?>">Hapus</button>
        </div>
      </div>
      <div class="kolom-info">
        <p class="label-kecil">Nama Kebaya</p>
        <p class="nama-besar"><?= e($v["nama_produk"]) ?></p>
        <div class="kisi-info">
          <div class="info"><span>Warna</span><b class="warna"><i style="background:<?= e(warnaAman($v["warna"])) ?>"></i><?= e(namaWarna($v["warna"])) ?></b></div>
          <div class="info"><span>Ukuran</span><b><?= e($v["ukuran"]) ?></b></div>
          <div class="info"><span>Harga Sewa</span><b><?= rupiah($v["harga_sewa"]) ?></b></div>
          <div class="info"><span>Jumlah Kebaya</span><b><?= $stok ?></b></div>
          <div class="info"><span>Stok Tersedia</span><b><?= $tersedia ?></b></div>
          <div class="info"><span>Jumlah Disewa</span><b><?= $disewa ?></b></div>
        </div>
        <div class="info deskripsi"><span>Deskripsi</span><p><?= $v["deskripsi"] !== null && $v["deskripsi"] !== "" ? nl2br(e($v["deskripsi"])) : "-" ?></p></div>
      </div>
    </div>
  </section>

  <section class="kotak-detail">
    <h2 class="judul-kotak">Kebaya Yang Masih Disewa</h2>
    <div class="tabel-bungkus">
      <table class="tabel tabel-sewa">
        <thead><tr><th>Tanggal mulai</th><th>Tanggal kembali</th><th>Varian kebaya yang disewa</th><th>Penyewa</th><th>Qty</th></tr></thead>
        <tbody>
          <?php foreach ($sewa as $s): ?>
            <tr>
              <td><?= e(tglPanjang($s["tgl_mulai_sewa"])) ?></td>
              <td><?= e(tglPanjang($s["tgl_pengembalian"])) ?></td>
              <td><?= e($v["nama_produk"] . "-" . namaWarna($v["warna"]) . "(" . $v["ukuran"] . ")") ?></td>
              <td><?= e($s["nama_lengkap"]) ?></td>
              <td><?= (int) $s["jumlah"] ?></td>
            </tr>
          <?php endforeach ?>
          <?php if (!$sewa): ?><tr><td colspan="5" class="kosong-teks">Tidak ada kebaya yang sedang disewa.</td></tr><?php endif ?>
        </tbody>
      </table>
    </div>
  </section>
  <?php endif ?>
</main>

<?php modalHapus() ?>
<?php skripKebaya() ?>
