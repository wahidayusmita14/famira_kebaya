<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

const MAX_ATTEMPTS = 5;     // gagal berturut-turut sebelum dikunci sementara
const LOCK_MINUTES = 15;
// Hash palsu: password_verify tetap dijalankan walau user tidak ada,
// supaya lama respons tidak membocorkan apakah akun tersebut terdaftar.
const DUMMY_HASH = '$2y$10$Ydk4DdSHBqpUklN7X2achOJGorDzDYeChUWBBln5n2CzX/PXk4fO.';

require_method('POST');
$in = json_body();

$identifier = str_field($in, 'identifier');
$password   = raw_field($in, 'password');

$errors = [];
if ($identifier === '') $errors['identifier'] = 'Email atau username wajib diisi.';
if ($password === '')   $errors['password']   = 'Password wajib diisi.';
if ($errors) {
    respond(['message' => 'Periksa kembali isian Anda.', 'errors' => $errors], 422);
}

$pdo   = db();
$ip    = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
$idKey = mb_substr(mb_strtolower($identifier), 0, 190);

/* ---------- Pembatas percobaan ---------- */
$stmt = $pdo->prepare(sprintf(
    'SELECT COUNT(*) FROM login_attempts
     WHERE ip = :ip AND identifier = :id AND attempted_at > (NOW() - INTERVAL %d MINUTE)',
    LOCK_MINUTES
));
$stmt->execute([':ip' => $ip, ':id' => $idKey]);
if ((int) $stmt->fetchColumn() >= MAX_ATTEMPTS) {
    respond(['message' => 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . LOCK_MINUTES . ' menit.'], 429);
}

/* ---------- Cari user (email atau username) ---------- */
$stmt = $pdo->prepare(
    'SELECT id, username, nama_lengkap, email, password_hash, role
     FROM users WHERE email = :e OR username = :u LIMIT 1'
);
$stmt->execute([':e' => mb_strtolower($identifier), ':u' => $identifier]);
$user = $stmt->fetch();

$valid = password_verify($password, $user['password_hash'] ?? DUMMY_HASH) && $user !== false;

if (!$valid) {
    $pdo->prepare('INSERT INTO login_attempts (ip, identifier) VALUES (:ip, :id)')
        ->execute([':ip' => $ip, ':id' => $idKey]);
    $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');

    // Pesan sengaja umum: tidak menyebut apakah username/email-nya atau password-nya yang salah.
    respond(['message' => 'Email/username atau password salah.'], 401);
}

/* ---------- Berhasil ---------- */
$pdo->prepare('DELETE FROM login_attempts WHERE ip = :ip AND identifier = :id')
    ->execute([':ip' => $ip, ':id' => $idKey]);

// Upgrade hash otomatis bila algoritma default PHP berubah.
if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
        ->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
}

session_regenerate_id(true);   // cegah session fixation
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['role']    = $user['role'];

respond([
    'message'  => 'Login berhasil.',
    'redirect' => 'beranda.html',
    'user'     => [
        'username'     => $user['username'],
        'nama_lengkap' => $user['nama_lengkap'],
    ],
]);
