<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['id_pelanggan'])) {
    header('Location: ../famira/login.php');
    exit;
}

$idPelanggan = (int) $_SESSION['id_pelanggan'];

$pesanError = '';

function editProfilEsc($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$stmt = $conn->prepare("
    SELECT id_pelanggan, nama_lengkap, email, no_hp, alamat
    FROM pelanggan
    WHERE id_pelanggan = ?
    LIMIT 1
");
$stmt->bind_param("i", $idPelanggan);
$stmt->execute();
$pelanggan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pelanggan) {
    session_unset();
    header('Location: ../famira/login.php');
    exit;
}

if (empty($_SESSION['csrf_edit_profil'])) {
    $_SESSION['csrf_edit_profil'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_edit_profil'] ?? '';

    if (!hash_equals($_SESSION['csrf_edit_profil'], $token)) {
        $pesanError = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } else {

        $nama = trim($_POST['nama_lengkap'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $noHp = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $passwordBaru = $_POST['password_baru'] ?? '';

        if ($nama === '' || $email === '' || $noHp === '') {
            $pesanError = 'Nama, email, dan nomor handphone wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pesanError = 'Format email tidak valid.';
        } elseif (
            strlen($nama) > 100 ||
            strlen($email) > 100 ||
            strlen($noHp) > 20
        ) {
            $pesanError = 'Ada data yang melebihi batas karakter.';
        } elseif ($passwordBaru !== '' && strlen($passwordBaru) < 8) {
            $pesanError = 'Password baru minimal 8 karakter.';
        } else {

            // Pastikan email tidak dipakai pelanggan lain.
            $cek = $conn->prepare("
                SELECT id_pelanggan
                FROM pelanggan
                WHERE email = ?
                AND id_pelanggan <> ?
                LIMIT 1
            ");
            $cek->bind_param("si", $email, $idPelanggan);
            $cek->execute();

            $emailDipakai = $cek->get_result()->num_rows > 0;
            $cek->close();

            if ($emailDipakai) {
                $pesanError = 'Email tersebut sudah digunakan pelanggan lain.';
            } else {

                if ($passwordBaru !== '') {

                    $passwordHash = password_hash(
                        $passwordBaru,
                        PASSWORD_DEFAULT
                    );

                    $update = $conn->prepare("
                        UPDATE pelanggan
                        SET nama_lengkap = ?,
                            email = ?,
                            no_hp = ?,
                            alamat = ?,
                            password = ?
                        WHERE id_pelanggan = ?
                    ");

                    $update->bind_param(
                        "sssssi",
                        $nama,
                        $email,
                        $noHp,
                        $alamat,
                        $passwordHash,
                        $idPelanggan
                    );

                } else {

                    $update = $conn->prepare("
                        UPDATE pelanggan
                        SET nama_lengkap = ?,
                            email = ?,
                            no_hp = ?,
                            alamat = ?
                        WHERE id_pelanggan = ?
                    ");

                    $update->bind_param(
                        "ssssi",
                        $nama,
                        $email,
                        $noHp,
                        $alamat,
                        $idPelanggan
                    );
                }

                if ($update->execute()) {

                    $_SESSION['nama_pelanggan'] = $nama;
                    $_SESSION['nama_lengkap'] = $nama;
                    $_SESSION['email'] = $email;

                    $update->close();

                    header('Location: profil_pelanggan.php?updated=1');
                    exit;

                } else {
                    $pesanError = 'Profil gagal diperbarui: ' . $update->error;
                    $update->close();
                }
            }
        }

        // Menampilkan kembali data yang sudah diisi jika gagal.
        $pelanggan['nama_lengkap'] = $nama;
        $pelanggan['email'] = $email;
        $pelanggan['no_hp'] = $noHp;
        $pelanggan['alamat'] = $alamat;
    }
}

$activePage = 'profil';
?>

<?php include __DIR__ . '/../include_login/header.php'; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
.edit-field label i { width: 18px; margin-right: 8px; text-align: center; color: #913b52; }
.edit-page {
    min-height: 530px;
    padding: 35px 16px 45px;
    background: linear-gradient(135deg,#fff0f1 0%,#ffe0e5 55%,#ffd6dc 100%);
    font-family: 'Plus Jakarta Sans',sans-serif;
}
.edit-container {
    max-width: 650px;
    margin: auto;
}
.edit-title {
    text-align: center;
    color: #78364c;
    font-family: 'Playfair Display',serif;
    font-size: 30px;
    margin: 5px 0 28px;
}
.edit-title:before,
.edit-title:after {
    content: "";
    display: inline-block;
    width: 65px;
    height: 1px;
    background: #b77b8d;
    vertical-align: middle;
    margin: 0 15px;
}
.edit-card {
    background: rgba(255,255,255,.78);
    border: 1px solid #f3d0d8;
    border-radius: 13px;
    padding: 28px 35px;
    box-shadow: 0 5px 18px #8e496812;
}
.edit-card h3 {
    text-align: center;
    font-size: 15px;
    color: #873d56;
    font-weight: 700;
    margin: 0 0 22px;
}
.edit-avatar {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: #fff0f2;
    color: #8e354d;
    font-size: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 22px;
}
.edit-field {
    margin-bottom: 15px;
}
.edit-field label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #704251;
    margin-bottom: 7px;
}
.edit-field input,
.edit-field textarea {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #e8c4ce;
    background: #fffafa;
    border-radius: 7px;
    padding: 11px 13px;
    color: #633b49;
    font-size: 13px;
    outline: none;
}
.edit-field input:focus,
.edit-field textarea:focus {
    border-color: #98465f;
    box-shadow: 0 0 0 3px #98465f18;
}
.edit-field textarea {
    min-height: 75px;
    resize: vertical;
}
.edit-pw { position: relative; }
.edit-field .edit-pw input { padding-right: 46px; }
.edit-pw input::-ms-reveal { display: none; }
.edit-eye {
    position: absolute;
    top: 50%;
    right: 6px;
    transform: translateY(-50%);
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 50%;
    background: transparent;
    color: #913b52;
    font-size: 14px;
    cursor: pointer;
}
.edit-eye:hover { background: #fde7eb; }
.edit-eye:focus-visible { outline: 2px solid #98465f; }
.edit-help {
    font-size: 10px;
    color: #98717d;
    margin-top: 5px;
}
.edit-error {
    background: #ffe6e8;
    color: #a12d42;
    padding: 11px 13px;
    border-radius: 7px;
    margin-bottom: 17px;
    font-size: 12px;
}
.edit-submit {
    display: block;
    margin: 23px auto 0;
    border: 0;
    border-radius: 30px;
    padding: 11px 35px;
    background: #df8292;
    color: white;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
    transition: .2s;
}
.edit-submit:hover {
    background: #913b52;
}
.edit-back {
    display: block;
    text-align: center;
    margin-top: 16px;
    color: #8e4968;
    font-size: 12px;
    text-decoration: none;
}
.edit-back:hover {
    color: #713047;
}
@media(max-width:600px) {
    .edit-card {
        padding: 23px 18px;
    }
    .edit-title {
        font-size: 25px;
    }
    .edit-title:before,
    .edit-title:after {
        width: 25px;
        margin: 0 8px;
    }
}
</style>

<main class="edit-page">
    <div class="edit-container">

        <h1 class="edit-title">Edit Profil</h1>

        <section class="edit-card">
            <h3>Informasi Akun</h3>

            <div class="edit-avatar"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></div>

            <?php if ($pesanError): ?>
                <div class="edit-error">
                    <?= editProfilEsc($pesanError) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_edit_profil"
                    value="<?= editProfilEsc($_SESSION['csrf_edit_profil']) ?>"
                >

                <div class="edit-field">
                    <label><i class="fa-solid fa-user" aria-hidden="true"></i>Nama lengkap</label>
                    <input
                        type="text"
                        name="nama_lengkap"
                        maxlength="100"
                        required
                        value="<?= editProfilEsc($pelanggan['nama_lengkap']) ?>"
                    >
                </div>

                <div class="edit-field">
                    <label><i class="fa-solid fa-envelope" aria-hidden="true"></i>Email</label>
                    <input
                        type="email"
                        name="email"
                        maxlength="100"
                        required
                        value="<?= editProfilEsc($pelanggan['email']) ?>"
                    >
                </div>

                <div class="edit-field">
                    <label><i class="fa-solid fa-phone" aria-hidden="true"></i>No. Handphone</label>
                    <input
                        type="text"
                        name="no_hp"
                        maxlength="20"
                        required
                        value="<?= editProfilEsc($pelanggan['no_hp']) ?>"
                    >
                </div>

                <div class="edit-field">
                    <label><i class="fa-solid fa-location-dot" aria-hidden="true"></i>Alamat</label>
                    <textarea
                        name="alamat"
                        placeholder="Masukkan alamat lengkap"
                    ><?= editProfilEsc($pelanggan['alamat']) ?></textarea>
                </div>

                <div class="edit-field">
                    <label><i class="fa-solid fa-lock" aria-hidden="true"></i>Password baru</label>
                    <div class="edit-pw">
                        <input
                            type="password"
                            name="password_baru"
                            id="passwordBaru"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Kosongkan jika tidak ingin mengganti password"
                        >
                        <button type="button" class="edit-eye" id="lihatPassword"
                                aria-label="Tampilkan password" title="Tampilkan password">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="edit-help">
                        Isi hanya jika ingin mengganti password.
                        Minimal 8 karakter.
                    </div>
                </div>

                <button type="submit" class="edit-submit">
                    Simpan
                </button>

                <a href="profil_pelanggan.php" class="edit-back">
                    Kembali ke Profil
                </a>

            </form>
        </section>

    </div>
</main>

<script>
document.getElementById('lihatPassword').addEventListener('click', function () {
    const input = document.getElementById('passwordBaru');
    const tampil = input.type === 'password';
    input.type = tampil ? 'text' : 'password';
    this.querySelector('i').className = 'fa-solid ' + (tampil ? 'fa-eye-slash' : 'fa-eye');
    this.title = tampil ? 'Sembunyikan password' : 'Tampilkan password';
    this.setAttribute('aria-label', this.title);
});
</script>

<?php include __DIR__ . '/../include_login/footer.php'; ?>