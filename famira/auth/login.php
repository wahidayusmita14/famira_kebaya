<<<<<<< HEAD
<?php
declare(strict_types=1);
require __DIR__ . '/../api/bootstrap.php';
require_method('POST');
$in = json_body();
$id = str_field($in, 'identifier');
$pw = raw_field($in, 'password');
$s = db()->prepare('SELECT id_pelanggan, nama_lengkap, email, password FROM pelanggan WHERE email = ? OR no_hp = ? LIMIT 1');
$s->execute([$id, $id]);
$u = $s->fetch();
if (!$u || !password_verify($pw, $u['password'])) respond(['message' => 'Email atau password salah.'], 401);
session_regenerate_id(true);
$_SESSION['user_id'] = $_SESSION['id_pelanggan'] = (int) $u['id_pelanggan'];
$_SESSION['nama_lengkap'] = $_SESSION['nama_pelanggan'] = $u['nama_lengkap'];
$_SESSION['email'] = $u['email'];
$_SESSION['role'] = 'pelanggan';
respond(['redirect' => '../pelanggan_sdh_login/beranda.php']);
=======
```php
<?php
require_once __DIR__ . '/config.php';

$err = '';

// Token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $err = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {

        $email = strtolower(trim($_POST['email'] ?? ''));
        $pw = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pw === '') {
            $err = 'Email atau password tidak valid.';
        } else {

            $stmt = $conn->prepare(
                "SELECT id_pelanggan, nama_pelanggan, email, password
                 FROM pelanggan
                 WHERE email = ?
                 LIMIT 1"
            );

            if (!$stmt) {
                $err = 'Terjadi kesalahan saat memproses login.';
            } else {

                $stmt->bind_param('s', $email);
                $stmt->execute();

                $hasil = $stmt->get_result();
                $pelanggan = $hasil->fetch_assoc();

                $stmt->close();

                if (
                    $pelanggan &&
                    password_verify($pw, $pelanggan['password'])
                ) {

                    // Membuat session baru
                    session_regenerate_id(true);

                    $_SESSION['id_pelanggan'] =
                        (int) $pelanggan['id_pelanggan'];

                    $_SESSION['user_id'] =
                        (int) $pelanggan['id_pelanggan'];

                    $_SESSION['nama_pelanggan'] =
                        $pelanggan['nama_pelanggan'];

                    $_SESSION['nama_lengkap'] =
                        $pelanggan['nama_pelanggan'];

                    $_SESSION['email'] =
                        $pelanggan['email'];

                    $_SESSION['role'] = 'pelanggan';

                    // Simpan session
                    session_write_close();

                    header('Location: pelanggan_sdh_login/beranda.php');
                    exit;

                } else {
                    $err = 'Email atau password salah.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | Famira Kebaya</title>

<link rel="stylesheet" href="assets/app.css">

<style>
body.fk-auth {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
    background: #fff2f2;
    font-family: 'Poppins', sans-serif;
}

.fk-card {
    width: 100%;
    max-width: 420px;
    padding: 35px;
    background: white;
    border-radius: 18px;
    box-shadow: 0 10px 35px rgba(117, 56, 83, .10);
}

.fk-card h1 {
    color: #753853;
    text-align: center;
    margin-bottom: 25px;
}

.fk-card label {
    display: block;
    color: #753853;
    font-size: 13px;
    margin-bottom: 16px;
}

.fk-card input:not([type="hidden"]) {
    display: block;
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    border: 1px solid #ead5df;
    border-radius: 8px;
    outline: none;
    box-sizing: border-box;
}

.fk-card input:focus {
    border-color: #914d70;
}

.fk-btn {
    width: 100%;
    padding: 13px;
    margin-top: 8px;
    border: none;
    border-radius: 8px;
    background: #914d70;
    color: white;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

.fk-btn:hover {
    background: #753853;
}

.fk-card > a {
    display: block;
    margin-top: 20px;
    text-align: center;
    color: #914d70;
    font-size: 13px;
    text-decoration: none;
}

.fk-err {
    padding: 12px;
    margin-bottom: 18px;
    background: #fff0f0;
    color: #b42318;
    border-radius: 8px;
    font-size: 12px;
    text-align: center;
}
</style>
</head>

<body class="fk-auth">

<form method="POST" class="fk-card">

    <h1>Masuk</h1>

    <?php if ($err): ?>
        <p class="fk-err" role="alert">
            <?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <input
        type="hidden"
        name="csrf"
        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
    >

    <label>
        Email
        <input
            type="email"
            name="email"
            placeholder="Masukkan email"
            maxlength="50"
            required
        >
    </label>

    <label>
        Password
        <input
            type="password"
            name="password"
            placeholder="Masukkan password"
            required
        >
    </label>

    <button type="submit" class="fk-btn">
        Masuk
    </button>

    <a href="register.php">
        Belum punya akun? Daftar sekarang
    </a>

</form>

</body>
</html>
```
>>>>>>> c30e45beabedad5f78dfc0829d6c6bebc2670272
