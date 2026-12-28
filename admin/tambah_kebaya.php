<?php
require_once __DIR__ . "/kebaya_fungsi.php";

$nilai = ["nama" => "", "harga" => "", "deskripsi" => "", "hex" => "#88FB54", "ukuran" => "", "stok" => "0"];
$galat = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach ($nilai as $k => $_) $nilai[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : $nilai[$k];
    $nilai["hex"] = strtoupper($nilai["hex"]);
    $harga = (int) preg_replace('/\D/', "", $nilai["harga"]);
    $fotoBaru = null;

    if (!tokenValid())                                               $galat = "Sesi form tidak valid atau file terlalu besar. Coba lagi.";
    elseif ($nilai["nama"] === "" || mb_strlen($nilai["nama"]) > 50)  $galat = "Nama kebaya wajib diisi, maksimal 50 karakter.";
    elseif ($harga < 1 || $harga > 99999999)                         $galat = "Harga sewa harus berupa angka lebih dari 0.";
    elseif (mb_strlen(str_replace("\r\n", "\n", $nilai["deskripsi"])) > 500)                    $galat = "Deskripsi maksimal 500 karakter.";
    elseif (($galatW = galatHex($nilai["hex"])) !== "")               $galat = $galatW;
    elseif (!in_array($nilai["ukuran"], DAFTAR_UKURAN, true))        $galat = "Pilih ukuran kebaya.";
    elseif (!ctype_digit($nilai["stok"]) || (int) $nilai["stok"] < 1 || (int) $nilai["stok"] > 9999) $galat = "Jumlah kebaya harus angka 1 sampai 9999.";
    else {
        $stok = (int) $nilai["stok"];
        try {
            // Kebaya aktif didahulukan; kebaya yang pernah dihapus (soft delete) dengan nama sama akan diaktifkan kembali
            $q = $conn->prepare("SELECT id_produk, gambar AS foto FROM produk WHERE LOWER(nama_produk) = LOWER(?)
                                 ORDER BY (deleted_at IS NULL) DESC, id_produk LIMIT 1");
            $q->bind_param("s", $nilai["nama"]);
            $q->execute();
            $ada = $q->get_result()->fetch_assoc();   // nama sama = tambah varian di kebaya yang sudah ada

            $warnaSimpan = gabungWarna($nilai["hex"]);
            $batas = batasKolomWarna($conn);

            if ($batas && mb_strlen($warnaSimpan) > $batas) {
                $galat = pesanKolomWarna($batas);
            } elseif ($ada && varianKembar($conn, (int) $ada["id_produk"], $nilai["hex"], $nilai["ukuran"])) {
                $galat = "Varian dengan warna dan ukuran yang sama sudah ada. Gunakan Edit untuk mengubah stoknya.";
            } else {
                $fotoBaru = unggahFoto($_FILES["foto"] ?? [], $galat);
                $fotoLamaWarna = $ada ? fotoWarna($conn, (int) $ada["id_produk"], $nilai["hex"]) : null;
                if (!$galat && !$fotoBaru && !$fotoLamaWarna) $galat = "Foto wajib diunggah untuk kebaya atau warna baru.";
            }

            if (!$galat) {
                $conn->begin_transaction();
                try {
                    if ($ada) {
                        $idProduk = (int) $ada["id_produk"];
                        $foto = $ada["foto"] ?: $fotoBaru;   // foto utama tidak ditimpa warna lain
                        $q = $conn->prepare("UPDATE produk SET deskripsi = ?, harga_sewa = ?, gambar = ?, deleted_at = NULL WHERE id_produk = ?");
                        $q->bind_param("sisi", $nilai["deskripsi"], $harga, $foto, $idProduk);
                        $q->execute();
                    } else {
                        $q = $conn->prepare("INSERT INTO produk (nama_produk, deskripsi, harga_sewa, gambar) VALUES (?, ?, ?, ?)");
                        $q->bind_param("ssis", $nilai["nama"], $nilai["deskripsi"], $harga, $fotoBaru);
                        $q->execute();
                        $idProduk = (int) $conn->insert_id;
                    }
                    $q = $conn->prepare("INSERT INTO varian_produk (id_produk, warna, ukuran, stok_total, stok_tersedia) VALUES (?, ?, ?, ?, ?)");
                    $q->bind_param("issii", $idProduk, $warnaSimpan, $nilai["ukuran"], $stok, $stok);   // stok awal: total = tersedia
                    $q->execute();
                    $idVarian = (int) $conn->insert_id;
                    $fotoLama = pasangFotoWarna($conn, $idProduk, $nilai["hex"], $fotoBaru ?? $fotoLamaWarna);
                    $conn->commit();
                } catch (Throwable $ex) {
                    $conn->rollback();
                    throw $ex;
                }
                foreach ($fotoLama as $f) hapusFotoTakTerpakai($conn, $f);
                setPesan("Kebaya " . kode($idVarian) . " berhasil ditambahkan" . ($ada ? " sebagai varian baru dari kebaya yang sudah ada." : "."));
                header("Location: kelola_kebaya.php");
                exit;
            }
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $galat = "Data gagal disimpan karena masalah database. (Detail: " . $ex->getMessage() . ")";
        }
        if ($galat && $fotoBaru) hapusFoto($fotoBaru);   // simpan gagal: jangan tinggalkan file yatim
    }
}

$fotoSaatIni = ""; $labelStok = "Jumlah"; $teksSimpan = "Simpan Kebaya";
kepalaHtml("Tambah Kebaya");
tampilSidebar();
?>
<main class="halaman-kebaya">
  <?php kepalaHalaman("Tambah Kebaya") ?>
  <?php if ($galat): ?><p class="pesan-kebaya galat" role="alert"><?= e($galat) ?></p><?php endif ?>
  <form class="kartu-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
    <?php formKebaya($nilai, $fotoSaatIni, $labelStok, $teksSimpan) ?>
  </form>
</main>
<?php skripKebaya() ?>
