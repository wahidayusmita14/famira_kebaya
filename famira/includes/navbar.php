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

<link rel="stylesheet" href="../famira/asset/navbar.css?v=<?= (int) @filemtime(__DIR__ . '/../asset/navbar.css') ?>">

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