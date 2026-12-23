
<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| REGISTER PELANGGAN FAMIRA KEBAYA
|--------------------------------------------------------------------------
| Daftar pelanggan -> Simpan database -> Buat session -> Beranda
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/bootstrap.php';

require_method('POST');

// Mengambil data dari form
$in = json_body();

$nama = trim(str_field($in, 'nama_lengkap'));
$alamat = trim(str_field($in, 'alamat'));
$email = mb_strtolower(trim(str_field($in, 'email')));
$hpRaw = preg_replace('/[\s-]/', '', str_field($in, 'no_hp'));
$password = raw_field($in, 'password');

$errors = [];

// ================= VALIDASI NAMA =================

if ($nama === '') {
    $errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
} elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
    $errors['nama_lengkap'] = 'Nama harus 3–100 karakter.';
}

// ================= VALIDASI ALAMAT =================

if ($alamat === '') {
    $errors['alamat'] = 'Alamat wajib diisi.';
} elseif (mb_strlen($alamat) > 150) {
    $errors['alamat'] = 'Alamat maksimal 150 karakter.';
}

// ================= VALIDASI EMAIL =================

if ($email === '') {
    $errors['email'] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Format email tidak valid.';
} elseif (mb_strlen($email) > 50) {
    $errors['email'] = 'Email maksimal 50 karakter.';
}

// ================= VALIDASI NOMOR HP =================

$hp = '';

if ($hpRaw === '') {
    $errors['no_hp'] = 'Nomor handphone wajib diisi.';
} elseif (!preg_match('/^(\+62|62|0)8\d{7,12}$/', $hpRaw)) {
    $errors['no_hp'] = 'Format nomor HP tidak valid.';
} else {
    $hp = preg_replace('/^(\+62|62)/', '0', $hpRaw);
}

// ================= VALIDASI PASSWORD =================

if ($password === '') {
    $errors['password'] = 'Password wajib diisi.';
} elseif (mb_strlen($password) < 8) {
    $errors['password'] = 'Password minimal 8 karakter.';
} elseif (strlen($password) > 72) {
    $errors['password'] = 'Password maksimal 72 karakter.';
}

// Jika validasi gagal
if (!empty($errors)) {
    respond([
        'message' => 'Periksa kembali isian Anda.',
        'errors' => $errors
    ], 422);
}

// ================= KONEKSI DATABASE =================

$pdo = db();

try {

    // Periksa email
    $stmt = $pdo->prepare(
        'SELECT id_pelanggan
         FROM pelanggan
         WHERE email = :email
         LIMIT 1'
    );

    $stmt->execute([
        ':email' => $email
    ]);

    if ($stmt->fetch()) {
        respond([
            'message' => 'Email sudah digunakan.',
            'errors' => [
                'email' => 'Email sudah terdaftar.'
            ]
        ], 422);
    }

    // Buat username otomatis
    $usernameDasar = strtolower(
        preg_replace(
            '/[^a-zA-Z0-9_]/',
            '',
            explode('@', $email)[0]
        )
    );

    if ($usernameDasar === '') {
        $usernameDasar = 'pelanggan';
    }

    $username = $usernameDasar;
    $nomor = 1;

    while (true) {

        $cek = $pdo->prepare(
            'SELECT id_pelanggan
             FROM pelanggan
             WHERE username = :username
             LIMIT 1'
        );

        $cek->execute([
            ':username' => $username
        ]);

        if (!$cek->fetch()) {
            break;
        }

        $username = $usernameDasar . $nomor;
        $nomor++;
    }

    // ================= SIMPAN PELANGGAN =================

    $stmt = $pdo->prepare(
        'INSERT INTO pelanggan
        (
            nama_pelanggan,
            username,
            email,
            password,
            no_hp,
            alamat
        )
        VALUES
        (
            :nama,
            :username,
            :email,
            :password,
            :hp,
            :alamat
        )'
    );

    $stmt->execute([
        ':nama' => $nama,
        ':username' => $username,
        ':email' => $email,
        ':password' => password_hash(
            $password,
            PASSWORD_DEFAULT
        ),
        ':hp' => $hp,
        ':alamat' => $alamat
    ]);

    // Ambil ID pelanggan yang baru dibuat
    $idPelanggan = (int) $pdo->lastInsertId();

    if ($idPelanggan <= 0) {
        throw new RuntimeException(
            'ID pelanggan gagal dibuat.'
        );
    }

    // ================= BUAT SESSION LOGIN =================

    // Pastikan session sudah aktif
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException(
            'Session belum aktif. Periksa api/bootstrap.php.'
        );
    }

    // Perbarui ID session
    session_regenerate_id(true);

    // Simpan identitas pelanggan
    $_SESSION['id_pelanggan'] = $idPelanggan;
    $_SESSION['user_id'] = $idPelanggan;

    $_SESSION['nama_pelanggan'] = $nama;
    $_SESSION['nama_lengkap'] = $nama;

    $_SESSION['email'] = $email;
    $_SESSION['username'] = $username;

    $_SESSION['role'] = 'pelanggan';

    // Pastikan session tersimpan sebelum respons
    session_write_close();

    // ================= BERHASIL =================

    respond([
        'success' => true,
        'message' => 'Pendaftaran berhasil. Selamat datang!',
        'redirect' => '/famira_kebaya/pelanggan_sdh_login/beranda.php'
    ], 201);

} catch (PDOException $e) {

    error_log(
        'Register pelanggan gagal: ' . $e->getMessage()
    );

    if ($e->getCode() === '23000') {
        respond([
            'message' => 'Email atau username sudah digunakan.'
        ], 422);
    }

    respond([
        'message' => 'Terjadi kesalahan database saat pendaftaran.'
    ], 500);

} catch (Throwable $e) {

    error_log(
        'Register pelanggan gagal: ' . $e->getMessage()
    );

    respond([
        'message' => 'Pendaftaran gagal. Silakan coba kembali.'
    ], 500);
}
