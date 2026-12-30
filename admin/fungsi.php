<?php
// fungsi.php - fungsi bantu khusus halaman admin.
// Dipanggil di tiap halaman admin setelah config.php:
//     require "../config.php";
//     require "fungsi.php";

// =========================================================
// FUNGSI BANTU ADMIN (dipakai halaman kelola, detail, dan edit transaksi)
// =========================================================

// Kalau query SQL gagal, PHP melempar error (bisa ditangkap try-catch)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Soft delete: pastikan kolom deleted_at (penanda data "dihapus") sudah ada di database
require_once __DIR__ . "/soft_delete.php";
if (isset($conn)) pastikan_kolom_soft_delete($conn);

// Folder admin berada satu tingkat di dalam folder utama website, jadi file upload
// (yang dipakai juga oleh sisi pelanggan) dicari lewat "../".
define("FOLDER_ROOT",   "../");
// Folder upload, dihitung dari folder utama website. Kalau di database hanya tersimpan
// nama file (misal "ktp1.jpg"), folder ini ditambahkan di depannya.
// Kalau di database sudah tersimpan path lengkap (ada tanda "/", misal "uploads/ktp/ktp1.jpg"),
// folder ini diabaikan.
define("FOLDER_KTP",    "uploads/ktp/");
define("FOLDER_PRODUK", "uploads/produk/");
define("FOLDER_BUKTI",  "uploads/bukti/");
define("FOLDER_NOTA",   "uploads/nota/");

// Aman menampilkan teks ke HTML
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, "UTF-8");
}

// Aman memasukkan teks ke query SQL
function esc($conn, $teks) {
    return mysqli_real_escape_string($conn, (string)$teks);
}

// 300000 -> "Rp 300.000"
function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

// "2026-11-24" -> "24 Nov 2026"
function tgl($tanggal) {
    if (!$tanggal) return "-";
    $bulan = [1 => "Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
    $t = strtotime($tanggal);
    return date("j", $t) . " " . $bulan[(int)date("n", $t)] . " " . date("Y", $t);
}

// 1 -> "T001"
function kode_transaksi($id) {
    return "T" . str_pad($id, 3, "0", STR_PAD_LEFT);
}

// Alamat file/gambar. Kalau kosong, pakai gambar pengganti.
function file_url($nama, $folder, $pengganti = "https://placehold.co/90x60?text=Kosong") {
    if (!$nama) return $pengganti;
    if (strpos($nama, "/") !== false) return FOLDER_ROOT . $nama;
    return FOLDER_ROOT . $folder . $nama;
}

// Ambil banyak baris -> array
function ambil_semua($conn, $sql) {
    $hasil = mysqli_query($conn, $sql);
    $data = [];
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $data[] = $baris;
    }
    return $data;
}

// Ambil satu baris saja (atau null kalau tidak ada)
function ambil_satu($conn, $sql) {
    $hasil = mysqli_query($conn, $sql);
    $baris = mysqli_fetch_assoc($hasil);
    return $baris ? $baris : null;
}

// Pesan sukses / gagal (disimpan di session, tampil sekali)
function set_pesan($jenis, $teks) {
    $_SESSION["pesan"] = ["jenis" => $jenis, "teks" => $teks];
}

function tampil_pesan() {
    if (!empty($_SESSION["pesan"])) {
        $p = $_SESSION["pesan"];
        unset($_SESSION["pesan"]);
        echo '<div class="pesan ' . e($p["jenis"]) . '" role="alert">' . e($p["teks"]) . '</div>';
    }
}

function kelas_badge($status_kebaya) {
    if ($status_kebaya === "Selesai")     return "badge-selesai";
    if ($status_kebaya === "Berlangsung") return "badge-berlangsung";
    return "badge-belum";
}

