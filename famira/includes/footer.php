<style>
/* FOOTER: disamakan dengan include_login/footer.php */
.footer {
    background: var(--primary, #914d70);
    color: #fff;
    padding: 70px 64px 55px;
}

.footer,
.footer * {
    box-sizing: border-box;
}

.footer a {
    color: inherit;
    text-decoration: none;
}

.footer__inner {
    max-width: 1272px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1.5fr 1fr 1.1fr 1.3fr;
    gap: 32px;
}

.footer .logo {
    color: #fff;
    font-size: 34px;
    font-family: var(--font-serif, Georgia, serif);
    font-weight: 700;
}

.footer__tag {
    margin-top: 18px;
    font-family: var(--font-serif, Georgia, serif);
    font-style: italic;
    font-size: 16px;
    line-height: 1.5;
    padding-left: 25px;
    color: #f8e8ee;
}

.footer__social {
    display: flex;
    gap: 15px;
    margin: 20px 0 0 80px;
}

.footer__social a {
    display: grid;
    place-items: center;
    width: 25px;
    height: 25px;
    color: #fff;
    transition: transform .2s, color .2s;
}

.footer__social a:hover {
    transform: translateY(-3px);
    color: #ffd0d8;
}

.footer__social svg {
    width: 23px;
    height: 23px;
}

.footer h3 {
    font-size: 19px;
    font-weight: 600;
    margin: 0 0 16px;
    color: #fff;
}

.footer ul {
    padding: 0;
    margin: 0;
}

.footer li {
    list-style: none;
    font-size: 15px;
    font-weight: 300;
    margin-bottom: 11px;
    color: #f7eaf0;
}

.footer li a {
    transition: padding-left .25s, color .25s;
}

.footer li a:hover {
    padding-left: 6px;
    color: #ffd0d8;
}

.footer .contact li {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-weight: 300;
}

.footer .contact svg {
    width: 17px;
    height: 17px;
    flex: none;
    margin-top: 3px;
}

.footer-bottom {
    max-width: 1272px;
    margin: 30px auto 0;
    padding-top: 17px;
    border-top: 1px solid #ffffff35;
    text-align: center;
    font-size: 12px;
    color: #f2dce5;
}

@keyframes riseIn {
    from {
        opacity: 0;
        transform: translateY(18px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 1100px) {
    .footer__inner {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 720px) {
    .footer {
        padding: 48px 23px 28px;
    }

    .footer__inner {
        grid-template-columns: 1fr 1fr;
        gap: 27px 18px;
    }

    .footer .logo {
        font-size: 23px;
    }

    .footer__tag {
        font-size: 13px;
        padding-left: 5px;
    }

    .footer__social {
        margin-left: 30px;
    }

    .footer h3 {
        font-size: 15px;
    }

    .footer li {
        font-size: 12px;
    }
}

@media (max-width: 420px) {
    .footer__inner {
        grid-template-columns: 1fr;
    }

    .footer__tag {
        white-space: normal;
    }
}

@media (prefers-reduced-motion: reduce) {
    .footer *,
    .footer *::before,
    .footer *::after {
        animation-duration: .01ms !important;
        transition-duration: .01ms !important;
    }
}
</style>

<footer class="footer">
    <div class="footer__inner">

        <!-- LOGO DAN SOSIAL MEDIA -->
        <div>
            <div class="logo">FAMIRA_KEBAYA</div>

            <p class="footer__tag">
                Tradisi dalam setiap langkah,<br>
                Elegansi dalam penampilan.
            </p>

            <div class="footer__social">

                <a href="https://www.instagram.com/famira_tech?jplx=MTNhb3RhOGVhaDdpdA=="
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Instagram">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="5"/>
                        <circle cx="12" cy="12" r="4"/>
                        <circle cx="17.5" cy="6.5" r=".8"
                                fill="currentColor"/>
                    </svg>
                </a>

                <a href="https://www.tiktok.com/@famira_tech?is_from_webapp=1&amp;sender_device=pc"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="TikTok">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M14 3v11a3.5 3.5 0 1 1-3.5-3.5v-2.2A5.7 5.7 0 1 0 16.2 14V8.6a6.5 6.5 0 0 0 4 1.3V7.6A4.3 4.3 0 0 1 16.2 3z"/>
                    </svg>
                </a>

                <a href="https://wa.me/6285700751234"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="WhatsApp">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2">
                        <path d="M4 20l1.2-4A8 8 0 1 1 8 18.8z"/>
                        <path d="M9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.5-2-1-1 .8c-1-.4-2-1.4-2.4-2.4l.8-1-1-2z"
                              fill="currentColor" stroke="none"/>
                    </svg>
                </a>

            </div>
        </div>

        <!-- NAVIGASI: TETAP VERSI NON-LOGIN -->
        <div>
            <h3>Navigasi</h3>
            <ul>
                <li><a href="beranda.php">Beranda</a></li>
                <li><a href="koleksi.php">Koleksi</a></li>
                <li><a href="ukuran.php">Cara Sewa</a></li>
                <li><a href="kontak.php">Kontak</a></li>
            </ul>
        </div>

        <!-- LAYANAN KAMI: TETAP VERSI NON-LOGIN -->
        <div>
            <h3>Layanan Kami</h3>
            <ul>
                <li><a href="koleksi.php">Koleksi terawat</a></li>
                <li><a href="ukuran.php">Ukuran lengkap</a></li>
                <li><a href="ukuran.php">Proses mudah</a></li>
                <li><a href="#informasi-kontak">Pelayanan ramah</a></li>
            </ul>
        </div>

        <!-- HUBUNGI KAMI -->
        <div class="contact">
            <h3>Hubungi Kami</h3>

            <ul>
                <li>
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M6.6 3.5 9.3 3l1.6 4-1.8 1.3a11 11 0 0 0 5.6 5.6L16 12l4 1.6-.5 2.7A2.5 2.5 0 0 1 17 18.5 14.5 14.5 0 0 1 5.5 7 2.5 2.5 0 0 1 6.6 3.5z"/>
                    </svg>

                    <a href="https://wa.me/6285700751234"
                       target="_blank"
                       rel="noopener noreferrer">
                        +62 857-0075-1234
                    </a>
                </li>

                <li>
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8">
                        <rect x="2.5" y="5" width="19" height="14" rx="1.5"/>
                        <path d="m3 6 9 7 9-7"/>
                    </svg>

                    <a href="mailto:famiraaa334@gmail.com">
                        famiraa334@gmail.com
                    </a>
                </li>

                <li>
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21zm0-9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z"/>
                    </svg>

                    <a href="https://www.google.com/maps/search/?api=1&amp;query=Jl.%20Basuki%20Rahmat%20No.%202%2C%20Batang"
                       target="_blank"
                       rel="noopener noreferrer">
                        Jl. Basuki Rahmat No. 2
                    </a>
                </li>
            </ul>
        </div>

    </div>

    <div class="footer-bottom">
        © 2026 Famira Kebaya. Semua hak dilindungi.
    </div>
</footer>