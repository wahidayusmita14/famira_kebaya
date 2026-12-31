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

    <link rel="stylesheet" href="asset/kontak.css?v=<?= (int) @filemtime(__DIR__ . '/asset/kontak.css') ?>">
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
                       target="_blank" rel="noopener noreferrer"
                       class="contact-item-main">

                        <div class="contact-icon-box">
                            <i class="fa-solid fa-phone"></i>
                        </div>

                        <div>
                            <p class="contact-label">Telepon &amp; WhatsApp Admin</p>
                            <p class="contact-value">+62 857-0075-4289</p>
                            <p class="contact-subtext">Aktif setiap hari 08.00–20.00 WIB</p>
                        </div>
                    </a>

                    <div class="contact-action-wrap">
                        <a href="https://wa.me/6285700751234?text=Halo%20Admin%20Famira%20Kebaya%2C%20saya%20ingin%20bertanya%20mengenai%20sewa%20kebaya."
                           target="_blank" rel="noopener noreferrer"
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
                            <p class="contact-value">famiraaa334@gmail.com</p>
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
<link rel="stylesheet" href="asset/kontak-2.css?v=<?= (int) @filemtime(__DIR__ . '/asset/kontak-2.css') ?>">

</body>
</html>