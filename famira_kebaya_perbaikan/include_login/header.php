<?php $hal=basename($_SERVER['PHP_SELF'],'.php'); ?>
<link rel="stylesheet" href="../assets/app.css">
<header class="fk-head"><div class="fk-strip">Free konsultasi dan styling untuk semua penyewaan</div>
<nav><a class="fk-logo" href="beranda.php">FAMIRA_KEBAYA</a><div class="fk-menu">
<?php foreach(['beranda'=>'Beranda','koleksi'=>'Koleksi','riwayat'=>'Riwayat','cara_sewa'=>'Cara Sewa','kontak'=>'Kontak'] as $f=>$t): ?>
<a href="<?= $f ?>.php" <?= $hal===$f?'aria-current="page"':'' ?>><?= $t ?></a><?php endforeach ?></div>
<div><a href="keranjang_multiple.php">Keranjang</a> <a href="profil.php">Profil</a></div></nav></header>
