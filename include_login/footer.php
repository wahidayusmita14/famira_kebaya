
<?php
// FOOTER FAMIRA KEBAYA
?>

<style>
.famira-footer {
    width: 100%;
    background: #914d70;
    color: #fff;
    padding: 80px 84px 70px;
    font-family: 'Poppins', sans-serif;
    box-sizing: border-box;
}

.famira-footer * {
    box-sizing: border-box;
}

.famira-footer-inner {
    max-width: 1272px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1.5fr 1fr 1.1fr 1.3fr;
    gap: 32px;
}

/* BRAND */
.famira-footer-logo {
    font-family: 'Carattere', cursive;
    font-size: 36px;
    font-weight: bold;
    color: #fff;
    white-space: nowrap;
}

.famira-footer-desc {
    margin-top: 22px;
    font-family: 'Kapakana', cursive;
    font-size: 26px;
    line-height: 1.3;
    padding-left: 40px;
    white-space: nowrap;
}

/* SOCIAL */
.famira-footer-social {
    display: flex;
    gap: 15px;
    margin: 22px 0 0 102px;
    align-items: center;
}

.famira-footer-social a {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    transition: .3s;
}

.famira-footer-social a:hover {
    transform: translateY(-3px);
}

.famira-footer-social svg {
    width: 24px;
    height: 24px;
    fill: currentColor;
}

/* JUDUL */
.famira-footer h3 {
    font-size: 23px;
    font-weight: 600;
    margin: 0 0 18px;
    color: #fff;
}

/* LIST */
.famira-footer ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.famira-footer li {
    list-style: none;
    font-size: 20px;
    font-weight: 300;
    margin-bottom: 12px;
    line-height: 1.5;
}

.famira-footer a {
    color: #fff;
    text-decoration: none;
    transition: padding-left .25s, color .25s;
}

.famira-footer li a:hover {
    padding-left: 6px;
    color: #ffd6d6;
}

/* KONTAK */
.famira-footer-contact li {
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 300;
}

.famira-footer-contact svg {
    width: 18px;
    height: 18px;
    flex: none;
}

/* RESPONSIVE */
@media(max-width: 900px) {
    .famira-footer {
        padding: 55px 30px;
    }

    .famira-footer-inner {
        grid-template-columns: repeat(2, 1fr);
        gap: 35px;
    }

    .famira-footer-desc {
        padding-left: 0;
        white-space: normal;
    }

    .famira-footer-social {
        margin-left: 0;
    }
}

@media(max-width: 500px) {
    .famira-footer-inner {
        grid-template-columns: 1fr;
        gap: 28px;
    }

    .famira-footer-logo {
        font-size: 32px;
    }

    .famira-footer-desc {
        font-size: 22px;
    }

    .famira-footer h3 {
        font-size: 20px;
    }

    .famira-footer li {
        font-size: 16px;
    }
}
</style>

<footer class="famira-footer">

    <div class="famira-footer-inner">

        <!-- BRAND -->
        <div>
            <div class="famira-footer-logo">
                FAMIRA~KEBAYA
            </div>

            <p class="famira-footer-desc">
                Rawat budaya tetap indah,<br>
                tampilkan elegansi dalam setiap langkah.
            </p>

            <div class="famira-footer-social">

                <a href="https://www.instagram.com/famira_tech?jplx=MTNhb3RhOGVhaDdpdA=="
                   target="_blank" rel="noopener noreferrer"
                   aria-label="Instagram">
                    <svg viewBox="0 0 24 24">
                        <path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7zm5 3a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/>
                    </svg>
                </a>

                <a href="https://www.tiktok.com/@famira_tech?is_from_webapp=1&amp;sender_device=pc"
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

        <!-- NAVIGASI -->
        <div>
            <h3>Navigasi</h3>
            <ul>
                <li><a href="beranda.php">Beranda</a></li>
                <li><a href="koleksi.php">Koleksi</a></li>
                <li><a href="riwayat.php">Riwayat</a></li>
                <li><a href="cara_sewa.php">Cara Sewa</a></li>
                <li><a href="kontak.php">Kontak</a></li>
            </ul>
        </div>

        <!-- LAYANAN -->
        <div>
            <h3>Layanan Kami</h3>
            <ul>
                <li>Koleksi terawat</li>
                <li>Ukuran lengkap</li>
                <li>Proses mudah</li>
                <li>Pelayanan ramah</li>
            </ul>
        </div>

        <!-- KONTAK -->
        <div class="famira-footer-contact">
            <h3>Hubungi Kami</h3>
            <ul>
                <li>
                    <span>☎</span>
                    <a href="tel:+6285700751234">+62 857-0075-1234</a>
                </li>

                <li>
                    <span>✉</span>
                    <a href="mailto:famiraa@gmail.com">famiraa@gmail.com</a>
                </li>

                <li>
                    <span>📍</span>
                    <span>Jl. Basuki Rahmat 02</span>
                </li>
            </ul>
        </div>

    </div>

</footer>
