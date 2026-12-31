<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pilih Periode Sewa | Famira Kebaya</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="asset/kalender_sewa.css?v=<?= (int) @filemtime(__DIR__ . '/asset/kalender_sewa.css') ?>">
</head>
<body>
<?php include __DIR__ . '/../include_login/header.php'; ?>
<main class="calendar-page">
<a href="pemesanan.php" class="back">← Kembali ke Form Pemesanan</a>
<section class="calendar-card">
<h1 class="calendar-title">Pilih Periode Sewa</h1>
<div class="calendar-controls">
 <div class="field"><label for="duration">Durasi</label><select id="duration"><option value="3" selected>3 hari</option><option value="4">4 hari</option><option value="5">5 hari</option><option value="6">6 hari</option><option value="7">7 hari</option></select></div>
 <div class="field"><label for="startDate">Mulai dari</label><input type="date" id="startDate"></div>
 <div class="field"><label for="endDate">Sampai</label><input type="date" id="endDate"><small>Minimal 3 hari. Lebih dari 3 hari tambah Rp 5.000 per hari.</small></div>
</div>
<div class="calendar-area"><div class="month" id="monthA"></div><div class="month" id="monthB"></div></div>
<div class="selection" id="selectionText">Pilih tanggal mulai, lalu tanggal pengembalian.</div>
<div class="legend">Klik tanggal pertama untuk mulai sewa, lalu klik tanggal kedua untuk pengembalian.</div>
<div class="calendar-actions"><button type="button" class="btn-save" id="saveDates">Simpan</button></div>
</section>
</main>
<?php include __DIR__ . '/../include_login/footer.php'; ?>
<script src="asset/kalender_sewa.js?v=<?= (int) @filemtime(__DIR__ . '/asset/kalender_sewa.js') ?>"></script>
</body>
</html>
