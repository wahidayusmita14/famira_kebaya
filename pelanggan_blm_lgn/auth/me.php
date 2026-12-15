<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

require_method('GET');

$uid = $_SESSION['user_id'] ?? null;
if (!$uid) {
    respond(['authenticated' => false], 401);
}

$stmt = db()->prepare(
    'SELECT username, nama_lengkap, alamat, email, no_hp, tinggi_badan, berat_badan, role
     FROM users WHERE id = :id'
);
$stmt->execute([':id' => $uid]);
$user = $stmt->fetch();

if (!$user) {            // akun sudah dihapus tapi session masih ada
    $_SESSION = [];
    session_destroy();
    respond(['authenticated' => false], 401);
}

$user['tinggi_badan'] = (float) $user['tinggi_badan'];
$user['berat_badan']  = (float) $user['berat_badan'];

respond(['authenticated' => true, 'user' => $user]);
