<?php
require_once __DIR__ . '/../config.php';

if (pelangganSudahLogin()) {
    header('Location: ../pelanggan_sdh_login/kontak.php');
    exit;
}
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak - Famira Kebaya</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Kapakana&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #fff;
        }

        /* =========================
           HALAMAN KONTAK
        ========================= */
        .kontak-page,
        .kontak-page * {
            box-sizing: border-box;
        }

        .kontak-page {
            --plum: #8e4968;
            --plum-dark: #753853;
            --blush-50: #fff9fa;
            --blush-100: #fcecef;
            --blush-200: #fad9e0;
            --blush-300: #f6c2cd;
            --blush-border: #ebb7c3;
            --ink: #733752;
            --ink-muted: #9d7184;

            width: 100%;
            background: #fff;
            color: var(--ink);
            font-family: 'Poppins', sans-serif;
            line-height: 1.5;
        }

        .kontak-page a {
            text-decoration: none;
            color: inherit;
        }

        .kontak-page .container {
            width: 100%;
            max-width: 1315px;
            margin: 0 auto;
            padding-left: 40px;
            padding-right: 40px;
        }

        /* BREADCRUMB */
        .kontak-page .breadcrumb-wrap {
            padding-top: 20px;
            padding-bottom: 15px;
        }

        .kontak-page .breadcrumb {
            font-size: 13px;
            color: var(--ink-muted);
            font-weight: 500;
        }

        .kontak-page .breadcrumb .sep {
            margin: 0 8px;
        }

        .kontak-page .breadcrumb .current {
            color: var(--plum);
            font-weight: 700;
        }

        /* MAIN */
        .kontak-page .main-content {
            padding-top: 10px;
            padding-bottom: 65px;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        /* KARTU KONTAK */
        .kontak-page .floral-card {
            background-color: var(--blush-100);
            background-image: url("data:image/svg+xml,%3Csvg width='200' height='200' viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23D896A9' stroke-width='1.2' opacity='0.35'%3E%3Cpath d='M35 160 C38 135, 32 115, 42 92'/%3E%3Cpath d='M36 135 C25 130, 22 122, 28 118 C33 122, 35 128, 36 135 Z' fill='%23D896A9'/%3E%3Cpath d='M37 120 C48 115, 51 107, 45 103 C40 107, 38 113, 37 120 Z' fill='%23D896A9'/%3E%3Ccircle cx='42' cy='88' r='4' fill='%23D896A9'/%3E%3Ccircle cx='36' cy='84' r='3.5' fill='%23E5B0C0'/%3E%3Ccircle cx='48' cy='84' r='3.5' fill='%23E5B0C0'/%3E%3Ccircle cx='42' cy='79' r='3.5' fill='%23E5B0C0'/%3E%3C/g%3E%3C/svg%3E");
            border: 1px solid var(--blush-border);
            border-radius: 18px;
            padding: 45px;
            box-shadow: 0 3px 12px rgba(142, 73, 104, 0.06);
        }

        .kontak-page .section-heading {
            font-family: 'Cardo', serif;
            font-weight: 600;
            font-size: 30px;
            color: var(--plum);
            margin: 0 0 30px;
        }

        .kontak-page .contact-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .kontak-page .contact-item-card {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(235, 183, 195, 0.85);
            border-radius: 14px;
            padding: 23px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            transition: 0.25s;
        }

        .kontak-page .contact-item-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 22px rgba(142, 73, 104, 0.12);
            background: white;
        }

        .kontak-page .contact-item-main {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-grow: 1;
        }

        .kontak-page .contact-icon-box {
            width: 65px;
            height: 65px;
            border-radius: 14px;
            background: var(--blush-200);
            border: 1px solid var(--blush-300);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: var(--plum);
            font-size: 24px;
            transition: 0.2s;
        }

        .kontak-page .contact-item-card:hover .contact-icon-box {
            background: var(--plum);
            color: white;
        }

        .kontak-page .contact-label {
            font-size: 14px;
            color: var(--ink-muted);
            font-weight: 500;
            margin: 0;
        }

        .kontak-page .contact-value {
            font-size: 19px;
            font-weight: 700;
            color: var(--plum);
            margin: 3px 0 0;
            word-break: break-word;
        }

        .kontak-page .contact-subtext {
            font-size: 13px;
            color: #e05a75;
            font-weight: 500;
            margin: 4px 0 0;
        }

        .kontak-page .contact-address {
            font-size: 16px;
            font-weight: 700;
            color: var(--plum);
            line-height: 1.7;
            margin: 4px 0 0;
        }

        .kontak-page .contact-address span {
            font-weight: 400;
        }

        .kontak-page .contact-action-wrap {
            display: flex;
            align-items: center;
        }

        .kontak-page .btn-wa {
            padding: 11px 20px;
            border-radius: 9px;
            background: var(--plum);
            color: white;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
        }

        .kontak-page .btn-wa:hover {
            background: var(--plum-dark);
            transform: translateY(-2px);
        }

        /* EMAIL */
        .kontak-page .clipboard-details {
            position: relative;
        }

        .kontak-page .clipboard-summary {
            list-style: none;
            width: 42px;
            height: 42px;
            border-radius: 9px;
            background: rgba(142, 73, 104, 0.08);
            color: var(--plum);
            border: 1px solid rgba(142, 73, 104, 0.2);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            cursor: pointer;
            transition: 0.2s;
        }

        .kontak-page .clipboard-summary::-webkit-details-marker {
            display: none;
        }

        .kontak-page .clipboard-summary:hover,
        .kontak-page .clipboard-details[open] .clipboard-summary {
            background: var(--plum);
            color: white;
        }

        .kontak-page .clipboard-popover {
            position: absolute;
            right: 0;
            bottom: calc(100% + 10px);
            background: white;
            border: 1px solid var(--blush-border);
            border-radius: 10px;
            padding: 12px;
            box-shadow: 0 8px 20px rgba(142, 73, 104, 0.18);
            z-index: 20;
            min-width: 230px;
        }

        .kontak-page .clipboard-hint {
            display: block;
            font-size: 11px;
            color: var(--ink-muted);
            margin-bottom: 6px;
        }

        .kontak-page .clipboard-input {
            width: 100%;
            border: 1px solid var(--blush-border);
            background: var(--blush-50);
            color: var(--plum);
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            font-weight: 600;
            padding: 7px;
            border-radius: 6px;
            outline: none;
            user-select: all;
        }

        /* SOSIAL MEDIA */
        .kontak-page .sosmed-section {
            margin-top: 38px;
        }

        .kontak-page .sosmed-heading {
            font-family: 'Cardo', serif;
            font-weight: 600;
            font-size: 23px;
            color: var(--plum);
            margin: 0 0 18px;
        }

        .kontak-page .sosmed-list {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .kontak-page .sosmed-box {
            width: 55px;
            height: 55px;
            border-radius: 13px;
            background: var(--blush-200);
            border: 1px solid var(--blush-300);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }

        .kontak-page .sosmed-box:hover {
            background: var(--blush-300);
            transform: translateY(-4px);
        }

        .kontak-page .sosmed-inner-badge {
            width: 30px;
            height: 30px;
            border-radius: 7px;
            background: #000;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
        }

        /* GOOGLE MAPS */
        .kontak-page .map-section {
            position: relative;
            width: 100%;
            height: 430px;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--blush-border);
            background: #e5e3df;
            box-shadow: 0 3px 12px rgba(142, 73, 104, 0.06);
        }

        .kontak-page .map-iframe {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
        }

        .kontak-page .map-info-card {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.97);
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            border: 1px solid #e5e7eb;
            padding: 17px;
            max-width: 280px;
            z-index: 10;
        }

        .kontak-page .map-info-text {
            font-size: 13px;
            color: #374151;
            line-height: 1.6;
            font-weight: 500;
            margin: 0;
        }

        .kontak-page .map-info-actions {
            margin-top: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .kontak-page .btn-open-maps {
            flex: 1;
            text-align: center;
            background: #7ba7f7;
            color: white;
            font-size: 12px;
            font-weight: 600;
            padding: 9px 14px;
            border-radius: 999px;
            transition: 0.2s;
        }

        .kontak-page .btn-open-maps:hover {
            background: #5d91f5;
        }

        .kontak-page .btn-directions-icon {
            width: 34px;
            height: 34px;
            border-radius: 7px;
            border: 1px solid #e5e7eb;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
        }

        .kontak-page .btn-directions-icon:hover {
            background: #f3f4f6;
        }

        .kontak-page .btn-buka-gmaps {
            position: absolute;
            bottom: 20px;
            right: 20px;
            z-index: 10;
            background: white;
            color: var(--plum);
            font-weight: 700;
            font-size: 14px;
            padding: 13px 23px;
            border-radius: 999px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.12);
            border: 1px solid var(--blush-border);
            transition: 0.2s;
        }

        .kontak-page .btn-buka-gmaps:hover {
            background: var(--blush-50);
            transform: scale(1.04);
        }

        /* RESPONSIVE HALAMAN KONTAK */
        @media (max-width: 900px) {
            .kontak-page .container {
                padding-left: 25px;
                padding-right: 25px;
            }
        }

        @media (max-width: 700px) {
            .kontak-page .container {
                padding-left: 18px;
                padding-right: 18px;
            }

            .kontak-page .floral-card {
                padding: 25px 18px;
            }

            .kontak-page .section-heading {
                font-size: 25px;
            }

            .kontak-page .contact-item-card {
                padding: 17px;
                flex-direction: column;
                align-items: flex-start;
            }

            .kontak-page .contact-item-main {
                gap: 13px;
            }

            .kontak-page .contact-icon-box {
                width: 50px;
                height: 50px;
                font-size: 19px;
            }

            .kontak-page .contact-value {
                font-size: 15px;
            }

            .kontak-page .contact-address {
                font-size: 13px;
            }

            .kontak-page .contact-action-wrap {
                align-self: flex-end;
            }

            .kontak-page .map-section {
                height: 350px;
            }

            .kontak-page .map-info-card {
                max-width: 220px;
                padding: 12px;
                top: 10px;
                left: 10px;
            }

            .kontak-page .map-info-text {
                font-size: 11px;
            }

            .kontak-page .btn-buka-gmaps {
                bottom: 12px;
                right: 12px;
                font-size: 11px;
                padding: 10px 15px;
            }
        }

        @media (max-width: 420px) {
            .kontak-page .contact-item-main {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<!-- NAVBAR BELUM LOGIN -->
<?php
$activePage = 'kontak';
require __DIR__ . '/includes/navbar.php';
?>

<div class="kontak-page">

    <!-- BREADCRUMB -->
    <div class="container breadcrumb-wrap">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="beranda.php">Beranda</a>
            <span class="sep">/</span>
            <span class="current">Kontak</span>
        </nav>
    </div>

    <main id="kontak" class="container main-content">

        <section class="floral-card" aria-labelledby="heading-kontak">

            <h1 class="section-heading" id="heading-kontak">
                Informasi Kontak
            </h1>

            <div class="contact-list">

                <!-- WHATSAPP -->
                <div class="contact-item-card">
                    <a href="https://wa.me/6285700751234?text=Halo%20Admin%20Famira%20Kebaya%2C%20saya%20ingin%20bertanya%20mengenai%20sewa%20kebaya."
                       target="_blank"
                       rel="noopener noreferrer"
                       class="contact-item-main">

                        <div class="contact-icon-box">
                            <i class="fa-solid fa-phone"></i>
                        </div>

                        <div>
                            <p class="contact-label">Telepon &amp; WhatsApp Admin</p>
                            <p class="contact-value">+62 857-0075-1234</p>
                            <p class="contact-subtext">Aktif setiap hari 08.00–20.00 WIB</p>
                        </div>
                    </a>

                    <div class="contact-action-wrap">
                        <a href="https://wa.me/6285700751234?text=Halo%20Admin%20Famira%20Kebaya%2C%20saya%20ingin%20bertanya%20mengenai%20sewa%20kebaya."
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn-wa">
                            <i class="fa-brands fa-whatsapp"></i>
                            Chat WA
                        </a>
                    </div>
                </div>

                <!-- EMAIL -->
                <div class="contact-item-card">
                    <a href="mailto:famiraa213@gmail.com?subject=Tanya%20Sewa%20Kebaya%20-%20Famira%20Kebaya"
                       class="contact-item-main">

                        <div class="contact-icon-box">
                            <i class="fa-regular fa-envelope"></i>
                        </div>

                        <div>
                            <p class="contact-label">Email Resmi</p>
                            <p class="contact-value">famiraa213@gmail.com</p>
                        </div>
                    </a>

                    <div class="contact-action-wrap">
                        <details class="clipboard-details">
                            <summary class="clipboard-summary"
                                     title="Salin alamat email"
                                     aria-label="Salin alamat email">
                                <i class="fa-regular fa-clipboard"></i>
                            </summary>

                            <div class="clipboard-popover">
                                <span class="clipboard-hint">
                                    Tekan Ctrl+C untuk salin:
                                </span>

                                <input class="clipboard-input"
                                       type="text"
                                       readonly
                                       value="famiraa213@gmail.com"
                                       aria-label="Alamat email Famira Kebaya">
                            </div>
                        </details>
                    </div>
                </div>

                <!-- LOKASI -->
                <a href="https://www.google.com/maps/search/?api=1&query=Jl.+Raya+Kandeman+No.+KM.+04+Kallongkek+Kandeman+Kabupaten+Batang+Jawa+Tengah+51261"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="contact-item-card">

                    <div class="contact-item-main">
                        <div class="contact-icon-box">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>

                        <div>
                            <p class="contact-label">Lokasi Penyewaan</p>

                            <p class="contact-address">
                                Jl. Raya Kandeman No. KM. 04
                                <span>(Kallongkek), Kandeman,</span><br>
                                Kecamatan Kandeman, Kabupaten Batang, Jawa Tengah 51261
                            </p>
                        </div>
                    </div>
                </a>

            </div>

            <!-- SOSIAL MEDIA -->
            <div class="sosmed-section">
                <h2 class="sosmed-heading">Ikuti Sosmed Kami</h2>

                <div class="sosmed-list">

                    <a href="https://www.tiktok.com/@famira_tech?is_from_webapp=1&sender_device=pc"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="TikTok Famira Kebaya"
                       class="sosmed-box">
                        <span class="sosmed-inner-badge">
                            <i class="fa-brands fa-tiktok"></i>
                        </span>
                    </a>

                    <a href="https://www.instagram.com/famira_tech?jplx=MTNhb3RhOGVhaDdpdA=="
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="Instagram Famira Kebaya"
                       class="sosmed-box">
                        <span class="sosmed-inner-badge">
                            <i class="fa-brands fa-instagram"></i>
                        </span>
                    </a>

                    <a href="https://www.youtube.com/@FAMIRA-tech"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="YouTube Famira Kebaya"
                       class="sosmed-box">
                        <span class="sosmed-inner-badge">
                            <i class="fa-brands fa-youtube"></i>
                        </span>
                    </a>

                </div>
            </div>

        </section>

        <!-- GOOGLE MAPS -->
        <section class="map-section" aria-label="Peta Lokasi Famira Kebaya">

            <iframe
                title="Peta Lokasi Famira Kebaya Batang"
                src="https://maps.google.com/maps?q=Jl.%20Basuki%20Rahmat%20No.%203,%20Karanganyar,%20Batang,%20Jawa%20Tengah&t=&z=15&ie=UTF8&iwloc=&output=embed"
                class="map-iframe"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade">
            </iframe>

            <div class="map-info-card">
                <p class="map-info-text">
                    Jl. Basuki Rahmat No. 3, Kelurahan Karanganyar,
                    Kecamatan Batang, Kabupaten Batang, Jawa Tengah.
                </p>

                <div class="map-info-actions">
                    <a href="https://www.google.com/maps/search/?api=1&query=Jl.+Basuki+Rahmat+No.+3,+Karanganyar,+Batang,+Jawa+Tengah"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn-open-maps">
                        Open in Maps
                    </a>

                    <a href="https://www.google.com/maps/dir/?api=1&destination=Jl.+Basuki+Rahmat+No.+3,+Karanganyar,+Batang,+Jawa+Tengah"
                       target="_blank"
                       rel="noopener noreferrer"
                       title="Petunjuk Arah"
                       aria-label="Petunjuk Arah"
                       class="btn-directions-icon">
                        <i class="fa-solid fa-diamond-turn-right"></i>
                    </a>
                </div>
            </div>

            <a href="https://www.google.com/maps/search/?api=1&query=Jl.+Basuki+Rahmat+No.+3,+Karanganyar,+Batang,+Jawa+Tengah"
               target="_blank"
               rel="noopener noreferrer"
               class="btn-buka-gmaps">
                Buka Google Maps
            </a>

        </section>

    </main>
</div>

<!-- FOOTER BELUM LOGIN -->
<?php require __DIR__ . '/includes/footer.php'; ?>

<!-- MENYAMAKAN FONT LOGO DAN TAGLINE FOOTER -->
<style>
    .footer .logo {
        font-family: "Cardo", serif !important;
        font-style: italic;
        font-weight: 700;
        letter-spacing: .5px;
        text-shadow: 0 3px 4px #ffc6c6;
    }

    .footer .footer__tag {
        font-family: "Cardo", serif !important;
        font-style: italic;
    }
</style>

</body>
</html>