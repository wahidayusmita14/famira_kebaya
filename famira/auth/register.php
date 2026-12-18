<?php
declare(strict_types=1);

// Memanggil koneksi database dan session
require __DIR__ . '/../api/bootstrap.php';

// Pendaftaran hanya menggunakan POST
require_method('POST');

// Mengambil data dari halaman register
$in = json_body();

$nama     = str_field($in, 'nama_lengkap');
$alamat   = str_field($in, 'alamat');
$email    = mb_strtolower(str_field($in, 'email'));
$hpRaw    = preg_replace('/[\s-]/', '', str_field($in, 'no_hp'));
$password = raw_field($in, 'password');

$errors = [];

// Memeriksa angka tinggi dan berat badan
function check_number($value, float $min, float $max, string $label): array
{
    if ($value === null || $value === '') {
        return [null, "$label wajib diisi."];
    }

    if (!is_numeric($value) || $value < $min || $value > $max) {
        return [null, "$label harus antara $min–$max."];
    }

    return [round((float) $value, 1), ''];
}

// Validasi nama lengkap
if ($nama === '') {
    $errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
} elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
    $errors['nama_lengkap'] = 'Nama harus 3–100 karakter.';
}

// Validasi alamat
if ($alamat === '') {
    $errors['alamat'] = 'Alamat wajib diisi.';
} elseif (mb_strlen($alamat) < 5 || mb_strlen($alamat) > 150) {
    $errors['alamat'] = 'Alamat harus 5–150 karakter.';
}

// Validasi email
if ($email === '') {
    $errors['email'] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 50) {
    $errors['email'] = 'Format email tidak valid atau maksimal 50 karakter.';
}

// Validasi nomor HP
$hp = '';

if ($hpRaw === '') {
    $errors['no_hp'] = 'Nomor handphone wajib diisi.';
} elseif (!preg_match('/^(\+62|62|0)8\d{7,12}$/', $hpRaw)) {
    $errors['no_hp'] = 'Format nomor HP tidak valid.';
} else {
    $hp = preg_replace('/^(\+62|62)/', '0', $hpRaw);
}

// Validasi password
if ($password === '') {
    $errors['password'] = 'Password wajib diisi.';
} elseif (mb_strlen($password) < 8) {
    $errors['password'] = 'Password minimal 8 karakter.';
} elseif (strlen($password) > 72) {
    $errors['password'] = 'Password maksimal 72 karakter.';
}

// Validasi tinggi dan berat badan
[$tinggi, $errTinggi] = check_number(
    $in['tinggi_badan'] ?? null, 50, 250, 'Tinggi badan'
);

[$berat, $errBerat] = check_number(
    $in['berat_badan'] ?? null, 10, 300, 'Berat badan'
);

if ($errTinggi !== '') {
    $errors['tinggi_badan'] = $errTinggi;
}

if ($errBerat !== '') {
    $errors['berat_badan'] = $errBerat;
}

// Jika ada kesalahan, hentikan pendaftaran
if ($errors) {
    respond([
        'message' => 'Periksa kembali isian Anda.',
        'errors' => $errors
    ], 422);
}

// Menghubungkan ke database
$pdo = db();

// Memeriksa apakah email sudah terdaftar
$stmt = $pdo->prepare(
    'SELECT id_pelanggan FROM pelanggan
     WHERE email = :email LIMIT 1'
);

$stmt->execute([':email' => $email]);

if ($stmt->fetch()) {
    respond([
        'message' => 'Email sudah digunakan.',
        'errors' => [
            'email' => 'Email sudah terdaftar.'
        ]
    ], 422);
}

// Menyimpan data pelanggan
try {
    $stmt = $pdo->prepare(
        'INSERT INTO pelanggan
        (nama_lengkap, email, no_hp, password, alamat,
         berat_badan, tinggi_badan, rekomendasi_ukuran)
        VALUES
        (:nama, :email, :hp, :password, :alamat,
         :berat, :tinggi, :ukuran)'
    );

    $stmt->execute([
        ':nama'     => $nama,
        ':email'    => $email,
        ':hp'       => $hp,
        ':password' => password_hash($password, PASSWORD_DEFAULT),
        ':alamat'   => $alamat,
        ':berat'    => $berat,
        ':tinggi'   => $tinggi,
        ':ukuran'   => recommend_size($tinggi, $berat)
    ]);

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        respond([
            'message' => 'Email sudah digunakan.'
        ], 422);
    }

    throw $e;
}

// Pendaftaran berhasil
respond([
    'message' => 'Pendaftaran berhasil.',
    'redirect' => 'login.html'
], 201);
