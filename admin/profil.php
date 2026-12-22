<?php
require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/soft_delete.php";
pastikan_kolom_soft_delete($conn);
header("Cache-Control: no-store");
if (empty($_SESSION["admin"])) { header("Location: login.php"); exit; }

function e($v) { return htmlspecialchars((string) $v); }
function cariAdmin($conn, $username) {
    $q = $conn->prepare("SELECT id_admin, username, password, no_hp, role FROM admin WHERE username = ? AND deleted_at IS NULL LIMIT 1");
    $q->bind_param("s", $username);
    $q->execute();
    return $q->get_result()->fetch_assoc();
}

$admin = cariAdmin($conn, $_SESSION["admin"]);
if (!$admin) { header("Location: logout.php"); exit; }
if (empty($_SESSION["token"])) $_SESSION["token"] = bin2hex(random_bytes(32));

/* ===== PROSES SIMPAN ===== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $noHp     = trim($_POST["no_hp"] ?? "");
    $baru     = $_POST["password_baru"] ?? "";
    $lama     = $_POST["password_lama"] ?? "";
    $pesan    = "";

    if (!hash_equals($_SESSION["token"], $_POST["token"] ?? "")) $pesan = "Sesi form tidak valid. Coba lagi.";
    elseif ($username === "" || strlen($username) > 50)          $pesan = "Username wajib diisi, maksimal 50 karakter.";
    elseif (!preg_match('/^[0-9+\- ]{8,15}$/', $noHp))           $pesan = "No. HP harus 8–15 karakter angka.";
    elseif ($baru !== "" && strlen($baru) < 8)                   $pesan = "Password baru minimal 8 karakter.";
    elseif (!password_verify($lama, $admin["password"]))         $pesan = "Password saat ini salah.";
    else {
        $lain = cariAdmin($conn, $username);
        if ($lain && $lain["id_admin"] != $admin["id_admin"]) {
            $pesan = "Username sudah dipakai.";
        } else {
            // Password kosong berarti tidak diganti
            $hash = $baru === "" ? $admin["password"] : password_hash($baru, PASSWORD_DEFAULT);
            $q = $conn->prepare("UPDATE admin SET username = ?, password = ?, no_hp = ? WHERE id_admin = ?");
            $q->bind_param("sssi", $username, $hash, $noHp, $admin["id_admin"]);
            $q->execute();
            $_SESSION["admin"] = $username;
            $_SESSION["sukses"] = true;
        }
    }
    $_SESSION["pesan"] = $pesan ?: "Perubahan berhasil disimpan.";
    header("Location: profil.php");
    exit;
}
$pesan = $_SESSION["pesan"] ?? "";
unset($_SESSION["pesan"], $_SESSION["sukses"]);

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profil Admin | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css">
  <style>
    .kepala h1 { color:#F54660; }
    .kepala p { color:#EA7888; }
    .atas { display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:28px; }
    .kotak { background:#FDF5FA; border:1px solid var(--garis); border-radius:20px; padding:24px 28px; }
    .info { text-align:center; }
    .info h3, .kotak h3 { font:600 18px "Poppins",sans-serif; text-align:left; }
    .foto-admin { width:110px; height:110px; margin:14px auto; border-radius:50%; background:#FFDBEA; display:grid; place-items:center; }
    .foto-admin .ikon { width:60px; height:60px; }
    .aktif-badge { display:inline-block; margin:6px 0 14px; padding:3px 18px; border-radius:15px; background:#AFF4BE; color:#07842a; font-size:12px; }
    .info dl { border-top:1px solid var(--garis); padding-top:14px; gap:14px; text-align:left; font-size:15px; }
    .info dd { text-align:right; font-weight:600; }
    .info dd::before { content:none; }
    .banner { aspect-ratio:590/404; border-radius:20px; overflow:hidden; background:var(--muda); display:grid; place-items:center; }
    .banner > * { grid-area:1/1; }
    .banner img { width:100%; height:100%; object-fit:cover; position:relative; }
    .ket { margin-top:16px; color:#666; }
    .ket p { color:var(--pink); }
    .isian { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:24px; margin-top:14px; }
    .isian label { display:block; color:#666; }
    input { width:100%; height:38px; margin-top:6px; padding:0 12px; font:inherit; color:#932E2E; background:#FDE8F0; border:1px solid var(--garis); border-radius:10px; }
    .simpan { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:16px; margin-top:20px; }
    .simpan label { color:#666; width:280px; }
    .simpan button { padding:10px 18px; font:inherit; font-size:15px; color:#fff; background:var(--garis); border:0; border-radius:10px; cursor:pointer; }
    .pesan { padding:10px 16px; border-radius:10px; background:#fff; border:1px solid var(--garis); color:#932E2E; }
  </style>
</head>
<body>

<?php include __DIR__ . "/sidebar.php"; ?>

<main>
  <div class="kepala"><h1>Profil Admin</h1><p>Kelola informasi akun anda</p></div>
  <?php if ($pesan): ?><p class="pesan" role="status"><?= e($pesan) ?></p><?php endif ?>

  <div class="atas">
    <section class="kotak info">
      <h3><?= ikon("user") ?> Informasi Akun</h3>
      <div class="foto-admin"><?= ikon("user") ?></div>
      <strong><?= str_replace(["_", " "], "", strtolower($admin["role"])) === "superadmin" ? "Super Admin" : "Admin" ?></strong><br>
      <span class="aktif-badge">● Aktif</span>
      <dl>
        <dt>Id Admin</dt><dd><?= sprintf("FMR%03d", $admin["id_admin"]) ?></dd>
        <dt>Username</dt><dd><?= e($admin["username"]) ?></dd>
        <dt>No. HP</dt><dd><?= e($admin["no_hp"]) ?></dd>
      </dl>
    </section>

    <section>
      <div class="banner">
        <h2>Selamat Datang di<br>FAMIRA KEBAYA</h2>
        <img src="banner.png" alt="Selamat datang di Famira Kebaya" onerror="this.remove()">
      </div>
      <div class="ket" style="display:flex; align-items:center; gap:18px;">
        <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true" style="flex:none;">
            <circle cx="16" cy="16" r="16" fill="#FF5DA3"/>
            <circle cx="16" cy="9.5" r="2.2" fill="#fff"/>
            <rect x="14" y="14" width="4" height="10" rx="2" fill="#fff"/>
        </svg>
        <div>Keterangan<p>Akun administrator dan terdaftar di sistem FAMIRA KEBAYA.</p></div>
    </div>
    </section>
  </div>

  <form class="kotak" method="post">
    <h3>⛨ Perubahan Akun</h3>
    <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
    <div class="isian">
      <label>Username<input name="username" value="<?= e($admin["username"]) ?>" maxlength="50" required></label>
      <label>Password<input type="password" name="password_baru" placeholder="Kosongkan jika tidak diganti" autocomplete="new-password"></label>
      <label>No. HP<input name="no_hp" value="<?= e($admin["no_hp"]) ?>" maxlength="15" required></label>
    </div>
    <div class="simpan">
      <label>Password saat ini<input type="password" name="password_lama" autocomplete="current-password" required></label>
      <button type="submit">Simpan Perubahan</button>
    </div>
  </form>
</main>
</body>
</html>