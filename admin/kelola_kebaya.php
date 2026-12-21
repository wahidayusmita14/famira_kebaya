<?php
require_once __DIR__ . "/kebaya_fungsi.php";

/* ===== Hapus kebaya (dikirim dari pop-up) ===== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!tokenValid()) { setPesan("Sesi tidak valid. Muat ulang halaman lalu coba lagi.", "galat"); header("Location: kelola_kebaya.php"); exit; }

    $id = (int) ($_POST["id"] ?? 0);
    try {
        $v = $id > 0 ? ambilVarian($conn, $id) : null;
        if (!$v) {
            setPesan("Data kebaya tidak ditemukan.", "galat");
        } else {
            // SOFT DELETE: kebaya hanya diberi tanda deleted_at sehingga hilang dari halaman admin,
            // tetapi barisnya tetap ada di database. Foto kebaya juga tidak dihapus dari server karena
            // masih dipakai untuk menampilkan riwayat transaksi lama.
            $conn->begin_transaction();
            try {
                $q = $conn->prepare("UPDATE varian_produk SET deleted_at = NOW() WHERE id_varian = ? AND deleted_at IS NULL");
                $q->bind_param("i", $id);
                $q->execute();

                $idProduk = (int) $v["id_produk"];
                $q = $conn->prepare("SELECT COUNT(*) FROM varian_produk WHERE id_produk = ? AND deleted_at IS NULL");
                $q->bind_param("i", $idProduk);
                $q->execute();
                if ((int) $q->get_result()->fetch_row()[0] === 0) {   // varian terakhir: kebayanya juga ikut disembunyikan
                    $q = $conn->prepare("UPDATE produk SET deleted_at = NOW() WHERE id_produk = ? AND deleted_at IS NULL");
                    $q->bind_param("i", $idProduk);
                    $q->execute();
                }
                $conn->commit();
            } catch (Throwable $ex) {
                $conn->rollback();
                throw $ex;
            }
            setPesan("Kebaya " . kode($id) . " berhasil dihapus.");
        }
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        setPesan("Kebaya gagal dihapus karena masalah database.", "galat");
    }
    header("Location: kelola_kebaya.php");
    exit;
}

/* Stok tersedia = stok total dikurangi kebaya yang sudah dipesan (belum Selesai/dikembalikan, pesanan tidak Gagal).
 * Jadi stok langsung berkurang begitu ada pemesanan dan bertambah lagi saat kebaya dikembalikan. */
const SQL_STOK_TERSEDIA = "GREATEST(0, v.stok_total - COALESCE((
        SELECT SUM(d.jumlah) FROM detail_pemesanan d
        JOIN pemesanan o ON o.id_pemesanan = d.id_pemesanan
        WHERE d.id_varian = v.id_varian AND d.status_kebaya <> 'Selesai' AND o.status_pemesanan <> 'Gagal'
          AND o.deleted_at IS NULL), 0))";

$perHal = 10;
$hal = max(1, (int) ($_GET["hal"] ?? 1));
$maksHal = 1; $baris = []; $galat = false;
$totalKoleksi = 0; $totalStok = 0;

