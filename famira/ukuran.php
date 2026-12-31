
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

<style>
:root {
    --primary: #8F4F6F;
    --rose: #C48181;
    --rose-dark: #A65D5D;
    --rose-deep: #7A4444;
    --blush: #FFC6C6;
    --soft: #FFF2F2;
    --text-rose: #B76B6B;
    --wine: #932E2E;
    --font-main: 'Poppins', sans-serif;
    --font-serif: 'Cardo', serif;
}

*, *::before, *::after {
    box-sizing: border-box;
}

[hidden] {
    display: none !important;
}

body {
    margin: 0;
    font-family: var(--font-main);
    background: linear-gradient(180deg, #fff 2%, #FFF3F3 35%) no-repeat;
    background-color: #FFF3F3;
    color: #4F3B14;
}

a {
    color: inherit;
    text-decoration: none;
}

button {
    font-family: inherit;
    cursor: pointer;
}

svg {
    display: block;
}

/* ================= HEADER ================= */

.topbar {
    height: 41px;
    background: var(--primary);
    color: #fff;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 47px;
}

.topbar__promo {
    display: flex;
    align-items: center;
    gap: 9px;
}

.topbar__promo svg {
    width: 24px;
    height: 24px;
    padding: 3px;
    background: #fff;
    border-radius: 50%;
    color: var(--primary);
}

.topbar__right {
    display: flex;
    align-items: center;
    gap: 20px;
}

.topbar__social {
    display: flex;
    gap: 12px;
}

.topbar__social svg {
    width: 18px;
    height: 18px;
    padding: 2px;
    background: #000;
    border-radius: 4px;
    color: #fff;
}

.header {
    position: sticky;
    top: 0;
    z-index: 20;
    height: 89px;
    background: var(--soft);
    border-bottom: 1px solid var(--blush);
    box-shadow: 0 4px 4px #F1CFD4;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 47px;
}

.logo {
    font-family: var(--font-serif);
    font-style: italic;
    font-weight: 700;
    font-size: 34px;
    color: var(--wine);
    letter-spacing: .5px;
    text-shadow: 0 4px 4px #FFB9B9;
    white-space: nowrap;
}

.nav {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 4px 40px 4px 38px;
    border: 1px solid var(--primary);
    border-radius: 30px;
}

.nav a {
    font-size: 20px;
    padding: 3px 22px;
    border-radius: 30px;
    color: #4F3B14;
    transition: color .25s, background .25s, box-shadow .25s;
}

.nav a:hover {
    color: var(--primary);
}

.nav a.is-active {
    background: var(--primary);
    color: #fff;
    box-shadow: 0 1px 1px rgba(163,42,42,.25);
}

.btn-login {
    font-size: 12px;
    font-weight: 500;
    color: #743353;
    background: #FFB9B9;
    border-radius: 15px;
    padding: 6px 32px;
    transition: transform .25s ease, box-shadow .25s ease;
}

.btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(116,51,83,.25);
}

/* ================= HALAMAN ================= */

.wrap {
    max-width: 1315px;
    margin: 0 auto;
    padding: 0 24px;
}

.intro {
    text-align: center;
    padding-top: 32px;
}

.crumb {
    text-align: left;
    font-size: 14px;
    color: var(--text-rose);
}

.crumb a:hover {
    text-decoration: underline;
}

.intro__eyebrow {
    margin-top: 20px;
    font-size: 14px;
    color: var(--text-rose);
    letter-spacing: .3px;
}

.intro__title {
    margin: 4px 0 0;
    font: 400 56px/1.2 'Carattere', cursive;
    color: var(--wine);
    text-shadow: 0 4px 4px #FFC6C6;
}

.intro__text {
    margin-top: 10px;
    font: 400 24px/1.4 var(--font-serif);
    color: var(--primary);
}

