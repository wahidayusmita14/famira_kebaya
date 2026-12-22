<?php
$activePage = $activePage ?? '';
$nav = [
 'beranda'=>['Beranda','beranda.php'], 'koleksi'=>['Koleksi','koleksi.php'],
 'riwayat'=>['Riwayat','riwayat.php'], 'cara'=>['Cara Sewa','cara_sewa.php'], 'kontak'=>['Kontak','kontak.php']
];
?>
<div class="topbar"><span>♔ &nbsp;Free Konsultasi dan styling untuk semua penyewaan</span><span class="topbar-right"><a href="cara_sewa.php">Bantuan</a><a href="https://www.tiktok.com/@famira_tech" target="_blank" rel="noopener">♪</a><a href="https://www.instagram.com/famira_tech" target="_blank" rel="noopener">◎</a><a href="https://www.youtube.com/@FAMIRA-tech" target="_blank" rel="noopener">▶</a></span></div>
<header class="site-header"><a class="brand" href="beranda.php">FAMIRA～KEBAYA</a><nav class="main-nav"><?php foreach($nav as $key=>$item): ?><a href="<?= htmlspecialchars($item[1],ENT_QUOTES,'UTF-8') ?>" class="<?= $activePage===$key?'active':'' ?>"><?= htmlspecialchars($item[0],ENT_QUOTES,'UTF-8') ?></a><?php endforeach; ?></nav><a class="account-link" href="profil_pelanggan.php" aria-label="Profil akun">♟</a></header>
