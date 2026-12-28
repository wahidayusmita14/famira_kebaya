<?php
require __DIR__ . '/../config.php';

// ===== PENGATURAN: samakan dengan nama di database kamu =====
$tabel          = 'admin';
$kolom_username = 'username';
$kolom_hp       = 'no_hp';
$kolom_password = 'password';
// ============================================================

// Ambil koneksi database dari config.php
$db = $conn ?? $koneksi ?? $mysqli ?? null;

$pesan    = '';
$username = trim($_POST['username'] ?? '');
$no_hp    = trim($_POST['no_hp'] ?? '');

// Samakan format nomor: 0812-xxx, +62812xxx, dan 62812xxx dianggap sama
function rapikan_hp($nomor)
{
    $nomor = preg_replace('/\D/', '', (string) $nomor);
    return preg_replace('/^(62|0)/', '', $nomor);
}

// Simpan password baru dengan cara yang sama seperti password lama,
// supaya halaman login tetap bisa membacanya
function buat_password($baru, $lama)
{
    if (!empty(password_get_info($lama)['algo'])) {
        return password_hash($baru, PASSWORD_DEFAULT);
    }
    if (preg_match('/^[a-f0-9]{32}$/i', $lama)) return md5($baru);
    if (preg_match('/^[a-f0-9]{40}$/i', $lama)) return sha1($baru);
    if (preg_match('/^[a-f0-9]{64}$/i', $lama)) return hash('sha256', $baru);
    return $baru; // password lama disimpan sebagai teks biasa
}

// Proses saat tombol Simpan ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baru  = $_POST['password'] ?? '';
    $ulang = $_POST['ulangi'] ?? '';

    if ($username === '' || $no_hp === '' || $baru === '') {
        $pesan = 'Semua kolom wajib diisi.';
    } elseif (strlen($baru) < 8) {
        $pesan = 'Password baru minimal 8 karakter.';
    } elseif ($baru !== $ulang) {
        $pesan = 'Ulangi password tidak sama.';
    } elseif (!($db instanceof mysqli)) {
        $pesan = 'Koneksi database tidak ditemukan. Cek config.php.';
    } else {
        try {
            // 1. Cari akun berdasarkan username
            $cek = $db->prepare("SELECT `$kolom_hp`, `$kolom_password` FROM `$tabel` WHERE `$kolom_username` = ?");
            if (!$cek) throw new Exception($db->error);
            $cek->bind_param('s', $username);
            $cek->execute();
            $hasil = $cek->get_result();
            $akun  = $hasil->fetch_assoc();

            // 2. Harus tepat satu akun dan no HP-nya cocok
            if ($hasil->num_rows !== 1 || rapikan_hp($no_hp) === ''
                || rapikan_hp($akun[$kolom_hp]) !== rapikan_hp($no_hp)) {
                $pesan = 'Username atau no HP salah.';
            } else {
                // 3. Ubah password saja. ID dan data lain tidak berubah
                $simpan = buat_password($baru, (string) $akun[$kolom_password]);
                $ubah = $db->prepare("UPDATE `$tabel` SET `$kolom_password` = ? WHERE `$kolom_username` = ?");
                if (!$ubah) throw new Exception($db->error);
                $ubah->bind_param('ss', $simpan, $username);
                if (!$ubah->execute()) throw new Exception($ubah->error);

                // 4. Langsung pindah ke halaman login
                header('Location: login.php');
                exit;
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $pesan = 'Gagal mengakses database. Cek nama tabel dan kolom di bagian PENGATURAN.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="pg-auth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lupa Password | Famira Kebaya</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="asset/app.css?v=<?= (int) @filemtime(__DIR__ . "/asset/app.css") ?>">
</head>
<body>
  <main class="login-card">
    <header class="login-header">
      <svg class="logo" viewBox="0 0 47 47" aria-hidden="true">
        <g fill="#FFB9B9">
          <circle cx="23.5" cy="13" r="10"/><circle cx="34" cy="21" r="10"/><circle cx="30" cy="33" r="10"/>
          <circle cx="17" cy="33" r="10"/><circle cx="13" cy="21" r="10"/><circle cx="23.5" cy="24" r="10"/>
        </g>
        <circle cx="23.5" cy="24" r="6.5" fill="#fff"/>
      </svg>
      <p class="brand" aria-label="Famira Kebaya">FAMIRA⌢KEBAYA</p>
      <h1 class="title">Lupa Password</h1>
      <p class="subtitle">Buat password baru untuk akun admin</p>
    </header>

    <form class="login-form" method="post">
      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Masukkan username"
               value="<?= htmlspecialchars($username) ?>" autocomplete="username" required>
      </div>

      <div class="field">
        <label for="no_hp">No HP</label>
        <input type="text" id="no_hp" name="no_hp" inputmode="tel" placeholder="Masukkan no HP terdaftar"
               value="<?= htmlspecialchars($no_hp) ?>" required>
      </div>

      <?php foreach (['password' => 'Password Baru', 'ulangi' => 'Ulangi Password Baru'] as $nama => $label): ?>
      <div class="field field-pw">
        <label for="<?= $nama ?>"><?= $label ?></label>
        <input type="password" id="<?= $nama ?>" name="<?= $nama ?>" placeholder="Minimal 8 karakter"
               minlength="8" autocomplete="new-password" required>
        <button type="button" class="pw-mata" aria-label="Tampilkan password" aria-pressed="false">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <g class="mata-buka"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></g>
            <g class="mata-coret"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></g>
          </svg>
        </button>
      </div>
      <?php endforeach; ?>

      <button type="submit" class="btn-login">Simpan Password</button>

      <p class="message" role="status" style="text-align:center;color:var(--maroon)"><?= htmlspecialchars($pesan) ?></p>
      <p style="text-align:center;font-size:12px"><a href="login.php" style="color:var(--maroon)">Kembali ke login</a></p>
    </form>
  </main>

  <script>
    // Tombol mata: tampilkan atau sembunyikan password
    document.querySelectorAll('.pw-mata').forEach(function (tombol) {
      function atur(terlihat) {
        tombol.parentElement.querySelector('input').type = terlihat ? 'text' : 'password';
        tombol.setAttribute('aria-pressed', terlihat);
        tombol.querySelector('.mata-buka').style.display = terlihat ? 'inline' : 'none';
        tombol.querySelector('.mata-coret').style.display = terlihat ? 'none' : 'inline';
      }
      atur(false);
      tombol.addEventListener('click', function () {
        atur(tombol.getAttribute('aria-pressed') !== 'true');
      });
    });
  </script>
</body>
</html>
