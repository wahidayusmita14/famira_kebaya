<?php
$active = basename($_SERVER['PHP_SELF'] ?? '');
$namaPelanggan = $_SESSION['nama_pelanggan'] ?? $_SESSION['nama_lengkap'] ?? 'Pelanggan';
?>
<div class="topbar">
 <div class="topbar__promo"><span>✦</span><span>Free konsultasi dan styling untuk semua penyewaan</span></div>
 <div class="topbar__right"><span>Halo, <?= htmlspecialchars((string)$namaPelanggan, ENT_QUOTES, 'UTF-8') ?></span><a href="../auth/logout.php">Keluar</a></div>
</div>
<header class="header">
 <a class="logo" href="../beranda.php">FAMIRA_KEBAYA</a>
 <nav class="nav" aria-label="Navigasi utama">
  <a href="../beranda.php">Beranda</a>
  <a href="koleksi.php">Koleksi</a>
  <a href="cara_sewa.php">Cara Sewa</a>
  <a href="riwayat.php">Riwayat</a>
  <a href="kontak.php">Kontak</a>
 </nav>
 <a class="btn-login" href="keranjang_multiple.php" aria-label="Buka keranjang">Keranjang</a>
</header>
