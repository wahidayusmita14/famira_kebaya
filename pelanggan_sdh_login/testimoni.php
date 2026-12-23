<?php require_once __DIR__ . '/guard.php';
$id = (int)($_POST['id'] ?? 0); $rating = min(5, max(1, (int)($_POST['rating'] ?? 5)));
$teks = mb_substr(trim($_POST['komentar'] ?? ''), 0, 500);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf_testi'] ?? '', $_POST['csrf'] ?? '') || $teks === '') { header('Location: riwayat.php'); exit; }
$u = (int)$_SESSION['user_id'];
// hanya pesanan milik sendiri yang sudah Lunas
$s = $conn->prepare("INSERT INTO testimoni (id_pemesanan, rating, komentar) SELECT id_pemesanan, ?, ? FROM pemesanan WHERE id_pemesanan = ? AND id_pelanggan = ? AND status_pemesanan = 'Lunas'
    ON DUPLICATE KEY UPDATE rating = VALUES(rating), komentar = VALUES(komentar)");
$s->bind_param('isii', $rating, $teks, $id, $u); $s->execute();
header('Location: riwayat.php?testimoni=ok');
