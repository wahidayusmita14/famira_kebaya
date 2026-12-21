<?php
require_once __DIR__ . "/../config.php";
header("Cache-Control: no-store");
if (empty($_SESSION["admin"])) { header("Location: login.php"); exit; }

// Soft delete: pastikan kolom deleted_at (penanda data "dihapus") sudah ada di database
require_once __DIR__ . "/soft_delete.php";
pastikan_kolom_soft_delete($conn);

function e($v) { return htmlspecialchars((string) $v); }
function rupiah($n) { return "Rp " . number_format((float) $n, 0, ",", "."); }
$namaBulan = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
function tanggal($t) {
    global $namaBulan; $w = strtotime($t);
    return date("j", $w) . " " . substr($namaBulan[date("n", $w) - 1], 0, 3) . " " . date("Y", $w);
}

/* ===== FILTER ===== */
$sekarang = (int) date("Y");
$jenis  = in_array($_GET["jenis"] ?? "", ["tahun", "bulan", "minggu"]) ? $_GET["jenis"] : "bulan";
$th     = (int) ($_GET["tahun"] ?? $sekarang);
if ($th > $sekarang || $th < $sekarang - 3) $th = $sekarang;
$bl     = min(12, max(1, (int) ($_GET["bulan"] ?? date("n"))));
$mg     = min(5, max(1, (int) ($_GET["minggu"] ?? ceil(date("j") / 7))));
$status = in_array($_GET["status"] ?? "", ["semua", "lunas", "belum"]) ? $_GET["status"] : "semua";
$hari   = (int) date("t", mktime(0, 0, 0, $bl, 1, $th));

if ($jenis === "tahun") {
    $dari = "$th-01-01"; $sampai = "$th-12-31"; $label = "Tahun $th";
} elseif ($jenis === "bulan") {
    $dari = sprintf("%04d-%02d-01", $th, $bl); $sampai = sprintf("%04d-%02d-%02d", $th, $bl, $hari);
    $label = $namaBulan[$bl - 1] . " $th";
} else {   // minggu ke-N = tanggal 1-7, 8-14, 15-21, 22-28, 29-akhir bulan
    $dari = sprintf("%04d-%02d-%02d", $th, $bl, ($mg - 1) * 7 + 1);
    $sampai = sprintf("%04d-%02d-%02d", $th, $bl, min($hari, $mg * 7));
    $label = "Minggu ke-$mg " . $namaBulan[$bl - 1] . " $th";
}

