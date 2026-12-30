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
    elseif (strlen($baru) < 8)                                   $pesan = "Password baru minimal 8 karakter.";
    elseif (!password_verify($lama, $admin["password"]))         $pesan = "Password saat ini salah.";
    else {
        $lain = cariAdmin($conn, $username);
        if ($lain && $lain["id_admin"] != $admin["id_admin"]) {
            $pesan = "Username sudah dipakai.";
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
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
<html lang="id" class="pg-admin pg-dash pg-profil">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profil Admin | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="asset/app.css?v=<?= (int) @filemtime(__DIR__ . "/asset/app.css") ?>">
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
        <img src="asset/banner.png" alt="Selamat datang di Famira Kebaya" onerror="this.remove()">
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
      <label>Username<input name="username" maxlength="50" placeholder="Masukkan username baru" autocomplete="off" required></label>
      <label>Password<span class="field-pw"><input type="password" name="password_baru" placeholder="Masukkan password baru" autocomplete="new-password" minlength="8" required><button type="button" class="pw-mata" aria-label="Tampilkan password" title="Tampilkan password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><g class="mata-buka"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></g><g class="mata-coret"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></g></svg></button></span></label>
      <label>No. HP<input name="no_hp" placeholder="Masukkan No. HP" maxlength="15" autocomplete="off" required></label>
    </div>
    <div class="simpan">
      <label>Password saat ini<span class="field-pw"><input type="password" name="password_lama" placeholder="Password sebelum diganti" autocomplete="new-password" required><button type="button" class="pw-mata" aria-label="Tampilkan password" title="Tampilkan password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><g class="mata-buka"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></g><g class="mata-coret"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></g></svg></button></span></label>
      <button type="submit" id="btn-simpan">Simpan Perubahan</button>
    </div>
  </form>
</main>
<style>#btn-simpan:disabled { opacity: .5; cursor: not-allowed; }</style>
<script>
(function () {
  var tombol = document.getElementById("btn-simpan");
  var isian = tombol.form.querySelectorAll("input[required]");
  function cek() {
    tombol.disabled = Array.prototype.some.call(isian, function (i) { return i.value.trim() === ""; });
  }
  tombol.form.addEventListener("input", cek);
  window.addEventListener("pageshow", cek);
  cek();
})();
</script>
</body>
</html>