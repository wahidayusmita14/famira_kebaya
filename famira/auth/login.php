<?php
declare(strict_types=1);

// Memanggil koneksi database dan session
require __DIR__ . '/../api/bootstrap.php';

// Login hanya boleh menggunakan metode POST
require_method('POST');

// Mengambil data JSON dari halaman login
$data = json_body();

$email = mb_strtolower(str_field($data, 'identifier'));
$password = raw_field($data, 'password');

// Validasi input
if ($email === '' || $password === '') {
    respond([
        'message' => 'Email dan password wajib diisi.'
    ], 422);
}

// Menghubungkan ke database
$pdo = db();

// Mencari pelanggan berdasarkan email
$query = $pdo->prepare(
    'SELECT id_pelanggan, nama_lengkap, email, password
     FROM pelanggan
     WHERE email = :email
     LIMIT 1'
);

$query->execute([
    ':email' => $email
]);

$pelanggan = $query->fetch();

// Memeriksa password
if (
    !$pelanggan ||
    !password_verify($password, $pelanggan['password'])
) {
    respond([
        'message' => 'Email atau password salah.'
    ], 401);
}

// Membuat session pelanggan

// Membuat session pelanggan
session_regenerate_id(true);

$_SESSION['user_id'] = (int) $pelanggan['id_pelanggan'];
$_SESSION['id_pelanggan'] = (int) $pelanggan['id_pelanggan'];

$_SESSION['nama_lengkap'] = $pelanggan['nama_lengkap'];
$_SESSION['nama_pelanggan'] = $pelanggan['nama_lengkap'];

$_SESSION['email'] = $pelanggan['email'];
$_SESSION['role'] = 'pelanggan';

// Mengirim respons berhasil
respond([
    'message' => 'Login berhasil!',
    'redirect' => 'pelanggan_sdh_login/beranda.php',
    'user' => [
        'id_pelanggan' => (int) $pelanggan['id_pelanggan'],
        'nama_lengkap' => $pelanggan['nama_lengkap'],
        'email' => $pelanggan['email']
    ]
]);
