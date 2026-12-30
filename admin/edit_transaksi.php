<?php
// edit_transaksi.php - edit transaksi, hasilnya disimpan ke database
require "../config.php";
require "fungsi.php";

// ===== Fungsi bantu: nama warna, warna color picker, dan foto kebaya =====
// Supaya tampil sama seperti halaman Kelola Kebaya. Kolom warna di database berisi "Nama|#KODEHEX".
if (!function_exists("pecah_warna_kebaya")) {

    // Lokasi foto kebaya (sama dengan yang dipakai halaman Kelola Kebaya)
    define("FOLDER_KEBAYA_FS", __DIR__ . "/../assets/img/kebaya/");   // lokasi di server
    define("FOLDER_KEBAYA_URL", "../assets/img/kebaya/");             // alamat untuk tag <img>

    /* Kolom warna di database berisi "Nama|#KODEHEX", contoh: "Merah|#800000".
     * Fungsi ini memisahkannya menjadi array: [0] = nama warna, [1] = kode hex. */
    function pecah_warna_kebaya($tersimpan) {
        $s = trim((string) $tersimpan);

        // Data lama: hanya kode hex
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $s)) {
            return [nama_terdekat_kebaya($s), strtoupper($s)];
        }

        // Data baru: Nama|#KODEHEX
        $pos = strrpos($s, "|");
        if ($pos !== false) {
            $nama = trim(substr($s, 0, $pos));
            $hex  = substr($s, $pos + 1);
            if ($nama !== "" && preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
                return [$nama, strtoupper($hex)];
            }
        }

        // Data lama berupa nama biasa (mis. "Merah"): pakai pemetaan warna lama bila ada
        $hex = "#CCCCCC";
        if (function_exists("hex_warna")) {
            $h = hex_warna($s);
            if (is_string($h) && preg_match('/^#[0-9a-fA-F]{6}$/', $h)) {
                $hex = strtoupper($h);
            }
        }
        if ($s === "") {
            $s = "-";
        }
        return [$s, $hex];
    }

    function nama_warna_kebaya($tersimpan) {
        $bagian = pecah_warna_kebaya($tersimpan);
        return $bagian[1];   // yang ditampilkan = kode warna (#RRGGBB), bukan nama
    }

    function hex_warna_kebaya($tersimpan) {
        $bagian = pecah_warna_kebaya($tersimpan);
        return $bagian[1];
    }

    /* Menebak nama warna dari kode hex (hanya untuk data lama yang belum punya nama). */
    function nama_terdekat_kebaya($hex) {
        $daftar = [
            "Hitam" => "#000000", "Putih" => "#FFFFFF", "Abu-abu" => "#808080", "Merah" => "#E53935",
            "Maroon" => "#800000", "Merah Muda" => "#FF8FB8", "Pink" => "#FF4D94", "Fuchsia" => "#C2185B",
            "Oranye" => "#FB8C00", "Kuning" => "#FDD835", "Emas" => "#D4AF37", "Krem" => "#F5E6C8",
            "Coklat" => "#6D4C41", "Hijau" => "#43A047", "Hijau Muda" => "#88FB54", "Hijau Tua" => "#1B5E20",
            "Tosca" => "#00A8A0", "Biru" => "#1E66F5", "Biru Muda" => "#90C3FE", "Navy" => "#0D1B4C",
            "Ungu" => "#7B1FA2", "Lavender" => "#C9A8F0", "Peach" => "#FFCBA4", "Salem" => "#FA8072",
        ];
        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));
        $terbaik = "Hitam";
        $terkecil = 999999999;
        foreach ($daftar as $nama => $h) {
            $r2 = hexdec(substr($h, 1, 2));
            $g2 = hexdec(substr($h, 3, 2));
            $b2 = hexdec(substr($h, 5, 2));
            $rata = ($r + $r2) / 2;
            $jarak = (2 + $rata / 256) * ($r - $r2) * ($r - $r2)
                   + 4 * ($g - $g2) * ($g - $g2)
                   + (2 + (255 - $rata) / 256) * ($b - $b2) * ($b - $b2);
            if ($jarak < $terkecil) {
                $terkecil = $jarak;
                $terbaik = $nama;
            }
        }
        return $terbaik;
    }

    /* Alamat foto kebaya. Foto dicari di folder foto Kelola Kebaya dulu;
     * kalau tidak ada, dicari di folder lama (FOLDER_PRODUK); kalau tetap tidak ada, pakai gambar pengganti. */
    function url_foto_kebaya($nama, $cadangan) {
        $nama = basename((string) $nama);
        if ($nama === "" || $nama === ".") {
            return $cadangan;
        }
        if (is_file(FOLDER_KEBAYA_FS . $nama)) {
            return FOLDER_KEBAYA_URL . rawurlencode($nama);
        }
        if (defined("FOLDER_PRODUK") && function_exists("file_url")) {
            return file_url($nama, FOLDER_PRODUK, $cadangan);
        }
        return $cadangan;
    }

}


