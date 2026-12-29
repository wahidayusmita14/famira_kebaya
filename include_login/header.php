<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$namaPelanggan = $_SESSION['nama_pelanggan'] ?? 'Pelanggan';
$halaman = basename($_SERVER['PHP_SELF'] ?? '');
?>

<!-- GOOGLE FONTS -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400;1,700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
.famira-navbar,
.famira-navbar * {
    box-sizing: border-box;
}

/* HEADER STICKY */
.famira-navbar {
    position: sticky;
    top: 0;
    z-index: 100;
}

/* TOP BAR */
.famira-topbar {
    min-height: 41px;
    background: #914d70;
    color: #fff;
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 6px 47px;
}

.famira-topbar-left,
.famira-topbar-right,
.famira-social {
    display: flex;
    align-items: center;
}

.famira-topbar-left {
    gap: 9px;
}

.famira-topbar-right {
    gap: 20px;
}

.famira-social {
    gap: 12px;
}

.famira-topbar a {
    color: #fff;
    text-decoration: none;
}

.famira-social a {
    width: 22px;
    height: 22px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #000;
    border-radius: 4px;
    transition: .3s;
}

.famira-social a:hover {
    transform: translateY(-3px);
}

.famira-social svg {
    width: 18px;
    height: 18px;
    padding: 2px;
    fill: currentColor;
}

/* HEADER */
.famira-header {
    position: relative;
    z-index: 1;
    background: #fff2f2;
    border-bottom: 1px solid #ffcaca;
    box-shadow: 0 4px 4px #F1CFD4;
    font-family: 'Poppins', sans-serif;
}

.famira-header .container-fluid {
    min-height: 89px;
    padding-left: 47px;
    padding-right: 47px;
}

/* LOGO - FONT DISESUAIKAN DENGAN SCREENSHOT */
.famira-logo {
    color: #a52e3e;
    font-family: 'Cardo', serif !important;
    font-style: italic;
    font-weight: 700;
    font-size: 34px;
    letter-spacing: .5px;
    text-shadow: 0 4px 4px #FFB9B9;
    white-space: nowrap;
    text-decoration: none;
}

.famira-logo:hover,
.famira-logo:focus {
    color: #a52e3e;
}

/* NAVIGASI */
.famira-menu {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 4px 40px 4px 38px;
    border: 1px solid #d99a9a;
    border-radius: 30px;
    font-family: 'Poppins', sans-serif;
}

.famira-menu .nav-link {
    font-family: 'Poppins', sans-serif !important;
    text-decoration: none;
    color: #4F3B14;
    font-size: 20px;
    font-weight: 400;
    padding: 3px 22px;
    border-radius: 30px;
    white-space: nowrap;
    transition: color .25s, background .25s, box-shadow .25s;
}

.famira-menu .nav-link:hover {
    color: #914d70;
}

.famira-menu .nav-link.active {
    background: #914d70;
    color: #fff;
    box-shadow: 0 1px 1px rgba(163,42,42,.25);
}

