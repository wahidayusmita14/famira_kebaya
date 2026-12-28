<?php
require_once __DIR__ . "/kebaya_fungsi.php";

$id = (int) ($_GET["id"] ?? 0);
$v = null; $galat = ""; $muatGagal = false;
try {
    $v = $id > 0 ? ambilVarian($conn, $id) : null;
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    $muatGagal = true;
}
if (!$v && !$muatGagal) {
    setPesan("Data kebaya tidak ditemukan.", "galat");
    header("Location: kelola_kebaya.php");
    exit;
}

[, $hexLama] = $v ? pecahWarna($v["warna"]) : ["", "#CCCCCC"];
$nilai = $v ? ["nama" => $v["nama_produk"], "harga" => rupiah($v["harga_sewa"]), "deskripsi" => (string) $v["deskripsi"],
               "hex" => $hexLama, "ukuran" => $v["ukuran"], "stok" => (string) $v["stok"]]
           : ["nama" => "", "harga" => "", "deskripsi" => "", "hex" => "#CCCCCC", "ukuran" => "", "stok" => "0"];

if ($v && $_SERVER["REQUEST_METHOD"] === "POST") {
    foreach ($nilai as $k => $_) $nilai[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : $nilai[$k];
    $nilai["hex"] = strtoupper($nilai["hex"]);
    $harga = (int) preg_replace('/\D/', "", $nilai["harga"]);
    $fotoBaru = null;
    $disewa = jumlahDisewa($conn)[$id] ?? 0;

    if (!tokenValid())                                               $galat = "Sesi form tidak valid atau file terlalu besar. Coba lagi.";
    elseif ($nilai["nama"] === "" || mb_strlen($nilai["nama"]) > 50)  $galat = "Nama kebaya wajib diisi, maksimal 50 karakter.";
    elseif ($harga < 1 || $harga > 99999999)                         $galat = "Harga sewa harus berupa angka lebih dari 0.";
    elseif (mb_strlen(str_replace("\r\n", "\n", $nilai["deskripsi"])) > 500)                    $galat = "Deskripsi maksimal 500 karakter.";
    elseif (($galatW = galatHex($nilai["hex"])) !== "")               $galat = $galatW;
    elseif (!in_array($nilai["ukuran"], DAFTAR_UKURAN, true) && $nilai["ukuran"] !== $v["ukuran"]) $galat = "Pilih ukuran kebaya.";
    elseif (!ctype_digit($nilai["stok"]) || (int) $nilai["stok"] > 9999) $galat = "Stok harus angka 0 sampai 9999.";
    elseif ((int) $nilai["stok"] < $disewa)                          $galat = "Stok tidak boleh kurang dari jumlah yang sedang disewa ($disewa).";
    elseif ((int) $v["stok_tersedia"] + ((int) $nilai["stok"] - (int) $v["stok"]) < 0) $galat = "Stok tidak boleh kurang dari jumlah kebaya yang sedang keluar (" . ((int) $v["stok"] - (int) $v["stok_tersedia"]) . ").";
    else {
        $stok = (int) $nilai["stok"];
        $tersediaBaru = (int) $v["stok_tersedia"] + ($stok - (int) $v["stok"]);   // stok tersedia ikut naik/turun sebesar selisih stok total
        $idProduk = (int) $v["id_produk"];
        $warnaSimpan = gabungWarna($nilai["hex"]);
        try {
            $batas = batasKolomWarna($conn);
            if ($batas && mb_strlen($warnaSimpan) > $batas) {
                $galat = pesanKolomWarna($batas);
            } elseif (varianKembar($conn, $idProduk, $nilai["hex"], $nilai["ukuran"], $id)) {
                $galat = "Varian dengan warna dan ukuran yang sama sudah ada pada kebaya ini.";
            } else {
                $fotoBaru = unggahFoto($_FILES["foto"] ?? [], $galat);
            }

            if (!$galat) {
                $fotoVarian = $fotoBaru ?? fotoWarna($conn, $idProduk, $nilai["hex"]) ?? $v["foto"];
                $conn->begin_transaction();
                try {
                    $q = $conn->prepare("UPDATE produk SET nama_produk = ?, deskripsi = ?, harga_sewa = ? WHERE id_produk = ?");
                    $q->bind_param("ssii", $nilai["nama"], $nilai["deskripsi"], $harga, $idProduk);
                    $q->execute();
                    $q = $conn->prepare("UPDATE varian_produk SET warna = ?, ukuran = ?, stok_total = ?, stok_tersedia = ? WHERE id_varian = ?");
                    $q->bind_param("ssiii", $warnaSimpan, $nilai["ukuran"], $stok, $tersediaBaru, $id);
                    $q->execute();
                    $fotoLama = pasangFotoWarna($conn, $idProduk, $nilai["hex"], $fotoVarian);
                    $conn->commit();
                } catch (Throwable $ex) {
                    $conn->rollback();
                    throw $ex;
                }
                foreach ($fotoLama as $f) hapusFotoTakTerpakai($conn, $f);
                setPesan("Kebaya " . kode($id) . " berhasil diperbarui.");
                header("Location: kelola_kebaya.php");
                exit;
            }
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $galat = "Data gagal disimpan karena masalah database. (Detail: " . $ex->getMessage() . ")";
        }
        if ($galat && $fotoBaru) hapusFoto($fotoBaru);
    }
}

$fotoSaatIni = $v ? (string) $v["foto"] : ""; $labelStok = "Stok*"; $teksSimpan = "Simpan Kebaya";
kepalaHtml("Edit Kebaya");
tampilSidebar();
?>
<main class="halaman-kebaya">
  <?php kepalaHalaman("Edit Kebaya", "", '<span class="kode-edit">' . ($v ? e(kode($id)) : "") . '</span>') ?>
  <?php if ($muatGagal): ?><p class="pesan-kebaya galat">Data kebaya gagal dimuat. Cek log error PHP.</p><?php endif ?>
  <?php if ($galat): ?><p class="pesan-kebaya galat" role="alert"><?= e($galat) ?></p><?php endif ?>
  <?php if ($v): ?>
  <form class="kartu-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
    <?php formKebaya($nilai, $fotoSaatIni, $labelStok, $teksSimpan) ?>
    <p class="catatan">Perubahan nama, harga, dan deskripsi berlaku untuk semua varian kebaya ini. Foto berlaku untuk semua ukuran dengan warna yang sama. Warna, ukuran, dan stok hanya untuk varian <?= e(kode($id)) ?>.</p>
  </form>
  <?php endif ?>
</main>
<?php skripKebaya() ?>
