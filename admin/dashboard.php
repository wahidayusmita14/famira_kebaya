<?php
require_once __DIR__ . "/../config.php";
header("Cache-Control: no-store");
if (empty($_SESSION["admin"])) { header("Location: login.php"); exit; }

function e($v) { return htmlspecialchars((string) $v); }
function hitung($conn, $tabel) {   // hanya dipanggil dengan nama tabel tetap
    try { return mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM $tabel"))[0]; }
    catch (mysqli_sql_exception $ex) { return "-"; }
}

$nama = $_SESSION["admin"];
$kartu = [
    ["baju", "Total Kebaya",       hitung($conn, "produk"),    "Koleksi tersedia"],
    ["nota", "Total Transaksi",    hitung($conn, "pemesanan"), "Seluruh pemesanan"],
    ["nota", "Verifikasi Pesanan", hitung($conn, "pemesanan WHERE status_pemesanan = 'Belum Bayar'"), "Menunggu verifikasi"],
    ["user", "Pelanggan",          hitung($conn, "pelanggan"), "Pelanggan terdaftar"],
];

/* ===== DATA DARI DATABASE ===== */
function tanggal($t) {
    $bln = ["Jan","Feb","Mar","Apr","Mei","Jun","Jul","Agu","Sep","Okt","Nov","Des"];
    $w = strtotime($t);
    return date("j", $w) . " " . $bln[date("n", $w) - 1] . " " . date("Y", $w);
}

$transaksi = [];
$untung = array_fill_keys(["Jan","Feb","Mar","Apr","Mei","Juni","Juli","Agust","Sept","Okt","Nov","Des"], 0);
$galat = false;
try {
    // 6 transaksi terbaru
    $hasil = mysqli_query($conn, "
        SELECT p.id_pemesanan, pl.nama_lengkap, p.total_harga, p.tgl_mulai_sewa,
               p.tgl_pengembalian, p.status_pemesanan,
               (SELECT SUM(d.jumlah) FROM detail_pemesanan d WHERE d.id_pemesanan = p.id_pemesanan) AS jumlah,
               (SELECT b.metode FROM pembayaran b WHERE b.id_pemesanan = p.id_pemesanan
                ORDER BY b.id_pembayaran DESC LIMIT 1) AS metode
        FROM pemesanan p
        JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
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
            "status"  => $r["status_pemesanan"],
            "metode"  => $r["metode"] ? ucfirst($r["metode"]) : "Belum ada",
        ];
    }

    // Uang masuk per bulan di tahun ini: Lunas = total harga, DP = nilai DP
    $hasil = mysqli_query($conn, "
        SELECT MONTH(tgl_pemesanan) AS bulan,
               SUM(CASE status_pemesanan WHEN 'Lunas' THEN total_harga
                                         WHEN 'DP 50%' THEN total_dp ELSE 0 END) AS total
        FROM pemesanan
        WHERE YEAR(tgl_pemesanan) = YEAR(CURDATE())
        GROUP BY MONTH(tgl_pemesanan)");
    $label = array_keys($untung);
    foreach ($hasil as $r) $untung[$label[$r["bulan"] - 1]] = (int) $r["total"];
} catch (mysqli_sql_exception $ex) {
    error_log($ex->getMessage());
    $galat = true;
}
$maksUntung = max(1, ceil(max($untung) / 1000000)) * 1000000;

/* ===== DIAGRAM: KEBAYA TERLARIS & STOK ===== */
$daftarBulan = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
// Bulan yang dipilih lewat tombol < >; awalnya bulan berjalan
$b = (((int) ($_GET["bulan"] ?? (date("n") - 1))) % 12 + 12) % 12;
$tahunGrafik = (int) date("Y");
function navBulan($b) {
    return '<span class="nav-bulan"><a href="?bulan=' . (($b + 11) % 12) . '#grafik">‹</a><a href="?bulan=' . (($b + 1) % 12) . '#grafik">›</a></span>';
}

$palet = ["#F84651","#FCDF7E","#76FF73","#90C3FE","#FDCFD7","#FF89E5","#B79CFF","#FFB26B"];
$terlaris = [];   // nama produk => [jumlah disewa, warna]
$stok = [];       // nama produk => total stok
try {
    $q = $conn->prepare("
        SELECT p.nama_produk, SUM(d.jumlah) AS qty
        FROM detail_pemesanan d
        JOIN pemesanan o     ON o.id_pemesanan = d.id_pemesanan
        JOIN varian_produk v ON v.id_varian = d.id_varian
        JOIN produk p        ON p.id_produk = v.id_produk
        WHERE YEAR(o.tgl_pemesanan) = ? AND MONTH(o.tgl_pemesanan) = ?
          AND o.status_pemesanan <> 'Belum Bayar'
        GROUP BY p.id_produk, p.nama_produk
        ORDER BY qty DESC LIMIT 8");
    $bulanSql = $b + 1;
    $q->bind_param("ii", $tahunGrafik, $bulanSql);
    $q->execute();
    foreach ($q->get_result() as $n => $r) $terlaris[$r["nama_produk"]] = [(int) $r["qty"], $palet[$n]];

    $hasil = $conn->query("SELECT p.nama_produk, COALESCE(SUM(v.stok_total), 0) AS total
                           FROM produk p LEFT JOIN varian_produk v ON v.id_produk = p.id_produk
                           GROUP BY p.id_produk, p.nama_produk ORDER BY p.id_produk");
    foreach ($hasil as $r) $stok[$r["nama_produk"]] = (int) $r["total"];
} catch (mysqli_sql_exception $ex) { error_log($ex->getMessage()); $galat = true; }
$maksStok = max(20, ceil(max($stok ?: [0]) / 20) * 20);

// Susun warna donat
$totalSewa = array_sum(array_column($terlaris, 0));
$awal = 0; $irisan = [];
foreach ($terlaris as [$n, $warna]) {
    $akhir = $awal + $n / $totalSewa * 360;
    $irisan[] = "$warna {$awal}deg {$akhir}deg";
    $awal = $akhir;
}
if (!$irisan) $irisan = ["#F3D5E0 0deg 360deg"];

function grafik($data, $maks) {
    echo '<div class="grafik"><div class="sumbu">';
    for ($i = 4; $i >= 0; $i--) echo '<span>' . ($maks / 4 * $i) . '</span>';
    echo '</div><div class="batang">';
    foreach ($data as $label => $v) {
        echo '<div><i style="height:' . min(100, $v / $maks * 100) . '%" title="' . e($v) . '"></i><small>' . e($label) . '</small></div>';
    }
    echo '</div></div>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Beranda | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css">
</head>
<body>

<?php include __DIR__ . "/sidebar.php"; ?>

<main>
  <header>
    <h1>Beranda</h1>
    <a class="akun" href="profil.php"><b class="avatar">A</b><div><?= e($nama) ?><small>Administrator</small></div></a>
  </header>

  <section class="sambutan">
    <div><h2>Selamat datang, Administrator!</h2><p>Kelola penyewaan kebaya dengan mudah dan efisien.</p></div>
    <?= ikon("bunga") ?>
  </section>

  <section class="ringkasan">
    <?php foreach ($kartu as [$ik, $judul, $angka, $ket]): ?>
      <article><span class="bulat"><?= ikon($ik) ?></span><div><?= $judul ?><strong><?= e($angka) ?></strong><?= $ket ?></div></article>
    <?php endforeach ?>
  </section>

  <section class="panel">
    <div class="judul">
      <div><h3>Transaksi Terbaru</h3><p>Ringkasan pemesanan yang baru masuk</p></div>
      <a class="tombol" href="kelola_transaksi.php">Lihat Selengkapnya</a>
    </div>
    <?php if ($galat): ?><p>Sebagian data gagal dimuat. Cek log error PHP.</p>
    <?php elseif (!$transaksi): ?><p>Belum ada transaksi.</p><?php endif ?>
    <div class="daftar">
      <?php foreach ($transaksi as $no => $t): ?>
        <article class="transaksi">
          <span class="nomor"><?= $no + 1 ?></span>
          <div class="foto"><div><?= ikon("baju") ?></div><span><?= e($t["kode"]) ?></span></div>
          <dl>
            <dt>Nama</dt><dd><?= e($t["nama"]) ?></dd>
            <dt>Jumlah</dt><dd><?= e($t["jumlah"]) ?></dd>
            <dt>Total</dt><dd>Rp <?= number_format($t["total"], 0, ",", ".") ?></dd>
            <dt>Tgl mulai</dt><dd><?= e($t["mulai"]) ?></dd>
            <dt>Tgl kembali</dt><dd><?= e($t["kembali"]) ?></dd>
          </dl>
          <div class="label"><span><?= e($t["status"]) ?></span><span><?= e($t["metode"]) ?></span><a href="kelola_transaksi.php">Lihat Detail</a></div>
        </article>
      <?php endforeach ?>
    </div>
  </section>

  <section class="dua" id="grafik">
    <div>
      <h3 class="tengah">Kebaya Terlaris</h3>
      <div class="judul"><h4><?= $daftarBulan[$b] . " " . $tahunGrafik ?></h4><?= navBulan($b) ?></div>
      <ul class="legenda">
        <?php foreach ($terlaris as $jenis => [$n, $warna]): ?>
          <li><i style="background:<?= $warna ?>"></i><?= e($jenis) ?> (<?= $n ?>)</li>
        <?php endforeach ?>
      </ul>
      <?php if (!$terlaris): ?><p style="text-align:center">Belum ada penyewaan di bulan ini.</p><?php endif ?>
      <div class="donat" style="background:conic-gradient(from 90deg, <?= implode(",", $irisan) ?>)"></div>
    </div>
    <div>
      <div class="judul"><h3>Stok Kebaya</h3><a class="tombol" href="kelola_kebaya.php">Lihat Detail</a></div>
      <div class="judul"><h4>Stok saat ini</h4></div>
      <?php grafik($stok, $maksStok) ?>
    </div>
  </section>

  <section>
    <div class="judul"><h3>Keuntungan Perbulan</h3><a class="tombol" href="cetak_laporan.php">Cetak Laporan →</a></div>
    <?php grafik($untung, $maksUntung) ?>
  </section>
</main>
</body>
</html>