try {
    $totalKoleksi = (int) $conn->query("SELECT COUNT(*) FROM produk WHERE deleted_at IS NULL")->fetch_row()[0];
    $totalStok    = (int) $conn->query("SELECT COALESCE(SUM(" . SQL_STOK_TERSEDIA . "), 0) FROM varian_produk v WHERE v.deleted_at IS NULL")->fetch_row()[0];
    $totalVarian  = (int) $conn->query("SELECT COUNT(*) FROM varian_produk WHERE deleted_at IS NULL")->fetch_row()[0];
    $maksHal = max(1, (int) ceil($totalVarian / $perHal));
    $hal = min($hal, $maksHal);
    $offset = ($hal - 1) * $perHal;
    $baris = $conn->query("SELECT v.id_varian, v.warna, v.ukuran, " . SQL_STOK_TERSEDIA . " AS stok, p.nama_produk, p.harga_sewa, p.gambar AS foto
                           FROM varian_produk v JOIN produk p ON p.id_produk = v.id_produk
                           WHERE v.deleted_at IS NULL
                           ORDER BY v.id_varian LIMIT $perHal OFFSET $offset")->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    $galat = true;
}
$tersedia = $totalStok;   // jumlah stok tersedia dari semua varian

/* Pesanan yang menunggu verifikasi admin (stoknya sudah ditahan, jadi sudah mengurangi angka stok di atas) */
$menungguTotal = 0; $menungguVarian = [];
try {
    $menungguTotal = (int) $conn->query("SELECT COUNT(*) FROM pemesanan WHERE status_pemesanan = 'Menunggu Konfirmasi' AND deleted_at IS NULL")->fetch_row()[0];
    $m = $conn->query("SELECT d.id_varian, SUM(d.jumlah) AS qty FROM detail_pemesanan d
                       JOIN pemesanan o ON o.id_pemesanan = d.id_pemesanan
                       WHERE o.status_pemesanan = 'Menunggu Konfirmasi' AND d.status_kebaya <> 'Selesai' AND o.deleted_at IS NULL
                       GROUP BY d.id_varian");
    foreach ($m as $x) $menungguVarian[(int) $x["id_varian"]] = (int) $x["qty"];
} catch (Throwable $ex) {
    error_log($ex->getMessage());
}

kepalaHtml("Kelola Kebaya");
tampilSidebar();
?>
<main class="halaman-kebaya">
  <?php kepalaHalaman("Kelola Kebaya", "Atur data kebaya yang tersedia di toko") ?>
  <?php tampilPesan() ?>
  <?php if ($galat): ?><p class="pesan-kebaya galat">Data kebaya gagal dimuat. Cek log error PHP.</p><?php endif ?>
  <?php if ($menungguTotal > 0): ?>
    <a class="pesan-kebaya menunggu-verif" href="kelola_transaksi.php"><b><?= $menungguTotal ?></b> pesanan menunggu verifikasi pembayaran. Kebaya yang dipesan sudah ditahan dari stok. Klik untuk memeriksa &rarr;</a>
  <?php endif ?>

  <section class="ringkasan dua-kartu">
    <article><span class="bulat"><?= ikon("baju") ?></span><div>Total Kebaya<strong><?= e($totalKoleksi) ?></strong>Koleksi tersedia</div></article>
    <article><span class="bulat"><?= ikon("baju") ?></span><div>Stok Tersedia<strong><?= e($tersedia) ?></strong>Seluruh kebaya</div></article>
  </section>

  <a class="btn-tambah" href="tambah_kebaya.php"><?= ikonK("plus") ?> Tambah Kebaya</a>

  <div class="tabel-bungkus">
    <table class="tabel">
      <thead>
        <tr><th>Id kebaya</th><th>Foto</th><th>Nama Kebaya</th><th>Warna</th><th>Ukuran</th><th>Stok</th><th>Harga</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php foreach ($baris as $r): $nama = $r["nama_produk"] . " - " . namaWarna($r["warna"]) . " (" . $r["ukuran"] . ")"; ?>
          <tr>
            <td class="kode"><?php if ((int) $r["stok"] <= STOK_TIPIS): ?><span class="tipis" title="Stok menipis"><?= ikonK("info") ?></span><?php endif ?><?= kode($r["id_varian"]) ?></td>
            <td><span class="thumb"><?php if ($r["foto"]): ?><img src="<?= e(fotoUrl($r["foto"])) ?>" alt="<?= e($r["nama_produk"]) ?>" loading="lazy"><?php else: ?><?= ikon("baju") ?><?php endif ?></span></td>
            <td><?= e($r["nama_produk"]) ?></td>
            <td><span class="warna"><i style="background:<?= e(warnaAman($r["warna"])) ?>"></i><?= e(namaWarna($r["warna"])) ?></span></td>
            <td><?= e($r["ukuran"]) ?></td>
            <td><?= e($r["stok"]) ?><?php if (!empty($menungguVarian[(int) $r["id_varian"]])): ?><small class="verif-kecil"><?= $menungguVarian[(int) $r["id_varian"]] ?> menunggu verifikasi</small><?php endif ?></td>
            <td><?= rupiah($r["harga_sewa"]) ?></td>
            <td>
              <span class="aksi">
                <a href="edit_kebaya.php?id=<?= (int) $r["id_varian"] ?>" title="Edit" aria-label="Edit <?= e($nama) ?>"><?= ikonK("pensil") ?></a>
                <a href="detail_kebaya.php?id=<?= (int) $r["id_varian"] ?>" title="Lihat detail" aria-label="Detail <?= e($nama) ?>"><?= ikonK("mata") ?></a>
                <button type="button" title="Hapus" aria-label="Hapus <?= e($nama) ?>" data-hapus="<?= (int) $r["id_varian"] ?>" data-nama="<?= e($nama) ?>"><?= ikonK("sampah") ?></button>
              </span>
            </td>
          </tr>
        <?php endforeach ?>
        <?php if (!$baris): ?>
          <tr><td class="kosong-teks" colspan="8"><?= $galat ? "Data kebaya tidak dapat dimuat." : "Belum ada kebaya." ?></td></tr>
        <?php endif ?>
      </tbody>
    </table>
  </div>

  <?php if ($maksHal > 1): ?>
    <nav class="halaman" aria-label="Halaman">
      <?php if ($hal > 1): ?><a href="?hal=<?= $hal - 1 ?>">‹</a><?php endif ?>
      <?php for ($i = 1; $i <= $maksHal; $i++): ?><a href="?hal=<?= $i ?>" class="<?= $i === $hal ? "ini" : "" ?>"><?= $i ?></a><?php endfor ?>
      <?php if ($hal < $maksHal): ?><a href="?hal=<?= $hal + 1 ?>">›</a><?php endif ?>
    </nav>
  <?php endif ?>
</main>

<?php modalHapus() ?>
<?php skripKebaya() ?>