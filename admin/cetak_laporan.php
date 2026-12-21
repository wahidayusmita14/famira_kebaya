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

const BATAS_MENIPIS = 5;   // total stok 1 sampai angka ini = menipis, 0 = habis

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

/* Stok menipis & habis (varian_produk, dijumlah per produk) */
try {
    $menipis = $habis = 0;
    $hasil = $conn->query("SELECT COALESCE(SUM(v.stok_total), 0) AS total
                           FROM produk p LEFT JOIN varian_produk v ON v.id_produk = p.id_produk AND v.deleted_at IS NULL
                           WHERE p.deleted_at IS NULL
                           GROUP BY p.id_produk");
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
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cetak Laporan | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css">
  <style>
    .atas { display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; }
    .atas p { color:#EA7888; font-size:16px; }
    .btn-print { display:inline-flex; align-items:center; gap:12px; padding:14px 40px; font:600 24px "Poppins",sans-serif; color:#fff; background:#FF81B7; border:0; border-radius:50px; box-shadow:0 4px 4px #FFC6C6; cursor:pointer; }
    .btn-print .ikon { width:28px; height:28px; }
    .kartu { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:14px; }
    .kartu article { display:flex; align-items:center; gap:14px; padding:20px 18px; background:#fff; border:1px solid #FF7F92; border-radius:15px; color:#FF7F92; position:relative; }
    .kartu strong { display:block; font:600 22px "Poppins",sans-serif; color:#FA377C; }
    .kartu .angka { font-size:34px; }
    .kartu small { position:absolute; bottom:8px; left:76px; font-size:10px; font-weight:400; color:#5EEF47; }
    .kartu small.turun { color:#F2475A; } .kartu small.kosong { color:#aaa; }
    .kartu small .ikon { width:11px; height:11px; vertical-align:-1px; stroke-width:3; }
    .kartu small.turun .ikon { transform:rotate(180deg); }
    .grafik-laporan { background:transparent; }
    .legenda-grafik { display:flex; justify-content:flex-end; gap:20px; font:400 12px "Inter",sans-serif; }
    .legenda-grafik button { display:inline-flex; align-items:center; gap:6px; background:none; border:0; color:#575757; font:inherit; cursor:pointer; padding:2px 4px; border-radius:8px; }
    .legenda-grafik button i { width:15px; height:15px; border-radius:50%; }
    .legenda-grafik button.mati { opacity:.4; }
    #grafik svg { width:100%; height:auto; display:block; }
    #grafik text { font:11px "Inter",sans-serif; fill:#000; }
    .terlaris { background:#fff; border:1px solid #FBA0C7; border-radius:20px; padding:24px 36px; }
    .terlaris h3 { display:inline-block; font:600 20px "Poppins",sans-serif; border-bottom:1px solid #FDACCF; padding-bottom:4px; margin-bottom:14px; }
    .terlaris article { display:flex; align-items:center; gap:16px; padding:10px 0; color:#000; border-bottom:1px solid #FBA0C7; }
    .terlaris article:last-child { border:0; }
    .terlaris .foto-k { position:relative; overflow:hidden; width:74px; height:77px; flex:none; border-radius:10px 0 10px 0; background:#FFDBEA; object-fit:cover; display:grid; place-items:center; color:var(--garis); }
    .terlaris .foto-k img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
    .terlaris b { display:block; font-size:18px; font-weight:500; }
    .terlaris span { font-size:15px; font-weight:400; }
    .terlaris .uang { margin-left:auto; font-weight:600; font-size:18px; }
    .btn-detail { display:inline-block; padding:10px 30px; font:600 20px "Poppins",sans-serif; color:#fff; background:#FF559E; border-radius:15px; }
    .kosong-teks { color:#888; padding:10px 0; }
    .galat { padding:10px 16px; border:1px solid var(--garis); border-radius:10px; background:#fff; color:#932E2E; }
    #dlgCetak { margin:auto; width:min(420px, 92vw); padding:28px 36px 32px; border:0; border-radius:20px; background:#fff; text-align:center; box-shadow:0 10px 40px rgba(255,85,158,.3); }
    #dlgCetak::backdrop { background:rgba(120,40,80,.35); }
    #dlgCetak .tutup { position:absolute; top:12px; right:16px; background:none; border:0; font-size:28px; line-height:1; color:#7d6a9a; cursor:pointer; }
    #dlgCetak .lingkar { display:grid; place-items:center; width:56px; height:56px; margin:6px auto 14px; border-radius:50%; background:#FFDBEA; color:#FF559E; }
    #dlgCetak .lingkar .ikon { width:26px; height:26px; }
    #dlgCetak h2 { font:600 24px "Poppins",sans-serif; color:#FF4D94; }
    #dlgCetak p { margin:8px 0 22px; color:#7d6a9a; font-size:17px; font-weight:400; }
    #dlgCetak hr { border:0; border-top:1px solid #FBA0C7; margin-bottom:22px; }
    #dlgCetak .pilihan { display:flex; gap:20px; }
    #dlgCetak .pilihan a { flex:1; padding:9px 0; border-radius:15px; border:1px solid #FF559E; font:500 16px "Poppins",sans-serif; }
    #dlgCetak .excel { background:#FFE5EF; color:#FF559E; }
    #dlgCetak .pdf { background:#FF559E; color:#fff; }
    @media print {
      #dlgCetak { display:none !important; }
      .sidebar, .btn-print, .btn-detail, .legenda-grafik button { display:none !important; }
      .legenda-grafik button.mati { display:none !important; }
      body { background:#fff; } main { padding:0; }
    }
  </style>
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
<script>
// Klik area gelap di luar kotak = tutup pop-up
document.getElementById("dlgCetak").addEventListener("click", ev => { if (ev.target === ev.currentTarget) ev.currentTarget.close(); });
</script>

<script>
const D = <?= json_encode($dataGrafik, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
let tampil = "semua";   // semua | ini | lalu

function gambar() {
  const W = 1000, H = 330, kiri = 90, kanan = 15, atas = 15, bawah = 40;
  const nilai = [...D.ini, ...D.lalu].filter(v => v !== null);
  const maks = Math.max(...nilai, 1);
  const langkah = Math.pow(10, Math.floor(Math.log10(maks / 4)));
  const unit = [1, 1.5, 2, 2.5, 5, 10].map(k => k * langkah).find(u => u * 4 >= maks);
  const atasY = unit * 4;
  const x = i => kiri + i * (W - kiri - kanan) / 11;
  const y = v => atas + (H - atas - bawah) * (1 - v / atasY);
  let s = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Grafik pendapatan per bulan">`;
  for (let k = 0; k <= 4; k++) {
    const yy = y(unit * k);
    s += `<line x1="${kiri}" x2="${W - kanan}" y1="${yy}" y2="${yy}" stroke="#ddd"/><text x="${kiri - 8}" y="${yy + 4}" text-anchor="end">${(unit * k).toLocaleString("id-ID")}</text>`;
  }
  D.bulan.forEach((b, i) => {
    s += `<line x1="${x(i)}" x2="${x(i)}" y1="${atas}" y2="${H - bawah}" stroke="#eee"/><text x="${x(i)}" y="${H - 15}" text-anchor="${i === 11 ? "end" : "middle"}">${b}</text>`;
  });
  const garis = (data, warna, label) => {
    const titik = data.map((v, i) => v === null ? null : [x(i), y(v)]).filter(Boolean);
    s += `<polyline fill="none" stroke="${warna}" stroke-width="1.5" points="${titik.map(p => p.join(",")).join(" ")}"/>`;
    data.forEach((v, i) => { if (v !== null) s += `<circle cx="${x(i)}" cy="${y(v)}" r="3.5" fill="${warna}"><title>${label}, ${D.bulan[i]}: Rp ${v.toLocaleString("id-ID")}</title></circle>`; });
  };
  if (tampil !== "ini")  garis(D.lalu, "#FE8144", D.tahunLalu);
  if (tampil !== "lalu") garis(D.ini,  "#103295", D.tahunIni);
  document.getElementById("grafik").innerHTML = s + "</svg>";
  document.getElementById("btnIni").classList.toggle("mati", tampil === "lalu");
  document.getElementById("btnLalu").classList.toggle("mati", tampil === "ini");
}
// Klik "Tahun ini" = hanya tahun ini; klik lagi = tampil keduanya
document.getElementById("btnIni").onclick  = () => { tampil = tampil === "ini"  ? "semua" : "ini";  gambar(); };
document.getElementById("btnLalu").onclick = () => { tampil = tampil === "lalu" ? "semua" : "lalu"; gambar(); };
gambar();
</script>
</body>
</html>