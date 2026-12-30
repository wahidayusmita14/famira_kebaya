<?php
require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/soft_delete.php";

pastikan_kolom_soft_delete($conn);

header("Cache-Control: no-store");

if (empty($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION["token"])) {
    $_SESSION["token"] = bin2hex(random_bytes(32));
}

function e($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function baris($conn, $sql, $tipe, ...$nilai) {
    $q = $conn->prepare($sql);

    if ($tipe !== "") {
        $q->bind_param($tipe, ...$nilai);
    }

    $q->execute();

    return $q->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* ===== DATA ADMIN LOGIN ===== */

$admin = baris(
    $conn,
    "SELECT id_admin, username, role
     FROM admin
     WHERE username = ? AND deleted_at IS NULL",
    "s",
    $_SESSION["admin"]
)[0] ?? null;

if (!$admin) {
    header("Location: logout.php");
    exit;
}

$isSuper = str_replace(
    ["_", " "],
    "",
    strtolower($admin["role"])
) === "superadmin";

/* ===== KONFIRMASI PASSWORD (tombol mata) ===== */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "cek_password") {

    header("Content-Type: application/json");

    if (!hash_equals($_SESSION["token"], $_POST["token"] ?? "")) {
        echo json_encode(["ok" => false, "pesan" => "Sesi tidak valid. Muat ulang halaman."]);
        exit;
    }

    $input  = (string) ($_POST["password"] ?? "");
    $simpan = (string) (baris(
        $conn,
        "SELECT password FROM admin WHERE id_admin = ? AND deleted_at IS NULL",
        "i",
        $admin["id_admin"]
    )[0]["password"] ?? "");

    // Mendukung password_hash, md5, atau teks biasa
    if (password_get_info($simpan)["algo"]) {
        $cocok = password_verify($input, $simpan);
    } elseif (preg_match('/^[a-f0-9]{32}$/i', $simpan)) {
        $cocok = hash_equals(strtolower($simpan), md5($input));
    } else {
        $cocok = $simpan !== "" && hash_equals($simpan, $input);
    }

    echo json_encode(["ok" => $cocok, "pesan" => $cocok ? "" : "Password salah."]);
    exit;
}

/* ===== SIMPAN & HAPUS DATA ===== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = (int) ($_POST["id"] ?? 0);
    $pesan = "";

    try {

        if (!hash_equals(
            $_SESSION["token"],
            $_POST["token"] ?? ""
        )) {
            $pesan = "Sesi form tidak valid. Coba lagi.";

        } elseif (($_POST["aksi"] ?? "") === "hapus_admin") {

            if (!$isSuper) {
                $pesan = "Hanya super admin yang boleh menghapus admin.";

            } elseif ($id === (int) $admin["id_admin"]) {
                $pesan = "Akun sendiri tidak bisa dihapus.";

            } else {

                $q = $conn->prepare("
                    UPDATE admin
                    SET deleted_at = NOW()
                    WHERE id_admin = ?
                    AND deleted_at IS NULL
                    AND REPLACE(
                        REPLACE(LOWER(role), '_', ''),
                        ' ',
                        ''
                    ) <> 'superadmin'
                ");

                $q->bind_param("i", $id);
                $q->execute();

                $pesan = $q->affected_rows > 0
                    ? "Admin berhasil dihapus."
                    : "Admin tidak ditemukan atau tidak dapat dihapus.";
            }

        } elseif (($_POST["aksi"] ?? "") === "hapus") {

            $q = $conn->prepare("
                UPDATE pelanggan
                SET deleted_at = NOW()
                WHERE id_pelanggan = ?
                AND deleted_at IS NULL
            ");

            $q->bind_param("i", $id);
            $q->execute();

            $pesan = $q->affected_rows > 0
                ? "Pelanggan berhasil dihapus."
                : "Pelanggan tidak ditemukan.";

        } elseif (in_array($_POST["aksi"] ?? "", ["pulihkan_admin", "pulihkan_pelanggan"], true)) {

            // Pulihkan akun terhapus: kosongkan lagi kolom deleted_at (khusus super admin)
            if (!$isSuper) {
                $pesan = "Hanya super admin yang boleh memulihkan akun.";

            } else {
                $sql = $_POST["aksi"] === "pulihkan_admin"
                    ? "UPDATE admin SET deleted_at = NULL, role = 'admin' WHERE id_admin = ? AND deleted_at IS NOT NULL"
                    : "UPDATE pelanggan SET deleted_at = NULL WHERE id_pelanggan = ? AND deleted_at IS NOT NULL";

                $q = $conn->prepare($sql);
                $q->bind_param("i", $id);
                $q->execute();

                $pesan = $q->affected_rows > 0
                    ? "Akun berhasil dipulihkan."
                    : "Akun tidak ditemukan.";
            }

        } else {
            $pesan = "Aksi tidak dikenal.";
        }

    } catch (mysqli_sql_exception $ex) {

        error_log($ex->getMessage());

        $pesan = "Gagal memproses data. Silakan coba kembali.";
    }

    $_SESSION["pesan"] = $pesan;

    header("Location: kelola_user.php");
    exit;
}

/* ===== PESAN NOTIFIKASI ===== */

$pesan = $_SESSION["pesan"] ?? "";
unset($_SESSION["pesan"]);

/* ===== AMBIL DATA PELANGGAN ===== */

$cari = trim($_GET["q"] ?? "");

$pelanggan = baris(
    $conn,
    "SELECT *
     FROM pelanggan
     WHERE deleted_at IS NULL
     AND nama_lengkap LIKE ?
     ORDER BY id_pelanggan DESC",
    "s",
    "%" . addcslashes($cari, "%_\\") . "%"
);

/* ===== DAFTAR ADMIN ===== */

$daftarAdmin = $isSuper
    ? $conn->query("
        SELECT id_admin, username, no_hp, role
        FROM admin
        WHERE deleted_at IS NULL
        AND REPLACE(
            REPLACE(LOWER(role), '_', ''),
            ' ',
            ''
        ) <> 'superadmin'
        ORDER BY id_admin
    ")->fetch_all(MYSQLI_ASSOC)
    : [];

/* ===== UKURAN PELANGGAN ===== */

// Pakai hitungan yang sama dengan sisi pelanggan (BMI dari tinggi & berat)
function ukuranPelanggan($p) {

    $tinggi = (float) ($p["tinggi_badan"] ?? 0);
    $berat  = (float) ($p["berat_badan"] ?? 0);

    if ($tinggi <= 0 || $berat <= 0) {
        return ($p["rekomendasi_ukuran"] ?? "") ?: "-";
    }

    $bmi = $berat / (($tinggi / 100) ** 2);

    if ($bmi < 18.5) return "S";
    if ($bmi < 23)   return "M";
    if ($bmi < 27)   return "L";
    if ($bmi < 31)   return "XL";
    return "XXL";
}

/* ===== IKON DETAIL ===== */

function ikonDetail($n) {

    $p = [
        "id" => '<rect x="2" y="5" width="20" height="14" rx="2"/>
                 <circle cx="8.5" cy="11" r="2"/>
                 <path d="M5.5 16c.7-2 5.3-2 6 0M14 10h5M14 14h4"/>',

        "mail" => '<rect x="3" y="5" width="18" height="14" rx="2"/>
                   <path d="M3 7l9 6 9-6"/>',

        "hp" => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/>',

        "rumah" => '<path d="M3 11l9-8 9 8M5 10v10h14V10M10 20v-6h4v6"/>'
    ];

    return '<svg class="ikon" viewBox="0 0 24 24">'
        . ($p[$n] ?? '') .
        '</svg>';
}

/* ===== IKON TOMBOL ===== */

function gambar($n) {

    $p = [
        "lihat" => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
                    <circle cx="12" cy="12" r="3"/>',

        "info" => '<path class="isi-info" fill-rule="evenodd" d="M12 2a10 10 0 1 0 0 20a10 10 0 1 0 0-20zM12 6a1.6 1.6 0 1 0 0 3.2a1.6 1.6 0 1 0 0-3.2zM10.5 12a1.5 1.5 0 0 1 3 0v4.5a1.5 1.5 0 0 1-3 0z"/>',

        "hapus" => '<path d="M4 7h16M9 7V3h6v4M6 7l1 14h10l1-14M10 11v6M14 11v6"/>'
    ];

    return '<svg class="ikon" viewBox="0 0 24 24">'
        . ($p[$n] ?? '') .
        '</svg>';
}
?>

<!DOCTYPE html>
<html lang="id" class="pg-admin pg-dash pg-user">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Kelola User | Famira Kebaya</title>

    <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="asset/app.css?v=<?= (int) @filemtime(__DIR__ . "/asset/app.css") ?>">
</head>

<body>

<?php include __DIR__ . "/sidebar.php"; ?>

<main>

    <header>
        <div class="kepala">
            <h1>Kelola User</h1>
            <p>Atur akun admin dan data pelanggan</p>
        </div>

        <a class="akun" href="profil.php">
            <b class="avatar">A</b>

            <div>
                <?= e($admin["username"]) ?>

                <small>
                    <?= $isSuper ? "Super Admin" : "Administrator" ?>
                </small>
            </div>
        </a>
    </header>

    <?php if ($pesan): ?>
        <p class="pesan" role="status">
            <?= e($pesan) ?>
        </p>
    <?php endif; ?>

    <div class="isi">

        <?php if ($isSuper): ?>

        <section class="kotak akun-admin">

            <h3 style="display:flex; align-items:center; justify-content:space-between;">
                User Admin
                <a href="tambah_admin.php" title="Tambah admin" aria-label="Tambah admin baru"
                   style="display:grid; place-items:center; width:32px; height:32px; border-radius:50%; background:#ff559e; color:#fff; font-size:22px; line-height:1; text-decoration:none;">+</a>
            </h3>

            <?php foreach ($daftarAdmin as $a):

                $ida = (int) $a["id_admin"];

                $roleLabel = str_replace(
                    ["_", " "],
                    "",
                    strtolower($a["role"])
                ) === "superadmin"
                    ? "Super Admin"
                    : "Admin";

            ?>

                <article class="kartu-admin">

                    <div class="bulat">
                        <?= ikon("user") ?>
                    </div>

                    <div>

                        <p>
                            Id : <b><?= sprintf("FMR%03d", $ida) ?></b>
                        </p>

                        <p>
                            Username : <?= e($a["username"]) ?>
                        </p>

                        <div class="aksi">

                            <button
                                type="button"
                                class="btn"
                                title="Detail"
                                aria-label="Lihat data admin <?= e($a["username"]) ?>"
                                data-detail-admin
                                data-id="<?= sprintf("FMR%03d", $ida) ?>"
                                data-username="<?= e($a["username"]) ?>"
                                data-hp="<?= e($a["no_hp"] ?: "-") ?>"
                                data-role="<?= e($roleLabel) ?>"
                            >
                                <?= gambar("lihat") ?>
                            </button>

                            <?php if ($ida !== (int) $admin["id_admin"]): ?>

                                <button
                                    type="button"
                                    class="btn"
                                    title="Hapus"
                                    aria-label="Hapus admin <?= e($a["username"]) ?>"
                                    data-hapus
                                    data-aksi="hapus_admin"
                                    data-id="<?= $ida ?>"
                                >
                                    <?= gambar("hapus") ?>
                                </button>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

            <button type="button" class="btn" style="width:100%; margin-top:14px; justify-content:center; text-align:center" onclick="document.getElementById('popup-admin').showModal()">Admin Terhapus</button>

        </section>

        <?php else: ?>

        <section class="kotak akun-admin">

            <h3>Akun Admin</h3>

            <div class="foto-admin">
                <?= ikon("user") ?>
            </div>

            <strong><?= e(ucfirst($admin["role"])) ?></strong>

            <br>

            <span class="aktif-badge">● Aktif</span>

            <dl>

                <dt>Id Admin</dt>
                <dd><?= sprintf("FMR%03d", $admin["id_admin"]) ?></dd>

                <dt>Username</dt>
                <dd><?= e($admin["username"]) ?></dd>

                <dt>Password</dt>
                <dd class="baris-pw">
                    <span id="teksPw">••••••••</span>

                    <button type="button" id="btnMata" class="mata" aria-label="Tampilkan password" aria-pressed="false">
                        <svg class="ikon mata-tutup" viewBox="0 0 24 24">
                            <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M4 4l16 16"/>
                        </svg>
                        <svg class="ikon mata-buka" viewBox="0 0 24 24">
                            <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </dd>

            </dl>

            <div class="dua-tombol satu-tombol">

                <a class="btn" href="profil.php">
                    <?= gambar("info") ?>Detail
                </a>

            </div>

        </section>

        <?php endif; ?>

        <!-- DATA PELANGGAN -->

        <section class="kotak data">

            <div class="kepala-popup" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <h3>
                    <?= $isSuper ? "User Pelanggan" : "Data Pelanggan" ?>
                </h3>

                <?php if ($isSuper): ?>
                    <button type="button" class="btn" onclick="document.getElementById('popup-pelanggan').showModal()">Pelanggan Terhapus</button>
                <?php endif; ?>
            </div>

            <form class="cari" method="get">

                <input
                    type="search"
                    name="q"
                    value="<?= e($cari) ?>"
                    placeholder="Cari nama pelanggan"
                >

            </form>

            <div class="gulir">

                <table>

                    <tr>
                        <th>Id</th>
                        <th>Nama Pelanggan</th>
                        <th>Email</th>
                        <th>No Hp</th>
                        <th>Action</th>
                    </tr>

                    <?php foreach ($pelanggan as $p):

                        $id = (int) $p["id_pelanggan"];

                    ?>

                        <tr>

                            <td>
                                <?= sprintf("A%03d", $id) ?>
                            </td>

                            <td>
                                <?= e($p["nama_lengkap"]) ?>
                            </td>

                            <td>
                                <?= e($p["email"] ?? "-") ?>
                            </td>

                            <td>
                                <?= e($p["no_hp"] ?? "-") ?>
                            </td>

                            <td>

                                <div class="aksi">

                                    <!-- DETAIL PELANGGAN -->

                                    <button
                                        type="button"
                                        title="Lihat"
                                        aria-label="Lihat data <?= e($p["nama_lengkap"]) ?>"
                                        data-detail
                                        data-id="<?= sprintf("A%03d", $id) ?>"
                                        data-nama="<?= e($p["nama_lengkap"]) ?>"
                                        data-username="<?= e($p["username"] ?? "-") ?>"
                                        data-email="<?= e($p["email"] ?? "-") ?>"
                                        data-hp="<?= e(($p["no_hp"] ?? "") ?: "-") ?>"
                                        data-alamat="<?= e(($p["alamat"] ?? "") ?: "-") ?>"
                                        data-tb="<?= !empty($p["tinggi_badan"]) ? e($p["tinggi_badan"] . " cm") : "-" ?>"
                                        data-bb="<?= !empty($p["berat_badan"]) ? e($p["berat_badan"] . " kg") : "-" ?>"
                                        data-ukuran="<?= e(ukuranPelanggan($p)) ?>"
                                    >
                                        <?= gambar("lihat") ?>
                                    </button>

                                    <!-- HAPUS PELANGGAN -->

                                    <button
                                        type="button"
                                        title="Hapus"
                                        aria-label="Hapus data <?= e($p["nama_lengkap"]) ?>"
                                        data-hapus
                                        data-aksi="hapus"
                                        data-id="<?= $id ?>"
                                    >
                                        <?= gambar("hapus") ?>
                                    </button>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$pelanggan): ?>

                        <tr>
                            <td colspan="5">
                                Pelanggan tidak ditemukan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </table>

            </div>

        </section>

    </div>

        <?php if ($isSuper):
            // Dua popup terpisah: admin terhapus dan pelanggan terhapus
            $kelompok = [
                "admin" => ["Admin Terhapus", "FMR%03d", $conn->query("SELECT id_admin AS id, username AS nama, deleted_at
                    FROM admin WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC")->fetch_all(MYSQLI_ASSOC)],
                "pelanggan" => ["Pelanggan Terhapus", "A%03d", $conn->query("SELECT id_pelanggan AS id, nama_lengkap AS nama, deleted_at
                    FROM pelanggan WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC")->fetch_all(MYSQLI_ASSOC)],
            ];
        ?>

        <?php foreach ($kelompok as $jenis => [$judul, $formatId, $daftar]): ?>

        <dialog id="popup-<?= $jenis ?>" class="kotak data popup-terhapus" aria-labelledby="judul-<?= $jenis ?>">

            <div class="kepala-popup">
                <h3 id="judul-<?= $jenis ?>"><?= $judul ?></h3>
                <form method="dialog"><button class="tutup-popup" aria-label="Tutup">&times;</button></form>
            </div>

            <div class="gulir">
                <table>
                    <tr>
                        <th>Id</th>
                        <th>Nama</th>
                        <th>Dihapus Pada</th>
                        <th>Action</th>
                    </tr>

                    <?php foreach ($daftar as $t): ?>
                        <tr>
                            <td><?= sprintf($formatId, $t["id"]) ?></td>
                            <td><?= e($t["nama"]) ?></td>
                            <td><?= e(date("d-m-Y H:i", strtotime($t["deleted_at"]))) ?></td>
                            <td>
                                <form method="post">
                                    <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
                                    <input type="hidden" name="aksi" value="pulihkan_<?= $jenis ?>">
                                    <input type="hidden" name="id" value="<?= (int) $t["id"] ?>">
                                    <button type="submit" class="btn">Pulihkan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$daftar): ?>
                        <tr><td colspan="4">Belum ada <?= $jenis ?> yang dihapus.</td></tr>
                    <?php endif; ?>
                </table>
            </div>

        </dialog>

        <?php endforeach; ?>

        <style>
            .popup-terhapus { margin: auto; width: min(760px, calc(100% - 32px)); max-height: calc(100vh - 32px); overflow: auto; }
            .popup-terhapus::backdrop { background: rgba(90, 40, 60, .45); }
            .kepala-popup { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
            .popup-terhapus h3 { color: #ff559d; margin: 0 0 12px; }
            .tutup-popup { border: 0; background: none; color: #ff559d; font-size: 28px; line-height: 1; cursor: pointer; }
        </style>

        <script>
            // Klik area gelap di luar popup juga menutupnya (tombol Esc sudah otomatis)
            document.querySelectorAll(".popup-terhapus").forEach(function (popup) {
                popup.addEventListener("click", function (e) {
                    var k = this.getBoundingClientRect();
                    if (e.target === this && (e.clientX < k.left || e.clientX > k.right || e.clientY < k.top || e.clientY > k.bottom)) this.close();
                });
            });
        </script>

        <?php endif; ?>

</main>


<!-- POPUP HAPUS DATA -->

<dialog id="dlgHapus" class="dlg-kecil" aria-labelledby="judulHapus">

    <button type="button" class="x" aria-label="Tutup" data-tutup>
        ×
    </button>

    <div class="lingkar">
        <?= gambar("hapus") ?>
    </div>

    <h2 id="judulHapus">Hapus Data?</h2>

    <p>Apakah anda yakin ingin menghapus data ini?</p>

    <hr>

    <form method="post" class="pilihan">

        <input
            type="hidden"
            name="token"
            value="<?= e($_SESSION["token"]) ?>"
        >

        <input type="hidden" name="id" id="hapusId">

        <input type="hidden" name="aksi" id="hapusAksi">

        <button type="button" class="batal" data-tutup>
            Batal
        </button>

        <button type="submit" class="ya">
            <?= gambar("hapus") ?> Hapus Data
        </button>

    </form>

</dialog>


<!-- POPUP DETAIL PELANGGAN -->

<dialog id="dlgDetail" class="dlg-detail" aria-labelledby="judulDetail">

    <div class="dd-kepala">

        <strong>
            <?= ikon("user") ?>
            <span id="judulDetail">Detail Pelanggan</span>
        </strong>

        <button
            type="button"
            class="dd-tutup"
            aria-label="Tutup"
            data-tutup
        >
            ×
        </button>

    </div>

    <div class="dd-isi">

        <div class="dd-kiri">

            <div class="dd-avatar">
                <?= ikon("user") ?>
            </div>

            <h3 id="dNama"></h3>

            <span class="dd-badge">
                <?= ikon("user") ?>Pelanggan
            </span>

        </div>

        <div class="dd-kanan">

            <div class="dd-baris">
                <span class="lb">
                    <?= ikonDetail("id") ?>ID
                </span>

                <b class="titik">:</b>

                <span id="dId"></span>
            </div>

            <div class="dd-baris">
                <span class="lb">
                    <?= ikonDetail("mail") ?>Email
                </span>

                <b class="titik">:</b>

                <span id="dEmail"></span>
            </div>

            <div class="dd-baris">
                <span class="lb">
                    <?= ikonDetail("hp") ?>No. Hp
                </span>

                <b class="titik">:</b>

                <span id="dHp"></span>
            </div>

            <div class="dd-baris">
                <span class="lb">
                    <?= ikonDetail("rumah") ?>Alamat
                </span>

                <b class="titik">:</b>

                <span id="dAlamat"></span>
            </div>

            <hr class="dd-garis">

            <div class="dd-baris">
                <span class="lb">
                    <?= ikonDetail("id") ?>Tinggi Badan
                </span>

                <b class="titik">:</b>

                <span id="dTb"></span>
            </div>

            <div class="dd-baris">
                <span class="lb">
                    <?= ikonDetail("id") ?>Berat Badan
                </span>

                <b class="titik">:</b>

                <span id="dBb"></span>
            </div>

            <div class="dd-baris">
                <span class="lb">
                    <?= ikonDetail("id") ?>Ukuran
                </span>

                <b class="titik">:</b>

                <span id="dUkuran"></span>
            </div>

        </div>

    </div>

</dialog>


<!-- POPUP DETAIL ADMIN -->

<dialog id="dlgAdmin" class="dlg-detail" aria-labelledby="judulAdmin">

    <div class="dd-kepala">

        <strong>
            <?= ikon("user") ?>
            <span id="judulAdmin">Detail Admin</span>
        </strong>

        <button
            type="button"
            class="dd-tutup"
            aria-label="Tutup"
            data-tutup
        >
            ×
        </button>

    </div>

    <div class="dd-isi">

        <div class="dd-kiri">

            <div class="dd-avatar">
                <?= ikon("user") ?>
            </div>

            <h3 id="aUsernameJudul"></h3>

            <span class="dd-badge">
                <?= ikon("user") ?>
                <span id="aRoleBadge"></span>
            </span>

        </div>

        <div class="dd-kanan">

            <div class="dd-baris">
                <span class="lb">
                    <?= ikonDetail("id") ?>ID
                </span>

                <b class="titik">:</b>

                <span id="aId"></span>
            </div>

            <div class="dd-baris">
                <span class="lb">
                    <?= ikon("user") ?>Username
                </span>

                <b class="titik">:</b>

                <span id="aUsername"></span>
            </div>

            <div class="dd-baris">
                <span class="lb">
                    <?= ikonDetail("hp") ?>No. Hp
                </span>

                <b class="titik">:</b>

                <span id="aHp"></span>
            </div>

            <div class="dd-baris">
                <span class="lb">
                    <?= ikon("baju") ?>Role
                </span>

                <b class="titik">:</b>

                <span id="aRole"></span>
            </div>

        </div>

    </div>

</dialog>


<?php if (!$isSuper): ?>

<!-- POPUP KONFIRMASI PASSWORD -->

<dialog id="dlgPw" class="dlg-kecil" aria-labelledby="judulPw">

    <button type="button" class="x" aria-label="Tutup" data-tutup-pw>
        ×
    </button>

    <h2 id="judulPw">Konfirmasi Password</h2>

    <p>Masukkan password anda untuk menampilkannya.</p>

    <form id="formPw">

        <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
        <input type="hidden" name="aksi" value="cek_password">

        <input
            type="password"
            name="password"
            id="inputPw"
            class="input-pw"
            placeholder="Password"
            aria-label="Password"
            autocomplete="current-password"
            required
        >

        <p id="salahPw" class="salah-pw" role="alert"></p>

        <div class="pilihan">
            <button type="button" class="batal" data-tutup-pw>Batal</button>
            <button type="submit" class="ya">Konfirmasi</button>
        </div>

    </form>

</dialog>

<style>
    .isi-info { fill: currentColor !important; stroke: none !important; }
    .satu-tombol { justify-content: center; }
    #teksPw { overflow-wrap: anywhere; }
    .mata { display: inline-flex; align-items: center; vertical-align: middle; height: 1em; min-height: 0; margin: 0 0 0 18px; padding: 0; background: none; border: 0; box-shadow: none; cursor: pointer; color: #ff559e; line-height: 0; }
    .mata svg, .mata svg * { fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .mata svg { width: 24px; height: 24px; }
    .mata .mata-buka, .mata[aria-pressed="true"] .mata-tutup { display: none; }
    .mata[aria-pressed="true"] .mata-buka { display: inline; }
    .input-pw { box-sizing: border-box; width: 100%; padding: 12px 16px; border: 1px solid #f28ab8; border-radius: 12px; font: inherit; }
    .salah-pw { color: #d6284b; min-height: 1.4em; margin: 6px 0; }
</style>

<script>
(function () {
    const dlg   = document.getElementById("dlgPw");
    const form  = document.getElementById("formPw");
    const input = document.getElementById("inputPw");
    const salah = document.getElementById("salahPw");
    const mata  = document.getElementById("btnMata");
    const teks  = document.getElementById("teksPw");

    function atur(password) {
        const buka = password !== null;
        teks.textContent = buka ? password : "••••••••";
        mata.setAttribute("aria-pressed", buka);
        mata.setAttribute("aria-label", buka ? "Sembunyikan password" : "Tampilkan password");
    }

    mata.addEventListener("click", function () {
        if (mata.getAttribute("aria-pressed") === "true") {
            atur(null);
            return;
        }
        form.reset();
        salah.textContent = "";
        dlg.showModal();
        input.focus();
    });

    dlg.querySelectorAll("[data-tutup-pw]").forEach(function (b) {
        b.addEventListener("click", function () { dlg.close(); });
    });

    dlg.addEventListener("close", function () { form.reset(); });

    form.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        salah.textContent = "";
        const password = input.value;

        try {
            const res  = await fetch("kelola_user.php", { method: "POST", body: new FormData(form) });
            const data = await res.json();

            if (!data.ok) {
                salah.textContent = data.pesan;
                input.select();
                return;
            }

            atur(password);
            dlg.close();
        } catch (err) {
            salah.textContent = "Gagal memeriksa password. Coba lagi.";
        }
    });
})();
</script>

<?php endif; ?>

</body>
</html>