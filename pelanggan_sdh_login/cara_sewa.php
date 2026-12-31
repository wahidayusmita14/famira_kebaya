
<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cara Sewa | Famira Kebaya</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Kapakana&family=Poppins:wght@300;400;500;600&display=swap"
      rel="stylesheet">

    <style>
        :root {
            --primary: #8f4f6f;
            --rose: #c48181;
            --blush: #ffc6c6;
            --soft: #fff2f2;
            --wine: #932e2e;
            --text-rose: #b76b6b;
            --font-main: "Poppins", sans-serif;
            --font-serif: "Cardo", serif;
        }

        .cara-sewa-page,
        .cara-sewa-page * {
            box-sizing: border-box;
        }

        .cara-sewa-page {
            font-family: var(--font-main);
            background: linear-gradient(180deg, #fff 2%, #fff3f3 35%);
            color: #4f3b14;
            padding-bottom: 1px;
        }

        .cara-sewa-page a {
            color: inherit;
            text-decoration: none;
        }

        .cara-sewa-page .wrap {
            max-width: 1315px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* INTRO */
        .cara-sewa-page .intro {
            text-align: center;
            padding-top: 32px;
        }

        .cara-sewa-page .crumb {
            text-align: left;
            font-size: 14px;
            color: var(--text-rose);
        }

        .cara-sewa-page .intro__eyebrow {
            margin-top: 20px;
            font-size: 14px;
            color: var(--text-rose);
        }

        .cara-sewa-page .intro__title {
            margin-top: 4px;
            font: 400 56px/1.2 "Carattere", cursive;
            color: var(--wine);
            text-shadow: 0 4px 4px #ffc6c6;
        }

        .cara-sewa-page .intro__text {
            margin-top: 10px;
            font: 400 24px/1.4 var(--font-serif);
            color: var(--primary);
        }

        /* LAYOUT */
        .cara-sewa-page .layout {
            display: grid;
            grid-template-columns: minmax(0, 499px) minmax(0, 1fr);
            gap: 44px;
            align-items: start;
            margin: 78px auto 147px;
        }

        /* ANIMASI */
        .cara-sewa-page .shine {
            position: relative;
            overflow: hidden;
            isolation: isolate;
        }

        .cara-sewa-page .shine::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 2;
            pointer-events: none;
            transform: translateX(-130%);
            background: linear-gradient(
                110deg,
                transparent 35%,
                rgba(255,196,206,.55) 48%,
                rgba(255,255,255,.85) 50%,
                rgba(255,196,206,.55) 52%,
                transparent 65%
            );
        }

        .cara-sewa-page .shine:hover::after {
            transform: translateX(130%);
            transition: transform 1.1s cubic-bezier(.3,.6,.2,1);
        }

        /* LANGKAH SEWA */
        .cara-sewa-page .steps__eyebrow {
            margin-top: 21px;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-rose);
        }

        .cara-sewa-page .steps__title {
            margin-top: 14px;
            font: 400 32px/1.2 var(--font-serif);
            color: var(--primary);
        }

        .cara-sewa-page .steps__lead {
            margin: 14px 0 20px;
            font-size: 14px;
            line-height: 1.5;
            color: var(--text-rose);
        }

        .cara-sewa-page .steps {
            list-style: none;
            display: grid;
            gap: 14px;
            padding: 0;
        }

        .cara-sewa-page .step {
            display: flex;
            gap: 20px;
            align-items: flex-start;
            padding: 12px 18px;
            min-height: 88px;
            background: #fff;
            border: 1px solid var(--blush);
            border-radius: 10px;
            transition: .35s ease;
        }

        .cara-sewa-page .step:hover {
            transform: translateY(-4px);
            border-color: #ff9fb0;
            box-shadow: 0 12px 24px rgba(255,127,146,.25);
        }

        .cara-sewa-page .step__no {
            flex: none;
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #ffe9e9;
            color: var(--wine);
            font-size: 14px;
            font-weight: 600;
            transition: .35s;
        }

        .cara-sewa-page .step:hover .step__no {
            background: var(--wine);
            color: white;
            transform: scale(1.1) rotate(-6deg);
        }

        .cara-sewa-page .step__title {
            margin-top: 1px;
            font-size: 14px;
            font-weight: 600;
            color: #900;
        }

        .cara-sewa-page .step__text {
            margin-top: 6px;
            font-size: 11px;
            line-height: 1.55;
            color: var(--rose);
        }

        /* TABEL UKURAN */
        .cara-sewa-page .chart {
            padding: 36px 15px 25px;
            background: white;
            border: 1px solid var(--blush);
            border-radius: 10px;
            transition: box-shadow .4s, transform .4s;
        }

        .cara-sewa-page .chart:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px rgba(255,127,146,.22);
        }

        .cara-sewa-page .chart__head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 0 10px;
        }

        .cara-sewa-page .chart__eyebrow {
            font-size: 12px;
            color: var(--rose);
        }

        .cara-sewa-page .chart__title {
            font: 400 24px/1.3 var(--font-serif);
            color: #900;
        }

        .cara-sewa-page .chart__badge {
            margin-top: 9px;
            padding: 10px 20px;
            background: #f1ebeb;
            border-radius: 15px;
            font-size: 11px;
            color: #575757;
            white-space: nowrap;
        }

        .cara-sewa-page .table-wrap {
            margin-top: 30px;
            overflow-x: auto;
        }

        .cara-sewa-page table {
            width: 100%;
            min-width: 640px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .cara-sewa-page th,
        .cara-sewa-page td {
            padding: 0 0 0 16px;
            text-align: left;
            font-size: 12px;
            font-weight: 500;
        }

        .cara-sewa-page th {
            height: 62px;
            color: var(--wine);
            border-bottom: 1px solid #ffb9b9;
        }

        .cara-sewa-page td {
            height: 65px;
            color: #a6a6a6;
            border-bottom: 1px solid #ffb9b9;
            transition: color .25s, background .25s;
        }

        .cara-sewa-page td:first-child {
            color: var(--wine);
        }

        .cara-sewa-page th:nth-child(1) { width: 15%; }
        .cara-sewa-page th:nth-child(2) { width: 21%; }
        .cara-sewa-page th:nth-child(3) { width: 25%; }
        .cara-sewa-page th:nth-child(4) { width: 22%; }

        .cara-sewa-page tbody tr:hover {
            background: linear-gradient(90deg,#fff0f0,#fff8f8);
        }

        .cara-sewa-page tbody tr:hover td {
            color: var(--primary);
        }

        .cara-sewa-page tbody tr:hover td:first-child {
            color: var(--wine);
            font-weight: 600;
            box-shadow: inset 3px 0 0 var(--wine);
        }

        /* CTA */
        .cara-sewa-page .cta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin: 42px 1px 0;
            padding: 13px 27px;
            min-height: 105px;
            border: 1px solid var(--blush);
            border-radius: 15px;
            background:
                radial-gradient(circle at 15% 90%,#ffdcdc 0,transparent 30%),
                radial-gradient(circle at 70% 10%,#ffe3e3 0,transparent 30%),
                var(--soft);
            transition: .35s;
        }

        .cara-sewa-page .cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(255,127,146,.22);
        }

        .cara-sewa-page .cta__title {
            font-size: 16px;
            font-weight: 500;
            color: var(--wine);
        }

        .cara-sewa-page .cta__text {
            margin-top: 8px;
            font-size: 13px;
            color: var(--primary);
        }

        /* TOMBOL WHATSAPP */
        .cara-sewa-page .btn-wa {
            position: relative;
            z-index: 3;
            flex: none;
            width: 54px;
            height: 54px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #25D366;
            border: 1px solid #20bd5a;
            border-radius: 50%;
            color: #fff;
            box-shadow: 0 3px 8px rgba(37, 211, 102, .25);
            transition: .3s ease;
        }

        .cara-sewa-page .btn-wa:hover {
            background: #1ebe5d;
            color: #fff;
            transform: translateY(-4px) scale(1.05);
            box-shadow: 0 8px 16px rgba(37, 211, 102, .3);
        }

        .cara-sewa-page .btn-wa svg {
            width: 29px;
            height: 29px;
            fill: currentColor;
        }

        /* RESPONSIVE */
        @media (max-width: 1100px) {
            .cara-sewa-page .layout {
                grid-template-columns: 1fr;
                margin-top: 56px;
            }
        }

        @media (max-width: 680px) {
            .cara-sewa-page .wrap {
                padding: 0 16px;
            }

            .cara-sewa-page .intro {
                padding-top: 25px;
            }

            .cara-sewa-page .intro__title {
                font-size: 40px;
            }

            .cara-sewa-page .intro__text {
                font-size: 18px;
            }

            .cara-sewa-page .steps__title {
                font-size: 26px;
            }

            .cara-sewa-page .chart {
                padding: 25px 12px;
            }

            .cara-sewa-page .chart__head {
                flex-direction: column;
                gap: 12px;
            }

            .cara-sewa-page .cta {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .cara-sewa-page * {
                transition-duration: .01ms !important;
            }
        }

        html,
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100%;
        }

        .famira-navbar {
            width: 100%;
            margin: 0 !important;
            padding: 0 !important;
        }

        .cara-sewa-page {
            width: 100%;
            margin: 0;
        }
    </style>
</head>

<body>

<?php include __DIR__ . '/../include_login/header.php'; ?>

<div class="cara-sewa-page">

    <main class="wrap">

        <section class="intro">
            <div class="crumb">
                <a href="beranda.php">Beranda</a> / Cara Sewa
            </div>

            <p class="intro__eyebrow">A PERFECT FIT, JUST FOR YOU</p>

            <h1 class="intro__title">Panduan Ukuran Kebaya</h1>

            <p class="intro__text">
                Temukan ukuran yang nyaman dan pas untuk menemani hari istimewamu
            </p>
        </section>

        <div class="layout">

            <!-- LANGKAH PENYEWAAN -->
            <section>
                <p class="steps__eyebrow">PROSES MUDAH</p>

                <h2 class="steps__title">Cara Menyewa di FAMIRA</h2>

                <p class="steps__lead">
                    Sistem penyewaan transparan tanpa khawatir ukuran tidak pas di hari spesialmu.
                </p>

                <ol class="steps">
                    <li class="step shine">
                        <span class="step__no">01</span>
                        <div>
                            <h3 class="step__title">Pilih Model, Warna & Ukuran</h3>
                            <p class="step__text">
                                Cek ketersediaan stok warna dan ukuran favoritmu langsung melalui katalog.
                            </p>
                        </div>
                    </li>

                    <li class="step shine">
                        <span class="step__no">02</span>
                        <div>
                            <h3 class="step__title">Tentukan Tenggat Acara</h3>
                            <p class="step__text">
                                Durasi sewa standar adalah 3 hari (H-1 pengambilan, hari H acara, H+1 pengembalian).
                            </p>
                        </div>
                    </li>

                    <li class="step shine">
                        <span class="step__no">03</span>
                        <div>
                            <h3 class="step__title">Fitting & Pengambilan</h3>
                            <p class="step__text">
                                Konsultasikan ukuran dan lakukan fitting. Penyesuaian jahitan sementara dapat dibicarakan dengan tim kami.
                            </p>
                        </div>
                    </li>

                    <li class="step shine">
                        <span class="step__no">04</span>
                        <div>
                            <h3 class="step__title">Pembayaran</h3>
                            <p class="step__text">
                                Lakukan pembayaran dengan memilih bayar lunas atau DP minimal 50% dari total harga kebaya.
                                 Nominal DP akan dihitung secara otomatis oleh sistem berdasarkan total biaya sewa.
                            </p>
                        </div>
                    </li>

                    <li class="step shine">
                        <span class="step__no">05</span>
                        <div>
                            <h3 class="step__title">Pengembalian</h3>
                            <p class="step__text">
                                Kembalikan kebaya sesuai jadwal yang telah disepakati dalam kondisi baik dan lengkap.
                            </p>
                        </div>
                    </li>
                </ol>
            </section>

            <!-- TABEL UKURAN -->
            <section class="chart shine">
                <div class="chart__head">
                    <div>
                        <p class="chart__eyebrow">SIZE CHART STANDAR</p>
                        <h2 class="chart__title">Ukuran Kebaya</h2>
                    </div>

                    <span class="chart__badge">Toleransi Jahitan 2-3 cm</span>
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

                        <tbody>
                            <tr>
                                <td>S</td>
                                <td>84-88 cm</td>
                                <td>68-72 cm</td>
                                <td>90-94 cm</td>
                                <td>65 cm</td>
                            </tr>
                            <tr>
                                <td>M</td>
                                <td>90-94 cm</td>
                                <td>74-78 cm</td>
                                <td>96-100 cm</td>
                                <td>67 cm</td>
                            </tr>
                            <tr>
                                <td>L</td>
                                <td>96-100 cm</td>
                                <td>80-84 cm</td>
                                <td>102-106 cm</td>
                                <td>68 cm</td>
                            </tr>
                            <tr>
                                <td>XL</td>
                                <td>102-106 cm</td>
                                <td>86-90 cm</td>
                                <td>108-112 cm</td>
                                <td>70 cm</td>
                            </tr>
                            <tr>
                                <td>XXL</td>
                                <td>108-114 cm</td>
                                <td>92-98 cm</td>
                                <td>114-120 cm</td>
                                <td>72 cm</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- KONSULTASI -->
                <div class="cta shine">
                    <div>
                        <p class="cta__title">Bingung menentukan ukuran?</p>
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

</div>

<?php include __DIR__ . '/../include_login/footer.php'; ?>

<!-- FONT FOOTER: DISESUAIKAN DENGAN HALAMAN UKURAN -->
<style>
.footer .logo {
    font-family: 'Cardo', serif !important;
    font-style: italic !important;
    font-weight: 700 !important;
    letter-spacing: .5px;
    text-shadow: 0 4px 4px #FFB9B9;
    white-space: nowrap;
}

.footer__tag {
    font-family: 'Cardo', serif !important;
    font-style: italic !important;
    font-weight: 400;
}
</style>

</body>
</html>
