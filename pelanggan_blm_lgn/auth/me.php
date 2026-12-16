<?php
declare(strict_types=1);

require __DIR__ . '/../api/bootstrap.php';

require_method('GET');

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    respond(['authenticated' => false], 401);
}

$stmt = db()->prepare(
    'SELECT id_pelanggan, nama_lengkap, alamat, email, no_hp,
            tinggi_badan, berat_badan, rekomendasi_ukuran
     FROM pelanggan
     WHERE id_pelanggan = :id
     LIMIT 1'
);
$stmt->execute([':id' => (int) $userId]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION = [];
    session_destroy();
    respond(['authenticated' => false], 401);
}

$user['id_pelanggan'] = (int) $user['id_pelanggan'];
$user['tinggi_badan'] = $user['tinggi_badan'] !== null ? (float) $user['tinggi_badan'] : null;
$user['berat_badan'] = $user['berat_badan'] !== null ? (float) $user['berat_badan'] : null;

respond([
    'authenticated' => true,
    'user' => $user
]);