/* PROFILE */
.famira-profile {
    color: #743353;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.famira-header .famira-profile,
.famira-header a.famira-profile {
    width: auto !important;
    display: inline-flex !important;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.famira-nama {
    max-width: 140px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font: 500 15px 'Poppins', sans-serif;
    color: #7a3553;
}

.famira-profile svg {
    width: 25px;
    height: 25px;
}

/* TOGGLER */
.famira-toggler {
    border: 1px solid #d99a9a !important;
    border-radius: 8px;
    padding: 6px 9px;
    box-shadow: none !important;
}

.famira-toggler .navbar-toggler-icon {
    width: 22px;
    height: 22px;
}

/* MODAL */
.modal {
    z-index: 2000 !important;
}

.modal-backdrop {
    z-index: 1990 !important;
}

/* RESPONSIVE */
@media (max-width: 991.98px) {
    .famira-header .container-fluid {
        min-height: 76px;
        padding-left: 20px;
        padding-right: 20px;
    }

    .famira-logo {
        font-size: 29px;
    }

    .famira-menu {
        width: 100%;
        margin: 12px 0 15px;
        padding: 8px;
        align-items: stretch;
        flex-direction: column;
        gap: 3px;
        border-radius: 16px;
    }

    .famira-menu .nav-link {
        font-size: 16px;
        padding: 9px 15px;
        text-align: center;
    }

    .famira-header .navbar-collapse {
        padding-bottom: 2px;
    }
}

@media (max-width: 575.98px) {
    .famira-topbar {
        padding: 7px 12px;
        font-size: 10px;
        flex-wrap: wrap;
    }

    .famira-topbar-left {
        flex: 1 1 100%;
    }

    .famira-topbar-right {
        width: 100%;
        justify-content: space-between;
        gap: 10px;
    }

    .famira-header .container-fluid {
        min-height: 70px;
        padding-left: 12px;
        padding-right: 12px;
    }

    .famira-logo {
        font-size: 25px;
    }
}
</style>

<div class="famira-navbar">

    <!-- TOP BAR -->
    <div class="famira-topbar">
        <div class="famira-topbar-left">
            <span><i class="fa-solid fa-gift" aria-hidden="true"></i></span>
            <span>Free Konsultasi dan styling untuk semua penyewaan</span>
        </div>

        <div class="famira-topbar-right">
            <a href="kontak.php">Bantuan</a>

            <div class="famira-social">

                <a href="https://www.instagram.com/famira_tech/"
                   target="_blank" rel="noopener noreferrer"
                   aria-label="Instagram">
                    <svg viewBox="0 0 24 24">
                        <path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7zm5 3a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6zm5.5-3a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4z"/>
                    </svg>
                </a>

                <a href="https://www.tiktok.com/@famira_tech"
                   target="_blank" rel="noopener noreferrer"
                   aria-label="TikTok">
                    <svg viewBox="0 0 24 24">
                        <path d="M19.6 7.2a6.8 6.8 0 0 1-4.2-1.5v9.1a6.3 6.3 0 1 1-6.3-6.3c.4 0 .8 0 1.2.1v3.4a3 3 0 1 0 1.8 2.8V2h3.3a6.8 6.8 0 0 0 4.2 5.2z"/>
                    </svg>
                </a>

                <a href="https://www.youtube.com/@FAMIRA-tech"
                   target="_blank" rel="noopener noreferrer"
                   aria-label="YouTube">
                    <svg viewBox="0 0 24 24">
                        <path d="M23 7a3 3 0 0 0-2.1-2.1C19 4.4 12 4.4 12 4.4s-7 0-8.9.5A3 3 0 0 0 1 7a31 31 0 0 0-.5 5 31 31 0 0 0 .5 5 3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5A3 3 0 0 0 23 17a31 31 0 0 0 .5-5 31 31 0 0 0-.5-5zM9.6 15.5v-7l6 3.5z"/>
                    </svg>
                </a>

            </div>
        </div>
    </div>

    <!-- NAVBAR -->
    <header class="famira-header">
        <nav class="navbar navbar-expand-lg p-0">
            <div class="container-fluid">

                <a href="beranda.php" class="famira-logo">
                    FAMIRA~KEBAYA
                </a>

                <div class="d-flex align-items-center gap-3 order-lg-3">

                    <!-- IKON PROFIL -->
                    <?php if (pelangganSudahLogin()): ?>
                        <a href="profil_pelanggan.php"
                           class="famira-profile"
                           title="<?= htmlspecialchars($namaPelanggan, ENT_QUOTES, 'UTF-8') ?>"
                           aria-label="Profil pelanggan">
                            <svg viewBox="0 0 24 24" fill="currentColor">
                                <circle cx="12" cy="7" r="4"/>
                                <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z"/>
                            </svg>
                            <span class="famira-nama"><?= htmlspecialchars($namaPelanggan, ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    <?php else: ?>
                        <a href="login.php" style="background:#8f4f6f;color:#fff;border-radius:999px;padding:9px 26px;text-decoration:none;font:600 15px Poppins,sans-serif">
                            Login
                        </a>
                    <?php endif; ?>

                    <button class="navbar-toggler famira-toggler"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#famiraNavbarMenu"
                            aria-controls="famiraNavbarMenu"
                            aria-expanded="false"
                            aria-label="Buka atau tutup menu navigasi">
                        <span class="navbar-toggler-icon"></span>
                    </button>

                </div>

                <div class="collapse navbar-collapse justify-content-center order-lg-2"
                     id="famiraNavbarMenu">

                    <ul class="navbar-nav famira-menu">

                        <li class="nav-item">
                            <a href="beranda.php"
                               class="nav-link <?= $halaman === 'beranda.php' ? 'active' : '' ?>">
                                Beranda
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="koleksi.php"
                               class="nav-link <?= $halaman === 'koleksi.php' ? 'active' : '' ?>">
                                Koleksi
                            </a>
                        </li>

                        <?php if (pelangganSudahLogin()): ?>
                            <li class="nav-item">
                                <a href="riwayat.php"
                                   class="nav-link <?= $halaman === 'riwayat.php' ? 'active' : '' ?>">
                                    Riwayat
                                </a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item">
                            <a href="<?= pelangganSudahLogin() ? 'cara_sewa.php' : 'ukuran.php' ?>"
                               class="nav-link <?= $halaman === 'cara_sewa.php' ? 'active' : '' ?>">
                                Cara Sewa
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="kontak.php"
                               class="nav-link <?= $halaman === 'kontak.php' ? 'active' : '' ?>">
                                Kontak
                            </a>
                        </li>

                    </ul>
                </div>

            </div>
        </nav>
    </header>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>