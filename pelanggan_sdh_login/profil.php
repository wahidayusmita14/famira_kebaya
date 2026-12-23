<<<<<<< HEAD
<?php require_once __DIR__ . '/guard.php';
header('Location: profil_pelanggan.php');
=======

<?php

// Memanggil koneksi database
require_once __DIR__ . '/../api/bootstrap.php';

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memastikan pelanggan sudah login
$id_pelanggan = $_SESSION['id_pelanggan'] ?? null;

if (!$id_pelanggan) {
    header('Location: login.html');
    exit;
}

// Mengambil informasi pelanggan
$stmt = $pdo->prepare("
    SELECT
        id_pelanggan,
        nama_lengkap,
        email,
        no_hp,
        alamat,
        berat_badan,
        tinggi_badan,
        rekomendasi_ukuran
    FROM pelanggan
    WHERE id_pelanggan = :id
    LIMIT 1
");

$stmt->execute(['id' => $id_pelanggan]);
$pelanggan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pelanggan) {
    session_destroy();
    header('Location: login.html');
    exit;
}

// Mengambil statistik aktivitas booking dan pembayaran
$stmtAktivitas = $pdo->prepare("
    SELECT
        COUNT(*) AS total_booking,

        COALESCE(SUM(
            COALESCE(bayar.total_dibayar, 0)
        ), 0) AS total_lunas,

        COALESCE(SUM(
            GREATEST(
                p.total_harga - COALESCE(bayar.total_dibayar, 0),
                0
            )
        ), 0) AS belum_lunas

    FROM pemesanan p

    LEFT JOIN (
        SELECT
            id_pemesanan,
            SUM(
                CASE
                    WHEN status_pembayaran = 'Lunas'
                    THEN jumlah_bayar
                    ELSE 0
                END
            ) AS total_dibayar

        FROM pembayaran
        GROUP BY id_pemesanan
    ) bayar ON bayar.id_pemesanan = p.id_pemesanan

    WHERE p.id_pelanggan = :id
");

$stmtAktivitas->execute(['id' => $id_pelanggan]);
$aktivitas = $stmtAktivitas->fetch(PDO::FETCH_ASSOC);

// Format angka rupiah
function rupiah($angka): string {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// Mengamankan tampilan teks
function aman($data): string {
    return htmlspecialchars((string)($data ?? '-'), ENT_QUOTES, 'UTF-8');
}

$totalBooking = (int)($aktivitas['total_booking'] ?? 0);
$totalLunas = (float)($aktivitas['total_lunas'] ?? 0);
$belumLunas = (float)($aktivitas['belum_lunas'] ?? 0);

?>

<?php include 'includes/header.php'; ?>

<style>
/* ==========================
   HALAMAN PROFIL FAMIRA
========================== */

.profile-page {
    min-height: 720px;
    padding: 45px 3.3% 65px;
    background: linear-gradient(
        180deg,
        #fff2f2 0%,
        #ffd1d1 51%,
        #fff2f2 100%
    );
    color: #932e2e;
    font-family: 'Poppins', sans-serif;
}

.profile-breadcrumb {
    color: #b76b6b;
    font-size: 14px;
    margin-bottom: 5px;
}

.profile-heading {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    margin: -25px 0 30px;
}

.profile-heading span {
    width: 125px;
    height: 1px;
    background: #932e2e;
}

.profile-heading h1 {
    font-family: 'Prata', serif;
    font-size: 44px;
    font-weight: 400;
    margin: 0;
}

.profile-layout {
    display: grid;
    grid-template-columns: 1.2fr 0.9fr;
    gap: 25px;
    align-items: start;
}

.profile-card {
    background: rgba(255, 242, 242, 0.9);
    border: 1px solid #f288b6;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 15px rgba(147, 46, 46, 0.03);
    transition: .3s ease;
}

.profile-card:hover {
    box-shadow: 0 8px 25px rgba(147, 46, 46, 0.09);
}

.profile-card h2 {
    font-size: 27px;
    font-weight: 600;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 13px;
}

.profile-card h2 i {
    font-size: 23px;
}

.profile-line {
    width: 270px;
    height: 1px;
    background: #b76b6b;
    margin: 10px 0 20px;
}

.profile-avatar {
    width: 190px;
    height: 190px;
    border-radius: 50%;
    background: #ffe4e4;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 15px auto 30px;
}

.profile-avatar i {
    font-size: 105px;
    color: #862c2c;
}

.profile-information {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.profile-info-row {
    display: grid;
    grid-template-columns: 55px 160px 10px 1fr;
    gap: 12px;
    align-items: center;
    font-size: 19px;
    min-height: 48px;
    overflow-wrap: anywhere;
}

.profile-icon {
    width: 48px;
    height: 48px;
    background: #ffe4e4;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

.profile-edit {
    display: flex;
    justify-content: center;
    margin-top: 28px;
}

.profile-edit a {
    background: #932e2e;
    color: white;
    text-decoration: none;
    padding: 12px 48px;
    border-radius: 18px;
    font-size: 19px;
    transition: .3s ease;
    box-shadow: 0 4px 10px rgba(147,46,46,.15);
}

.profile-edit a:hover {
    background: #742020;
    transform: translateY(-3px);
    box-shadow: 0 8px 15px rgba(147,46,46,.22);
}

/* BAGIAN KANAN */

.profile-right {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.activity-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-top: 18px;
}

.activity-box {
    min-width: 0;
    min-height: 145px;
    padding: 16px 5px;
    border-radius: 20px;
    background: #ffd9d9;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    transition: .3s ease;
}

.activity-box:hover {
    transform: translateY(-5px);
    background: #ffcaca;
}

.activity-box i {
    font-size: 40px;
    margin-bottom: 8px;
}

.activity-label {
    font-size: 13px;
    margin-bottom: 4px;
}

.activity-value {
    font-size: 17px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.profile-contact {
    padding: 20px 25px;
}

.profile-contact .profile-info-row {
    grid-template-columns: 42px 145px 10px 1fr;
    font-size: 17px;
    gap: 10px;
    align-items: start;
}

.profile-contact .profile-icon {
    width: 40px;
    height: 40px;
    font-size: 16px;
}

/* RESPONSIVE */

@media(max-width: 950px) {
    .profile-layout {
        grid-template-columns: 1fr;
    }

    .profile-card {
        width: 100%;
        box-sizing: border-box;
    }
}

@media(max-width: 600px) {
    .profile-page {
        padding: 30px 15px 45px;
    }

    .profile-heading h1 {
        font-size: 34px;
    }

    .profile-heading span {
        width: 55px;
    }

    .profile-card {
        padding: 18px;
    }

    .profile-card h2 {
        font-size: 21px;
    }

    .profile-info-row {
        grid-template-columns: 40px 105px 8px 1fr;
        gap: 7px;
        font-size: 13px;
    }

    .profile-icon {
        width: 36px;
        height: 36px;
        font-size: 14px;
    }

    .activity-grid {
        gap: 7px;
    }

    .activity-box {
        min-height: 115px;
    }

    .activity-box i {
        font-size: 30px;
    }

    .activity-value {
        font-size: 12px;
    }

    .activity-label {
        font-size: 11px;
    }

    .profile-contact .profile-info-row {
        grid-template-columns: 35px 90px 7px 1fr;
        font-size: 12px;
    }
}
</style>

<main class="profile-page">

    <div class="profile-breadcrumb">
        Profil
    </div>

    <div class="profile-heading">
        <span></span>
        <h1>Profil</h1>
        <span></span>
    </div>

    <div class="profile-layout">

        <!-- INFORMASI AKUN -->
        <section class="profile-card">

            <h2>
                <i class="fa-solid fa-user"></i>
                Informasi Akun
            </h2>

            <div class="profile-line"></div>

            <div class="profile-avatar">
                <i class="fa-solid fa-user"></i>
            </div>

            <div class="profile-information">

                <div class="profile-info-row">
                    <div class="profile-icon">
                        <i class="fa-solid fa-user"></i>
                    </div>

                    <div>Nama Lengkap</div>
                    <div>:</div>
                    <div><?= aman($pelanggan['nama_lengkap']) ?></div>
                </div>

                <div class="profile-info-row">
                    <div class="profile-icon">
                        <i class="fa-solid fa-envelope"></i>
                    </div>

                    <div>Email</div>
                    <div>:</div>
                    <div><?= aman($pelanggan['email']) ?></div>
                </div>

            </div>

            <div class="profile-edit">
                <a href="edit_profil.php">
                    Edit Profil
                </a>
            </div>

        </section>


        <!-- BAGIAN KANAN -->
        <div class="profile-right">

            <!-- RIWAYAT AKTIVITAS -->
            <section class="profile-card">

                <h2>
                    <i class="fa-solid fa-chart-line"></i>
                    Riwayat Aktivitas
                </h2>

                <div class="activity-grid">

                    <div class="activity-box">
                        <i class="fa-solid fa-circle-check"></i>

                        <div class="activity-label">
                            Lunas
                        </div>

                        <div class="activity-value">
                            <?= rupiah($totalLunas) ?>
                        </div>
                    </div>


                    <div class="activity-box">
                        <i class="fa-solid fa-clock"></i>

                        <div class="activity-label">
                            Belum lunas
                        </div>

                        <div class="activity-value">
                            <?= rupiah($belumLunas) ?>
                        </div>
                    </div>


                    <div class="activity-box">
                        <i class="fa-solid fa-clipboard-list"></i>

                        <div class="activity-label">
                            Total Booking
                        </div>

                        <div class="activity-value">
                            <?= $totalBooking ?>
                        </div>
                    </div>

                </div>

            </section>


            <!-- INFORMASI KONTAK -->
            <section class="profile-card profile-contact">

                <div class="profile-information">

                    <div class="profile-info-row">

                        <div class="profile-icon">
                            <i class="fa-solid fa-phone"></i>
                        </div>

                        <div>No. Handphone</div>
                        <div>:</div>
                        <div><?= aman($pelanggan['no_hp']) ?></div>

                    </div>


                    <div class="profile-info-row">

                        <div class="profile-icon">
                            <i class="fa-solid fa-key"></i>
                        </div>

                        <div>Password</div>
                        <div>:</div>
                        <div>********</div>

                    </div>


                    <div class="profile-info-row">

                        <div class="profile-icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>

                        <div>Alamat</div>
                        <div>:</div>
                        <div><?= aman($pelanggan['alamat']) ?></div>

                    </div>

                </div>

            </section>

        </div>

    </div>

</main>

<?php include 'includes/footer.php'; ?>
>>>>>>> c30e45beabedad5f78dfc0829d6c6bebc2670272
