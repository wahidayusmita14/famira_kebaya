<?php
require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/soft_delete.php";   // soft delete: kolom deleted_at
pastikan_kolom_soft_delete($conn);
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

$admin = baris($conn, "SELECT id_admin, username, role FROM admin WHERE username = ? AND deleted_at IS NULL", "s", $_SESSION["admin"])[0] ?? null;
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
                // SOFT DELETE: hanya diberi tanda deleted_at, barisnya tetap ada di database
                $q = $conn->prepare("UPDATE admin SET deleted_at = NOW() WHERE id_admin = ? AND deleted_at IS NULL AND REPLACE(REPLACE(LOWER(role), '_', ''), ' ', '') <> 'superadmin'");
                $q->bind_param("i", $id);
                $q->execute();
                $pesan = "Admin dihapus.";
            }
        } elseif (($_POST["aksi"] ?? "") === "hapus") {
            // SOFT DELETE: pelanggan hilang dari halaman admin, tetapi data & riwayat transaksinya tetap utuh
            $q = $conn->prepare("UPDATE pelanggan SET deleted_at = NOW() WHERE id_pelanggan = ? AND deleted_at IS NULL");
            $q->bind_param("i", $id);
            $q->execute();
            $pesan = "Pelanggan dihapus.";
        } else {
            $pesan = "Aksi tidak dikenal.";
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
$pelanggan = baris($conn, "SELECT id_pelanggan, nama_lengkap, email, no_hp, alamat, berat_badan, tinggi_badan, rekomendasi_ukuran FROM pelanggan WHERE deleted_at IS NULL AND nama_lengkap LIKE ? ORDER BY id_pelanggan", "s", "%" . addcslashes($cari, "%_\\") . "%");

$daftarAdmin = $isSuper ? $conn->query("SELECT id_admin, username, no_hp, role FROM admin WHERE deleted_at IS NULL AND REPLACE(REPLACE(LOWER(role), '_', ''), ' ', '') <> 'superadmin' ORDER BY id_admin")->fetch_all(MYSQLI_ASSOC) : [];

// 50.00 -> "50 kg"; kosong -> "-"
function angka($nilai, $satuan) {
    if ($nilai === null || $nilai === "") return "-";
    return rtrim(rtrim(number_format((float) $nilai, 2, ".", ""), "0"), ".") . " " . $satuan;
}
function ikonDetail($n) {
    $p = ["id"   => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8.5" cy="11" r="2"/><path d="M5.5 16c.7-2 5.3-2 6 0M14 10h5M14 14h4"/>',
          "mail" => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
          "hp"   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/>',
          "kunci"=> '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
          "rumah"=> '<path d="M3 11l9-8 9 8M5 10v10h14V10M10 20v-6h4v6"/>',
          "tb"   => '<circle cx="8" cy="5" r="2"/><path d="M5 21v-9l3-2 3 2v9M17 4v16M15 6l2-2 2 2M15 18l2 2 2-2"/>',
          "bb"   => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 4v6l2-1 2 1V4"/>'];
    return '<svg class="ikon" viewBox="0 0 24 24">' . $p[$n] . '</svg>';
}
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
    dialog { margin:auto; border:0; padding:0; background:#fff; color:#333; }
    dialog::backdrop { background:rgba(120,40,80,.35); }
    .dlg-kecil { width:min(420px,92vw); padding:28px 36px 32px; border-radius:20px; text-align:center; box-shadow:0 10px 40px rgba(255,85,158,.3); }
    .dlg-kecil .x { position:absolute; top:12px; right:16px; background:none; border:0; font-size:28px; line-height:1; color:#7d6a9a; cursor:pointer; }
    .dlg-kecil .lingkar { display:grid; place-items:center; width:56px; height:56px; margin:6px auto 14px; border-radius:50%; background:#FFDBEA; color:#FF559E; }
    .dlg-kecil .lingkar .ikon { width:26px; height:26px; }
    .dlg-kecil h2 { font:600 24px "Poppins",sans-serif; color:#FF4D94; }
    .dlg-kecil p { margin:8px 0 22px; color:#7d6a9a; font-size:17px; font-weight:400; }
    .dlg-kecil hr { border:0; border-top:1px solid #FBA0C7; margin-bottom:22px; }
    .dlg-kecil .pilihan { display:flex; gap:20px; }
    .dlg-kecil .pilihan button { flex:1; display:inline-flex; justify-content:center; align-items:center; gap:6px; padding:9px 0; border-radius:15px; border:1px solid #FF559E; font:500 16px "Poppins",sans-serif; cursor:pointer; }
    .dlg-kecil .batal { background:#FFE5EF; color:#FF559E; } .dlg-kecil .ya { background:#FF559E; color:#fff; }
    .dlg-kecil .ikon { stroke-width:2; } .dlg-kecil .ikon circle { stroke:currentColor; }
    .dlg-detail { width:min(680px,92vw); max-height:84vh; border-radius:16px; outline:1px solid #F7B4D1; overflow:hidden; }
    .dlg-detail[open] { display:flex; flex-direction:column; }
    .dd-kepala { flex:none; display:flex; align-items:center; justify-content:space-between; padding:12px 22px; background:#F7AAC4; color:#fff; }
    .dd-kepala strong { display:flex; align-items:center; gap:12px; font:600 18px "Poppins",sans-serif; }
    .dd-kepala .ikon { width:22px; height:22px; }
    .dd-tutup { width:32px; height:32px; border:0; border-radius:50%; background:#FF559E; color:#fff; font-size:20px; line-height:1; cursor:pointer; }
    .dd-isi { display:grid; grid-template-columns:230px 1fr; overflow-y:auto; }
    .dd-kiri { display:flex; flex-direction:column; align-items:center; gap:10px; padding:28px 16px; text-align:center; border-right:1px solid #F288B6; }
    .dd-avatar { display:grid; place-items:center; width:140px; height:140px; border-radius:50%; background:#FFDBEA; color:#FF559E; }
    .dd-avatar .ikon { width:80px; height:80px; }
    .dd-kiri h3 { font:600 17px "Poppins",sans-serif; color:#FF559E; margin:0; }
    .dd-badge { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:12px; background:#FF559E; color:#fff; font:600 14px "Poppins",sans-serif; }
    .dd-badge .ikon { width:16px; height:16px; }
    .dd-kanan { padding:14px 18px 16px; }
    .dd-baris { display:grid; grid-template-columns:130px 14px 1fr; align-items:center; gap:4px; margin-bottom:7px; padding:7px 14px; min-height:40px; border-radius:12px; background:#FEE1F1; font:500 14px "Poppins",sans-serif; word-break:break-word; }
    .dd-baris .lb { display:flex; align-items:center; gap:8px; color:#FF559E; font-weight:600; font-size:13px; }
    .dd-baris .ikon { width:20px; height:20px; flex:none; } .dd-baris .ikon circle { stroke:currentColor; }
    .dd-garis { border:0; border-top:1px solid #F288B6; margin:10px 0; }
    @media (max-width:640px) { .dd-isi { grid-template-columns:1fr; } .dd-kiri { border-right:0; padding:18px; } .dd-baris { grid-template-columns:1fr; } .dd-baris b.titik { display:none; } }
    .pesan { padding:10px 16px; border-radius:10px; background:#fff; border:1px solid var(--garis); color:#932E2E; }
    .kartu-admin { display:flex; gap:12px; text-align:left; border:1px solid #F397BF; border-radius:20px; padding:16px 12px; margin-bottom:14px; color:#4A4949; font-size:13px; }
    .kartu-admin .bulat { width:60px; height:60px; align-self:center; }
    .kartu-admin .aksi { margin-top:10px; }
    .kartu-admin .btn { padding:2px 10px; color:#fff; }
    .kartu-admin .aksi button.btn { background:var(--pink); border:0; border-radius:15px; }
    .kartu-admin .aksi .ikon { width:20px; height:20px; }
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
      <?php foreach ($daftarAdmin as $a):
        $ida = (int) $a["id_admin"];
        $roleLabel = str_replace(["_", " "], "", strtolower($a["role"])) === "superadmin" ? "Super Admin" : "Admin";
      ?>
        <article class="kartu-admin">
          <div class="bulat"><?= ikon("user") ?></div>
          <div>
            <p>Id : <b><?= sprintf("FMR%03d", $ida) ?></b></p>
            <p>Username : <?= e($a["username"]) ?></p>
            <div class="aksi">
              <button type="button" class="btn" title="Detail" aria-label="Lihat data admin <?= e($a["username"]) ?>" data-detail-admin
                data-id="<?= sprintf("FMR%03d", $ida) ?>" data-username="<?= e($a["username"]) ?>"
                data-hp="<?= e($a["no_hp"] ?: "-") ?>" data-role="<?= e($roleLabel) ?>"><?= gambar("lihat") ?></button>
              <?php if ($ida !== (int) $admin["id_admin"]): ?>
                <button type="button" class="btn" title="Hapus" aria-label="Hapus admin <?= e($a["username"]) ?>" data-hapus data-aksi="hapus_admin" data-id="<?= $ida ?>"><?= gambar("hapus") ?></button>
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
                <button type="button" title="Lihat" aria-label="Lihat data <?= e($p["nama_lengkap"]) ?>" data-detail
                  data-id="<?= sprintf("A%03d", $id) ?>" data-nama="<?= e($p["nama_lengkap"]) ?>" data-email="<?= e($p["email"]) ?>"
                  data-hp="<?= e($p["no_hp"]) ?>" data-alamat="<?= e($p["alamat"] ?: "-") ?>"
                  data-tb="<?= e(angka($p["tinggi_badan"], "cm")) ?>" data-bb="<?= e(angka($p["berat_badan"], "kg")) ?>"
                  data-ukuran="<?= e($p["rekomendasi_ukuran"] ?: "-") ?>"><?= gambar("lihat") ?></button>
                <button type="button" title="Hapus" aria-label="Hapus data <?= e($p["nama_lengkap"]) ?>" data-hapus data-aksi="hapus" data-id="<?= $id ?>"><?= gambar("hapus") ?></button>
              </div></td>
            </tr>
          <?php endforeach ?>
          <?php if (!$pelanggan): ?><tr><td colspan="5">Pelanggan tidak ditemukan.</td></tr><?php endif ?>
        </table>
      </div>
    </section>
  </div>
</main>

<!-- Pop-up Hapus Data -->
<dialog id="dlgHapus" class="dlg-kecil" aria-labelledby="judulHapus">
  <button type="button" class="x" aria-label="Tutup" data-tutup>×</button>
  <div class="lingkar"><?= gambar("hapus") ?></div>
  <h2 id="judulHapus">Hapus Data?</h2>
  <p>Apakah anda yakin ingin menghapus data ini?</p>
  <hr>
  <form method="post" class="pilihan">
    <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
    <input type="hidden" name="id" id="hapusId">
    <input type="hidden" name="aksi" id="hapusAksi">
    <button type="button" class="batal" data-tutup>Batal</button>
    <button type="submit" class="ya"><?= gambar("hapus") ?> Hapus Data</button>
  </form>
</dialog>

<!-- Pop-up Detail Pelanggan -->
<dialog id="dlgDetail" class="dlg-detail" aria-labelledby="judulDetail">
  <div class="dd-kepala">
    <strong><?= ikon("user") ?><span id="judulDetail">Detail Pelanggan</span></strong>
    <button type="button" class="dd-tutup" aria-label="Tutup" data-tutup>×</button>
  </div>
  <div class="dd-isi">
    <div class="dd-kiri">
      <div class="dd-avatar"><?= ikon("user") ?></div>
      <h3 id="dNama"></h3>
      <span class="dd-badge"><?= ikon("user") ?>Pelanggan</span>
    </div>
    <div class="dd-kanan">
      <div class="dd-baris"><span class="lb"><?= ikonDetail("id") ?>ID</span><b class="titik">:</b><span id="dId"></span></div>
      <div class="dd-baris"><span class="lb"><?= ikonDetail("mail") ?>Email</span><b class="titik">:</b><span id="dEmail"></span></div>
      <div class="dd-baris"><span class="lb"><?= ikonDetail("hp") ?>No. Hp</span><b class="titik">:</b><span id="dHp"></span></div>
      <div class="dd-baris"><span class="lb"><?= ikonDetail("kunci") ?>Password</span><b class="titik">:</b><span>••••••••</span></div>
      <div class="dd-baris"><span class="lb"><?= ikonDetail("rumah") ?>Alamat</span><b class="titik">:</b><span id="dAlamat"></span></div>
      <hr class="dd-garis">
      <div class="dd-baris"><span class="lb"><?= ikonDetail("tb") ?>TB</span><b class="titik">:</b><span id="dTb"></span></div>
      <div class="dd-baris"><span class="lb"><?= ikonDetail("bb") ?>BB</span><b class="titik">:</b><span id="dBb"></span></div>
      <div class="dd-baris"><span class="lb"><?= ikon("baju") ?>Rekomendasi Ukuran</span><b class="titik">:</b><span id="dUkuran"></span></div>
    </div>
  </div>
</dialog>

<!-- Pop-up Detail Admin -->
<dialog id="dlgAdmin" class="dlg-detail" aria-labelledby="judulAdmin">
  <div class="dd-kepala">
    <strong><?= ikon("user") ?><span id="judulAdmin">Detail Admin</span></strong>
    <button type="button" class="dd-tutup" aria-label="Tutup" data-tutup>×</button>
  </div>
  <div class="dd-isi">
    <div class="dd-kiri">
      <div class="dd-avatar"><?= ikon("user") ?></div>
      <h3 id="aUsernameJudul"></h3>
      <span class="dd-badge"><?= ikon("user") ?><span id="aRoleBadge"></span></span>
    </div>
    <div class="dd-kanan">
      <div class="dd-baris"><span class="lb"><?= ikonDetail("id") ?>ID</span><b class="titik">:</b><span id="aId"></span></div>
      <div class="dd-baris"><span class="lb"><?= ikon("user") ?>Username</span><b class="titik">:</b><span id="aUsername"></span></div>
      <div class="dd-baris"><span class="lb"><?= ikonDetail("hp") ?>No. Hp</span><b class="titik">:</b><span id="aHp"></span></div>
      <div class="dd-baris"><span class="lb"><?= ikonDetail("kunci") ?>Password</span><b class="titik">:</b><span>••••••••</span></div>
      <div class="dd-baris"><span class="lb"><?= ikon("baju") ?>Role</span><b class="titik">:</b><span id="aRole"></span></div>
    </div>
  </div>
</dialog>

<script>
const dlgHapus = document.getElementById("dlgHapus");
const dlgDetail = document.getElementById("dlgDetail");
const dlgAdmin = document.getElementById("dlgAdmin");

// Tombol hapus: isi id dan jenis aksi, lalu tampilkan pop-up konfirmasi
document.querySelectorAll("[data-hapus]").forEach(tombol => tombol.addEventListener("click", () => {
  document.getElementById("hapusId").value = tombol.dataset.id;
  document.getElementById("hapusAksi").value = tombol.dataset.aksi;
  dlgHapus.showModal();
}));

// Tombol lihat: isi pop-up dari data pada tombol (memakai textContent agar aman)
const isi = {dId: "id", dNama: "nama", dEmail: "email", dHp: "hp", dAlamat: "alamat", dTb: "tb", dBb: "bb", dUkuran: "ukuran"};
document.querySelectorAll("[data-detail]").forEach(tombol => tombol.addEventListener("click", () => {
  for (const [elemen, kunci] of Object.entries(isi)) document.getElementById(elemen).textContent = tombol.dataset[kunci];
  dlgDetail.showModal();
}));

// Tombol lihat admin: isi pop-up dari data pada tombol (textContent agar aman)
document.querySelectorAll("[data-detail-admin]").forEach(tombol => tombol.addEventListener("click", () => {
  const d = tombol.dataset;
  document.getElementById("aId").textContent = d.id;
  document.getElementById("aUsername").textContent = d.username;
  document.getElementById("aUsernameJudul").textContent = d.username;
  document.getElementById("aHp").textContent = d.hp;
  document.getElementById("aRole").textContent = d.role;
  document.getElementById("aRoleBadge").textContent = d.role;
  dlgAdmin.showModal();
}));

// Tombol tutup, Esc, dan klik area gelap menutup pop-up
document.querySelectorAll("[data-tutup]").forEach(t => t.addEventListener("click", () => t.closest("dialog").close()));
[dlgHapus, dlgDetail, dlgAdmin].forEach(d => d.addEventListener("click", ev => { if (ev.target === d) d.close(); }));
</script>
</body>
</html>