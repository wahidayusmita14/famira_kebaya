<?php
require_once __DIR__ . "/../config.php";
header("Cache-Control: no-store");
if (empty($_SESSION["admin"])) { header("Location: login.php"); exit; }
if (empty($_SESSION["token"])) $_SESSION["token"] = bin2hex(random_bytes(32));

function e($v) { return htmlspecialchars((string) $v); }
function baris($conn, $sql, $tipe, ...$nilai) {
    $q = $conn->prepare($sql);
    $q->bind_param($tipe, ...$nilai);
    $q->execute();
    return $q->get_result()->fetch_all(MYSQLI_ASSOC);
}

$admin = baris($conn, "SELECT id_admin, username, role FROM admin WHERE username = ?", "s", $_SESSION["admin"])[0] ?? null;
if (!$admin) { header("Location: logout.php"); exit; }
// Cocok untuk "super_admin", "superadmin", atau "Super Admin"
$isSuper = str_replace(["_", " "], "", strtolower($admin["role"])) === "superadmin";

/* ===== SIMPAN & HAPUS ===== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = (int) ($_POST["id"] ?? 0);
    try {
        if (!hash_equals($_SESSION["token"], $_POST["token"] ?? "")) {
            $pesan = "Sesi form tidak valid. Coba lagi.";
        } elseif (($_POST["aksi"] ?? "") === "hapus_admin") {
            // Dicek di server, bukan hanya disembunyikan di tampilan
            if (!$isSuper) {
                $pesan = "Hanya super admin yang boleh menghapus admin.";
            } elseif ($id === (int) $admin["id_admin"]) {
                $pesan = "Akun sendiri tidak bisa dihapus.";
            } else {
                $q = $conn->prepare("DELETE FROM admin WHERE id_admin = ?");
                $q->bind_param("i", $id);
                $q->execute();
                $pesan = "Admin dihapus.";
            }
        } elseif (($_POST["aksi"] ?? "") === "hapus") {
            $q = $conn->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?");
            $q->bind_param("i", $id);
            $q->execute();
            $pesan = "Pelanggan dihapus.";
        } else {
            $nama   = trim($_POST["nama_lengkap"] ?? "");
            $email  = trim($_POST["email"] ?? "");
            $noHp   = trim($_POST["no_hp"] ?? "");
            $alamat = trim($_POST["alamat"] ?? "");
            if ($nama === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+\- ]{8,15}$/', $noHp)) {
                $pesan = "Gagal: cek nama, email, dan No. HP.";
            } else {
                $q = $conn->prepare("UPDATE pelanggan SET nama_lengkap = ?, email = ?, no_hp = ?, alamat = ? WHERE id_pelanggan = ?");
                $q->bind_param("ssssi", $nama, $email, $noHp, $alamat, $id);
                $q->execute();
                $pesan = "Data pelanggan disimpan.";
            }
        }
    } catch (mysqli_sql_exception $ex) {
        error_log($ex->getMessage());
        $pesan = "Gagal. Email mungkin sudah dipakai, atau data masih terhubung dengan transaksi.";
    }
    $_SESSION["pesan"] = $pesan;
    header("Location: kelola_user.php");
    exit;
}
$pesan = $_SESSION["pesan"] ?? "";
unset($_SESSION["pesan"]);

/* ===== AMBIL DATA ===== */

$cari = trim($_GET["q"] ?? "");
$pelanggan = baris($conn, "SELECT id_pelanggan, nama_lengkap, email, no_hp FROM pelanggan WHERE nama_lengkap LIKE ? ORDER BY id_pelanggan", "s", "%" . addcslashes($cari, "%_\\") . "%");

$mode = isset($_GET["edit"]) ? "edit" : (isset($_GET["detail"]) ? "detail" : "");
$pilih = $mode ? (baris($conn, "SELECT id_pelanggan, nama_lengkap, email, no_hp, alamat, berat_badan, tinggi_badan, rekomendasi_ukuran FROM pelanggan WHERE id_pelanggan = ?", "i", (int) $_GET[$mode])[0] ?? null) : null;

$daftarAdmin = $isSuper ? $conn->query("SELECT id_admin, username, no_hp, role FROM admin ORDER BY id_admin")->fetch_all(MYSQLI_ASSOC) : [];