/* ===== DATA ===== */
$galat = false; $semua = [];
try {
    $q = $conn->prepare("
        SELECT o.id_pemesanan, o.tgl_pemesanan, pl.nama_lengkap, o.total_harga, o.total_dp, o.status_pemesanan,
               (SELECT GROUP_CONCAT(DISTINCT p.nama_produk ORDER BY p.nama_produk SEPARATOR ', ')
                FROM detail_pemesanan d
                JOIN varian_produk v ON v.id_varian = d.id_varian
                JOIN produk p ON p.id_produk = v.id_produk
                WHERE d.id_pemesanan = o.id_pemesanan) AS kebaya
        FROM pemesanan o
        JOIN pelanggan pl ON pl.id_pelanggan = o.id_pelanggan
        WHERE o.tgl_pemesanan BETWEEN ? AND ? AND o.deleted_at IS NULL
        ORDER BY o.tgl_pemesanan, o.id_pemesanan");
    $q->bind_param("ss", $dari, $sampai);
    $q->execute();
    $semua = $q->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $ex) { error_log($ex->getMessage()); $galat = true; }

// Tabel mengikuti filter status; ringkasan selalu untuk seluruh periode
$baris = array_values(array_filter($semua, fn($r) =>
    $status === "semua" || ($status === "lunas") === ($r["status_pemesanan"] === "Lunas")));
$jmlLunas = count(array_filter($semua, fn($r) => $r["status_pemesanan"] === "Lunas"));
$jmlBelum = count($semua) - $jmlLunas;
$pendapatan = 0;   // uang masuk: Lunas = total_harga, DP 50% = total_dp
foreach ($semua as $r) {
    if ($r["status_pemesanan"] === "Lunas") $pendapatan += $r["total_harga"];
    elseif ($r["status_pemesanan"] === "DP 50%") $pendapatan += $r["total_dp"];
}

/* ===== EXPORT EXCEL (.xlsx tanpa library tambahan) ===== */
function sel($ref, $nilai, $gaya = 0) {
    if (is_int($nilai) || is_float($nilai)) return "<c r=\"$ref\" s=\"$gaya\"><v>$nilai</v></c>";
    return "<c r=\"$ref\" t=\"inlineStr\" s=\"$gaya\"><is><t>" . htmlspecialchars((string) $nilai, ENT_XML1) . "</t></is></c>";
}
if (($_GET["export"] ?? "") === "excel") {
    if (!class_exists("ZipArchive")) die("Ekstensi PHP zip belum aktif (aktifkan extension=zip di php.ini).");
    $rows = [[["Laporan Penyewaan Famira Kebaya", 1]], [["Periode: $label"]], [],
             array_map(fn($h) => [$h, 1], ["No", "Tanggal Boking", "Nama Pelanggan", "Nama Kebaya", "Status Pembayaran", "Total Harga"])];
    foreach ($baris as $i => $r) {
        $rows[] = [[$i + 1], [tanggal($r["tgl_pemesanan"])], [$r["nama_lengkap"]], [$r["kebaya"] ?? "-"],
                   [$r["status_pemesanan"]], [(int) $r["total_harga"], 2]];
    }
    $rows[] = [];
    foreach ([["Total Sewa", count($semua)], ["Total Pendapatan", (int) $pendapatan], ["Belum Lunas", $jmlBelum], ["Lunas", $jmlLunas]] as [$k, $v]) {
        $rows[] = [[$k, 1], [$v, $k === "Total Pendapatan" ? 2 : 0]];
    }
    $xml = "";
    foreach ($rows as $n => $cells) {
        $xml .= "<row r=\"" . ($n + 1) . "\">";
        foreach ($cells as $c => $isi) $xml .= sel(chr(65 + $c) . ($n + 1), $isi[0], $isi[1] ?? 0);
        $xml .= "</row>";
    }
    $ns = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
    $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $tmp = tempnam(sys_get_temp_dir(), "lap");
    $zip = new ZipArchive(); $zip->open($tmp, ZipArchive::OVERWRITE);
    $zip->addFromString("[Content_Types].xml", $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $zip->addFromString("_rels/.rels", $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString("xl/workbook.xml", $head . "<workbook $ns xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\"><sheets><sheet name=\"Laporan\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
    $zip->addFromString("xl/_rels/workbook.xml.rels", $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $zip->addFromString("xl/styles.xml", $head . "<styleSheet $ns><numFmts count=\"1\"><numFmt numFmtId=\"164\" formatCode=\"&quot;Rp &quot;#,##0\"/></numFmts><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><name val=\"Calibri\"/></font></fonts><fills count=\"2\"><fill><patternFill patternType=\"none\"/></fill><fill><patternFill patternType=\"gray125\"/></fill></fills><borders count=\"1\"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellXfs count=\"3\"><xf numFmtId=\"0\" fontId=\"0\" fillId=\"0\" borderId=\"0\"/><xf numFmtId=\"0\" fontId=\"1\" fillId=\"0\" borderId=\"0\"/><xf numFmtId=\"164\" fontId=\"0\" fillId=\"0\" borderId=\"0\"/></cellXfs></styleSheet>");
    $zip->addFromString("xl/worksheets/sheet1.xml", $head . "<worksheet $ns><cols><col min=\"1\" max=\"1\" width=\"6\" customWidth=\"1\"/><col min=\"2\" max=\"6\" width=\"24\" customWidth=\"1\"/></cols><sheetData>$xml</sheetData></worksheet>");
    $zip->close();
    header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    header("Content-Disposition: attachment; filename=\"laporan-" . preg_replace('/[^a-z0-9]+/', "-", strtolower($label)) . ".xlsx\"");
    header("Content-Length: " . filesize($tmp));
    readfile($tmp); unlink($tmp); exit;
}

function badge($s) {
    $kelas = $s === "Lunas" ? "lunas" : ($s === "DP 50%" ? "dp" : "belum");
    return "<span class=\"badge $kelas\">" . e($s) . "</span>";
}
$ringkas = [["Total Sewa", count($semua)], ["Total Pendapatan", rupiah($pendapatan)], ["Belum Lunas", $jmlBelum], ["Lunas", $jmlLunas]];
$query = $_GET;
$linkExcel = "?" . http_build_query($query + ["export" => "excel"]);
$linkPdf   = "?" . http_build_query($query + ["cetak" => 1]);

/* ===== TAMPILAN CETAK / SIMPAN PDF ===== */
if (isset($_GET["cetak"])): ?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>Laporan Penyewaan - <?= e($label) ?></title>
<style>
  body { font:13px Arial,sans-serif; color:#000; margin:24px; }
  h1 { font-size:20px; margin:0; color:#FF559E; } p { margin:4px 0 16px; }
  table { width:100%; border-collapse:collapse; } th,td { border:1px solid #999; padding:6px 8px; text-align:left; }
  th { background:#FFA8C5; color:#fff; } .ringkas { margin-top:18px; } .ringkas td { border:0; padding:3px 0; }
</style></head>
<body onload="window.print()">
  <h1>Laporan Penyewaan Famira Kebaya</h1>
  <p>Periode: <?= e($label) ?><?= $status !== "semua" ? " · Status: " . ($status === "lunas" ? "Lunas" : "Belum Lunas") : "" ?></p>
  <table>
    <tr><th>No</th><th>Tanggal Boking</th><th>Nama Pelanggan</th><th>Nama Kebaya</th><th>Status Pembayaran</th><th>Total Harga</th></tr>
    <?php foreach ($baris as $i => $r): ?>
      <tr><td><?= $i + 1 ?></td><td><?= tanggal($r["tgl_pemesanan"]) ?></td><td><?= e($r["nama_lengkap"]) ?></td><td><?= e($r["kebaya"] ?? "-") ?></td><td><?= e($r["status_pemesanan"]) ?></td><td><?= rupiah($r["total_harga"]) ?></td></tr>
    <?php endforeach ?>
    <?php if (!$baris): ?><tr><td colspan="6">Tidak ada data.</td></tr><?php endif ?>
  </table>
  <table class="ringkas" style="width:auto"><?php foreach ($ringkas as [$k, $v]): ?><tr><td><b><?= $k ?></b></td><td>: <?= $v ?></td></tr><?php endforeach ?></table>
</body></html>
<?php exit; endif;

$menuAktif = "cetak_laporan.php";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Detail Laporan | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css">
  <style>
    .atas { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; }
    .atas h1 { color:#FF559E; } .atas p { color:#EA7888; font-size:16px; }
    .unduh { display:flex; gap:14px; }
    .unduh a { padding:5px 30px; font:600 20px "Poppins",sans-serif; color:#fff; background:#FF559E; border-radius:15px; }
    .filter { display:flex; align-items:center; flex-wrap:wrap; gap:14px; padding:16px 24px; background:#FED6E4; border-radius:15px; color:#FA377C; }
    select { padding:5px 12px; font:400 14px "Poppins",sans-serif; color:#FF7F92; background:#fff; border:1px solid #FF7F92; border-radius:10px; }
    .terapkan { display:inline-flex; align-items:center; gap:8px; padding:5px 18px; font:400 14px "Poppins",sans-serif; color:#fff; background:#FF559E; border:0; border-radius:10px; cursor:pointer; }
    .terapkan .ikon { width:18px; height:18px; }
    .sembunyi { display:none; }
    .status { display:flex; justify-content:flex-end; }
    .status select { width:185px; color:#FF559E; border-color:#FF559E; }
    .tabel { border:1px solid #FF559E; border-radius:20px; overflow:hidden; background:#fff; overflow-x:auto; }
    table { width:100%; border-collapse:collapse; color:#000; }
    th { background:#FFA8C5; color:#fff; font-weight:500; font-size:17px; padding:15px 12px; }
    th, td { border:1px solid #FF559E; text-align:center; padding:14px 12px; }
    tr > :first-child { border-left:0; font-weight:600; } tr > :last-child { border-right:0; }
    thead th { border-top:0; } tbody tr:last-child td { border-bottom:0; }
    .badge { display:inline-block; padding:6px 24px; border-radius:20px; font:600 14px "Poppins",sans-serif; }
    .badge.lunas { background:#B8FDB3; color:#1BA532; }
    .badge.dp { background:#FFF0A8; color:#9A7B00; }
    .badge.belum { background:#FFC6CF; color:#C0213A; }
    .ringkasan-box { max-width:822px; background:#FFDBEA; border:1px solid var(--garis); border-radius:20px; padding:18px 26px 26px; }
    .ringkasan-box h3 { font:600 20px "Poppins",sans-serif; margin-bottom:12px; }
    .angka { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); text-align:center; }
    .angka div { padding:6px 12px; border-left:1px solid var(--pink); } .angka div:first-child { border:0; }
    .angka span { display:block; font-size:19px; } .angka b { font:500 32px "Poppins",sans-serif; }
    .galat { padding:10px 16px; border:1px solid var(--garis); border-radius:10px; background:#fff; color:#932E2E; }
  </style>
</head>
<body>
<?php include __DIR__ . "/sidebar.php"; ?>

<main>
  <div class="atas">
    <div><h1>Detail Laporan</h1><p>Laporan data penyewaan kebaya periode 1 bulan</p></div>
    <div class="unduh">
      <a href="<?= e($linkExcel) ?>">Excel</a>
      <a href="<?= e($linkPdf) ?>" target="_blank" rel="noopener">PDF</a>
    </div>
  </div>
  <?php if ($galat): ?><p class="galat">Data gagal dimuat. Cek nama tabel dan kolom, lalu lihat log error PHP.</p><?php endif ?>

  <form method="get" id="formFilter">
    <div class="filter">
      <b>Periode:</b>
      <select name="jenis" id="jenis" aria-label="Jenis periode">
        <?php foreach (["tahun" => "Per Tahun", "bulan" => "Per Bulan", "minggu" => "Per Minggu"] as $k => $v): ?>
          <option value="<?= $k ?>" <?= $jenis === $k ? "selected" : "" ?>><?= $v ?></option>
        <?php endforeach ?>
      </select>
      <select name="bulan" data-untuk="bulan minggu" aria-label="Bulan">
        <?php foreach ($namaBulan as $i => $n): ?><option value="<?= $i + 1 ?>" <?= $bl === $i + 1 ? "selected" : "" ?>><?= $n ?></option><?php endforeach ?>
      </select>
      <select name="minggu" data-untuk="minggu" aria-label="Minggu ke">
        <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>" <?= $mg === $i ? "selected" : "" ?>>Minggu ke-<?= $i ?></option><?php endfor ?>
      </select>
      <select name="tahun" aria-label="Tahun">
        <?php for ($y = $sekarang; $y >= $sekarang - 3; $y--): ?><option value="<?= $y ?>" <?= $th === $y ? "selected" : "" ?>><?= $y ?></option><?php endfor ?>
      </select>
      <button class="terapkan">↻ Terapkan</button>
    </div>
    <div class="status" style="margin-top:14px">
      <select name="status" onchange="this.form.submit()" aria-label="Status pembayaran">
        <option value="semua" <?= $status === "semua" ? "selected" : "" ?>>Semua status</option>
        <option value="lunas" <?= $status === "lunas" ? "selected" : "" ?>>Lunas</option>
        <option value="belum" <?= $status === "belum" ? "selected" : "" ?>>Belum Lunas</option>
      </select>
    </div>
  </form>

  <div class="tabel">
    <table>
      <thead><tr><th>No</th><th>Tanggal Boking</th><th>Nama Pelanggan</th><th>Nama Kebaya</th><th>Status Pembayaran</th><th>Total Harga</th></tr></thead>
      <tbody>
        <?php foreach ($baris as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td><td><?= tanggal($r["tgl_pemesanan"]) ?></td><td><?= e($r["nama_lengkap"]) ?></td>
            <td><?= e($r["kebaya"] ?? "-") ?></td><td><?= badge($r["status_pemesanan"]) ?></td><td><?= rupiah($r["total_harga"]) ?></td>
          </tr>
        <?php endforeach ?>
        <?php if (!$baris): ?><tr><td colspan="6">Tidak ada data untuk <?= e($label) ?>.</td></tr><?php endif ?>
      </tbody>
    </table>
  </div>

  <section class="ringkasan-box">
    <h3>Riwayat Ringkasan <small style="font-weight:400;font-size:13px">(<?= e($label) ?>)</small></h3>
    <div class="angka"><?php foreach ($ringkas as [$k, $v]): ?><div><span><?= $k ?></span><b><?= $v ?></b></div><?php endforeach ?></div>
  </section>
</main>

<script>
// Tampilkan dropdown bulan/minggu sesuai jenis periode
const jenis = document.getElementById("jenis");
function atur() {
  document.querySelectorAll("[data-untuk]").forEach(el =>
    el.classList.toggle("sembunyi", !el.dataset.untuk.split(" ").includes(jenis.value)));
}
jenis.addEventListener("change", atur);
atur();
</script>
</body>
</html>