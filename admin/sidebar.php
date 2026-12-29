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
// Halaman turunan tetap menandai menu induknya
$induk = [
    "detail_transaksi.php" => "kelola_transaksi.php", "edit_transaksi.php" => "kelola_transaksi.php",
    "detail_kebaya.php" => "kelola_kebaya.php", "edit_kebaya.php" => "kelola_kebaya.php", "tambah_kebaya.php" => "kelola_kebaya.php",
    "detail_laporan.php" => "cetak_laporan.php",
    "tambah_admin.php" => "kelola_user.php",
];
$halaman = $induk[$halaman] ?? $halaman;
?>
<!-- Tampilan layar kecil (HP/tablet): bar atas + tombol garis tiga. Desktop tidak berubah. -->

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
<script src="asset/app.js?v=<?= (int) @filemtime(__DIR__ . "/asset/app.js") ?>" defer></script>