.layout {
    display: grid;
    grid-template-columns: minmax(0, 499px) minmax(0, 1fr);
    gap: 44px;
    align-items: start;
    margin: 78px auto 147px;
}

/* ================= ANIMASI ================= */

.shine {
    position: relative;
    overflow: hidden;
    isolation: isolate;
}

.shine::after {
    content: "";
    position: absolute;
    inset: 0;
    z-index: 2;
    pointer-events: none;
    transform: translateX(-130%);
    background: linear-gradient(
        110deg,
        transparent 35%,
        rgba(255,196,206,.45) 48%,
        rgba(255,255,255,.75) 50%,
        rgba(255,196,206,.45) 52%,
        transparent 65%
    );
}

.shine:hover::after {
    transform: translateX(130%);
    transition: transform 1.1s cubic-bezier(.3,.6,.2,1);
}

.reveal {
    opacity: 0;
    transform: translateY(20px);
    transition:
        opacity .7s ease,
        transform .7s cubic-bezier(.2,.7,.2,1);
    transition-delay: var(--d, 0s);
}

.reveal.is-in {
    opacity: 1;
    transform: translateY(0);
}

/* ================= LANGKAH SEWA ================= */

.steps__eyebrow {
    margin-top: 21px;
    font-size: 14px;
    font-weight: 600;
    color: var(--text-rose);
}

.steps__title {
    margin-top: 14px;
    font: 400 32px/1.2 var(--font-serif);
    color: var(--primary);
}

.steps__lead {
    margin: 14px 0 20px;
    font-size: 14px;
    line-height: 1.5;
    color: var(--text-rose);
}

.steps {
    list-style: none;
    display: grid;
    gap: 14px;
    padding: 0;
}

.step {
    display: flex;
    gap: 20px;
    align-items: flex-start;
    padding: 12px 18px;
    min-height: 88px;
    background: #fff;
    border: 1px solid var(--blush);
    border-radius: 10px;
    transition:
        transform .35s ease,
        box-shadow .35s ease,
        border-color .35s ease;
}

.step:hover {
    transform: translateY(-4px);
    border-color: #FF9FB0;
    box-shadow: 0 12px 24px rgba(255,127,146,.25);
}

.step__no {
    flex: none;
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #FFE9E9;
    color: var(--wine);
    font-size: 14px;
    font-weight: 600;
    transition:
        background .35s ease,
        color .35s ease,
        transform .35s ease;
}

.step:hover .step__no {
    background: var(--wine);
    color: #fff;
    transform: scale(1.1) rotate(-6deg);
}

.step__title {
    margin-top: 1px;
    font-size: 14px;
    font-weight: 600;
    color: #900;
}

.step__text {
    margin-top: 6px;
    font-size: 11px;
    line-height: 1.55;
    color: var(--rose);
}

/* ================= SIZE CHART ================= */

.chart {
    width: 100%;
    padding: 36px 15px 25px;
    background: #fff;
    border: 1px solid var(--blush);
    border-radius: 10px;
    transition:
        box-shadow .4s ease,
        transform .4s ease;
}

.chart:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 30px rgba(255,127,146,.22);
}

.chart__head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 0 10px;
}

.chart__eyebrow {
    margin: 0;
    font-size: 12px;
    color: var(--rose);
}

.chart__title {
    margin: 0;
    font: 400 24px/1.3 var(--font-serif);
    color: #900;
}

.chart__badge {
    margin-top: 9px;
    padding: 10px 20px;
    background: #F1EBEB;
    border-radius: 15px;
    font-size: 11px;
    color: #575757;
    white-space: nowrap;
}

.table-wrap {
    margin-top: 30px;
    overflow-x: auto;
}

.chart table {
    width: 100%;
    min-width: 640px;
    border-collapse: collapse;
    table-layout: fixed;
}

.chart th,
.chart td {
    padding: 0 0 0 16px;
    text-align: left;
    font-size: 12px;
    font-weight: 500;
}

