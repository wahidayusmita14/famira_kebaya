<?php
// kelola_transaksi.php - daftar semua transaksi (data dari database)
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


// Warna label status pembayaran (hanya tampilan)
function kelas_badge_bayar($status) {
    return "badge-bayar";   // semua status pembayaran memakai warna pink yang sama seperti sebelumnya
}

// Tombol centang muncul kalau transaksi sudah Lunas dan masih ada kebaya yang belum Selesai
function bisa_selesai_transaksi($info, $detail) {
    if ($info["status_pemesanan"] !== "Lunas") return false;
    foreach ($detail as $d) {
        if ($d["status_kebaya"] !== "Selesai") return true;
    }
    return false;
}

// ---------- 0. Proses tombol (ganti status, konfirmasi, hapus) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id   = (int)($_POST["id"] ?? 0);
    $aksi = $_POST["aksi"] ?? "";

    try {
        mysqli_begin_transaction($conn);

        if ($aksi === "status") {
            // Admin ganti status pembayaran -> disimpan ke database
            $status = $_POST["status"] ?? "";
            simpan_status($conn, $id, $status);
            set_pesan("sukses", "Status transaksi " . kode_transaksi($id) . " diubah menjadi $status.");

        } elseif ($aksi === "konfirmasi") {
            // Majukan status kebaya: Belum Diambil -> Berlangsung -> Selesai (stok ikut berubah)
            $daftar = ambil_semua($conn, "SELECT id_detail, id_varian, jumlah, status_kebaya
                FROM detail_pemesanan WHERE id_pemesanan = $id");
            if (count($daftar) === 0) throw new Exception("Transaksi tidak punya kebaya.");

            $ada_perubahan = false;
            foreach ($daftar as $d) {
                $id_detail = (int)$d["id_detail"];
                $id_varian = (int)$d["id_varian"];
                $jumlah    = (int)$d["jumlah"];

                if ($d["status_kebaya"] === "Belum Diambil") {
                    $v = ambil_satu($conn, "SELECT stok_tersedia FROM varian_produk WHERE id_varian = $id_varian");
                    if ($v["stok_tersedia"] < $jumlah) throw new Exception("Stok kebaya tidak cukup untuk diambil.");
                    mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = stok_tersedia - $jumlah WHERE id_varian = $id_varian");
                    mysqli_query($conn, "UPDATE detail_pemesanan SET status_kebaya = 'Berlangsung' WHERE id_detail = $id_detail");
                    $ada_perubahan = true;
                } elseif ($d["status_kebaya"] === "Berlangsung") {
                    mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = LEAST(stok_total, stok_tersedia + $jumlah) WHERE id_varian = $id_varian");
                    mysqli_query($conn, "UPDATE detail_pemesanan SET status_kebaya = 'Selesai' WHERE id_detail = $id_detail");
                    $ada_perubahan = true;
                }
            }
            if ($ada_perubahan) {
                set_pesan("sukses", "Status kebaya pada transaksi " . kode_transaksi($id) . " berhasil dimajukan.");
            } else {
                set_pesan("error", "Semua kebaya pada transaksi " . kode_transaksi($id) . " sudah Selesai.");
            }

        } elseif ($aksi === "selesai") {
            // Popup "Apakah kebaya sudah dikembalikan?" -> semua kebaya transaksi ini jadi Selesai (hanya kalau sudah Lunas)
            $p = ambil_satu($conn, "SELECT status_pemesanan FROM pemesanan WHERE id_pemesanan = $id");
            if (!$p) throw new Exception("Transaksi tidak ditemukan.");
            if ($p["status_pemesanan"] !== "Lunas") throw new Exception("Transaksi " . kode_transaksi($id) . " belum lunas.");

            $daftar = ambil_semua($conn, "SELECT id_detail, id_varian, jumlah, status_kebaya
                FROM detail_pemesanan WHERE id_pemesanan = $id AND status_kebaya <> 'Selesai'");
            if (count($daftar) === 0) throw new Exception("Semua kebaya pada transaksi " . kode_transaksi($id) . " sudah Selesai.");

            foreach ($daftar as $d) {
                // Kebaya yang sedang disewa sudah mengurangi stok, jadi stoknya dikembalikan
                if ($d["status_kebaya"] === "Berlangsung") {
                    mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = LEAST(stok_total, stok_tersedia + " . (int)$d["jumlah"] . ")
                        WHERE id_varian = " . (int)$d["id_varian"]);
                }
                mysqli_query($conn, "UPDATE detail_pemesanan SET status_kebaya = 'Selesai' WHERE id_detail = " . (int)$d["id_detail"]);
            }
            set_pesan("sukses", "Kebaya pada transaksi " . kode_transaksi($id) . " sudah dikembalikan dan berstatus Selesai.");

        } elseif ($aksi === "hapus") {
            // SOFT DELETE: transaksi hanya diberi tanda deleted_at sehingga hilang dari halaman admin,
            // tetapi datanya (pemesanan, detail, pembayaran, nota) tetap ada di database.
            // Syarat "deleted_at IS NULL" mencegah stok dikembalikan dua kali kalau tombol hapus terkirim ulang.
            mysqli_query($conn, "UPDATE pemesanan SET deleted_at = NOW() WHERE id_pemesanan = $id AND deleted_at IS NULL");
            if (mysqli_affected_rows($conn) !== 1) throw new Exception("Transaksi tidak ditemukan atau sudah dihapus.");

            // Kalau ada kebaya yang sedang disewa, kembalikan dulu stoknya
            $berjalan = ambil_semua($conn, "SELECT id_varian, jumlah FROM detail_pemesanan
                WHERE id_pemesanan = $id AND status_kebaya = 'Berlangsung'");
            foreach ($berjalan as $d) {
                mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = LEAST(stok_total, stok_tersedia + " . (int)$d["jumlah"] . ")
                    WHERE id_varian = " . (int)$d["id_varian"]);
            }
            set_pesan("sukses", "Transaksi " . kode_transaksi($id) . " berhasil dihapus.");
        }

        mysqli_commit($conn);

        // Kebaya sudah dikembalikan semua -> foto KTP pelanggan dihapus permanen (berkas + database).
        // Dijalankan setelah commit; kalau gagal, pembersihan otomatis akan mengulanginya.
        if ($aksi === "konfirmasi" || $aksi === "selesai") {
            hapus_ktp_jika_selesai($conn, $id);
        }
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_pesan("error", "Gagal: " . $ex->getMessage());
    }

    header("Location: kelola_transaksi.php");
    exit;
}

// ---------- Pemeliharaan: "Belum Bayar" + bukti -> "Menunggu Verifikasi"; belum bayar > 24 jam -> Gagal ----------
$pemeliharaan = jalankan_pemeliharaan($conn);
if ($pemeliharaan["galat"] !== "") set_pesan("error", $pemeliharaan["galat"]);

// ---------- Buat nota otomatis untuk pembayaran yang sudah diverifikasi admin ----------
buat_nota_otomatis($conn);

// ---------- 1. Angka ringkasan di kartu atas ----------
$ringkas = ambil_satu($conn, "SELECT
    (SELECT COUNT(*) FROM pemesanan WHERE deleted_at IS NULL) AS total,
    (SELECT COUNT(*) FROM pemesanan WHERE status_pemesanan = '" . STATUS_MENUNGGU . "' AND deleted_at IS NULL) AS verifikasi,
    (SELECT COUNT(*) FROM detail_pemesanan dp
        JOIN pemesanan po ON po.id_pemesanan = dp.id_pemesanan
        WHERE dp.status_kebaya = 'Berlangsung' AND po.deleted_at IS NULL) AS belum_kembali,
    (SELECT COUNT(*) FROM pemesanan p
        WHERE p.status_pemesanan = 'Lunas'
        AND p.deleted_at IS NULL
        AND EXISTS (SELECT 1 FROM detail_pemesanan d WHERE d.id_pemesanan = p.id_pemesanan)
        AND NOT EXISTS (SELECT 1 FROM detail_pemesanan d
                        WHERE d.id_pemesanan = p.id_pemesanan AND d.status_kebaya <> 'Selesai')
    ) AS berhasil");

// ---------- 2. Data transaksi + kebaya yang disewa ----------
$baris = ambil_semua($conn, "SELECT
        p.id_pemesanan, p.tgl_mulai_sewa, p.tgl_pengembalian, p.total_harga,
        p.foto_ktp, p.status_pemesanan,
        pl.nama_lengkap, pl.no_hp,
        d.id_detail, d.jumlah, d.status_kebaya,
        pr.nama_produk, pr.gambar,
        v.warna, v.ukuran
    FROM pemesanan p
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    LEFT JOIN detail_pemesanan d ON d.id_pemesanan = p.id_pemesanan
    LEFT JOIN varian_produk v ON v.id_varian = d.id_varian
    LEFT JOIN produk pr ON pr.id_produk = v.id_produk
    WHERE p.deleted_at IS NULL
    ORDER BY p.id_pemesanan DESC, d.id_detail ASC");

// Kelompokkan: satu transaksi bisa punya beberapa kebaya
$transaksi = [];
foreach ($baris as $b) {
    $id = $b["id_pemesanan"];
    if (!isset($transaksi[$id])) {
        $transaksi[$id] = ["info" => $b, "detail" => []];
    }
    if ($b["id_detail"] !== null) {
        $transaksi[$id]["detail"][] = $b;
    }
}

// Urutan: perlu verifikasi & belum bayar paling atas, lalu DP, Lunas (masih disewa), Lunas selesai, Gagal.
// Dalam kelompok yang sama, pesanan terbaru di atas.
function prioritas_transaksi($t) {
    $s = $t["info"]["status_pemesanan"];
    if ($s === STATUS_MENUNGGU) return 0;
    if ($s === "Belum Bayar")   return 1;
    if ($s === "DP 50%")        return 2;
    if ($s === "Lunas")         return bisa_selesai_transaksi($t["info"], $t["detail"]) ? 3 : 4;
    return 5;
}
uksort($transaksi, function ($a, $b) use ($transaksi) {
    return [prioritas_transaksi($transaksi[$a]), $b] <=> [prioritas_transaksi($transaksi[$b]), $a];
});

$jumlah_status = array_count_values(array_map(function ($t) {
    return $t["info"]["status_pemesanan"];
}, $transaksi));

// ---------- 3. Nota terakhir tiap transaksi ----------
$nota = [];
$daftar_nota = ambil_semua($conn, "SELECT pb.id_pemesanan, n.id_nota, n.jenis_nota, n.file_nota
    FROM nota n
    JOIN pembayaran pb ON pb.id_pembayaran = n.id_pembayaran
    ORDER BY n.id_nota ASC");
foreach ($daftar_nota as $n) {
    $nota[$n["id_pemesanan"]][] = $n; // satu transaksi bisa punya nota DP dan nota lunas
}
?>
<!doctype html>
<html lang="id" class="pg-admin pg-trx">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Kelola Transaksi | Famira Kebaya</title>
    <link
      href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="asset/app.css?v=<?= (int) @filemtime(__DIR__ . "/asset/app.css") ?>">
  </head>
  <body>
    <?php sprite_ikon(); include "sidebar.php"; ?>

    <main>
      <header class="page-head">
        <div>
          <h1>Kelola Transaksi</h1>
          <p>Atur data transaksi penyewaan kebaya</p>
        </div>
        <div class="topbar">
          <button type="button" class="icon-btn" aria-label="Notifikasi">
            <svg class="ikon" aria-hidden="true"><use href="#i-bell" /></svg>
          </button>
          <a class="akun" href="profil.php">
            <b class="avatar">A</b>
            <div><?= e($_SESSION["admin"] ?? "Admin") ?><small>Administrator</small></div>
          </a>
        </div>
      </header>

      <?php tampil_pesan(); ?>

      <!-- Ringkasan -->
      <section class="ringkasan" aria-label="Ringkasan transaksi">
        <article class="kartu">
          <span class="bulat"><svg class="ikon" aria-hidden="true"><use href="#i-baju" /></svg></span>
          <div>Total Transaksi<strong><?= (int)$ringkas["total"] ?></strong></div>
        </article>
        <article class="kartu">
          <span class="bulat"><svg class="ikon" aria-hidden="true"><use href="#i-baju" /></svg></span>
          <div>Verifikasi Pesanan<strong><?= (int)$ringkas["verifikasi"] ?></strong></div>
        </article>
        <article class="kartu">
          <span class="bulat"><svg class="ikon" aria-hidden="true"><use href="#i-baju" /></svg></span>
          <div>Kebaya Belum Dikembalikan<strong><?= (int)$ringkas["belum_kembali"] ?></strong></div>
        </article>
        <article class="kartu">
          <span class="bulat"><svg class="ikon" aria-hidden="true"><use href="#i-baju" /></svg></span>
          <div>Pesanan Berhasil<strong><?= (int)$ringkas["berhasil"] ?></strong></div>
        </article>
      </section>

      <!-- Filter status -->
      <div class="filter-status" role="group" aria-label="Filter status pembayaran">
        <button type="button" data-filter="" aria-pressed="true">Semua <b><?= count($transaksi) ?></b></button>
        <?php foreach ([STATUS_MENUNGGU, "Belum Bayar", "DP 50%", "Lunas", "Gagal"] as $s): ?>
        <button type="button" data-filter="<?= e($s) ?>" aria-pressed="false"><?= e(label_status($s)) ?> <b><?= (int)($jumlah_status[$s] ?? 0) ?></b></button>
        <?php endforeach; ?>
      </div>

      <!-- Tabel transaksi -->
      <section class="tabel-kartu">
        <div
          class="tabel-geser"
          tabindex="0"
          role="region"
          aria-label="Tabel transaksi, geser ke samping untuk melihat kolom lainnya"
        >
          <table class="tabel tabel-ringkas">
            <thead>
              <tr>
                <th>Id<br />Transaksi</th>
                <th>Nama Pelanggan</th>
                <th>No. HP</th>
                <th>Foto KTP</th>
                <th>Nama Kebaya</th>
                <th>Foto<br />Kebaya</th>
                <th>Jumlah<br />Pesan</th>
                <th>Total Harga</th>
                <th>Tgl Mulai</th>
                <th>Tgl Kembali</th>
                <th>Status</th>
                <th>Nota</th>
                <th>Status Kebaya</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($transaksi) === 0): ?>
                <tr><td colspan="14">Belum ada transaksi.</td></tr>
              <?php endif; ?>
              <tr class="kosong" hidden><td colspan="14">Tidak ada transaksi dengan status ini.</td></tr>

              <?php foreach ($transaksi as $id => $t): ?>
                <?php
                  $info   = $t["info"];
                  $detail = $t["detail"];
                  $jml_baris = max(1, count($detail)); // jumlah baris (rowspan)
                  $kode = kode_transaksi($id);
                  $nota_ini = isset($nota[$id]) ? $nota[$id] : [];

                  // Tombol centang hanya untuk transaksi Lunas yang masih punya kebaya belum Selesai
                  $bisa_selesai = bisa_selesai_transaksi($info, $detail);

                  // Kalau tidak ada detail, buat 1 baris kosong supaya tabel tetap rapi
                  $baris_kebaya = count($detail) > 0 ? $detail : [null];
                ?>
                <?php foreach ($baris_kebaya as $i => $k): ?>
                <tr data-status="<?= e($info["status_pemesanan"]) ?>" class="<?= ["Lunas" => "baris-lunas", "DP 50%" => "baris-dp"][$info["status_pemesanan"]] ?? "" ?>">
                  <?php if ($i === 0): ?>
                  <td rowspan="<?= $jml_baris ?>" class="kode"><?= $kode ?></td>
                  <td rowspan="<?= $jml_baris ?>" class="kiri"><?= e($info["nama_lengkap"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>" class="nowrap"><?= e($info["no_hp"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>">
                    <?php if (trim((string)$info["foto_ktp"]) === ""): ?>
                      <!-- KTP sudah dihapus otomatis (transaksi selesai) atau memang belum ada -->
                      -
                    <?php else: ?>
                    <img
                      src="<?= e(file_url($info["foto_ktp"], FOLDER_KTP, "https://placehold.co/86x61?text=KTP")) ?>"
                      width="86" height="61"
                      alt="Foto KTP <?= e($info["nama_lengkap"]) ?>"
                    />
                    <?php endif; ?>
                  </td>
                  <?php endif; ?>

                  <?php if ($k): ?>
                    <td>
                      <?= e($k["nama_produk"]) ?>
                    </td>
                    <td>
                      <img
                        class="foto-kebaya"
                        src="<?= e(url_foto_kebaya($k["gambar"], "https://placehold.co/80x90?text=Kebaya")) ?>"
                        width="80" height="90"
                        alt="<?= e($k["nama_produk"]) ?>"
                      />
                    </td>
                    <td><?= (int)$k["jumlah"] ?></td>
                  <?php else: ?>
                    <td>-</td><td>-</td><td>-</td>
                  <?php endif; ?>

                  <?php if ($i === 0): ?>
                  <td rowspan="<?= $jml_baris ?>" class="nowrap"><?= rupiah($info["total_harga"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>" class="tgl"><?= tgl($info["tgl_mulai_sewa"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>" class="tgl"><?= tgl($info["tgl_pengembalian"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>">
                    <!-- Status pembayaran hanya ditampilkan (diubah lewat halaman Edit) -->
                    <span class="badge <?= [STATUS_MENUNGGU => "s-verifikasi", "Belum Bayar" => "s-belum", "Lunas" => "s-lunas", "Gagal" => "s-gagal"][$info["status_pemesanan"]] ?? "s-dp" ?>"><?= e(label_status($info["status_pemesanan"])) ?></span>
                  </td>
                  <td rowspan="<?= $jml_baris ?>">
                    <?php foreach (array_slice($nota_ini, -1) as $n): // hanya nota terbaru ?>
                      <a class="nota" href="nota.php?id=<?= (int)$n["id_nota"] ?>" target="_blank" rel="noopener">
                        <svg class="ikon" aria-hidden="true"><use href="#i-file" /></svg><?= ($info["status_pemesanan"] === "Lunas" || in_array($n["jenis_nota"], ["Lunas", "Pelunasan"], true)) ? "Nota Lunas" : "Nota DP" ?>
                      </a>
                    <?php endforeach; ?>
                    <?php if (count($nota_ini) === 0): ?>-<?php endif; ?>
                  </td>
                  <?php endif; ?>

                  <td>
                    <?php if ($k): ?>
                      <span class="badge <?= kelas_badge($k["status_kebaya"]) ?>"><?= e($k["status_kebaya"]) ?></span>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>

                  <?php if ($i === 0): ?>
                  <td rowspan="<?= $jml_baris ?>">
                    <div class="aksi">
                      <a class="btn-ikon" href="detail_transaksi.php?id=<?= $id ?>" title="Lihat detail" aria-label="Lihat detail <?= $kode ?>">
                        <svg class="ikon" aria-hidden="true"><use href="#i-eye" /></svg>
                      </a>
                      <a class="btn-ikon" href="edit_transaksi.php?id=<?= $id ?>" title="Edit" aria-label="Edit <?= $kode ?>">
                        <svg class="ikon" aria-hidden="true"><use href="#i-edit" /></svg>
                      </a>
                      <a class="btn-ikon bahaya" href="#hapus-<?= $id ?>" title="Hapus" aria-label="Hapus <?= $kode ?>">
                        <svg class="ikon" aria-hidden="true"><use href="#i-trash" /></svg>
                      </a>
                      <?php if ($bisa_selesai): ?>
                      <!-- Muncul hanya kalau sudah Lunas: buka popup "Apakah kebaya sudah dikembalikan?" -->
                      <a class="btn-ikon utama" href="#selesai-<?= $id ?>" title="Konfirmasi kebaya sudah dikembalikan" aria-label="Konfirmasi pengembalian <?= $kode ?>">
                        <svg class="ikon" aria-hidden="true"><use href="#i-cek" /></svg>
                      </a>
                      <?php endif; ?>
                    </div>
                  </td>
                  <?php endif; ?>
                </tr>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
      <script>
        // Filter baris tabel berdasarkan status pembayaran
        document.querySelector(".filter-status").addEventListener("click", function (ev) {
          var tombol = ev.target.closest("button");
          if (!tombol) return;
          var pilih = tombol.dataset.filter, tampil = 0;
          this.querySelectorAll("button").forEach(function (b) {
            b.setAttribute("aria-pressed", b === tombol);
          });
          document.querySelectorAll(".tabel-ringkas tr[data-status]").forEach(function (tr) {
            tr.hidden = pilih !== "" && tr.dataset.status !== pilih;
            if (!tr.hidden) tampil++;
          });
          document.querySelector(".tabel-ringkas .kosong").hidden = tampil > 0;
        });
      </script>
    </main>

    <!-- Popup "Konfirmasi Data": muncul di tengah halaman, latar jadi lebih gelap -->
    <?php foreach ($transaksi as $id => $t): ?>
      <?php if (!bisa_selesai_transaksi($t["info"], $t["detail"])) continue; ?>
    <div class="modal-overlay redup" id="selesai-<?= $id ?>">
      <a class="modal-latar" href="#" aria-label="Tutup popup"></a>
      <div class="modal modal-konfirmasi" role="dialog" aria-modal="true" aria-labelledby="judul-selesai-<?= $id ?>">
        <a class="modal-tutup" href="#" aria-label="Tutup">
          <svg class="ikon" width="24" height="24" aria-hidden="true"><use href="#i-x" /></svg>
        </a>
        <span class="modal-ikon">
          <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" /><path d="M16 2v4M8 2v4M3 10h18M9 16l2 2 4-4" /></svg>
        </span>
        <h2 id="judul-selesai-<?= $id ?>">Konfirmasi Data</h2>
        <p>Apakah kebaya sudah dikembalikan?</p>
        <hr />
        <form method="post" action="kelola_transaksi.php">
          <input type="hidden" name="aksi" value="selesai" />
          <input type="hidden" name="id" value="<?= $id ?>" />
          <button type="submit" class="btn btn-utama modal-submit">Submit</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- Popup konfirmasi hapus: satu popup untuk tiap transaksi -->
    <?php foreach ($transaksi as $id => $t): ?>
    <div class="modal-overlay" id="hapus-<?= $id ?>">
      <a class="modal-latar" href="#" aria-label="Tutup popup"></a>
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="judul-hapus-<?= $id ?>">
        <a class="modal-tutup" href="#" aria-label="Tutup">
          <svg class="ikon" width="24" height="24" aria-hidden="true"><use href="#i-x" /></svg>
        </a>
        <span class="modal-ikon"><svg class="ikon" aria-hidden="true"><use href="#i-trash" /></svg></span>
        <h2 id="judul-hapus-<?= $id ?>">Hapus Data?</h2>
        <p>Apakah anda yakin ingin menghapus transaksi <?= kode_transaksi($id) ?>?</p>
        <hr />
        <form method="post" action="kelola_transaksi.php">
          <input type="hidden" name="aksi" value="hapus" />
          <input type="hidden" name="id" value="<?= $id ?>" />
          <div class="modal-aksi">
            <a class="btn btn-lembut" href="#">Batal</a>
            <button type="submit" class="btn btn-utama">
              <svg class="ikon" aria-hidden="true"><use href="#i-trash" /></svg>Hapus Data
            </button>
          </div>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </body>
</html>