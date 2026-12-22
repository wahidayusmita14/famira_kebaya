<?php
// Sidebar bersama: ubah di sini, semua halaman ikut berubah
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

$menu = [
    ["dashboard.php", "home", "Beranda"], ["kelola_transaksi.php", "nota", "Kelola Transaksi"],
    ["kelola_kebaya.php", "baju", "Kelola Kebaya"], ["cetak_laporan.php", "cetak", "Cetak Laporan"],
    ["kelola_user.php", "user", "Kelola User"],
];
$halaman = basename($_SERVER["SCRIPT_NAME"]);
?>
<!-- Tampilan layar kecil (HP/tablet): bar atas + tombol garis tiga. Desktop tidak berubah. -->
<style>
.bar-hp, .latar-menu { display: none; }

/* bunga tanpa garis tepi, supaya ukurannya sama di semua halaman */
.merek .ikon g, .merek .ikon circle, .bar-hp .ikon g, .bar-hp .ikon circle { stroke: none; }

/* Laptop: samakan sidebar di semua halaman (transaksi.css punya ukuran sendiri) */
@media screen and (min-width: 901px) {
  .sidebar { line-height: normal; background: linear-gradient(#fdbcd2, #ffe5ee 42%); }
  .sidebar .ikon { stroke-linecap: butt; stroke-linejoin: miter; }
  .sidebar nav a { transition: none; }
  .sidebar nav a:hover, .sidebar nav a.aktif, .sidebar nav a.aktif:hover { background: #f288b6; box-shadow: none; }
  .sidebar .bawah { color: #d43b51; }
  .sidebar .bawah a:not(.profil), .sidebar .bawah a:not(.profil):hover { display: inline; padding: 0; color: inherit; }
}

/* Gaya menu HP ditulis lengkap di sini supaya sama di semua halaman,
   walaupun tiap halaman memakai file CSS yang berbeda. */
@media screen and (max-width: 900px) {
  body { flex-direction: column; }

  /* bar atas */
  .bar-hp { display: flex; flex: none; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 95; width: 100%; height: 56px; padding: 0 14px; background: linear-gradient(90deg, #fdbcd2, #ffe5ee); border-bottom: 1px solid #f288b6; color: #ff559e; line-height: 1.4; }
  .bar-hp a { display: flex; align-items: center; gap: 8px; font: italic 500 16px "Poltawski Nowy", serif; }
  .bar-hp a .ikon { width: 22px; height: 22px; }
  .tombol-menu { display: grid; place-items: center; width: 38px; height: 38px; border: 1px solid #f288b6; border-radius: 10px; background: #fff; color: #ff559e; cursor: pointer; }
  .tombol-menu .ikon { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; }
  .tombol-menu .silang, body.menu-buka .tombol-menu .garis { display: none; }
  body.menu-buka .tombol-menu .silang { display: inline; }

  /* menu kecil yang turun di bawah bar, judul tidak diulang */
  .sidebar { display: block; position: fixed; top: 62px; right: 10px; left: auto; z-index: 90; width: min(250px, calc(100% - 20px)); height: auto; max-height: calc(100vh - 72px); max-height: calc(100dvh - 72px); overflow-y: auto; padding: 10px; background: #fff0f5; border: 1px solid #f288b6; border-radius: 14px; color: #ff559e; font: 500 13px/1.4 "Poppins", sans-serif; opacity: 0; visibility: hidden; transform: translateY(-8px); transition: opacity .2s, transform .2s, visibility .2s; }
  .sidebar .merek { display: none; }
  .sidebar nav a { display: flex; align-items: center; gap: 10px; width: 100%; margin: 0 0 4px; padding: 8px 10px; border: 0; border-radius: 9px; box-shadow: none; }
  .sidebar nav a .ikon { width: 17px; height: 17px; }
  .sidebar .bawah { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin: 6px 0 0; padding: 8px 4px 0; border-top: 1px solid #f288b6; color: #d43b51; }
  .sidebar .bawah a.profil { display: flex; align-items: center; gap: 8px; padding: 0; border: 0; font-size: 12px; }
  .sidebar .bawah .avatar { width: 28px; height: 28px; font-size: 13px; }
  .sidebar .bawah a:not(.profil) { padding: 4px; font-size: 12px; white-space: nowrap; }
  body.menu-buka .sidebar { opacity: 1; visibility: visible; transform: none; box-shadow: 0 8px 20px rgba(120, 40, 80, .2); }
  body.menu-buka .latar-menu { display: block; position: fixed; inset: 0; z-index: 80; background: rgba(120, 40, 80, .2); }

  /* isi halaman menyesuaikan lebar layar */
  main { width: 100%; min-width: 0; padding: 16px; }
  main header, main .page-head, main .judul, main .sambutan { flex-wrap: wrap; }
  .daftar, .dua, .detail-grid { grid-template-columns: minmax(0, 1fr); }
  .dua > *, .detail-grid > * { min-width: 0; }
  .panel { padding: 16px; }
  .transaksi { flex-wrap: wrap; }

  /* kelola user */
  .isi .akun-admin, .isi .data { width: 100%; flex: 1 1 100%; }
  /* profil */
  .atas { grid-template-columns: minmax(0, 1fr); }
  .simpan label { width: 100%; }
}

@media screen and (max-width: 560px) {
  main .sambutan { padding: 20px; }
  .batang, .grafik { gap: 3px; }
  .btn-print { padding: 10px 24px !important; font-size: 18px !important; }
  .terlaris { padding: 16px !important; }
  .terlaris article { flex-wrap: wrap; }
  .ringkasan-box { padding: 14px !important; }
  .filter select { flex: 1 1 100%; }
}

@media (prefers-reduced-motion: reduce) { .sidebar { transition: none !important; } }
</style>

<div class="bar-hp">
  <a href="dashboard.php"><?= ikon("bunga") ?>FAMIRA⌢KEBAYA</a>
  <button type="button" class="tombol-menu" aria-label="Menu" aria-expanded="false" aria-controls="menu-samping">
    <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path class="garis" d="M4 6h16M4 12h16M4 18h16"/><path class="silang" d="M6 6l12 12M18 6L6 18"/></svg>
  </button>
</div>
<div class="latar-menu"></div>

<aside class="sidebar" id="menu-samping">
  <div class="merek">
    <?= ikon("bunga") ?>
    <p class="serif"><i>FAMIRA⌢KEBAYA</i></p>
    <span>Sewa Kebaya</span>
  </div>
  <nav>
    <?php foreach ($menu as [$url, $ik, $teks]): ?>
      <a href="<?= $url ?>" class="<?= $halaman === $url ? "aktif" : "" ?>"><?= ikon($ik) . $teks ?></a>
    <?php endforeach ?>
  </nav>
  <div class="bawah">
    <a class="profil" href="profil.php"><b class="avatar">A</b>Administrator</a>
    <a href="logout.php">↪ Keluar</a>
  </div>
</aside>
<script>
// Buka dan tutup menu di layar kecil
(function () {
  var tombol = document.querySelector(".tombol-menu");
  function atur(buka) {
    document.body.classList.toggle("menu-buka", buka);
    tombol.setAttribute("aria-expanded", buka);
  }
  tombol.addEventListener("click", function () { atur(!document.body.classList.contains("menu-buka")); });
  document.querySelector(".latar-menu").addEventListener("click", function () { atur(false); });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") atur(false); });
  window.matchMedia("(min-width: 901px)").addEventListener("change", function (m) { if (m.matches) atur(false); });
})();
</script>
<script src="notif.js?v=<?= (int) @filemtime(__DIR__ . "/notif.js") ?>" defer></script>