// Nama warna kebaya -> kode warna untuk bulatan kecil
function hex_warna($nama) {
    $daftar = [
        "hitam" => "#000000", "putih" => "#ffffff", "navy" => "#262b84",
        "kuning" => "#f7f091", "merah" => "#d43b51", "pink" => "#ff559e",
        "biru" => "#1e5bd8", "hijau" => "#3c9a2f", "ungu" => "#7b3fa0",
        "coklat" => "#8b5a2b", "abu-abu" => "#9a9a9a", "abu" => "#9a9a9a",
        "krem" => "#f5e6c8", "maroon" => "#800000", "emas" => "#d4af37",
        "orange" => "#ff8c1a", "oranye" => "#ff8c1a", "silver" => "#c0c0c0",
    ];
    $kunci = strtolower(trim($nama));
    return isset($daftar[$kunci]) ? $daftar[$kunci] : "#cccccc";
}

// ---------------------------------------------------------
// NOTA OTOMATIS
// Dipanggil setiap halaman kelola/detail dibuka. Untuk setiap pembayaran yang
// sudah punya bukti_pembayaran tapi belum punya nota, sistem mencatat 1 nota di tabel nota:
//   - total bayar (sampai pembayaran ini) >= total harga  -> nota "Pelunasan"
//   - kalau belum                                         -> nota "DP 50%"
// Isi nota TIDAK disimpan sebagai file. Nota dibuat langsung dari database setiap kali
// dibuka lewat nota.php?id=<id_nota> (fungsi html_nota di bawah).
// Mengembalikan jumlah nota yang baru dicatat.
// ---------------------------------------------------------
function buat_nota_otomatis($conn) {
    // Admin yang tercatat di nota: admin yang login, kalau tidak ada pakai admin pertama
    $id_admin = isset($_SESSION["id_admin"]) ? (int)$_SESSION["id_admin"] : 0;
    if ($id_admin === 0) {
        $a = ambil_satu($conn, "SELECT id_admin FROM admin ORDER BY id_admin LIMIT 1");
        if (!$a) return 0; // tabel admin kosong -> nota belum bisa dibuat
        $id_admin = (int)$a["id_admin"];
    }

    // Nota hanya dibuat setelah admin memverifikasi pembayaran (status pesanan DP 50% atau Lunas)
    $belum = ambil_semua($conn, "SELECT pb.*
        FROM pembayaran pb
        JOIN pemesanan o ON o.id_pemesanan = pb.id_pemesanan
        LEFT JOIN nota n ON n.id_pembayaran = pb.id_pembayaran
        WHERE n.id_nota IS NULL
        AND o.status_pemesanan IN ('DP 50%', 'Lunas')
        AND o.deleted_at IS NULL
        AND pb.bukti_pembayaran IS NOT NULL AND pb.bukti_pembayaran <> ''
        ORDER BY pb.id_pembayaran");

    $dibuat = 0;
    foreach ($belum as $pb) {
        $id_pemesanan = (int)$pb["id_pemesanan"];
        $id_bayar     = (int)$pb["id_pembayaran"];

        $p = ambil_satu($conn, "SELECT total_harga FROM pemesanan WHERE id_pemesanan = $id_pemesanan");
        if (!$p) continue;

        $s = ambil_satu($conn, "SELECT COALESCE(SUM(jumlah_bayar), 0) AS t FROM pembayaran
            WHERE id_pemesanan = $id_pemesanan AND id_pembayaran < $id_bayar");
        $terbayar = (int)$s["t"] + (int)$pb["jumlah_bayar"];
        $jenis    = ($terbayar >= (int)$p["total_harga"]) ? "Lunas" : "DP 50%";

        // Kolom file_nota hanya berisi nama nota (tidak ada file yang dibuat di server)
        $nama_nota = "NOTA-" . kode_transaksi($id_pemesanan) . "-" . $id_bayar . ($jenis === "Lunas" ? "-LUNAS" : "-DP") . ".html";

        mysqli_query($conn, "INSERT INTO nota (id_pembayaran, id_admin, jenis_nota, file_nota)
            VALUES ($id_bayar, $id_admin, '" . esc($conn, $jenis) . "', '" . esc($conn, FOLDER_NOTA . $nama_nota) . "')");
        $dibuat++;
    }
    return $dibuat;
}

// Ambil kode warna (#RRGGBB) dari kolom varian_produk.warna ("Nama|#HEX", "#HEX", atau nama lama)
function hex_warna_nota($tersimpan) {
    $s = trim((string)$tersimpan);
    if (preg_match('/#[0-9a-fA-F]{6}$/', $s, $m)) return strtoupper($m[0]);
    if (function_exists("hex_warna")) {
        $h = hex_warna($s);
        if (is_string($h) && preg_match('/^#[0-9a-fA-F]{6}$/', $h)) return strtoupper($h);
    }
    return "#CCCCCC";
}

// Membuat isi (HTML) nota langsung dari database. Mengembalikan null kalau nota tidak ditemukan.
function html_nota($conn, $id_nota) {
    $n = ambil_satu($conn, "SELECT * FROM nota WHERE id_nota = " . (int)$id_nota);
    if (!$n) return null;
    $pb = ambil_satu($conn, "SELECT * FROM pembayaran WHERE id_pembayaran = " . (int)$n["id_pembayaran"]);
    if (!$pb) return null;

    $id_pemesanan = (int)$pb["id_pemesanan"];
    $id_bayar     = (int)$pb["id_pembayaran"];

    $p = ambil_satu($conn, "SELECT p.*, pl.nama_lengkap, pl.no_hp
        FROM pemesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
        WHERE p.id_pemesanan = $id_pemesanan AND p.deleted_at IS NULL");
    if (!$p) return null;

    // Total yang sudah dibayar sampai pembayaran ini
    $s = ambil_satu($conn, "SELECT COALESCE(SUM(jumlah_bayar), 0) AS t FROM pembayaran
        WHERE id_pemesanan = $id_pemesanan AND id_pembayaran < $id_bayar");
    $terbayar = (int)$s["t"] + (int)$pb["jumlah_bayar"];
    $sisa     = max(0, (int)$p["total_harga"] - $terbayar);
    $jenis    = in_array($n["jenis_nota"], ["Lunas", "Pelunasan"], true) ? "Lunas" : "DP 50%";   // "Pelunasan" = data lama
    if ($p["status_pemesanan"] === "Lunas") {   // sudah diverifikasi lunas -> nota ikut menjadi nota lunas
        $jenis = "Lunas";
        $terbayar = (int)$p["total_harga"];
        $sisa = 0;
    }

    // Hanya nama kebaya (tanpa warna / ukuran)
    $kebaya = ambil_semua($conn, "SELECT d.jumlah, d.harga_sewa, d.subtotal, pr.nama_produk, v.warna, v.ukuran
        FROM detail_pemesanan d
        JOIN varian_produk v ON v.id_varian = d.id_varian
        JOIN produk pr ON pr.id_produk = v.id_produk
        WHERE d.id_pemesanan = $id_pemesanan ORDER BY d.id_detail");

    // Tanggal terbit: pakai tanggal yang tercatat di database kalau ada, kalau tidak pakai hari ini
    $tgl_terbit = date("Y-m-d");
    foreach ([[$n, ["tgl_nota", "tanggal_nota", "tgl_terbit", "created_at"]],
              [$pb, ["tgl_pembayaran", "tgl_bayar", "tanggal_bayar", "created_at"]]] as [$sumber, $kolom]) {
        foreach ($kolom as $k) {
            if (!empty($sumber[$k]) && strtotime($sumber[$k])) { $tgl_terbit = $sumber[$k]; break 2; }
        }
    }

    // Admin yang menerbitkan nota (tercatat di kolom nota.id_admin)
    $adm = ambil_satu($conn, "SELECT username, no_hp FROM admin WHERE id_admin = " . (int)$n["id_admin"]);
    $nama_admin = $adm["username"] ?? "-";
    $hp_admin   = !empty($adm["no_hp"]) ? $adm["no_hp"] : "-";

    $kode    = kode_transaksi($id_pemesanan);
    $no_nota = "NOTA-" . $kode . "-" . $id_bayar;
    $baris   = "";
    foreach ($kebaya as $k) {
        $hex = hex_warna_nota($k["warna"]);
        $baris .= "<tr><td>" . e($k["nama_produk"]) . "</td>"
                . "<td><span class='warna' style='background:" . $hex . "'></span></td>"
                . "<td>" . e($k["ukuran"]) . "</td>"
                . "<td class='r'>" . (int)$k["jumlah"] . "</td>"
                . "<td class='r'>" . rupiah($k["harga_sewa"]) . "</td>"
                . "<td class='r'>" . rupiah($k["subtotal"]) . "</td></tr>";
    }

    return "<!doctype html><html lang='id'><head><meta charset='UTF-8'>"
        . "<meta name='viewport' content='width=device-width, initial-scale=1'>"
        . "<title>" . e($no_nota) . "</title>"
        . "<style>body{font-family:Arial,sans-serif;max-width:640px;margin:24px auto;padding:0 16px;color:#222}"
        . "h1{margin:0;color:#e0307f;font-size:24px}.judul{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #e0307f;padding-bottom:12px}"
        . ".jenis{padding:6px 14px;border:2px solid #e0307f;border-radius:8px;color:#e0307f;font-weight:bold}"
        . "table{width:100%;border-collapse:collapse;margin:16px 0}th,td{border-bottom:1px solid #ddd;padding:8px;text-align:left}th{background:#fde5f1}"
        . ".r{text-align:right}.warna{display:inline-block;width:20px;height:20px;border-radius:50%;border:1px solid #bbb;vertical-align:middle;-webkit-print-color-adjust:exact;print-color-adjust:exact}.total td{font-weight:bold;border-bottom:0}.data{display:flex;justify-content:space-between;gap:20px;margin:12px 0;font-size:13.5px}.data table{width:auto;margin:0;align-self:flex-start}.info td{border:0;padding:3px 0;vertical-align:top}.info td:first-child{white-space:nowrap;padding-right:12px}@media screen and (max-width:520px){.data{flex-direction:column;gap:0}}"
        . "button{padding:10px 20px;background:#e0307f;color:#fff;border:0;border-radius:8px;cursor:pointer}"
        . "@media print{button{display:none}}</style></head><body>"
        . "<div class='judul'><div><h1>FAMIRA KEBAYA</h1><div>Sewa Kebaya</div></div>"
        . "<div class='jenis'>NOTA " . ($jenis === "Lunas" ? "LUNAS" : "DP 50%") . "</div></div>"
        // Data nota: gaya "Label : isi", dibagi dua sisi agar tidak terlalu panjang ke bawah
        . "<div class='data'><table class='info'>"
        . "<tr><td>No. Nota</td><td>: " . e($no_nota) . "</td></tr>"
        . "<tr><td>Tanggal Terbit</td><td>: " . tgl($tgl_terbit) . "</td></tr>"
        . "<tr><td>Jam Terbit</td><td>: " . date("H:i:s", strtotime($n["tgl_terbit"] ?? $tgl_terbit)) . " WIB</td></tr>"
        . "<tr><td>ID Transaksi</td><td>: " . $kode . "</td></tr>"
        . "<tr><td>Metode Bayar</td><td>: " . e(ucfirst((string)($pb["metode"] ?? "-"))) . "</td></tr>"
        . "</table><table class='info'>"
        . "<tr><td>Pelanggan</td><td>: " . e($p["nama_lengkap"]) . "</td></tr>"
        . "<tr><td>No. HP</td><td>: " . e($p["no_hp"]) . "</td></tr>"
        . "<tr><td>Nama Admin</td><td>: " . e($nama_admin) . "</td></tr>"
        . "<tr><td>No. HP Admin</td><td>: " . e($hp_admin) . "</td></tr>"
        . "<tr><td>Tanggal Sewa</td><td>: " . tgl($p["tgl_mulai_sewa"]) . " s/d " . tgl($p["tgl_pengembalian"]) . "</td></tr>"
        . "</table></div>"
        . "<table><tr><th>Kebaya</th><th>Warna</th><th>Ukuran</th><th class='r'>Jumlah</th><th class='r'>Harga</th><th class='r'>Subtotal</th></tr>" . $baris
        // Selisih total dengan jumlah subtotal = biaya sewa lebih dari 3 hari
        . (($tambahan = $p["total_harga"] - array_sum(array_column($kebaya, "subtotal"))) > 0
            ? "<tr class='total'><td colspan='5' class='r'>Biaya Tambahan Hari</td><td class='r'>" . rupiah($tambahan) . "</td></tr>" : "")
        . "<tr class='total'><td colspan='5' class='r'>Total Harga</td><td class='r'>" . rupiah($p["total_harga"]) . "</td></tr>"
        . "<tr class='total'><td colspan='5' class='r'>Dibayar (" . e($jenis) . ")</td><td class='r'>" . rupiah($pb["jumlah_bayar"]) . "</td></tr>"
        . "<tr class='total'><td colspan='5' class='r'>Total Terbayar</td><td class='r'>" . rupiah($terbayar) . "</td></tr>"
        . "<tr class='total'><td colspan='5' class='r'>Sisa Pembayaran</td><td class='r'>" . rupiah($sisa) . "</td></tr></table>"
        . "<p>Terima kasih telah menyewa di Famira Kebaya.</p>"
        . "<button onclick='window.print()'>Cetak / Simpan PDF</button></body></html>";
}

// ---------------------------------------------------------
// ALUR STATUS PESANAN
//   Belum Bayar  -> pelanggan sudah reservasi tapi belum bayar. Kalau lewat 24 jam tanpa bukti bayar, statusnya otomatis menjadi Gagal (data tetap tersimpan).
//   Menunggu Verifikasi (nilai di database: "Menunggu Konfirmasi") -> pelanggan sudah upload bukti bayar.
//   DP 50% / Lunas -> diubah admin setelah memeriksa bukti bayar.
//   Gagal          -> pembayaran ditolak (stok kebaya dilepas lagi).
// ---------------------------------------------------------
const STATUS_MENUNGGU = "Menunggu Konfirmasi";   // nilai di database
const BATAS_BELUM_BAYAR_JAM = 24;

// Teks yang tampil di layar
function label_status($status) {
    return $status === STATUS_MENUNGGU ? "Menunggu Verifikasi" : $status;
}

// Pesanan "Belum Bayar" yang sudah punya bukti bayar otomatis menjadi "Menunggu Verifikasi"
function sinkron_status_menunggu($conn) {
    mysqli_query($conn, "UPDATE pemesanan o SET o.status_pemesanan = '" . STATUS_MENUNGGU . "'
        WHERE o.status_pemesanan = 'Belum Bayar'
        AND EXISTS (SELECT 1 FROM pembayaran pb WHERE pb.id_pemesanan = o.id_pemesanan
                    AND pb.bukti_pembayaran IS NOT NULL AND pb.bukti_pembayaran <> '')");

    // Pesanan "DP 50%" yang bukti pelunasannya belum diperiksa admin juga menunggu verifikasi
    mysqli_query($conn, "UPDATE pemesanan o SET o.status_pemesanan = '" . STATUS_MENUNGGU . "'
        WHERE o.status_pemesanan = 'DP 50%' AND o.deleted_at IS NULL
        AND EXISTS (SELECT 1 FROM pembayaran pb WHERE pb.id_pemesanan = o.id_pemesanan
                    AND pb.jenis_pembayaran LIKE 'Pelunasan%' AND pb.bukti_pembayaran <> ''
                    AND pb.status_pembayaran IN ('Belum Bayar', 'Belum Lunas'))");
}

// Ubah pesanan "Belum Bayar" yang lewat 24 jam dan belum ada bukti bayar menjadi "Gagal" (data tidak dihapus).
// Pelanggan melihat statusnya "Gagal"; stok kebaya otomatis kembali karena stok dihitung dari pesanan yang tidak Gagal.
// Mengembalikan ["digagalkan" => jumlah, "galat" => pesan atau ""].
function gagalkan_pesanan_kedaluwarsa($conn) {
    $c = ambil_satu($conn, "SELECT DATA_TYPE AS t FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pemesanan' AND COLUMN_NAME = 'tgl_pemesanan'");
    if (!$c || strtolower($c["t"]) === "date") {
        // Kolom hanya berisi tanggal (tanpa jam): batas 24 jam tidak bisa dihitung tepat, jadi tidak ada yang digagalkan
        return ["digagalkan" => 0, "galat" => "Pembatalan otomatis pesanan belum bayar belum aktif: kolom pemesanan.tgl_pemesanan harus bertipe DATETIME. "
            . "Jalankan di phpMyAdmin: ALTER TABLE pemesanan MODIFY tgl_pemesanan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP; "
            . "lalu pastikan halaman pemesanan pelanggan menyimpan tanggal beserta jamnya."];
    }

    mysqli_query($conn, "UPDATE pemesanan o SET o.status_pemesanan = 'Gagal'
        WHERE o.status_pemesanan = 'Belum Bayar'
        AND o.tgl_pemesanan <= (NOW() - INTERVAL " . (int)BATAS_BELUM_BAYAR_JAM . " HOUR)
        AND NOT EXISTS (SELECT 1 FROM pembayaran pb WHERE pb.id_pemesanan = o.id_pemesanan
                        AND pb.bukti_pembayaran IS NOT NULL AND pb.bukti_pembayaran <> '')");
    return ["digagalkan" => max(0, (int)mysqli_affected_rows($conn)), "galat" => ""];
}

// Dipanggil saat halaman transaksi dibuka dan oleh notif.php (setiap beberapa detik selama ada halaman admin yang terbuka)
function jalankan_pemeliharaan($conn) {
    try {
        bersihkan_ktp_selesai($conn);   // foto KTP transaksi yang kebayanya sudah Selesai dihapus (berkas + database)
        sinkron_status_menunggu($conn);
        return gagalkan_pesanan_kedaluwarsa($conn);
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        return ["digagalkan" => 0, "galat" => ""];
    }
}

// ---------------------------------------------------------
// FOTO KTP OTOMATIS DIHAPUS SETELAH TRANSAKSI SELESAI
// Begitu semua kebaya dalam satu transaksi berstatus "Selesai", foto KTP-nya dihapus PERMANEN:
// berkas gambarnya dihapus dari server dan kolom pemesanan.foto_ktp dikosongkan di database
// (ini bukan soft delete). Dengan begitu data KTP pelanggan tidak tersimpan lagi.
// ---------------------------------------------------------

// Hapus berkas foto KTP dari server. Mengembalikan true kalau berkas sudah tidak ada (terhapus atau memang tidak ada).
// Berkas dibiarkan kalau masih dipakai transaksi lain ($id_pemesanan = transaksi yang sedang dibersihkan).
function hapus_berkas_ktp($conn, $nama, $id_pemesanan) {
    $nama = trim((string)$nama);
    if ($nama === "") return true;

    // Berkas yang sama masih dipakai transaksi lain -> jangan dihapus dulu (dihapus saat transaksi terakhir dibersihkan)
    $lain = ambil_satu($conn, "SELECT COUNT(*) AS n FROM pemesanan
        WHERE foto_ktp = '" . esc($conn, $nama) . "' AND id_pemesanan <> " . (int)$id_pemesanan);
    if ($lain && (int)$lain["n"] > 0) return true;

    // Lokasi berkas: nama saja -> uploads/ktp/<nama>; kalau sudah path lengkap -> dipakai apa adanya (sama seperti file_url)
    $relatif = (strpos($nama, "/") !== false) ? $nama : FOLDER_KTP . $nama;
    $path    = realpath(__DIR__ . "/" . FOLDER_ROOT . $relatif);
    $dasar   = realpath(__DIR__ . "/" . FOLDER_ROOT . "uploads");
    if ($path === false) return true;   // berkas memang sudah tidak ada
    // Pengaman: hanya boleh menghapus berkas di dalam folder uploads
    if ($dasar === false || strpos($path, $dasar . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
        error_log("hapus_berkas_ktp: berkas di luar folder uploads, tidak dihapus: " . $nama);
        return false;
    }
    if (!@unlink($path)) {
        error_log("hapus_berkas_ktp: gagal menghapus berkas " . $path);
        return false;
    }
    return true;
}

// Hapus foto KTP satu transaksi kalau semua kebayanya sudah "Selesai". Mengembalikan true kalau KTP dihapus.
function hapus_ktp_jika_selesai($conn, $id_pemesanan) {
    try {
        $id = (int)$id_pemesanan;
        $p = ambil_satu($conn, "SELECT p.foto_ktp,
                (SELECT COUNT(*) FROM detail_pemesanan d WHERE d.id_pemesanan = p.id_pemesanan) AS total,
                (SELECT COUNT(*) FROM detail_pemesanan d WHERE d.id_pemesanan = p.id_pemesanan AND d.status_kebaya <> 'Selesai') AS belum
            FROM pemesanan p WHERE p.id_pemesanan = $id");
        if (!$p || (int)$p["total"] === 0 || (int)$p["belum"] > 0) return false;   // belum Selesai semua
        if (trim((string)$p["foto_ktp"]) === "") return false;                    // KTP sudah kosong

        if (!hapus_berkas_ktp($conn, $p["foto_ktp"], $id)) return false;           // gagal hapus berkas -> database jangan dikosongkan dulu
        mysqli_query($conn, "UPDATE pemesanan SET foto_ktp = '' WHERE id_pemesanan = $id");
        return true;
    } catch (Throwable $ex) {
        error_log("hapus_ktp_jika_selesai: " . $ex->getMessage());
        return false;
    }
}

// Bersihkan KTP semua transaksi yang kebayanya sudah Selesai (termasuk data lama sebelum fitur ini ada).
// Ringan: kalau tidak ada yang perlu dibersihkan, hanya satu query SELECT.
function bersihkan_ktp_selesai($conn) {
    try {
        $daftar = ambil_semua($conn, "SELECT p.id_pemesanan FROM pemesanan p
            WHERE p.foto_ktp IS NOT NULL AND p.foto_ktp <> ''
            AND EXISTS (SELECT 1 FROM detail_pemesanan d WHERE d.id_pemesanan = p.id_pemesanan)
            AND NOT EXISTS (SELECT 1 FROM detail_pemesanan d WHERE d.id_pemesanan = p.id_pemesanan AND d.status_kebaya <> 'Selesai')
            LIMIT 200");
        foreach ($daftar as $d) {
            hapus_ktp_jika_selesai($conn, (int)$d["id_pemesanan"]);
        }
    } catch (Throwable $ex) {
        error_log("bersihkan_ktp_selesai: " . $ex->getMessage());
    }
}

// Simpan status pemesanan + DP, lalu samakan status di tabel pembayaran.
// $dp hanya dipakai kalau status = "DP 50%" (null = otomatis 50%).
function simpan_status($conn, $id_pemesanan, $status, $dp = null) {
    $boleh = ["Belum Bayar", "DP 50%", "Lunas", "Menunggu Konfirmasi", "Gagal"];
    if (!in_array($status, $boleh, true)) {
        throw new Exception("Status tidak valid.");
    }

    $id = (int)$id_pemesanan;
    $p = ambil_satu($conn, "SELECT total_harga FROM pemesanan WHERE id_pemesanan = $id AND deleted_at IS NULL");
    if (!$p) throw new Exception("Transaksi tidak ditemukan.");
    $total = (int)$p["total_harga"];

    if ($status === "Menunggu Konfirmasi" || $status === "Gagal") {
        // Hanya status yang berubah; DP dan status pembayaran dibiarkan seperti sebelumnya
        mysqli_query($conn, "UPDATE pemesanan SET status_pemesanan = '" . esc($conn, $status) . "' WHERE id_pemesanan = $id");
        return;
    }

    if ($status === "Lunas") {
        $dp = $total;
    } elseif ($status === "Belum Bayar") {
        $dp = 0;
    } else {
        $dp = (int)$dp;
        if ($dp <= 0) $dp = intdiv($total, 2);
        if ($dp > $total) $dp = $total;
    }

    mysqli_query($conn, "UPDATE pemesanan
                         SET status_pemesanan = '" . esc($conn, $status) . "', total_dp = $dp
                         WHERE id_pemesanan = $id");

    // Nilai harus persis salah satu enum kolom pembayaran.status_pembayaran: 'Belum Bayar', 'DP 50%', 'Lunas'
    $status_bayar = ($status === "Lunas") ? "Lunas" : (($status === "DP 50%") ? "DP 50%" : "Belum Bayar");
    mysqli_query($conn, "UPDATE pembayaran
                         SET status_pembayaran = '$status_bayar'
                         WHERE id_pemesanan = $id");
}

// Kumpulan ikon (dipakai lewat <use href="#i-nama">).
// Panggil sekali di tiap halaman admin, tepat setelah <body>, sebelum include sidebar.
function sprite_ikon() {
?>
<svg width="0" height="0" style="position: absolute" aria-hidden="true">
  <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v10h-6v-6H9v6H3z" fill="currentColor" /></symbol>
  <symbol id="i-nota" viewBox="0 0 24 24"><path d="M4 4h16v16H4zM8 9h8M8 14l2 2 5-4" /></symbol>
  <symbol id="i-baju" viewBox="0 0 24 24"><path d="M8 2l4 3 4-3v8l3 12H5L8 10z" fill="currentColor" /></symbol>
  <symbol id="i-cetak" viewBox="0 0 24 24"><path d="M7 8V3h10v5M7 17H3V9h18v8h-4M7 14h10v7H7z" /></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><path d="M12 4a4 4 0 110 8 4 4 0 010-8zM4 21c0-8 16-8 16 0z" fill="currentColor" /></symbol>
  <symbol id="i-x" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12" /></symbol>
  <symbol id="i-bunga" viewBox="0 0 24 24">
    <g fill="currentColor" stroke="none">
      <circle cx="12" cy="6" r="5" /><circle cx="18" cy="10" r="5" /><circle cx="16" cy="17" r="5" />
      <circle cx="8" cy="17" r="5" /><circle cx="6" cy="10" r="5" /><circle cx="12" cy="12" r="5" />
    </g>
    <circle cx="12" cy="12" r="3" fill="#fff" stroke="none" />
  </symbol>
  <symbol id="i-bell" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" /><path d="M13.7 21a2 2 0 0 1-3.4 0" /></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z" /><circle cx="12" cy="12" r="3" /></symbol>
  <symbol id="i-edit" viewBox="0 0 24 24"><path d="M17 3a2.8 2.8 0 114 4L7.5 20.5 2 22l1.5-5.5z" /></symbol>
  <symbol id="i-pensil" viewBox="0 0 24 24"><path d="M17 3a2.8 2.8 0 114 4L7.5 20.5 2 22l1.5-5.5z" /></symbol>
  <symbol id="i-trash" viewBox="0 0 24 24"><path d="M3 6h18M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2" /></symbol>
  <symbol id="i-cek" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" /><path d="M8 12.5l3 3 5-6" /></symbol>
  <symbol id="i-file" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M9 14h6M9 18h6" /></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6" /></symbol>
  <symbol id="i-orang" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4" /><path d="M4 21c0-4 4-6 8-6s8 2 8 6" /></symbol>
  <symbol id="i-telp" viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8.1 9.9a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z" /></symbol>
  <symbol id="i-surel" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2" /><path d="M22 7l-10 6L2 7" /></symbol>
  <symbol id="i-kalender" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" /><path d="M16 2v4M8 2v4M3 10h18" /></symbol>
  <symbol id="i-lokasi" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0118 0z" /><circle cx="12" cy="10" r="3" /></symbol>
  <symbol id="i-rumah" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v10a1 1 0 01-1 1H4a1 1 0 01-1-1z" /><path d="M9 22V12h6v10" /></symbol>
  <symbol id="i-dompet" viewBox="0 0 24 24"><path d="M20 12V8H6a2 2 0 010-4h12v4M4 6v12a2 2 0 002 2h14v-4" /><path d="M18 12a2 2 0 000 4h4v-4z" /></symbol>
  <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" /><path d="M12 8v5M12 16.5v.01" /></symbol>
  <symbol id="i-simpan" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z" /><path d="M17 21v-8H7v8M7 3v5h8" /></symbol>
  <symbol id="i-kembali" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6" /></symbol>
</svg>
<?php
}