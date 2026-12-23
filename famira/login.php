<?php require_once __DIR__ . '/../config.php';
if (pelangganSudahLogin()) { header('Location: ../pelanggan_sdh_login/beranda.php'); exit; }
readfile(__DIR__ . '/login.html');
