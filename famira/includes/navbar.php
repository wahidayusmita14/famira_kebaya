<?php
// Tentukan halaman aktif sebelum file ini dipanggil, misalnya: $activePage = 'koleksi';
$activePage = $activePage ?? '';
$navItems = [
    'beranda' => ['label' => 'Beranda', 'url' => 'beranda.php'],
    'koleksi' => ['label' => 'Koleksi', 'url' => 'koleksi.php'],
    'ukuran'  => ['label' => 'Cara Sewa', 'url' => 'ukuran.php'],
    'kontak'  => ['label' => 'Kontak', 'url' => 'kontak.php'],
];
?>
<header class="header">
  <a class="logo" href="beranda.php">FAMIRA_KEBAYA</a>
  <nav class="nav" aria-label="Navigasi utama">
    <?php foreach ($navItems as $key => $item): ?>
      <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $activePage === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="btn-login" href="login.html">Login</a>
</header>
