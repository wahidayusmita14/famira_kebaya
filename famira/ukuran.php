
<?php
require_once __DIR__ . '/../config.php';
if (pelangganSudahLogin()) {
    header('Location: ../pelanggan_sdh_login/beranda.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panduan Ukuran | Famira Kebaya</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Kapakana&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<link rel="stylesheet" href="asset/ukuran.css?v=<?= (int) @filemtime(__DIR__ . '/asset/ukuran.css') ?>">
</head>

<body>

<?php
$activePage = 'ukuran';
require __DIR__ . '/includes/navbar.php';
?>

<main class="wrap">

    <section class="intro">
        <nav class="crumb" aria-label="Breadcrumb">
            Cara sewa / Panduan Ukuran
        </nav>

        <p class="intro__eyebrow">A PERFECT FIT, JUST FOR YOU</p>

        <h1 class="intro__title">Panduan Ukuran Kebaya</h1>

        <p class="intro__text">
            Temukan ukuran yang nyaman dan pas untuk menemani hari istimewamu
        </p>
    </section>

    <div class="layout">

        <!-- LANGKAH PENYEWAAN -->
        <section aria-labelledby="stepsTitle">

            <p class="steps__eyebrow">PROSES MUDAH</p>

            <h2 class="steps__title" id="stepsTitle">
                Cara Menyewa di FAMIRA
            </h2>

            <p class="steps__lead">
                Sistem penyewaan transparan tanpa khawatir ukuran tidak pas di hari spesialmu.
            </p>

            <ol class="steps" id="steps"></ol>

        </section>

        <!-- SIZE CHART -->
        <section class="chart shine reveal" aria-labelledby="chartTitle">

            <div class="chart__head">

                <div>
                    <p class="chart__eyebrow">SIZE CHART STANDAR</p>
                    <h2 class="chart__title" id="chartTitle">
                        Ukuran Kebaya
                    </h2>
                </div>

                <span class="chart__badge">
                    Toleransi Jahitan 2-3 cm
                </span>

            </div>

            <div class="table-wrap">

                <table>
                    <thead>
                        <tr>
                            <th>Ukuran</th>
                            <th>Lingkar Dada</th>
                            <th>Lingkar Pinggang</th>
                            <th>Lingkar Pinggul</th>
                            <th>Panjang Baju</th>
                        </tr>
                    </thead>

                    <tbody id="sizeBody"></tbody>
                </table>

            </div>

            <!-- KONSULTASI WHATSAPP -->
            <div class="cta shine">

                <div>
                    <p class="cta__title">
                        Bingung menentukan ukuran?
                    </p>

                    <p class="cta__text">
                        Konsultasikan lingkar badanmu dengan stylist kami sebelum booking.
                    </p>
                </div>

                <a href="https://wa.me/qr/DPPR7OMYSVNNN1"
                   class="btn-wa"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Hubungi Famira melalui WhatsApp"
                   title="Hubungi Kami melalui WhatsApp">

                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M20.52 3.48A11.8 11.8 0 0 0 12.13 0C5.58 0 .24 5.34.24 11.89c0 2.1.55 4.16 1.6 5.98L.14 24l6.29-1.65a11.9 11.9 0 0 0 5.69 1.45h.01c6.55 0 11.89-5.34 11.89-11.89 0-3.17-1.23-6.15-3.5-8.43ZM12.13 21.8a9.9 9.9 0 0 1-5.04-1.38l-.36-.21-3.73.98 1-3.64-.24-.38a9.87 9.87 0 1 1 8.37 4.63Zm5.42-7.4c-.3-.15-1.77-.87-2.05-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.95 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.88-.79-1.48-1.77-1.65-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.05 1.02-1.05 2.49s1.08 2.89 1.23 3.09c.15.2 2.12 3.24 5.13 4.54.72.31 1.28.5 1.72.64.72.23 1.38.2 1.9.12.58-.09 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.07-.13-.27-.2-.57-.35Z"/>
                    </svg>

                </a>

            </div>

        </section>

    </div>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script src="asset/ukuran.js?v=<?= (int) @filemtime(__DIR__ . '/asset/ukuran.js') ?>"></script>

</body>
</html>