$id = (int)(isset($_GET["id"]) ? $_GET["id"] : 0);

// Data transaksi + pelanggan
$t = ambil_satu($conn, "SELECT p.*, pl.nama_lengkap, pl.email, pl.no_hp, pl.alamat
    FROM pemesanan p
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    WHERE p.id_pemesanan = $id AND p.deleted_at IS NULL");

if (!$t) {
    set_pesan("error", "Transaksi tidak ditemukan.");
    header("Location: kelola_transaksi.php");
    exit;
}

function hasil_verifikasi_edit($conn, $id_pemesanan, $bayar, $total) {
    if (!$bayar || (int)$bayar["jumlah_bayar"] <= 0) {
        return null;
    }

    $id_bayar = (int)$bayar["id_pembayaran"];
    $sebelumnya = ambil_satu($conn, "SELECT COALESCE(SUM(jumlah_bayar), 0) AS total
        FROM pembayaran
        WHERE id_pemesanan = " . (int)$id_pemesanan . "
        AND id_pembayaran <> $id_bayar
        AND status_pembayaran IN ('DP 50%', 'Lunas')");
    $dibayar = (int)$sebelumnya["total"] + (int)$bayar["jumlah_bayar"];
    $total = max(0, (int)$total);

    if ($dibayar >= $total) {
        return ["status" => "Lunas", "dp" => $total];
    }

    return ["status" => "DP 50%", "dp" => min($dibayar, $total)];
}

$bayar = ambil_satu($conn, "SELECT id_pembayaran, metode, jenis_pembayaran, jumlah_bayar
    FROM pembayaran WHERE id_pemesanan = $id ORDER BY id_pembayaran DESC LIMIT 1");
$hasil_verifikasi = $t["status_pemesanan"] === STATUS_MENUNGGU
    ? hasil_verifikasi_edit($conn, $id, $bayar, $t["total_harga"])
    : null;

// ======================================================
// PROSES SIMPAN (jalan saat tombol "Simpan Perubahan" ditekan)
// ======================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $nama    = trim($_POST["nama"] ?? "");
        $telepon = trim($_POST["telepon"] ?? "");
        $email   = trim($_POST["email"] ?? "");
        $alamat  = trim($_POST["alamat"] ?? "");
        $mulai   = $_POST["tgl_mulai"] ?? "";
        $kembali = $_POST["tgl_kembali"] ?? "";
        $status  = $t["status_pemesanan"];
        $dp      = (int)($_POST["dp"] ?? 0);

        // Cek isian
        if ($nama === "") throw new Exception("Nama penyewa wajib diisi.");
        if (mb_strlen($nama) > 100)   throw new Exception("Nama penyewa maksimal 100 karakter.");
        if (mb_strlen($email) > 50)   throw new Exception("Email maksimal 50 karakter.");
        if (mb_strlen($alamat) > 150) throw new Exception("Alamat maksimal 150 karakter.");
        if (!preg_match("/^[0-9+ ]{8,15}$/", $telepon)) throw new Exception("Nomor telepon tidak valid (8-15 angka).");
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception("Format email tidak valid.");
        if ($mulai === "" || $kembali === "") throw new Exception("Tanggal sewa wajib diisi.");
        if ($kembali < $mulai) throw new Exception("Tanggal kembali tidak boleh sebelum tanggal mulai.");

        mysqli_begin_transaction($conn);

        // 1. Data pelanggan
        mysqli_query($conn, "UPDATE pelanggan SET
            nama_lengkap = '" . esc($conn, $nama) . "',
            no_hp        = '" . esc($conn, $telepon) . "',
            email        = '" . esc($conn, $email) . "',
            alamat       = '" . esc($conn, $alamat) . "'
            WHERE id_pelanggan = " . (int)$t["id_pelanggan"]);

        // Biaya hari tambahan yang sudah tercatat (total dikurangi jumlah subtotal), dicek sebelum detail diubah
        $lama = ambil_satu($conn, "SELECT COALESCE(SUM(subtotal), 0) AS total FROM detail_pemesanan WHERE id_pemesanan = $id");
        $biaya = max(0, (int)$t["total_harga"] - (int)$lama["total"]);

        // Hitung ulang biaya hanya kalau tanggal sewa diganti (transaksi lama tidak ikut berubah)
        if ($mulai !== substr($t["tgl_mulai_sewa"], 0, 10) || $kembali !== substr($t["tgl_pengembalian"], 0, 10)) {
            if (lama_sewa($mulai, $kembali) < HARI_SEWA) throw new Exception("Lama sewa minimal 3 hari.");
            $biaya = biaya_tambahan($mulai, $kembali);
        }

        // 2. Detail kebaya (bisa diedit selama statusnya belum "Selesai")
        $kebaya_post = isset($_POST["kebaya"]) ? $_POST["kebaya"] : [];
        foreach ($kebaya_post as $id_detail => $isi) {
            $id_detail = (int)$id_detail;
            $d = ambil_satu($conn, "SELECT d.id_detail, d.status_kebaya, d.id_varian, d.jumlah, v.id_produk
                FROM detail_pemesanan d
                JOIN varian_produk v ON v.id_varian = d.id_varian
                WHERE d.id_detail = $id_detail AND d.id_pemesanan = $id");
            if (!$d || $d["status_kebaya"] === "Selesai") continue;

            $jumlah = max(1, (int)($isi["jumlah"] ?? 1));
            $warna  = $isi["warna"] ?? "";
            $ukuran = $isi["ukuran"] ?? "";

            // Cari varian (produk yang sama + warna + ukuran yang dipilih)
            // Varian yang sudah dihapus di Kelola Kebaya tidak bisa dipilih lagi (kecuali varian yang memang sedang dipakai transaksi ini)
            $v = ambil_satu($conn, "SELECT id_varian FROM varian_produk
                WHERE id_produk = " . (int)$d["id_produk"] . "
                AND warna = '" . esc($conn, $warna) . "'
                AND ukuran = '" . esc($conn, $ukuran) . "'
                AND (deleted_at IS NULL OR id_varian = " . (int)$d["id_varian"] . ")");
            if (!$v) throw new Exception("Kombinasi warna " . nama_warna_kebaya($warna) . " ukuran $ukuran tidak tersedia untuk kebaya ini.");

            // Kebaya yang sedang disewa ("Berlangsung") sudah mengurangi stok tersedia.
            // Stok hanya disentuh kalau varian atau jumlahnya benar-benar berubah, dan
            // stok tersedia tidak pernah dibiarkan melewati batas 0 .. stok total (aturan chk_stok di database).
            if ($d["status_kebaya"] === "Berlangsung") {
                $varian_lama  = (int)$d["id_varian"];
                $varian_baru  = (int)$v["id_varian"];
                $jumlah_lama  = (int)$d["jumlah"];

                if ($varian_lama === $varian_baru) {
                    $selisih = $jumlah - $jumlah_lama;   // positif = butuh tambahan stok
                    if ($selisih > 0) {
                        $cek = ambil_satu($conn, "SELECT stok_tersedia FROM varian_produk WHERE id_varian = $varian_baru");
                        if (!$cek || (int)$cek["stok_tersedia"] < $selisih) throw new Exception("Stok kebaya tidak cukup untuk perubahan ini (tersedia: " . (int)($cek["stok_tersedia"] ?? 0) . ").");
                        mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = stok_tersedia - $selisih WHERE id_varian = $varian_baru");
                    } elseif ($selisih < 0) {
                        mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = LEAST(stok_total, stok_tersedia + " . (-$selisih) . ") WHERE id_varian = $varian_baru");
                    }
                } else {
                    // Ganti varian: kembalikan stok varian lama, lalu kurangi stok varian baru
                    mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = LEAST(stok_total, stok_tersedia + $jumlah_lama) WHERE id_varian = $varian_lama");
                    $cek = ambil_satu($conn, "SELECT stok_tersedia FROM varian_produk WHERE id_varian = $varian_baru");
                    if (!$cek || (int)$cek["stok_tersedia"] < $jumlah) throw new Exception("Stok kebaya tidak cukup untuk perubahan ini (tersedia: " . (int)($cek["stok_tersedia"] ?? 0) . ").");
                    mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = stok_tersedia - $jumlah WHERE id_varian = $varian_baru");
                }
            }

            mysqli_query($conn, "UPDATE detail_pemesanan SET
                id_varian = " . (int)$v["id_varian"] . ",
                jumlah    = $jumlah,
                subtotal  = $jumlah * harga_sewa
                WHERE id_detail = $id_detail");
        }

        // 3. Hitung ulang total harga dari semua detail
        $hit = ambil_satu($conn, "SELECT COALESCE(SUM(subtotal), 0) AS total FROM detail_pemesanan WHERE id_pemesanan = $id");
        $total_baru = (int)$hit["total"] + $biaya;

        mysqli_query($conn, "UPDATE pemesanan SET
            tgl_mulai_sewa   = '" . esc($conn, $mulai) . "',
            tgl_pengembalian = '" . esc($conn, $kembali) . "',
            total_harga      = $total_baru
            WHERE id_pemesanan = $id");

        // Total berubah dan belum diverifikasi: DP ikut 50% dari total baru
        if ($status === "Menunggu Konfirmasi" && $total_baru !== (int)$t["total_harga"]) {
            mysqli_query($conn, "UPDATE pemesanan SET total_dp = " . (int)ceil($total_baru / 2) . " WHERE id_pemesanan = $id");
        }

        // Status menunggu verifikasi mengikuti pembayaran terakhir yang masuk.
        if ($status === STATUS_MENUNGGU) {
            $hasil_verifikasi = hasil_verifikasi_edit($conn, $id, $bayar, $total_baru);
            if ($hasil_verifikasi) {
                $status = $hasil_verifikasi["status"];
                $dp = $hasil_verifikasi["dp"];
            }
        }

        // 4. Status + DP (setelah total terbaru tersimpan)
        simpan_status($conn, $id, $status, $dp);

        mysqli_commit($conn);
        set_pesan("sukses", "Transaksi " . kode_transaksi($id) . " berhasil diperbarui.");
        header("Location: kelola_transaksi.php");
        exit;

    } catch (mysqli_sql_exception $ex) {
        mysqli_rollback($conn);
        if ($ex->getCode() == 1062) {
            set_pesan("error", "Email sudah dipakai pelanggan lain.");
        } else {
            set_pesan("error", "Gagal menyimpan: " . $ex->getMessage());
        }
        header("Location: edit_transaksi.php?id=$id");
        exit;
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_pesan("error", $ex->getMessage());
        header("Location: edit_transaksi.php?id=$id");
        exit;
    }
}

// ======================================================
// TAMPILKAN FORM
// ======================================================
$detail = ambil_semua($conn, "SELECT d.*, pr.id_produk, pr.nama_produk, pr.gambar, v.warna, v.ukuran
    FROM detail_pemesanan d
    JOIN varian_produk v ON v.id_varian = d.id_varian
    JOIN produk pr ON pr.id_produk = v.id_produk
    WHERE d.id_pemesanan = $id
    ORDER BY d.id_detail");

$kode  = kode_transaksi($id);
$dp_tampilan = $hasil_verifikasi
    ? (int)$hasil_verifikasi["dp"]
    : (int)$t["total_dp"];
if ($t["status_pemesanan"] === "Lunas") {
    $dp_tampilan = (int)$t["total_harga"];
}
$sisa = max(0, (int)$t["total_harga"] - $dp_tampilan);
?>
<!doctype html>
<html lang="id" class="pg-admin pg-trx">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Transaksi | Famira Kebaya</title>
    <link
      href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="asset/app.css?v=<?= (int) @filemtime(__DIR__ . "/asset/app.css") ?>">
  </head>
  <body>
    <?php sprite_ikon(); include "sidebar.php"; ?>

    <main>
      <header class="page-head">
        <h1>Edit Transaksi</h1>
        <div class="topbar">
          <button type="button" class="icon-btn" aria-label="Notifikasi">
            <svg class="ikon" aria-hidden="true"><use href="#i-bell" /></svg>
          </button>
          <div class="akun">
            <b class="avatar">A</b>
            <div>Admin<small>Administrator</small></div>
          </div>
        </div>
      </header>

      <?php tampil_pesan(); ?>

      <form class="form-edit" action="edit_transaksi.php?id=<?= $id ?>" method="post" autocomplete="off">
        <!-- Informasi transaksi: ID, tanggal, metode TIDAK bisa diedit -->
        <section class="kartu-form kartu-info" aria-labelledby="judul-info">
          <h2 id="judul-info">Informasi Transaksi</h2>
          <div class="baris-info">
            <div class="kolom-info">
              <div class="field">
                <label for="id">ID Transaksi</label>
                <input class="isian" id="id" type="text" value="<?= $kode ?>" readonly style="width: 162px" />
              </div>
              <div class="field">
                <label for="tgl-transaksi">Tanggal Transaksi</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-kalender" /></svg>
                  <input class="isian" id="tgl-transaksi" type="text" value="<?= tgl($t["tgl_pemesanan"]) ?>" readonly style="width: 196px" />
                </div>
              </div>
              <div class="field">
                <label for="metode">Metode Pembayaran</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-dompet" /></svg>
                  <input class="isian" id="metode" type="text" value="<?= $bayar ? e(ucfirst($bayar["metode"])) : "-" ?>" readonly style="width: 204px" />
                </div>
              </div>
            </div>

            <div class="kotak-status">
              <label for="status">Status Transaksi</label>
              <div class="status-display">
                <input class="isian" id="status" type="text" value="<?= e(label_status($t["status_pemesanan"])) ?>" readonly />
                <?php if ($hasil_verifikasi): ?>
                  <span class="jenis-bayar"><?= e($hasil_verifikasi["status"]) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </section>

        <div class="dua-kolom">
          <!-- Data penyewa -->
          <section class="kartu-form kotak" aria-labelledby="judul-penyewa">
            <h2 class="kecil" id="judul-penyewa">
              <svg class="ikon" aria-hidden="true"><use href="#i-orang" /></svg>Data Penyewa
            </h2>
            <div class="tumpuk">
              <div class="field">
                <label for="nama">Nama Penyewa</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-orang" /></svg>
                  <input class="isian" id="nama" name="nama" type="text" value="<?= e($t["nama_lengkap"]) ?>" maxlength="100" required />
                </div>
              </div>
              <div class="field">
                <label for="telepon">Nomor Telepon</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-telp" /></svg>
                  <input class="isian" id="telepon" name="telepon" type="tel" inputmode="tel" value="<?= e($t["no_hp"]) ?>" maxlength="15" pattern="[0-9+ ]{8,15}" required />
                </div>
              </div>
              <div class="field">
                <label for="email">Email</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-surel" /></svg>
                  <input class="isian" id="email" name="email" type="email" value="<?= e($t["email"]) ?>" maxlength="50" required />
                </div>
              </div>
              <div class="field">
                <label for="alamat">Alamat</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-rumah" /></svg>
                  <input class="isian" id="alamat" name="alamat" type="text" value="<?= e($t["alamat"]) ?>" maxlength="150" />
                </div>
              </div>
            </div>
          </section>

          <div class="kolom-kanan">
            <!-- Tanggal penyewaan -->
            <section class="kartu-form" aria-labelledby="judul-tanggal">
              <h2 id="judul-tanggal">Tanggal Penyewaan</h2>
              <div class="grid-2">
                <div class="field">
                  <label for="tgl-mulai">Tanggal Mulai</label>
                  <input class="isian" id="tgl-mulai" name="tgl_mulai" type="date" value="<?= e(substr($t["tgl_mulai_sewa"], 0, 10)) ?>" required />
                </div>
                <div class="field">
                  <label for="tgl-kembali">Tanggal Kembali</label>
                  <input class="isian" id="tgl-kembali" name="tgl_kembali" type="date" value="<?= e(substr($t["tgl_pengembalian"], 0, 10)) ?>" min="<?= e(substr($t["tgl_mulai_sewa"], 0, 10)) ?>" required />
                </div>
              </div>
            </section>

            <!-- Pembayaran -->
            <section class="kartu-form kotak" aria-labelledby="judul-bayar">
              <h2 class="kecil" id="judul-bayar">Pembayaran</h2>
              <div class="grid-2">
                <div class="field">
                  <label for="dp">Uang Muka (DP)</label>
                  <div class="rupiah">
                    <span>Rp</span
                    ><input class="isian" id="dp" name="dp" type="number" inputmode="numeric" min="0" step="1" value="<?= $dp_tampilan ?>" />
                  </div>
                </div>
                <div class="field">
                  <label for="sisa">Sisa Pembayaran</label>
                  <input class="isian sisa" id="sisa" type="text" value="<?= rupiah($sisa) ?>" readonly />
                </div>
              </div>
              <p class="catatan">
                <svg class="ikon" aria-hidden="true"><use href="#i-info" /></svg>
                <span>DP diisi bebas hanya saat status "DP 50%" (otomatis 50% dari total: <b id="teks-total"><?= rupiah($t["total_harga"]) ?></b>). Status "Lunas" = DP penuh, "Belum Bayar" = DP 0. "Menunggu Konfirmasi" dan "Gagal" tidak mengubah DP.</span>
              </p>
            </section>
          </div>
        </div>

        <!-- Edit detail kebaya -->
        <section class="panel-detail" aria-labelledby="judul-detail">
          <div class="kepala">
            <h2
              id="judul-detail"
              style="display: flex; align-items: center; gap: 10px; font: 500 20px var(--font-isi)"
            >
              <svg class="ikon" width="25" height="25" aria-hidden="true"><use href="#i-pensil" /></svg>Edit Detail Kebaya
            </h2>
          </div>

          <div class="daftar-item">
            <?php if (count($detail) === 0): ?>
              <p>Tidak ada kebaya pada transaksi ini.</p>
            <?php endif; ?>

            <?php foreach ($detail as $no => $d): ?>
              <?php
                $bisa_edit = ($d["status_kebaya"] !== "Selesai");   // "Selesai" dikunci karena stok sudah dikembalikan
                $nonaktif  = $bisa_edit ? "" : "disabled";
                $idd = (int)$d["id_detail"];

                // Pilihan warna & ukuran yang ada untuk produk ini
                // Varian yang sudah dihapus tidak ditawarkan lagi, kecuali varian yang sedang dipakai baris ini
                $aktif_varian  = "(deleted_at IS NULL OR id_varian = " . (int)$d["id_varian"] . ")";
                $daftar_warna  = ambil_semua($conn, "SELECT DISTINCT warna FROM varian_produk WHERE id_produk = " . (int)$d["id_produk"] . " AND $aktif_varian ORDER BY warna");
                $daftar_ukuran = ambil_semua($conn, "SELECT DISTINCT ukuran FROM varian_produk WHERE id_produk = " . (int)$d["id_produk"] . " AND $aktif_varian ORDER BY FIELD(ukuran, 'XS','S','M','L','XL','XXL'), ukuran");
              ?>
              <article class="item">
                <span class="nomor-bulat"><?= $no + 1 ?></span>
                <img src="<?= e(url_foto_kebaya($d["gambar"], "https://placehold.co/100x100?text=Kebaya")) ?>" width="100" height="100" alt="<?= e($d["nama_produk"]) ?>" />
                <div class="item-isi">
                  <div class="field lebar2">
                    <label>Nama Kebaya</label>
                    <input class="isian besar" type="text" value="<?= e($d["nama_produk"]) ?>" readonly />
                  </div>
                  <div class="field">
                    <label for="warna-<?= $idd ?>">Warna</label>
                    <!-- Pilih nama warna; bulatan di kanan menampilkan warna dari color picker -->
                    <div style="display: flex; align-items: center; gap: 10px">
                      <select class="isian besar pilih-warna" id="warna-<?= $idd ?>" name="kebaya[<?= $idd ?>][warna]" data-titik="titik-<?= $idd ?>" style="flex: 1; min-width: 0" <?= $nonaktif ?>>
                        <?php foreach ($daftar_warna as $w): ?>
                          <option value="<?= e($w["warna"]) ?>" data-hex="<?= e(hex_warna_kebaya($w["warna"])) ?>" <?= $w["warna"] === $d["warna"] ? "selected" : "" ?>><?= e(nama_warna_kebaya($w["warna"])) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <span class="titik" id="titik-<?= $idd ?>" style="--w: <?= e(hex_warna_kebaya($d["warna"])) ?>; display: inline-block; flex: none; width: 24px; height: 24px; border-radius: 50%; background-color: <?= e(hex_warna_kebaya($d["warna"])) ?>; border: 1px solid rgba(0, 0, 0, 0.15)"></span>
                    </div>
                  </div>
                  <div class="field">
                    <label for="ukuran-<?= $idd ?>">Ukuran</label>
                    <select class="isian besar" id="ukuran-<?= $idd ?>" name="kebaya[<?= $idd ?>][ukuran]" <?= $nonaktif ?>>
                      <?php foreach ($daftar_ukuran as $u): ?>
                        <option value="<?= e($u["ukuran"]) ?>" <?= $u["ukuran"] === $d["ukuran"] ? "selected" : "" ?>><?= e($u["ukuran"]) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="field lebar2">
                    <label for="subtotal-<?= $idd ?>">Subtotal</label>
                    <input class="isian besar" id="subtotal-<?= $idd ?>" type="text" value="<?= rupiah($d["subtotal"]) ?>" readonly />
                  </div>
                  <div class="field">
                    <label for="jumlah-<?= $idd ?>">Jumlah</label>
                    <input
                      class="isian besar jumlah"
                      id="jumlah-<?= $idd ?>"
                      name="kebaya[<?= $idd ?>][jumlah]"
                      type="number" min="1" max="1000" step="1"
                      value="<?= (int)$d["jumlah"] ?>"
                      data-harga="<?= (int)$d["harga_sewa"] ?>"
                      data-sub="subtotal-<?= $idd ?>"
                      style="text-align: center"
                      <?= $nonaktif ?>
                    />
                  </div>
                  <?php if (!$bisa_edit): ?>
                    <p class="ket-kecil">Kebaya ini sudah berstatus "<?= e($d["status_kebaya"]) ?>", jadi tidak bisa diubah.</p>
                  <?php elseif ($d["status_kebaya"] === "Berlangsung"): ?>
                    <p class="ket-kecil">Kebaya ini sedang disewa. Jika warna, ukuran, atau jumlahnya diubah, stok kebaya ikut disesuaikan.</p>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>

          <div class="total-edit">
            <span>Total Harga :</span><strong id="total-harga" data-biaya="<?= max(0, (int)$t["total_harga"] - (int)array_sum(array_column($detail, "subtotal"))) ?>"><?= rupiah($t["total_harga"]) ?></strong>
          </div>
        </section>

        <div class="aksi-form">
          <a class="btn-batal" href="detail_transaksi.php?id=<?= $id ?>">
            <svg class="ikon" aria-hidden="true"><use href="#i-kembali" /></svg>Batal
          </a>
          <button type="submit" class="btn-simpan">
            <svg class="ikon" aria-hidden="true"><use href="#i-simpan" /></svg>Simpan Perubahan
          </button>
        </div>
      </form>
    </main>

  </body>
</html>
