```php
<?php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_pelanggan'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $hp = preg_replace('/[\s-]/', '', $_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '' || $alamat === '' || $email === '' || $hp === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } else {
        $cek = mysqli_prepare($conn, "SELECT id_pelanggan FROM pelanggan WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {
            $error = 'Email sudah terdaftar. Silakan gunakan email lain.';
        } else {
            $username = strtolower(explode('@', $email)[0]);
            $username = preg_replace('/[^a-z0-9_]/', '', $username);
            if ($username === '') {
                $username = 'pelanggan';
            }

            $dasar = $username;
            $nomor = 1;

            while (true) {
                $cekUsername = mysqli_prepare($conn, "SELECT id_pelanggan FROM pelanggan WHERE username = ? LIMIT 1");
                mysqli_stmt_bind_param($cekUsername, "s", $username);
                mysqli_stmt_execute($cekUsername);
                $cekHasil = mysqli_stmt_get_result($cekUsername);

                if (mysqli_num_rows($cekHasil) === 0) {
                    break;
                }

                $username = $dasar . $nomor;
                $nomor++;
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO pelanggan
                (nama_pelanggan, username, email, password, no_hp, alamat)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssss",
                $nama,
                $username,
                $email,
                $hash,
                $hp,
                $alamat
            );

            if (mysqli_stmt_execute($stmt)) {
                $idPelanggan = mysqli_insert_id($conn);

                session_regenerate_id(true);

                $_SESSION['id_pelanggan'] = (int)$idPelanggan;
                $_SESSION['user_id'] = (int)$idPelanggan;
                $_SESSION['nama_pelanggan'] = $nama;
                $_SESSION['nama_lengkap'] = $nama;
                $_SESSION['email'] = $email;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = 'pelanggan';

                header('Location: pelanggan_sdh_login/beranda.php');
                exit;
            } else {
                $error = 'Pendaftaran gagal: ' . mysqli_error($conn);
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
<title>Daftar Akun | Famira Kebaya</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 35px 15px;
    background: #fff2f2;
    font-family: 'Poppins', sans-serif;
}

.register-card {
    width: 100%;
    max-width: 480px;
    padding: 38px;
    background: white;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(117, 56, 83, .10);
}

.logo {
    text-align: center;
    color: #914d70;
    font-family: 'Playfair Display', serif;
    font-size: 31px;
    font-weight: 700;
}

.subtitle {
    text-align: center;
    color: #888;
    font-size: 12px;
    margin: 7px 0 27px;
}

h2 {
    text-align: center;
    color: #753853;
    font-size: 21px;
    margin-bottom: 23px;
}

.form-group {
    margin-bottom: 15px;
}

label {
    display: block;
    color: #753853;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 7px;
}

input, textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #ead5df;
    border-radius: 9px;
    outline: none;
    font-family: inherit;
    font-size: 13px;
    background: #fffdfd;
}

input:focus, textarea:focus {
    border-color: #914d70;
    box-shadow: 0 0 0 3px rgba(145, 77, 112, .08);
}

textarea {
    resize: vertical;
    min-height: 75px;
}

.btn {
    width: 100%;
    padding: 13px;
    margin-top: 8px;
    border: none;
    border-radius: 9px;
    background: #914d70;
    color: white;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

.btn:hover {
    background: #753853;
}

.message {
    padding: 11px;
    margin-bottom: 17px;
    border-radius: 8px;
    font-size: 12px;
    text-align: center;
}

.error {
    background: #fff0f0;
    color: #b42318;
}

.footer-text {
    margin-top: 21px;
    text-align: center;
    font-size: 12px;
    color: #777;
}

.footer-text a {
    color: #914d70;
    font-weight: 600;
    text-decoration: none;
}

@media(max-width: 480px) {
    .register-card {
        padding: 27px 21px;
    }
}
</style>
</head>

<body>

<div class="register-card">

    <div class="logo">FAMIRA KEBAYA</div>
    <p class="subtitle">Elegance in Every Tradition</p>

    <h2>Buat Akun Baru</h2>

    <?php if ($error): ?>
        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama_pelanggan"
                   placeholder="Masukkan nama lengkap"
                   value="<?= htmlspecialchars($_POST['nama_pelanggan'] ?? '') ?>"
                   required>
        </div>

        <div class="form-group">
            <label>Alamat</label>
            <textarea name="alamat" placeholder="Masukkan alamat lengkap" required><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email"
                   placeholder="nama@email.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   required>
        </div>

        <div class="form-group">
            <label>Nomor HP</label>
            <input type="tel" name="no_hp"
                   placeholder="08xxxxxxxxxx"
                   value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                   required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Minimal 8 karakter"
                   minlength="8" required>
        </div>

        <button type="submit" class="btn">Daftar Sekarang</button>
    </form>

    <div class="footer-text">
        Sudah punya akun?
        <a href="login.php">Login di sini</a>
    </div>

</div>

</body>
</html>
```