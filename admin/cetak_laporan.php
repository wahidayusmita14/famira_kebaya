<?php
require_once __DIR__ . "/../config.php";
header("Cache-Control: no-store");

if (empty($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

// Soft delete: pastikan kolom deleted_at (penanda data "dihapus") sudah ada di database
require_once __DIR__ . "/soft_delete.php";
pastikan_kolom_soft_delete($conn);


/* =====================================================================
   1. PENGATURAN
   ===================================================================== */

const BATAS_MENIPIS = 2;   // stok tersedia 1 sampai angka ini = menipis, 0 = habis

// Folder yang dicari untuk foto kebaya (dilihat dari folder admin), diperiksa berurutan.
// Kalau foto kalian ada di folder lain, tambahkan di sini.
const FOLDER_GAMBAR = [
    "../", "", "../assets/img/kebaya/", "../uploads/", "../uploads/produk/", "../upload/", "../assets/img/", "../assets/images/",
    "../assets/", "../img/", "../images/", "../foto/", "../gambar/", "../produk/",
];

$tahun = (int) date("Y");
$bulan = (int) date("n");
$namaBulan = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];


/* =====================================================================
   2. FUNGSI BANTU
   ===================================================================== */

function e($v)
{
    return htmlspecialchars((string) $v);
}

// Mencari file foto sesuai isi kolom `gambar`.
// Hasil: [alamat untuk browser, catatan]. Catatan terisi kalau foto tidak ditemukan.
function cariGambar($g)
{
    if ($g === null || trim($g) === "") {
        return ["", "Tidak ada foto (kolom gambar di tabel produk kosong)"];
    }
    $g = str_replace("\\", "/", trim($g));
    if (preg_match('#^(https?:)?//#', $g)) {
        return [$g, ""];
    }
    $nama = ltrim($g, "/");
    foreach ([$nama, basename($nama)] as $calon) {
        foreach (FOLDER_GAMBAR as $folder) {
            if (is_file(__DIR__ . "/" . $folder . $calon)) {
                $url = implode("/", array_map("rawurlencode", explode("/", $folder . $calon)));
                return [$url, ""];
            }
        }
    }
    return ["", "File foto tidak ditemukan. Isi kolom gambar: " . $g];
}

function rupiah($n)
{
    return "Rp " . number_format((float) $n, 0, ",", ".");
}

// Bandingkan bulan ini dengan bulan lalu: [arah, teks keterangan]
function banding($sekarang, $lalu)
{
    if ($lalu == 0) {
        return ["", "Belum ada data bulan lalu"];
    }
    $p = round(($sekarang - $lalu) / $lalu * 100);
    return [$p >= 0 ? "naik" : "turun", abs($p) . "% dari bulan lalu"];
}

function ikonLaporan($n)
{
    $p = [
        "uang"   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v10M9.5 9.5c0-1 1-1.5 2.5-1.5s2.5.7 2.5 1.7-1 1.4-2.5 1.8-2.5.8-2.5 1.8 1 1.7 2.5 1.7 2.5-.5 2.5-1.5"/>',
        "hitung" => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 12h2M12 12h2M8 16h2M12 16h2"/>',
        "kotak"  => '<path d="M12 3l8 4v10l-8 4-8-4V7zM4 7l8 4 8-4M12 11v10"/>',
        "habis"  => '<path d="M3 12l9-9h9v9l-9 9z"/><path d="M14 10l-4 4M10 10l4 4"/>',
        "cetak"  => '<path d="M7 8V3h10v5M7 17H3V9h18v8h-4M7 14h10v7H7z"/>',
        "panah"  => '<path d="M12 19V5M6 11l6-6 6 6"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24">' . $p[$n] . '</svg>';
}


/* =====================================================================
   3. AMBIL DATA DARI DATABASE
   ===================================================================== */

$ini           = array_fill(1, 12, 0);   // pendapatan per bulan, tahun ini
$lalu          = array_fill(1, 12, 0);   // pendapatan per bulan, tahun lalu
$jumlahPesanan = [];                     // [tahun][bulan] => jumlah pemesanan
$terlaris      = [];
$menipis = $habis = null;
$galat         = [];

/* Pendapatan & pemesanan (tabel pemesanan)
   Lunas = total_harga, DP 50% = total_dp, Belum Bayar = 0 */
try {
    $hasil = $conn->query("
        SELECT YEAR(tgl_pemesanan) AS th, MONTH(tgl_pemesanan) AS bl, COUNT(*) AS jml,
               SUM(CASE status_pemesanan WHEN 'Lunas' THEN total_harga
                                         WHEN 'DP 50%' THEN total_dp ELSE 0 END) AS uang
        FROM pemesanan
        WHERE YEAR(tgl_pemesanan) IN (" . ($tahun - 1) . ", $tahun) AND deleted_at IS NULL
        GROUP BY th, bl");
    foreach ($hasil as $r) {
        if ($r["th"] == $tahun) {
            $ini[$r["bl"]] = (int) $r["uang"];
        } else {
            $lalu[$r["bl"]] = (int) $r["uang"];
        }
        $jumlahPesanan[$r["th"]][$r["bl"]] = (int) $r["jml"];
    }
} catch (mysqli_sql_exception $ex) {
    error_log($ex->getMessage());
    $galat[] = "transaksi";
}

/* Kebaya terlaris bulan ini (detail_pemesanan -> varian_produk -> produk) */
try {
    $q = $conn->prepare("
        SELECT p.nama_produk, p.gambar, SUM(d.jumlah) AS qty, SUM(d.subtotal) AS uang
        FROM detail_pemesanan d
        JOIN pemesanan o      ON o.id_pemesanan = d.id_pemesanan
        JOIN varian_produk v  ON v.id_varian = d.id_varian
        JOIN produk p         ON p.id_produk = v.id_produk
        WHERE YEAR(o.tgl_pemesanan) = ? AND MONTH(o.tgl_pemesanan) = ?
          AND o.status_pemesanan <> 'Belum Bayar'
          AND o.deleted_at IS NULL AND p.deleted_at IS NULL
        GROUP BY p.id_produk, p.nama_produk, p.gambar
        ORDER BY qty DESC LIMIT 3");
    $q->bind_param("ii", $tahun, $bulan);
    $q->execute();
    $terlaris = $q->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $ex) {
    error_log($ex->getMessage());
    $galat[] = "terlaris";
}

/* Stok menipis & habis: per varian, rumus stok tersedia sama dengan halaman Kelola Kebaya */
try {
    $menipis = $habis = 0;
    $hasil = $conn->query("SELECT GREATEST(0, v.stok_total - COALESCE((
                               SELECT SUM(d.jumlah) FROM detail_pemesanan d
                               JOIN pemesanan o ON o.id_pemesanan = d.id_pemesanan
                               WHERE d.id_varian = v.id_varian AND d.status_kebaya <> 'Selesai'
                                 AND o.status_pemesanan <> 'Gagal' AND o.deleted_at IS NULL), 0)) AS total
                           FROM varian_produk v
                           WHERE v.deleted_at IS NULL");
    foreach ($hasil as $r) {
        if ($r["total"] <= 0) {
            $habis++;
        } elseif ($r["total"] <= BATAS_MENIPIS) {
            $menipis++;
        }
    }
} catch (mysqli_sql_exception $ex) {
    error_log($ex->getMessage());
    $menipis = $habis = null;
    $galat[] = "stok";
}


/* =====================================================================
   4. HITUNG PERBANDINGAN DENGAN BULAN LALU
   ===================================================================== */

$thLalu    = $bulan === 1 ? $tahun - 1 : $tahun;
$blLalu    = $bulan === 1 ? 12 : $bulan - 1;
$uangIni   = $ini[$bulan];
$uangLalu  = $blLalu === 12 && $bulan === 1 ? $lalu[12] : $ini[$blLalu];
$pesanIni  = $jumlahPesanan[$tahun][$bulan] ?? 0;
$pesanLalu = $jumlahPesanan[$thLalu][$blLalu] ?? 0;

[$arahUang, $tekUang]   = banding($uangIni, $uangLalu);
[$arahPesan, $tekPesan] = banding($pesanIni, $pesanLalu);


/* =====================================================================
   5. SIAPKAN DATA UNTUK TAMPILAN
   ===================================================================== */

// Data grafik garis: bulan yang belum terjadi di tahun ini dikosongkan
$dataGrafik = [
    "bulan"     => $namaBulan,
    "tahunIni"  => $tahun,
    "tahunLalu" => $tahun - 1,
    "ini"       => array_map(fn($b) => $b <= $bulan ? $ini[$b] : null, range(1, 12)),
    "lalu"      => array_values($lalu),
];

// Link unduh di pop-up: laporan bulan ini; periode lain bisa dipilih di Detail Laporan
$dasar     = ["jenis" => "bulan", "bulan" => $bulan, "tahun" => $tahun];
$linkExcel = "detail_laporan.php?" . http_build_query($dasar + ["export" => "excel"]);
$linkPdf   = "detail_laporan.php?" . http_build_query($dasar + ["cetak" => 1]);
?>
<!DOCTYPE html>
<html lang="id" class="pg-admin pg-dash pg-cetak">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cetak Laporan | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="asset/app.css?v=<?= (int) @filemtime(__DIR__ . "/asset/app.css") ?>">
</head>
<body>
<?php include __DIR__ . "/sidebar.php"; ?>

<main>
  <div class="atas">
    <div>
      <h1 style="color:#FF559E">Cetak Laporan</h1>
      <p>Laporan data penyewaan kebaya periode 1 bulan (<?= $namaBulan[$bulan - 1] . " " . $tahun ?>)</p>
    </div>
    <button class="btn-print" onclick="document.getElementById('dlgCetak').showModal()"><?= ikonLaporan("cetak") ?>Print</button>
  </div>
  <?php if ($galat): ?><p class="galat">Sebagian data gagal dimuat (<?= e(implode(", ", $galat)) ?>). Cek nama tabel dan kolom, lalu lihat log error PHP.</p><?php endif ?>

  <section class="kartu">
    <article>
      <span class="bulat"><?= ikonLaporan("uang") ?></span>
      <div>Total Pendapatan<strong><?= rupiah($uangIni) ?></strong></div>
      <small class="<?= $arahUang ?: "kosong" ?>"><?= $arahUang ? ikonLaporan("panah") : "" ?> <?= $tekUang ?></small>
    </article>
    <article>
      <span class="bulat"><?= ikonLaporan("hitung") ?></span>
      <div>Total Pemesanan<strong class="angka"><?= $pesanIni ?></strong></div>
      <small class="<?= $arahPesan ?: "kosong" ?>"><?= $arahPesan ? ikonLaporan("panah") : "" ?> <?= $tekPesan ?></small>
    </article>
    <article>
      <span class="bulat"><?= ikonLaporan("kotak") ?></span>
      <div>Stok Menipis<strong class="angka"><?= $menipis ?? "-" ?></strong></div>
    </article>
    <article>
      <span class="bulat"><?= ikonLaporan("habis") ?></span>
      <div>Stok Habis<strong class="angka"><?= $habis ?? "-" ?></strong></div>
    </article>
  </section>

  <section class="grafik-laporan">
    <div class="legenda-grafik">
      <button type="button" id="btnIni"><i style="background:#4B61AD"></i>Tahun ini</button>
      <button type="button" id="btnLalu"><i style="background:#FE8144"></i>Tahun lalu</button>
    </div>
    <div id="grafik"></div>
  </section>

  <section class="terlaris">
    <h3>Kebaya Terlaris</h3>
    <?php foreach ($terlaris as $t): ?>
      <article>
        <?php [$urlFoto, $infoFoto] = cariGambar($t["gambar"] ?? null); ?>
        <div class="foto-k"<?= $infoFoto ? ' title="' . e($infoFoto) . '"' : "" ?>>
          <?= ikon("baju") ?>
          <?php if ($urlFoto): ?><img src="<?= e($urlFoto) ?>" alt="Foto <?= e($t["nama_produk"]) ?>" onerror="this.remove()"><?php endif ?>
        </div>
        <div><b><?= e($t["nama_produk"]) ?></b><span><?= (int) $t["qty"] ?> kebaya tersewa</span></div>
        <div class="uang"><?= rupiah($t["uang"]) ?></div>
      </article>
    <?php endforeach ?>
    <?php if (!$terlaris): ?><p class="kosong-teks">Belum ada penyewaan bulan ini.</p><?php endif ?>
  </section>

  <a class="btn-detail" href="detail_laporan.php">Detail Laporan</a>
</main>

<dialog id="dlgCetak" aria-labelledby="judulCetak">
  <button type="button" class="tutup" aria-label="Tutup" onclick="this.closest('dialog').close()">×</button>
  <div class="lingkar"><svg class="ikon" viewBox="0 0 24 24"><path d="M3 6a2 2 0 012-2h4l2 2h8a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2zM12 10v6M9.5 13.5L12 16l2.5-2.5"/></svg></div>
  <h2 id="judulCetak">Cetak Laporan</h2>
  <p>Silakan pilih format file yang akan anda unduh.</p>
  <hr>
  <div class="pilihan">
    <a class="excel" href="<?= e($linkExcel) ?>" onclick="this.closest('dialog').close()">Excel</a>
    <a class="pdf" href="<?= e($linkPdf) ?>" target="_blank" rel="noopener" onclick="this.closest('dialog').close()">PDF</a>
  </div>
</dialog>

<script type="application/json" id="dataGrafik"><?= json_encode($dataGrafik, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</body>
</html>