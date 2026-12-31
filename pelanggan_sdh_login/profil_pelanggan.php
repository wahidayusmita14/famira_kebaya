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

<link rel="stylesheet" href="asset/profil_pelanggan.css?v=<?= (int) @filemtime(__DIR__ . '/asset/profil_pelanggan.css') ?>">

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