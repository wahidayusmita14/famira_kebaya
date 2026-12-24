<?php
require_once __DIR__ . "/../config.php";
header("Cache-Control: no-store");

if (empty($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}
$nama = $_SESSION["admin"];

// Soft delete: pastikan kolom deleted_at (penanda data "dihapus") sudah ada di database
require_once __DIR__ . "/soft_delete.php";
pastikan_kolom_soft_delete($conn);


/* =====================================================================
   1. FUNGSI BANTU
   ===================================================================== */

const BULAN_PENDEK = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
const BULAN_PENUH  = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
const LABEL_UNTUNG = ["Jan", "Feb", "Mar", "Apr", "Mei", "Juni", "Juli", "Agust", "Sept", "Okt", "Nov", "Des"];
const PALET        = ["#F84651", "#FCDF7E", "#76FF73", "#90C3FE", "#FDCFD7", "#FF89E5", "#B79CFF", "#FFB26B"];

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, "UTF-8");
}

function tanggal(string $t): string
{
    $w = strtotime($t);
    return date("j", $w) . " " . BULAN_PENDEK[date("n", $w) - 1] . " " . date("Y", $w);
}

// Hitung baris tabel. Nama tabel dibatasi daftar putih, status lewat prepared statement.
function hitung(mysqli $conn, string $tabel, ?string $status = null)
{
    if (!in_array($tabel, ["produk", "pemesanan", "pelanggan"], true)) {
        return "-";
    }
    try {
        // Kebaya, transaksi, dan pelanggan yang "dihapus" di admin (soft delete) tidak ikut dihitung
        $aktif = "deleted_at IS NULL";
        if ($status === null) {
            return $conn->query("SELECT COUNT(*) FROM $tabel" . ($aktif ? " WHERE $aktif" : ""))->fetch_row()[0];
        }
        $q = $conn->prepare("SELECT COUNT(*) FROM $tabel WHERE status_pemesanan = ?" . ($aktif ? " AND $aktif" : ""));
        $q->bind_param("s", $status);
        $q->execute();
        return $q->get_result()->fetch_row()[0];
    } catch (mysqli_sql_exception $ex) {
        error_log($ex->getMessage());
        return "-";
    }
}

// Batas atas sumbu Y, dibulatkan ke atas ke kelipatan tertentu.
function skala(array $data, int $kelipatan, int $minimum): int
{
    return max($minimum, (int) ceil(($data ? max($data) : 0) / $kelipatan) * $kelipatan);
}

function navBulan(int $b): string
{
    return '<span class="nav-bulan">'
         . '<a href="?bulan=' . (($b + 11) % 12) . '#grafik">‹</a>'
         . '<a href="?bulan=' . (($b + 1) % 12) . '#grafik">›</a></span>';
}

function grafik(array $data, int $maks): void
{
    echo '<div class="grafik"><div class="sumbu">';
    for ($i = 4; $i >= 0; $i--) {
        echo '<span>' . ($maks / 4 * $i) . '</span>';
    }
    echo '</div><div class="batang">';
    foreach ($data as $label => $v) {
        echo '<div><i style="height:' . min(100, $v / $maks * 100) . '%" title="' . e($v) . '"></i>'
           . '<small>' . e($label) . '</small></div>';
    }
    echo '</div></div>';
}


/* =====================================================================
   2. AMBIL DATA DARI DATABASE
   ===================================================================== */

$galat     = false;
$transaksi = [];
$untung    = array_fill_keys(LABEL_UNTUNG, 0);   // bulan => uang masuk
$terlaris  = [];                                  // produk => jumlah disewa
$stok      = [];                                  // produk => total stok

$bulan = (((int) ($_GET["bulan"] ?? (date("n") - 1))) % 12 + 12) % 12;   // 0-11
$tahun = (int) date("Y");

// Kartu ringkasan
$kartu = [
    ["baju", "Total Kebaya",       hitung($conn, "produk"),                    "Koleksi tersedia"],
    ["nota", "Total Transaksi",    hitung($conn, "pemesanan"),                 "Seluruh pemesanan"],
    ["nota", "Verifikasi Pesanan", hitung($conn, "pemesanan", "Menunggu Konfirmasi"),  "Menunggu verifikasi"],
    ["user", "Pelanggan",          hitung($conn, "pelanggan"),                 "Pelanggan terdaftar"],
];

/* Alamat foto kebaya: dicari di folder foto Kelola Kebaya dulu, lalu folder lama. Kosong = pakai ikon baju. */
function fotoKebayaDashboard($nama) {
    $nama = trim((string) $nama);
    if ($nama === "") return "";
    if (strpos($nama, "/") !== false) {   // di database tersimpan path lengkap
        return is_file(__DIR__ . "/../" . $nama) ? "../" . implode("/", array_map("rawurlencode", explode("/", $nama))) : "";
    }
    $nama = basename($nama);
    foreach (["assets/img/kebaya/", "uploads/produk/"] as $folder) {
        if (is_file(__DIR__ . "/../" . $folder . $nama)) return "../" . $folder . rawurlencode($nama);
    }
    return "";
}

