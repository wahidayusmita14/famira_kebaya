<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

require_method('POST');
$in = json_body();

$nama     = str_field($in, 'nama_lengkap');
$username = str_field($in, 'username');
$alamat   = str_field($in, 'alamat');
$email    = mb_strtolower(str_field($in, 'email'));
$hpRaw    = preg_replace('/[\s-]/', '', str_field($in, 'no_hp'));
$password = raw_field($in, 'password');

$errors = [];

/** Validasi angka dalam rentang; kembalikan [nilai|null, pesan]. */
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

/* ---------- Validasi bentuk data ---------- */
if ($nama === '') {
    $errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
} elseif (mb_strlen($nama) < 3) {
    $errors['nama_lengkap'] = 'Nama minimal 3 karakter.';
} elseif (mb_strlen($nama) > 100) {
    $errors['nama_lengkap'] = 'Nama maksimal 100 karakter.';
}

if ($username === '') {
    $errors['username'] = 'Username wajib diisi.';
} elseif (!preg_match('/^[A-Za-z0-9_.]{3,20}$/', $username)) {
    $errors['username'] = 'Username 3–20 karakter: huruf, angka, titik, atau underscore.';
}

if ($alamat === '') {
    $errors['alamat'] = 'Alamat wajib diisi.';
} elseif (mb_strlen($alamat) < 5) {
    $errors['alamat'] = 'Alamat terlalu pendek.';
} elseif (mb_strlen($alamat) > 255) {
    $errors['alamat'] = 'Alamat maksimal 255 karakter.';
}

if ($email === '') {
    $errors['email'] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $errors['email'] = 'Format email tidak valid.';
}

$hp = '';
if ($hpRaw === '') {
    $errors['no_hp'] = 'No handphone wajib diisi.';
} elseif (!preg_match('/^(\+62|62|0)8\d{7,12}$/', $hpRaw)) {
    $errors['no_hp'] = 'Contoh format: 081234567890.';
} else {
    $hp = preg_replace('/^(\+62|62)/', '0', $hpRaw);   // simpan seragam: 08xxxxxxxxxx
}

if ($password === '') {
    $errors['password'] = 'Password wajib diisi.';
} elseif (mb_strlen($password) < 8) {
    $errors['password'] = 'Password minimal 8 karakter.';
} elseif (strlen($password) > 72) {   // batas bcrypt (dalam byte)
    $errors['password'] = 'Password maksimal 72 karakter.';
}

[$tinggi, $errTinggi] = check_number($in['tinggi_badan'] ?? null, 50, 250, 'Tinggi badan');
[$berat,  $errBerat]  = check_number($in['berat_badan']  ?? null, 10, 300, 'Berat badan');
if ($errTinggi) $errors['tinggi_badan'] = $errTinggi;
if ($errBerat)  $errors['berat_badan']  = $errBerat;

/* ---------- Cek duplikat (hanya untuk field yang bentuknya sudah valid) ---------- */
$pdo = db();

if (!isset($errors['username']) || !isset($errors['email'])) {
    $stmt = $pdo->prepare('SELECT username, email FROM users WHERE username = :u OR email = :e');
    $stmt->execute([':u' => $username, ':e' => $email]);
    foreach ($stmt->fetchAll() as $row) {
        if (!isset($errors['username']) && mb_strtolower($row['username']) === mb_strtolower($username)) {
            $errors['username'] = 'Username sudah digunakan.';
        }
        if (!isset($errors['email']) && mb_strtolower($row['email']) === $email) {
            $errors['email'] = 'Email sudah digunakan.';
        }
    }
}

if ($errors) {
    respond(['message' => 'Periksa kembali isian Anda.', 'errors' => $errors], 422);
}

/* ---------- Simpan ---------- */
try {
    $stmt = $pdo->prepare(
        'INSERT INTO users (username, nama_lengkap, alamat, email, no_hp, password_hash, tinggi_badan, berat_badan)
         VALUES (:username, :nama, :alamat, :email, :hp, :hash, :tinggi, :berat)'
    );
    $stmt->execute([
        ':username' => $username,
        ':nama'     => $nama,
        ':alamat'   => $alamat,
        ':email'    => $email,
        ':hp'       => $hp,
        ':hash'     => password_hash($password, PASSWORD_DEFAULT),
        ':tinggi'   => $tinggi,
        ':berat'    => $berat,
    ]);
} catch (PDOException $e) {
    // Dua orang mendaftar bersamaan dengan data sama: UNIQUE KEY di database yang menolak.
    if ($e->getCode() === '23000') {
        $msg = $e->getMessage();
        if (str_contains($msg, 'uq_users_email')) {
            $errors['email'] = 'Email sudah digunakan.';
        } elseif (str_contains($msg, 'uq_users_username')) {
            $errors['username'] = 'Username sudah digunakan.';
        }
        if ($errors) {
            respond(['message' => 'Periksa kembali isian Anda.', 'errors' => $errors], 422);
        }
    }
    throw $e;
}

respond(['message' => 'Pendaftaran berhasil.', 'redirect' => 'login.html'], 201);
