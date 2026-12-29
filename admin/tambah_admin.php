<?php
require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/soft_delete.php";
pastikan_kolom_soft_delete($conn);
header("Cache-Control: no-store");
if (empty($_SESSION["admin"])) { header("Location: login.php"); exit; }

function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, "UTF-8"); }

// Hanya super admin yang boleh membuka halaman ini
$q = $conn->prepare("SELECT role FROM admin WHERE username = ? AND deleted_at IS NULL LIMIT 1");
$q->bind_param("s", $_SESSION["admin"]);
$q->execute();
$saya = $q->get_result()->fetch_assoc();
if (!$saya) { header("Location: logout.php"); exit; }
if (str_replace(["_", " "], "", strtolower($saya["role"])) !== "superadmin") { header("Location: kelola_user.php"); exit; }
if (empty($_SESSION["token"])) $_SESSION["token"] = bin2hex(random_bytes(32));

$username = $noHp = $pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username   = trim($_POST["username"] ?? "");
    $noHp       = trim($_POST["no_hp"] ?? "");
    $password   = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi"] ?? "";

    if (!hash_equals($_SESSION["token"], $_POST["token"] ?? ""))  $pesan = "Sesi form tidak valid. Coba lagi.";
    elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username))    $pesan = "Username 3-50 karakter: huruf, angka, titik, atau _.";
    elseif (!preg_match('/^(?=.{8,15}$)\+?[0-9]+$/', $noHp))      $pesan = "No. HP tidak valid (8-15 karakter).";
    elseif (strlen($password) < 8 || strlen($password) > 72)      $pesan = "Password harus 8-72 karakter.";
    elseif ($password !== $konfirmasi)                            $pesan = "Konfirmasi password tidak sama.";
    else {
        try {
            // Akun yang sudah dihapus tetap memegang username-nya
            $q = $conn->prepare("SELECT id_admin FROM admin WHERE username = ? LIMIT 1");
            $q->bind_param("s", $username);
            $q->execute();
            if ($q->get_result()->fetch_assoc()) {
                $pesan = "Username sudah dipakai.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $q = $conn->prepare("INSERT INTO admin (username, password, no_hp, role) VALUES (?, ?, ?, 'admin')");
                $q->bind_param("sss", $username, $hash, $noHp);
                $q->execute();
                $_SESSION["pesan"] = "Admin baru berhasil ditambahkan.";
                header("Location: kelola_user.php");
                exit;
            }
        } catch (mysqli_sql_exception $ex) {
            error_log($ex->getMessage());
            $pesan = "Gagal menyimpan data. Coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="pg-admin pg-dash pg-profil">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tambah Admin | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="asset/app.css?v=<?= (int) @filemtime(__DIR__ . "/asset/app.css") ?>">
</head>
<body>

<?php include __DIR__ . "/sidebar.php"; ?>

<main>
  <div class="kepala"><h1>Tambah Admin</h1><p>Daftarkan akun admin baru</p></div>
  <?php if ($pesan): ?><p class="pesan" role="alert"><?= e($pesan) ?></p><?php endif ?>

  <form class="kotak" method="post" autocomplete="off">
    <h3>Data Akun Admin</h3>
    <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
    <div class="isian">
      <label>Username<input name="username" value="<?= e($username) ?>" maxlength="50" autocomplete="off" required></label>
      <label>No. HP<input name="no_hp" value="<?= e($noHp) ?>" maxlength="15" inputmode="tel" autocomplete="off" required></label>
      <label>Password<span class="field-pw"><input type="password" name="password" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required><button type="button" class="pw-mata" aria-label="Tampilkan password" title="Tampilkan password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><g class="mata-buka"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></g><g class="mata-coret"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></g></svg></button></span></label>
      <label>Konfirmasi Password<span class="field-pw"><input type="password" name="konfirmasi" placeholder="Ulangi password" minlength="8" autocomplete="new-password" required><button type="button" class="pw-mata" aria-label="Tampilkan password" title="Tampilkan password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><g class="mata-buka"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></g><g class="mata-coret"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></g></svg></button></span></label>
    </div>
    <div class="simpan">
      <a href="kelola_user.php" style="color:#932E2E;">&larr; Kembali</a>
      <button type="submit">Tambah Admin</button>
    </div>
  </form>
</main>
</body>
</html>