.chart th {
    height: 62px;
    color: var(--wine);
    border-bottom: 1px solid #FFB9B9;
    vertical-align: middle;
}

.chart td {
    height: 65px;
    color: #A6A6A6;
    border-bottom: 1px solid #FFB9B9;
    transition: color .25s, background .25s;
}

.chart td:first-child {
    color: var(--wine);
}

.chart th:nth-child(1) { width: 15%; }
.chart th:nth-child(2) { width: 21%; }
.chart th:nth-child(3) { width: 25%; }
.chart th:nth-child(4) { width: 22%; }

.chart tbody tr {
    transition: background .3s ease;
}

.chart tbody tr:hover {
    background: linear-gradient(90deg,#FFF0F0,#FFF8F8);
}

.chart tbody tr:hover td {
    color: var(--primary);
}

.chart tbody tr:hover td:first-child {
    color: var(--wine);
    font-weight: 600;
    box-shadow: inset 3px 0 0 var(--wine);
}

/* ================= CTA WHATSAPP ================= */

.cta {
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
        radial-gradient(circle at 15% 90%,#FFDCDC 0,transparent 30%),
        radial-gradient(circle at 70% 10%,#FFE3E3 0,transparent 30%),
        var(--soft);
    transition:
        box-shadow .35s ease,
        transform .35s ease;
}

.cta:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 22px rgba(255,127,146,.22);
}

.cta__title {
    margin: 0;
    font-size: 16px;
    font-weight: 500;
    color: var(--wine);
}

.cta__text {
    margin-top: 8px;
    font-size: 13px;
    color: var(--primary);
}

.btn-wa {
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
    box-shadow: 0 3px 8px rgba(37,211,102,.25);
    transition: .3s ease;
}

.btn-wa:hover {
    background: #1ebe5d;
    color: #fff;
    transform: translateY(-4px) scale(1.05);
    box-shadow: 0 8px 16px rgba(37,211,102,.3);
}

.btn-wa svg {
    width: 29px;
    height: 29px;
    fill: currentColor;
}

/* ================= FOOTER ================= */

.footer {
    background: var(--primary);
    color: #fff;
    padding: 70px 64px 55px;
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
}

.footer__tag {
    margin-top: 18px;
    font-family: var(--font-serif);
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
    margin-bottom: 16px;
    color: #fff;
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

/* ================= RESPONSIVE ================= */

@media(max-width:1100px) {
    .layout {
        grid-template-columns: 1fr;
        margin-top: 56px;
    }

    .footer__inner {
        grid-template-columns: 1fr 1fr;
    }

    .nav {
        gap: 2px;
    }

    .nav a {
        padding: 7px 12px;
        font-size: 14px;
    }

    .logo {
        font-size: 29px;
    }
}

@media(max-width:680px) {
    .topbar {
        padding: 0 16px;
    }

    .topbar__promo span {
        font-size: 10px;
    }

    .topbar__right {
        gap: 10px;
    }

    .header {
        padding: 12px 16px;
        flex-wrap: wrap;
        min-height: auto;
    }

    .header .logo {
        font-size: 25px;
    }

    .nav {
        order: 3;
        width: 100%;
        justify-content: center;
        gap: 0;
        padding: 3px;
    }

    .nav a {
        font-size: 12px;
        padding: 7px 10px;
    }

    .btn-login {
        font-size: 12px;
        min-width: 70px;
    }

    .wrap {
        padding: 0 16px;
    }

    .intro {
        padding-top: 25px;
    }

    .intro__title {
        font-size: 40px;
    }

    .intro__text {
        font-size: 18px;
    }

    .steps__title {
        font-size: 26px;
    }

    .chart {
        padding: 25px 12px;
    }

    .chart__head {
        flex-direction: column;
        gap: 12px;
    }

    .chart__badge {
        margin-top: 0;
    }

    .cta {
        flex-direction: column;
        align-items: flex-start;
        padding: 16px;
    }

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

@media(max-width:420px) {
    .topbar__right > a {
        display: none;
    }

    .nav a {
        padding: 7px 8px;
        font-size: 11px;
    }

    .footer__inner {
        grid-template-columns: 1fr;
    }

    .footer__tag {
        white-space: normal;
    }
}

@media(prefers-reduced-motion:reduce) {
    *, *::before, *::after {
        scroll-behavior: auto !important;
        animation-duration: .01ms !important;
        transition-duration: .01ms !important;
    }

    .reveal {
        opacity: 1;
        transform: none;
    }
}
</style>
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

<script>
'use strict';

const STEPS = [
    {
        title: 'Pilih Model, Warna & Ukuran',
        text: 'Cek ketersediaan stok warna dan ukuran favoritmu langsung melalui katalog.'
    },
    {
        title: 'Tentukan Tenggat Acara',
        text: 'Durasi sewa standar adalah 3 hari (H-1 pengambilan, hari H acara, H+1 pengembalian).'
    },
    {
        title: 'Fitting & Pengambilan',
        text: 'Konsultasikan ukuran dan lakukan fitting. Penyesuaian jahitan sementara dapat dibicarakan dengan tim kami.'
    },
    {
        title: 'Pembayaran',
        text: 'Lakukan pembayaran dengan memilih bayar lunas atau DP minimal 50% dari total harga kebaya. Nominal DP akan dihitung secara otomatis oleh sistem berdasarkan total biaya sewa.'
    },
    {
        title: 'Pengembalian',
        text: 'Kembalikan kebaya sesuai jadwal yang telah disepakati dalam kondisi baik dan lengkap.'
    }
];

const SIZES = [
    ['S', '84-88 cm', '68-72 cm', '90-94 cm', '65 cm'],
    ['M', '90-94 cm', '74-78 cm', '96-100 cm', '67 cm'],
    ['L', '96-100 cm', '80-84 cm', '102-106 cm', '68 cm'],
    ['XL', '102-106 cm', '86-90 cm', '108-112 cm', '70 cm'],
    ['XXL', '108-114 cm', '92-98 cm', '114-120 cm', '72 cm']
];

const createElement = (tag, className, content) => {
    const node = document.createElement(tag);

    if (className) {
        node.className = className;
    }

    if (content !== undefined) {
        node.textContent = content;
    }

    return node;
};

/* Membuat daftar langkah penyewaan */
const stepsContainer = document.getElementById('steps');

STEPS.forEach((step, index) => {
    const li = createElement('li', 'step shine reveal');

    li.style.setProperty('--d', `${index * 0.09}s`);

    const number = createElement(
        'span',
        'step__no',
        String(index + 1).padStart(2, '0')
    );

    const content = createElement('div');

    content.append(
        createElement('h3', 'step__title', step.title),
        createElement('p', 'step__text', step.text)
    );

    li.append(number, content);
    stepsContainer.appendChild(li);
});

/* Membuat tabel ukuran */
const sizeBody = document.getElementById('sizeBody');

SIZES.forEach(row => {
    const tr = document.createElement('tr');

    row.forEach(value => {
        tr.appendChild(createElement('td', '', value));
    });

    sizeBody.appendChild(tr);
});

/* Animasi muncul saat elemen masuk ke layar */
const revealItems = document.querySelectorAll('.reveal');

if ('IntersectionObserver' in window) {

    const observer = new IntersectionObserver((entries) => {

        entries.forEach(entry => {

            if (entry.isIntersecting) {
                entry.target.classList.add('is-in');
                observer.unobserve(entry.target);
            }

        });

    }, {
        threshold: 0.12
    });

    revealItems.forEach(item => observer.observe(item));

} else {

    revealItems.forEach(item => {
        item.classList.add('is-in');
    });

}
</script>

</body>
</html>
