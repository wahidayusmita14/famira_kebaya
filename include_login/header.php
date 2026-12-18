
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$namaPelanggan = $_SESSION['nama_pelanggan'] ?? 'Pelanggan';
$halaman = basename($_SERVER['PHP_SELF']);
?>

<style>
.famira-navbar,
.famira-navbar * {
    box-sizing: border-box;
}

/* ===== TOP BAR ===== */
.famira-topbar {
    height: 41px;
    background: #914d70;
    color: #fff;
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 47px;
}

.famira-topbar-left {
    display: flex;
    align-items: center;
    gap: 9px;
}

.famira-topbar-right {
    display: flex;
    align-items: center;
    gap: 20px;
}

.famira-social {
    display: flex;
    align-items: center;
    gap: 12px;
}

.famira-social a {
    width: 22px;
    height: 22px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #000;
    border-radius: 4px;
    color: #fff;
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

/* ===== HEADER ===== */
.famira-header {
    position: sticky;
    top: 0;
    z-index: 20;
    height: 89px;
    min-height: 89px;
    padding: 0 47px;
    background: #fff2f2;
    border-bottom: 1px solid #ffcaca;
    box-shadow: 0 4px 4px #F1CFD4;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    font-family: 'Poppins', sans-serif;
}

/* LOGO */
.famira-logo {
    color: #a52e3e;
    font-family: 'Carattere', cursive;
    font-size: 34px;
    font-weight: 700;
    letter-spacing: .5px;
    text-shadow: 0 4px 4px #FFB9B9;
    white-space: nowrap;
    text-decoration: none;
}

/* MENU NAVBAR */
.famira-menu {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 4px 40px 4px 38px;
    border: 1px solid #d99a9a;
    border-radius: 30px;
}

.famira-menu a {
    text-decoration: none;
    color: #4F3B14;
    font-size: 20px;
    padding: 3px 22px;
    border-radius: 30px;
    white-space: nowrap;
    transition: color .25s, background .25s, box-shadow .25s;
}

.famira-menu a:hover {
    color: #914d70;
}

.famira-menu a.active {
    background: #914d70;
    color: #fff;
    box-shadow: 0 1px 1px rgba(163,42,42,.25);
}

/* PROFILE */
.famira-profile {
    color: #743353;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
}

.famira-profile svg {
    width: 25px;
    height: 25px;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 900px) {
    .famira-header {
        padding: 0 20px;
    }

    .famira-logo {
        font-size: 28px;
    }

    .famira-menu {
        padding: 4px 10px;
        gap: 2px;
    }

    .famira-menu a {
        font-size: 14px;
        padding: 5px 10px;
    }
}

@media (max-width: 650px) {
    .famira-topbar {
        padding: 0 12px;
        font-size: 10px;
    }

    .famira-header {
        height: auto;
        min-height: 89px;
        padding: 12px;
        flex-wrap: wrap;
    }

    .famira-logo {
        font-size: 25px;
    }

    .famira-menu {
        order: 3;
        width: 100%;
        justify-content: center;
        flex-wrap: wrap;
    }

    .famira-menu a {
        font-size: 12px;
        padding: 5px 8px;
    }
}
</style>

<div class="famira-navbar">

    <!-- TOP BAR -->
    <div class="famira-topbar">

        <div class="famira-topbar-left">
            <span>🎁</span>
            <span>Free Konsultasi dan styling untuk semua penyewaan</span>
        </div>

        <div class="famira-topbar-right">

            <a href="kontak.php" style="color:white;text-decoration:none;">
                Bantuan
            </a>

            <div class="famira-social">

                <a href="https://www.instagram.com/famira_tech?jplx=MTNhb3RhOGVhaDdpdA=="
                   target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                    <svg viewBox="0 0 24 24">
                        <path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7zm5 3a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6zm5.5-3a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4z"/>
                    </svg>
                </a>

                <a href="https://www.tiktok.com/@famira_tech?is_from_webapp=1&amp;sender_device=pc"
                   target="_blank" rel="noopener noreferrer" aria-label="TikTok">
                    <svg viewBox="0 0 24 24">
                        <path d="M19.6 7.2a6.8 6.8 0 0 1-4.2-1.5v9.1a6.3 6.3 0 1 1-6.3-6.3c.4 0 .8 0 1.2.1v3.4a3 3 0 1 0 1.8 2.8V2h3.3a6.8 6.8 0 0 0 4.2 5.2z"/>
                    </svg>
                </a>

                <a href="https://www.youtube.com/@FAMIRA-tech"
                   target="_blank" rel="noopener noreferrer" aria-label="YouTube">
                    <svg viewBox="0 0 24 24">
                        <path d="M23 7a3 3 0 0 0-2.1-2.1C19 4.4 12 4.4 12 4.4s-7 0-8.9.5A3 3 0 0 0 1 7a31 31 0 0 0-.5 5 31 31 0 0 0 .5 5 3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5A3 3 0 0 0 23 17a31 31 0 0 0 .5-5 31 31 0 0 0-.5-5zM9.6 15.5v-7l6 3.5z"/>
                    </svg>
                </a>

            </div>
        </div>
    </div>

    <!-- HEADER -->
    <header class="famira-header">

        <a href="beranda.php" class="famira-logo">
            FAMIRA~KEBAYA
        </a>

        <nav class="famira-menu">

            <a href="beranda.php"
               class="<?= $halaman === 'beranda.php' ? 'active' : '' ?>">
                Beranda
            </a>

            <a href="koleksi.php"
               class="<?= $halaman === 'koleksi.php' ? 'active' : '' ?>">
                Koleksi
            </a>

            <a href="riwayat.php"
               class="<?= $halaman === 'riwayat.php' ? 'active' : '' ?>">
                Riwayat
            </a>

            <a href="cara_sewa.php"
               class="<?= $halaman === 'cara_sewa.php' ? 'active' : '' ?>">
                Cara Sewa
            </a>

            <a href="kontak.php"
               class="<?= $halaman === 'kontak.php' ? 'active' : '' ?>">
                Kontak
            </a>

        </nav>

        <a href="profil.php"
           class="famira-profile"
           title="<?= htmlspecialchars($namaPelanggan, ENT_QUOTES, 'UTF-8') ?>">

            <svg viewBox="0 0 24 24" fill="currentColor">
                <circle cx="12" cy="7" r="4"/>
                <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z"/>
            </svg>

        </a>

    </header>

</div>