try {
    // 6 transaksi terbaru
    $hasil = $conn->query("
        SELECT p.id_pemesanan, pl.nama_lengkap, p.total_harga, p.tgl_mulai_sewa,
               p.tgl_pengembalian, p.status_pemesanan,
               (SELECT SUM(d.jumlah) FROM detail_pemesanan d WHERE d.id_pemesanan = p.id_pemesanan) AS jumlah,
               (SELECT b.metode FROM pembayaran b WHERE b.id_pemesanan = p.id_pemesanan
                ORDER BY b.id_pembayaran DESC LIMIT 1) AS metode,
               (SELECT pr.gambar FROM detail_pemesanan d
                JOIN varian_produk v ON v.id_varian = d.id_varian
                JOIN produk pr ON pr.id_produk = v.id_produk
                WHERE d.id_pemesanan = p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS gambar
        FROM pemesanan p
        JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
        WHERE p.deleted_at IS NULL
        ORDER BY p.tgl_pemesanan DESC, p.id_pemesanan DESC
        LIMIT 6");
    foreach ($hasil as $r) {
        $transaksi[] = [
            "kode"    => sprintf("T%03d", $r["id_pemesanan"]),
            "nama"    => $r["nama_lengkap"],
            "jumlah"  => $r["jumlah"] ?? 0,
            "total"   => $r["total_harga"],
            "mulai"   => tanggal($r["tgl_mulai_sewa"]),
            "kembali" => tanggal($r["tgl_pengembalian"]),
            "status"  => $r["status_pemesanan"] === "Menunggu Konfirmasi" ? "Menunggu Verifikasi" : $r["status_pemesanan"],
            "metode"  => $r["metode"] ? ucfirst($r["metode"]) : "Belum ada",
            "foto"    => fotoKebayaDashboard($r["gambar"] ?? ""),
        ];
    }

    // Uang masuk per bulan tahun ini: Lunas = total harga, DP 50% = nilai DP
    $hasil = $conn->query("
        SELECT MONTH(tgl_pemesanan) AS bulan,
               SUM(CASE status_pemesanan WHEN 'Lunas'  THEN total_harga
                                         WHEN 'DP 50%' THEN total_dp ELSE 0 END) AS total
        FROM pemesanan
        WHERE YEAR(tgl_pemesanan) = YEAR(CURDATE()) AND deleted_at IS NULL
        GROUP BY MONTH(tgl_pemesanan)");
    foreach ($hasil as $r) {
        $untung[LABEL_UNTUNG[$r["bulan"] - 1]] = (int) $r["total"];
    }

    // Kebaya terlaris pada bulan yang dipilih
    $bulanSql = $bulan + 1;
    $q = $conn->prepare("
        SELECT p.nama_produk, SUM(d.jumlah) AS qty
        FROM detail_pemesanan d
        JOIN pemesanan o     ON o.id_pemesanan = d.id_pemesanan
        JOIN varian_produk v ON v.id_varian = d.id_varian
        JOIN produk p        ON p.id_produk = v.id_produk
        WHERE YEAR(o.tgl_pemesanan) = ? AND MONTH(o.tgl_pemesanan) = ?
          AND o.status_pemesanan IN ('DP 50%', 'Lunas')
          AND o.deleted_at IS NULL AND p.deleted_at IS NULL
        GROUP BY p.id_produk, p.nama_produk
        ORDER BY qty DESC LIMIT 8");
    $q->bind_param("ii", $tahun, $bulanSql);
    $q->execute();
    foreach ($q->get_result() as $r) {
        $terlaris[$r["nama_produk"]] = (int) $r["qty"];
    }

    // Stok per produk
    $hasil = $conn->query("
        SELECT p.nama_produk, COALESCE(SUM(v.stok_total), 0) AS total
        FROM produk p LEFT JOIN varian_produk v ON v.id_produk = p.id_produk AND v.deleted_at IS NULL
        WHERE p.deleted_at IS NULL
        GROUP BY p.id_produk, p.nama_produk ORDER BY p.id_produk");
    foreach ($hasil as $r) {
        $stok[$r["nama_produk"]] = (int) $r["total"];
    }
} catch (mysqli_sql_exception $ex) {
    error_log($ex->getMessage());
    $galat = true;
}


/* =====================================================================
   3. SIAPKAN BAHAN GRAFIK
   ===================================================================== */

$maksUntung = skala($untung, 1000000, 1000000);
$maksStok   = skala($stok, 20, 20);

// Legenda + warna irisan donat
$legenda = [];
$irisan  = [];
$awal    = 0.0;
$total   = array_sum($terlaris);
$n       = 0;
foreach ($terlaris as $produk => $jumlah) {
    $warna     = PALET[$n++ % count(PALET)];
    $akhir     = $awal + $jumlah / $total * 360;
    $legenda[] = [$produk, $jumlah, $warna];
    $irisan[]  = "$warna {$awal}deg {$akhir}deg";
    $awal      = $akhir;
}
if (!$irisan) {
    $irisan = ["#F3D5E0 0deg 360deg"];
}
$donat = "conic-gradient(from 90deg, " . implode(",", $irisan) . ")";
?>
<!DOCTYPE html>
<html lang="id" class="pg-admin pg-dash">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Beranda | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="asset/app.css?v=<?= (int) @filemtime(__DIR__ . "/asset/app.css") ?>">
</head>
<body>

<?php include __DIR__ . "/sidebar.php"; ?>

<main>
  <header>
    <h1>Beranda</h1>
    <a class="akun" href="profil.php"><b class="avatar">A</b><div><?= e($nama) ?><small>Administrator</small></div></a>
  </header>

  <!-- Sambutan -->
  <section class="sambutan">
    <div>
      <h2>Selamat datang, Administrator!</h2>
      <p>Kelola penyewaan kebaya dengan mudah dan efisien.</p>
    </div>
    <?= ikon("bunga") ?>
  </section>

  <!-- Kartu ringkasan -->
  <section class="ringkasan">
    <?php foreach ($kartu as [$ik, $judul, $angka, $ket]): ?>
      <article>
        <span class="bulat"><?= ikon($ik) ?></span>
        <div><?= e($judul) ?><strong><?= e($angka) ?></strong><?= e($ket) ?></div>
      </article>
    <?php endforeach ?>
  </section>

  <!-- Transaksi terbaru -->
  <section class="panel">
    <div class="judul">
      <div><h3>Transaksi Terbaru</h3><p>Ringkasan pemesanan yang baru masuk</p></div>
      <a class="tombol" href="kelola_transaksi.php">Lihat Selengkapnya</a>
    </div>

    <?php if ($galat): ?>
      <p>Sebagian data gagal dimuat. Cek log error PHP.</p>
    <?php elseif (!$transaksi): ?>
      <p>Belum ada transaksi.</p>
    <?php endif ?>

    <div class="daftar">
      <?php foreach ($transaksi as $no => $t): ?>
        <article class="transaksi">
          <span class="nomor"><?= $no + 1 ?></span>
          <div class="foto"><div style="overflow:hidden"><?php if ($t["foto"]): ?><img src="<?= e($t["foto"]) ?>" alt="Foto kebaya <?= e($t["kode"]) ?>" width="76" height="96" loading="lazy" style="display:block;width:100%;height:100%;max-width:100%;object-fit:cover;border-radius:10px"><?php else: ?><?= ikon("baju") ?><?php endif ?></div><span><?= e($t["kode"]) ?></span></div>
          <dl>
            <dt>Nama</dt><dd><?= e($t["nama"]) ?></dd>
            <dt>Jumlah</dt><dd><?= e($t["jumlah"]) ?></dd>
            <dt>Total</dt><dd>Rp <?= number_format($t["total"], 0, ",", ".") ?></dd>
            <dt>Tgl mulai</dt><dd><?= e($t["mulai"]) ?></dd>
            <dt>Tgl kembali</dt><dd><?= e($t["kembali"]) ?></dd>
          </dl>
          <div class="label">
            <span><?= e($t["status"]) ?></span>
            <span><?= e($t["metode"]) ?></span>
            <a href="kelola_transaksi.php">Lihat Detail</a>
          </div>
        </article>
      <?php endforeach ?>
    </div>
  </section>

  <!-- Kebaya terlaris & stok -->
  <section class="dua" id="grafik">
    <div>
      <h3 class="tengah">Kebaya Terlaris</h3>
      <div class="judul">
        <h4><?= e(BULAN_PENUH[$bulan] . " " . $tahun) ?></h4>
        <?= navBulan($bulan) ?>
      </div>
      <ul class="legenda">
        <?php foreach ($legenda as [$jenis, $jumlah, $warna]): ?>
          <li><i style="background:<?= e($warna) ?>"></i><?= e($jenis) ?> (<?= (int) $jumlah ?>)</li>
        <?php endforeach ?>
      </ul>
      <?php if (!$terlaris): ?><p style="text-align:center">Belum ada penyewaan di bulan ini.</p><?php endif ?>
      <div class="donat" style="background:<?= e($donat) ?>"></div>
    </div>

    <div>
      <div class="judul"><h3>Stok Kebaya</h3><a class="tombol" href="kelola_kebaya.php">Lihat Detail</a></div>
      <div class="judul"><h4>Stok saat ini</h4></div>
      <?php grafik($stok, $maksStok) ?>
    </div>
  </section>

  <!-- Keuntungan per bulan -->
  <section>
    <div class="judul"><h3>Keuntungan Perbulan</h3><a class="tombol" href="cetak_laporan.php">Cetak Laporan →</a></div>
    <?php grafik($untung, $maksUntung) ?>
  </section>
</main>
</body>
</html>