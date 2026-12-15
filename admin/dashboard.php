<?php
require_once __DIR__ . "/../config.php";
header("Cache-Control: no-store");
if (empty($_SESSION["admin"])) { header("Location: login.php"); exit; }

function e($v) { return htmlspecialchars((string) $v); }
function ikon($n) {
    $p = [
        "home"  => '<path d="M3 11l9-8 9 8v10h-6v-6H9v6H3z" fill="currentColor"/>',
        "nota"  => '<path d="M4 4h16v16H4zM8 9h8M8 14l2 2 5-4"/>',
        "baju"  => '<path d="M8 2l4 3 4-3v8l3 12H5L8 10z" fill="currentColor"/>',
        "cetak" => '<path d="M7 8V3h10v5M7 17H3V9h18v8h-4M7 14h10v7H7z"/>',
        "user"  => '<path d="M12 4a4 4 0 110 8 4 4 0 010-8zM4 21c0-8 16-8 16 0z" fill="currentColor"/>',
        "bunga" => '<g fill="currentColor"><circle cx="12" cy="6" r="5"/><circle cx="18" cy="10" r="5"/><circle cx="16" cy="17" r="5"/><circle cx="8" cy="17" r="5"/><circle cx="6" cy="10" r="5"/><circle cx="12" cy="12" r="5"/></g><circle cx="12" cy="12" r="3" fill="#fff" stroke="none"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24">' . $p[$n] . '</svg>';
}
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

/* ===== MASIH DATA CONTOH: menunggu struktur tabel varian_produk ===== */
$terlaris = ["Kutubaru"=>[35,"#F84651"], "Jagan"=>[35,"#FCDF7E"], "Modern"=>[55,"#76FF73"],
             "Payet"=>[50,"#90C3FE"], "Encim"=>[45,"#FDCFD7"], "Bali"=>[29,"#FF89E5"]];
$stok = ["Kutubaru"=>61, "Modern"=>68, "Payet"=>43, "Encim"=>81, "Queen"=>43, "Jagan"=>95];

// Pilihan bulan untuk tombol < >
$daftarBulan = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
$b = (((int) ($_GET["bulan"] ?? 0)) % 12 + 12) % 12;
function navBulan($b) {
    return '<span class="nav-bulan"><a href="?bulan=' . (($b + 11) % 12) . '#grafik">‹</a><a href="?bulan=' . (($b + 1) % 12) . '#grafik">›</a></span>';
}

// Susun warna donat
$totalSewa = array_sum(array_column($terlaris, 0));
$awal = 0; $irisan = [];
foreach ($terlaris as [$n, $warna]) {
    $akhir = $awal + $n / $totalSewa * 360;
    $irisan[] = "$warna {$awal}deg {$akhir}deg";
    $awal = $akhir;
}

function grafik($data, $maks) {
    echo '<div class="grafik"><div class="sumbu">';
    for ($i = 4; $i >= 0; $i--) echo '<span>' . ($maks / 4 * $i) . '</span>';
    echo '</div><div class="batang">';
    foreach ($data as $label => $v) {
        echo '<div><i style="height:' . min(100, $v / $maks * 100) . '%" title="' . e($v) . '"></i><small>' . e($label) . '</small></div>';
    }
    echo '</div></div>';
}
$menu = [
    ["dashboard.php", "home", "Dashboard"], ["kelola_transaksi.php", "nota", "Kelola Transaksi"],
    ["kelola_kebaya.php", "baju", "Kelola Kebaya"], ["cetak_laporan.php", "cetak", "Cetak Laporan"],
    ["kelola_user.php", "user", "Kelola User"],
];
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

<aside class="sidebar">
  <div class="merek">
    <?= ikon("bunga") ?>
    <p class="serif"><i>FAMIRA⌢KEBAYA</i></p>
    <span>Sewa Kebaya</span>
  </div>
  <nav>
    <?php foreach ($menu as $i => [$url, $ik, $teks]): ?>
      <a href="<?= $url ?>" class="<?= $i === 0 ? "aktif" : "" ?>"><?= ikon($ik) . $teks ?></a>
    <?php endforeach ?>
  </nav>
  <div class="bawah">
    <div class="profil"><b class="avatar">A</b>Administrator</div>
    <a href="logout.php">↪ Keluar</a>
  </div>
</aside>

<main>
  <header>
    <h1>Beranda</h1>
    <div class="akun"><b class="avatar">A</b><div><?= e($nama) ?><small>Administrator</small></div></div>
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
      <div class="judul"><h4><?= $daftarBulan[$b] ?></h4><?= navBulan($b) ?></div>
      <ul class="legenda">
        <?php foreach ($terlaris as $jenis => [$n, $warna]): ?>
          <li><i style="background:<?= $warna ?>"></i><?= e($jenis) ?> (<?= $n ?>)</li>
        <?php endforeach ?>
      </ul>
      <div class="donat" style="background:conic-gradient(from 90deg, <?= implode(",", $irisan) ?>)"></div>
    </div>
    <div>
      <div class="judul"><h3>Stok Kebaya</h3><a class="tombol" href="kelola_kebaya.php">Lihat Detail</a></div>
      <div class="judul"><h4><?= $daftarBulan[$b] ?></h4><?= navBulan($b) ?></div>
      <?php grafik($stok, 100) ?>
    </div>
  </section>

  <section>
    <div class="judul"><h3>Keuntungan Perbulan</h3><a class="tombol" href="cetak_laporan.php">Cetak Laporan →</a></div>
    <?php grafik($untung, $maksUntung) ?>
  </section>
</main>
</body>
</html>