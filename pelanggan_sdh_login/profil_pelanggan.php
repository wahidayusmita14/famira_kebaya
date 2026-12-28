<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['id_pelanggan'])) {
    header('Location: ../famira/login.php');
    exit;
}

$idPelanggan = (int) $_SESSION['id_pelanggan'];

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

$_SESSION['nama_pelanggan'] = $pelanggan['nama_lengkap'];
$_SESSION['nama_lengkap'] = $pelanggan['nama_lengkap'];

function profilEsc($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$totalPesanan = 0;
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM pemesanan
    WHERE id_pelanggan = ?
");
if ($stmt) {
    $stmt->bind_param("i", $idPelanggan);
    $stmt->execute();
    $totalPesanan = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt->close();
}

$activePage = 'profil';
?>

<?php include __DIR__ . '/../include_login/header.php'; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
.profil-card h3 i, .profil-row .label i { width: 18px; margin-right: 8px; text-align: center; color: #913b52; }
.profil-page {
    min-height: 530px;
    padding: 35px 5% 55px;
    background: linear-gradient(135deg,#fff0f1 0%,#ffe0e5 55%,#ffd6dc 100%);
    font-family: 'Plus Jakarta Sans',sans-serif;
}
.profil-container {
    max-width: 1150px;
    margin: auto;
}
.profil-title {
    text-align: center;
    color: #78364c;
    font-family: 'Playfair Display',serif;
    font-size: 30px;
    margin: 5px 0 30px;
}
.profil-title:before,
.profil-title:after {
    content: "";
    display: inline-block;
    width: 65px;
    height: 1px;
    background: #b77b8d;
    vertical-align: middle;
    margin: 0 15px;
}
.profil-grid {
    display: grid;
    grid-template-columns: 1.25fr .9fr;
    gap: 22px;
}
.profil-card {
    background: rgba(255,255,255,.78);
    border: 1px solid #f3d0d8;
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 5px 18px #8e496812;
}
.profil-card h3 {
    font-size: 15px;
    color: #873d56;
    font-weight: 700;
    margin: 0 0 23px;
}
.profil-avatar {
    width: 76px;
    height: 76px;
    border-radius: 50%;
    background: #fff0f2;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #8e354d;
    font-size: 38px;
    margin: 0 auto 18px;
}
.profil-name {
    text-align: center;
    color: #753853;
    font-weight: 700;
    font-size: 19px;
}
.profil-email {
    text-align: center;
    color: #97717d;
    font-size: 13px;
    margin-top: 5px;
    overflow-wrap: anywhere;
}
.profil-info {
    margin-top: 25px;
}
.profil-row {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    padding: 11px 0;
    border-bottom: 1px solid #f3dce1;
    font-size: 13px;
    color: #6d4351;
}
.profil-row:last-child {
    border: 0;
}
.profil-row .label {
    width: 125px;
    font-weight: 600;
    flex-shrink: 0;
}
.profil-row .value {
    overflow-wrap: anywhere;
}
.profil-btn {
    display: block;
    width: max-content;
    margin: 20px auto 0;
    background: #913b52;
    color: white;
    text-decoration: none;
    border: 0;
    border-radius: 30px;
    padding: 10px 27px;
    font-size: 12px;
    font-weight: 700;
    transition: .2s;
}
.profil-btn:hover {
    background: #713047;
    color: white;
    transform: translateY(-2px);
}
.profil-stats {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 10px;
}
.profil-stat {
    background: #fff1f3;
    border: 1px solid #f3d5dc;
    border-radius: 10px;
    padding: 17px 8px;
    text-align: center;
    color: #873d56;
}
.profil-stat .number {
    font-size: 23px;
    font-weight: 800;
}
.profil-stat .caption {
    font-size: 10px;
    margin-top: 6px;
}
.profil-note {
    background: #fff7f8;
    border-radius: 9px;
    padding: 15px;
    margin-top: 18px;
    color: #865b69;
    font-size: 12px;
    line-height: 1.8;
}
.profil-alert {
    background: #e7f7eb;
    color: #28733d;
    padding: 12px;
    border-radius: 8px;
    font-size: 12px;
    margin-bottom: 18px;
    text-align: center;
}
@media(max-width:700px) {
    .profil-grid {
        grid-template-columns: 1fr;
    }
    .profil-page {
        padding: 25px 16px 40px;
    }
    .profil-title {
        font-size: 25px;
    }
    .profil-title:before,
    .profil-title:after {
        width: 25px;
        margin: 0 8px;
    }
    .profil-card {
        padding: 20px;
    }
    .profil-row .label {
        width: 110px;
    }
}
</style>

<main class="profil-page">
    <div class="profil-container">

        <h1 class="profil-title">Profil</h1>

        <?php if (isset($_GET['updated'])): ?>
            <div class="profil-alert">
                Profil berhasil diperbarui!
            </div>
        <?php endif; ?>

        <div class="profil-grid">

            <section class="profil-card">
                <h3><i class="fa-solid fa-address-card" aria-hidden="true"></i>Informasi Akun</h3>

                <div class="profil-avatar"><i class="fa-solid fa-user" aria-hidden="true"></i></div>

                <div class="profil-name">
                    <?= profilEsc($pelanggan['nama_lengkap']) ?>
                </div>

                <div class="profil-email">
                    <?= profilEsc($pelanggan['email']) ?>
                </div>

                <div class="profil-info">

                    <div class="profil-row">
                        <span class="label"><i class="fa-solid fa-user" aria-hidden="true"></i>Nama lengkap</span>
                        <span class="value">
                            : <?= profilEsc($pelanggan['nama_lengkap']) ?>
                        </span>
                    </div>

                    <div class="profil-row">
                        <span class="label"><i class="fa-solid fa-envelope" aria-hidden="true"></i>Email</span>
                        <span class="value">
                            : <?= profilEsc($pelanggan['email']) ?>
                        </span>
                    </div>

                    <div class="profil-row">
                        <span class="label"><i class="fa-solid fa-phone" aria-hidden="true"></i>No. Handphone</span>
                        <span class="value">
                            : <?= profilEsc($pelanggan['no_hp'] ?: '-') ?>
                        </span>
                    </div>

                    <div class="profil-row">
                        <span class="label"><i class="fa-solid fa-location-dot" aria-hidden="true"></i>Alamat</span>
                        <span class="value">
                            : <?= profilEsc($pelanggan['alamat'] ?: '-') ?>
                        </span>
                    </div>

                </div>

                <p style="text-align:center">Ukuran kebaya yang disarankan: <strong><?= htmlspecialchars(ukuran_saran($conn)) ?></strong></p>
                <a href="edit_profilpelanggan.php" class="profil-btn">
                    Edit Profil
                </a>
                <a href="logout.php" class="profil-btn" style="margin-top:12px">Keluar dari akun</a>
            </section>

            <section>

                <div class="profil-card">
                    <h3><i class="fa-solid fa-chart-column" aria-hidden="true"></i>Ringkasan Aktivitas</h3>

                    <div class="profil-stats">
                        <div class="profil-stat">
                            <div class="number">
                                <?= $totalPesanan ?>
                            </div>
                            <div class="caption">Total Pesanan</div>
                        </div>

                        <div class="profil-stat">
                            <div class="number">1</div>
                            <div class="caption">Akun Pelanggan</div>
                        </div>

                        <div class="profil-stat">
                            <div class="number"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></div>
                            <div class="caption">Terdaftar</div>
                        </div>
                    </div>
                </div>

                <div class="profil-card" style="margin-top:18px">
                    <h3><i class="fa-solid fa-id-card" aria-hidden="true"></i>Detail Akun</h3>

                    <div class="profil-row">
                        <span class="label">ID Pelanggan</span>
                        <span class="value">
                            : <?= profilEsc($pelanggan['id_pelanggan']) ?>
                        </span>
                    </div>

                    <div class="profil-row">
                        <span class="label">Nama</span>
                        <span class="value">
                            : <?= profilEsc($pelanggan['nama_lengkap']) ?>
                        </span>
                    </div>

                    <div class="profil-row">
                        <span class="label">Email</span>
                        <span class="value">
                            : <?= profilEsc($pelanggan['email']) ?>
                        </span>
                    </div>

                    <div class="profil-note">
                        Data profil ini hanya dapat dilihat dan diubah
                        oleh pemilik akun yang sedang login.
                    </div>
                </div>

            </section>

        </div>
    </div>
</main>

<?php include __DIR__ . '/../include_login/footer.php'; ?>