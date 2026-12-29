<?php
$halaman = basename($_SERVER['PHP_SELF'] ?? '');
?>

<!-- GOOGLE FONTS -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400;1,700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- BOOTSTRAP 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
.famira-navbar,
.famira-navbar * {
    box-sizing: border-box;
}

.famira-navbar {
    position: sticky;
    top: 0;
    z-index: 100;
}

/* TOPBAR */
.famira-topbar {
    min-height: 41px;
    background: #914d70;
    color: #fff;
    font-family: 'Poppins', sans-serif !important;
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
    font-family: 'Poppins', sans-serif !important;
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

.famira-social i {
    font-size: 14px;
}

/* HEADER */
.famira-header {
    position: relative;
    z-index: 1;
    background: #fff2f2;
    border-bottom: 1px solid #ffcaca;
    box-shadow: 0 4px 4px #F1CFD4;
    font-family: 'Poppins', sans-serif !important;
}

.famira-header .container-fluid {
    min-height: 89px;
    padding-left: 47px;
    padding-right: 47px;
}

/* LOGO - SAMA DENGAN HEADER SUDAH LOGIN */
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
    line-height: 1.2;
}

.famira-logo:hover,
.famira-logo:focus {
    color: #a52e3e;
}

/* MENU */
.famira-menu {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 4px 40px 4px 38px;
    border: 1px solid #d99a9a;
    border-radius: 30px;
    font-family: 'Poppins', sans-serif !important;
}

.famira-menu .nav-link {
    font-family: 'Poppins', sans-serif !important;
    font-weight: 400;
    text-decoration: none;
    color: #4F3B14;
    font-size: 20px;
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

/* LOGIN */
.famira-login {
    background: #ffb9bd;
    color: #743353;
    border-radius: 999px;
    padding: 9px 32px;
    text-decoration: none;
    font: 500 13px 'Poppins', sans-serif !important;
    min-width: 96px;
    text-align: center;
    transition: .2s;
}

.famira-login:hover {
    background: #f5a5ad;
    color: #743353;
}

/* TOGGLER */
.famira-toggler {
    border: 1px solid #d99a9a !important;
    border-radius: 8px;
    padding: 6px 9px;
    box-shadow: none !important;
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

    <!-- TOPBAR -->
    <div class="famira-topbar">
        <div class="famira-topbar-left">
            <span><i class="fa-solid fa-gift"></i></span>
            <span>Free Konsultasi dan styling untuk semua penyewaan</span>
        </div>

        <div class="famira-topbar-right">
            <a href="kontak.php">Bantuan</a>

            <div class="famira-social">

                <a href="https://www.tiktok.com/@famira_tech"
                   target="_blank" rel="noopener noreferrer"
                   aria-label="TikTok">
                    <i class="fa-brands fa-tiktok"></i>
                </a>

                <a href="https://www.instagram.com/famira_tech/"
                   target="_blank" rel="noopener noreferrer"
                   aria-label="Instagram">
                    <i class="fa-brands fa-instagram"></i>
                </a>

                <a href="https://www.youtube.com/@FAMIRA-tech"
                   target="_blank" rel="noopener noreferrer"
                   aria-label="YouTube">
                    <i class="fa-brands fa-youtube"></i>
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

                    <a href="login.php" class="famira-login">
                        Login
                    </a>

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

                        <li class="nav-item">
                            <a href="ukuran.php"
                               class="nav-link <?= $halaman === 'ukuran.php' ? 'active' : '' ?>">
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

<!-- BOOTSTRAP 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>