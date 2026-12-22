
<?php
require_once __DIR__ . '/config.php';

$err = '';
$daftar = isset($_GET['daftar']);

// Membuat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi CSRF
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
        } elseif ($daftar) {

            $nama = trim($_POST['nama'] ?? '');
            $hp = trim($_POST['hp'] ?? '');

            if ($nama === '' || $hp === '' || strlen($pw) < 8) {
                $err = 'Isi semua data; password minimal 8 karakter.';
            } else {

                $cek = $conn->prepare(
                    "SELECT id_pelanggan FROM pelanggan WHERE email = ? LIMIT 1"
                );

                $cek->bind_param('s', $email);
                $cek->execute();
                $hasil = $cek->get_result();

                if ($hasil->num_rows > 0) {
                    $err = 'Email sudah terdaftar. Silakan masuk.';
                }

                $cek->close();

                if ($err === '') {

                    $hash = password_hash($pw, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare(
                        "INSERT INTO pelanggan
                        (nama_lengkap, email, no_hp, password)
                        VALUES (?, ?, ?, ?)"
                    );

                    $stmt->bind_param('ssss', $nama, $email, $hp, $hash);

                    if ($stmt->execute()) {
                        $stmt->close();

                        header('Location: login.php');
                        exit;
                    } else {
                        $err = 'Pendaftaran gagal: ' . $stmt->error;
                        $stmt->close();
                    }
                }
            }
        }

        // Proses login
        if ($err === '' && !$daftar) {

            $stmt = $conn->prepare(
                "SELECT id_pelanggan, nama_lengkap, email, password
                 FROM pelanggan
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->bind_param('s', $email);
            $stmt->execute();

            $hasil = $stmt->get_result();
            $pelanggan = $hasil->fetch_assoc();

            $stmt->close();

            if ($pelanggan && password_verify($pw, $pelanggan['password'])) {

                session_regenerate_id(true);

                $_SESSION['id_pelanggan'] =
                    (int) $pelanggan['id_pelanggan'];

                $_SESSION['user_id'] =
                    (int) $pelanggan['id_pelanggan'];

                $_SESSION['nama_pelanggan'] =
                    $pelanggan['nama_lengkap'];

                $_SESSION['nama_lengkap'] =
                    $pelanggan['nama_lengkap'];

                $_SESSION['email'] =
                    $pelanggan['email'];

                $_SESSION['role'] = 'pelanggan';

                // Simpan session sebelum pindah halaman
                session_write_close();

                header('Location: pelanggan_sdh_login/beranda.php');
                exit;

            } else {
                $err = 'Email atau password salah.';
            }
        }
    }
}
?>

<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $daftar ? 'Daftar' : 'Masuk' ?> | Famira Kebaya</title>
<link rel="stylesheet" href="assets/app.css">
</head>

<body class="fk-auth">

<form method="post" class="fk-card fk-in">

    <h1><?= $daftar ? 'Buat akun' : 'Masuk' ?></h1>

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

    <?php if ($daftar): ?>

        <label>
            Nama lengkap
            <input name="nama" required maxlength="100">
        </label>

        <label>
            No. handphone
            <input name="hp" required maxlength="15">
        </label>

    <?php endif; ?>

    <label>
        Email
        <input
            type="email"
            name="email"
            required
            maxlength="50"
        >
    </label>

    <label>
        Password
        <input
            type="password"
            name="password"
            required
            <?= $daftar ? 'minlength="8"' : '' ?>
        >
    </label>

    <button class="fk-btn">
        <?= $daftar ? 'Daftar' : 'Masuk' ?>
    </button>

    <a href="login.php<?= $daftar ? '' : '?daftar' ?>">
        <?= $daftar
            ? 'Sudah punya akun? Masuk'
            : 'Belum punya akun? Daftar'
        ?>
    </a>

</form>

</body>
</html>