function gambar($n) {
    $p = ["edit" => '<path d="M4 20l1-5L16 4l4 4L9 19z"/>',
          "lihat" => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
          "hapus" => '<path d="M4 7h16M9 7V3h6v4M6 7l1 14h10l1-14M10 11v6M14 11v6"/>'];
    return '<svg class="ikon" viewBox="0 0 24 24">' . $p[$n] . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kelola User | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css">
  <style>
    .kepala h1 { color:#F54660; } .kepala p { color:#EA7888; }
    .isi { display:flex; flex-wrap:wrap; align-items:flex-start; gap:22px; }
    .kotak { background:#fff; border:1px solid var(--garis); border-radius:20px; padding:18px 24px; }
    .kotak h3 { font:600 18px "Poppins",sans-serif; margin-bottom:14px; }
    .akun-admin { width:290px; text-align:center; } .akun-admin h3 { text-align:left; }
    .data { flex:1; min-width:0; flex-basis:520px; }
    .foto-admin { width:110px; height:110px; margin:0 auto 14px; border-radius:50%; background:#FFDBEA; display:grid; place-items:center; }
    .foto-admin .ikon { width:60px; height:60px; }
    .aktif-badge { display:inline-block; margin:6px 0 14px; padding:3px 18px; border-radius:15px; background:#AFF4BE; color:#07842a; font-size:12px; }
    .akun-admin dl { border-top:1px solid var(--garis); padding-top:14px; gap:10px; text-align:left; font-size:15px; }
    .akun-admin dd::before { content:none; }
    .dua-tombol { display:flex; justify-content:space-between; margin-top:28px; }
    .btn { display:inline-flex; align-items:center; gap:8px; padding:8px 16px; border:0; border-radius:15px; background:var(--pink); color:#fff; font:inherit; cursor:pointer; }
    input { width:100%; padding:8px 14px; font:inherit; color:#333; border:1px solid var(--garis); border-radius:12px; }
    .cari { max-width:400px; margin-bottom:20px; }
    .gulir { overflow-x:auto; border:1px solid #F7B4D1; border-radius:20px; }
    table { width:100%; border-collapse:collapse; color:#000; font-size:13px; }
    th { background:#FDBCD2; color:#fff; font-size:15px; font-weight:500; }
    th, td { padding:12px 10px; border:1px solid #F9C6DC; text-align:left; }
    .aksi { display:flex; gap:10px; white-space:nowrap; color:var(--pink); }
    .aksi button { background:none; border:0; color:inherit; cursor:pointer; }
    .aksi .ikon circle, .btn .ikon circle { stroke:currentColor; }
    .form-edit { display:grid; gap:10px; margin-bottom:20px; color:#666; }
    .pesan { padding:10px 16px; border-radius:10px; background:#fff; border:1px solid var(--garis); color:#932E2E; }
    .kartu-admin { display:flex; gap:12px; text-align:left; border:1px solid #F397BF; border-radius:20px; padding:16px 12px; margin-bottom:14px; color:#4A4949; font-size:13px; }
    .kartu-admin .bulat { width:60px; height:60px; align-self:center; }
    .kartu-admin .aksi { margin-top:10px; }
    .kartu-admin .btn { padding:2px 10px; color:#fff; }
  </style>
</head>
<body>
<?php include __DIR__ . "/sidebar.php"; ?>

<main>
  <header>
    <div class="kepala"><h1>Kelola User</h1><p>Atur akun admin dan data pelanggan</p></div>
    <a class="akun" href="profil.php"><b class="avatar">A</b><div><?= e($admin["username"]) ?><small><?= $isSuper ? "Super Admin" : "Administrator" ?></small></div></a>
  </header>
  <?php if ($pesan): ?><p class="pesan" role="status"><?= e($pesan) ?></p><?php endif ?>

  <div class="isi">
    <?php if ($isSuper): ?>
    <section class="kotak akun-admin">
      <h3>User Admin</h3>
      <?php foreach ($daftarAdmin as $a): $ida = (int) $a["id_admin"]; ?>
        <article class="kartu-admin">
          <div class="bulat"><?= ikon("user") ?></div>
          <div>
            <p>Id : <b><?= sprintf("FMR%03d", $ida) ?></b></p>
            <p>Username : <?= e($a["username"]) ?></p>
            <?php if ((int) ($_GET["akun"] ?? 0) === $ida): ?>
              <p>No. HP : <?= e($a["no_hp"]) ?></p>
              <p>Role : <?= e($a["role"]) ?></p>
            <?php endif ?>
            <div class="aksi">
              <a class="btn" href="?akun=<?= $ida ?>" title="Detail"><?= gambar("lihat") ?></a>
              <?php if ($ida !== (int) $admin["id_admin"]): ?>
                <form method="post" onsubmit="return confirm('Hapus admin ini?')">
                  <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
                  <input type="hidden" name="id" value="<?= $ida ?>">
                  <button class="btn" name="aksi" value="hapus_admin" title="Hapus"><?= gambar("hapus") ?></button>
                </form>
              <?php endif ?>
            </div>
          </div>
        </article>
      <?php endforeach ?>
    </section>
    <?php else: ?>
    <section class="kotak akun-admin">
      <h3>Akun Admin</h3>
      <div class="foto-admin"><?= ikon("user") ?></div>
      <strong><?= e(ucfirst($admin["role"])) ?></strong><br>
      <span class="aktif-badge">● Aktif</span>
      <dl>
        <dt>Id Admin</dt><dd><?= sprintf("FMR%03d", $admin["id_admin"]) ?></dd>
        <dt>Username</dt><dd><?= e($admin["username"]) ?></dd>
        <dt>Password</dt><dd>••••••••</dd>
      </dl>
      <div class="dua-tombol">
        <a class="btn" href="profil.php"><?= gambar("edit") ?>Edit</a>
        <a class="btn" href="profil.php"><?= gambar("lihat") ?>Detail</a>
      </div>
    </section>

    <?php endif ?>

    <section class="kotak data">
      <h3><?= $isSuper ? "User Pelanggan" : "Data Pelanggan" ?></h3>

      <?php if ($pilih && $mode === "edit"): ?>
        <form class="form-edit" method="post">
          <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
          <input type="hidden" name="id" value="<?= (int) $pilih["id_pelanggan"] ?>">
          <label>Nama<input name="nama_lengkap" maxlength="100" value="<?= e($pilih["nama_lengkap"]) ?>" required></label>
          <label>Email<input type="email" name="email" maxlength="50" value="<?= e($pilih["email"]) ?>" required></label>
          <label>No. HP<input name="no_hp" maxlength="15" value="<?= e($pilih["no_hp"]) ?>" required></label>
          <label>Alamat<input name="alamat" maxlength="150" value="<?= e($pilih["alamat"]) ?>"></label>
          <div><button class="btn">Simpan</button> <a href="kelola_user.php">Batal</a></div>
        </form>
      <?php elseif ($pilih): ?>
        <div class="form-edit">
          <?php foreach (["Nama" => "nama_lengkap", "Email" => "email", "No. HP" => "no_hp", "Alamat" => "alamat",
                          "Berat badan (kg)" => "berat_badan", "Tinggi badan (cm)" => "tinggi_badan", "Ukuran" => "rekomendasi_ukuran"] as $label => $kolom): ?>
            <div><?= $label ?>: <b><?= e($pilih[$kolom] ?? "-") ?></b></div>
          <?php endforeach ?>
          <a href="kelola_user.php">Tutup</a>
        </div>
      <?php endif ?>

      <form class="cari" method="get"><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama pelanggan"></form>
      <div class="gulir">
        <table>
          <tr><th>Id</th><th>Nama Pelanggan</th><th>Email</th><th>No Hp</th><th>Action</th></tr>
          <?php foreach ($pelanggan as $p): $id = (int) $p["id_pelanggan"]; ?>
            <tr>
              <td><?= sprintf("A%03d", $id) ?></td>
              <td><?= e($p["nama_lengkap"]) ?></td>
              <td><?= e($p["email"]) ?></td>
              <td><?= e($p["no_hp"]) ?></td>
              <td><div class="aksi">
                <a href="?edit=<?= $id ?>" title="Edit"><?= gambar("edit") ?></a>
                <a href="?detail=<?= $id ?>" title="Detail"><?= gambar("lihat") ?></a>
                <form method="post" onsubmit="return confirm('Hapus pelanggan ini?')">
                  <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <button name="aksi" value="hapus" title="Hapus"><?= gambar("hapus") ?></button>
                </form>
              </div></td>
            </tr>
          <?php endforeach ?>
          <?php if (!$pelanggan): ?><tr><td colspan="5">Pelanggan tidak ditemukan.</td></tr><?php endif ?>
        </table>
      </div>
    </section>
  </div>
</main>
</body>
</html> 
