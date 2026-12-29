<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';

date_default_timezone_set('Asia/Jakarta');

if (!function_exists('rupiah')) {
    function rupiah($angka) {
        return 'Rp ' . number_format((float)$angka, 0, ',', '.');
    }
}

/* =====================================================
   AMBIL ID PELANGGAN YANG SEDANG LOGIN
===================================================== */

$idPelanggan = (int)($_SESSION['id_pelanggan'] ?? 0);

$pesananList = [];
$errorRiwayat = '';

/* =====================================================
   AMBIL PESANAN DARI DATABASE
===================================================== */

if ($idPelanggan > 0) {

    $sql = "
        SELECT
            p.id_pemesanan,
            p.tgl_pemesanan,
            p.tgl_mulai_sewa,
            p.tgl_pengembalian,
            p.total_harga,
            p.total_dp,
            p.status_pemesanan,
            p.deleted_at,
            UNIX_TIMESTAMP(p.waktu_pesan) + 86400 - UNIX_TIMESTAMP() AS sisa_detik,

            d.id_detail,
            d.id_varian,
            d.jumlah,
            d.harga_sewa,
            d.subtotal,

            v.warna,
            v.ukuran,

            pr.nama_produk,
            pr.gambar,
            v.gambar AS foto_warna,

            (
                SELECT GROUP_CONCAT(x.gambar)
                FROM varian_produk x
                WHERE x.id_produk = pr.id_produk
            ) AS foto_lain,

            COALESCE(pay.total_dibayar, 0) AS total_dibayar

        FROM pemesanan p

        LEFT JOIN detail_pemesanan d
            ON d.id_pemesanan = p.id_pemesanan

        LEFT JOIN varian_produk v
            ON v.id_varian = d.id_varian

        LEFT JOIN produk pr
            ON pr.id_produk = v.id_produk

        LEFT JOIN (
            SELECT
                id_pemesanan,
                SUM(jumlah_bayar) AS total_dibayar
            FROM pembayaran
            GROUP BY id_pemesanan
        ) pay
            ON pay.id_pemesanan = p.id_pemesanan

        WHERE p.id_pelanggan = ?

        ORDER BY p.id_pemesanan DESC, d.id_detail ASC
    ";

    $stmt = $conn->prepare($sql);

    if ($stmt) {

        $stmt->bind_param('i', $idPelanggan);

        if ($stmt->execute()) {

            $hasil = $stmt->get_result();

            while ($row = $hasil->fetch_assoc()) {

                $idPesanan = (int)$row['id_pemesanan'];

                if (!isset($pesananList[$idPesanan])) {

                    $statusDatabase = $row['status_pemesanan'];

                    if ($statusDatabase === 'Lunas') {
                        $status = 'lunas';
                    } elseif ($statusDatabase === 'Menunggu Konfirmasi') {
                        $status = 'menunggu';
                    } elseif ($statusDatabase === 'Gagal') {
                        $status = 'gagal';
                    } elseif ($statusDatabase === 'DP 50%') {
                        $status = 'dp';
                    } else {
                        $status = 'belum';
                    }

                    $tanggalMulai = !empty($row['tgl_mulai_sewa'])
                        ? date('d M Y', strtotime($row['tgl_mulai_sewa']))
                        : '-';

                    $tanggalKembali = !empty($row['tgl_pengembalian'])
                        ? date('d M Y', strtotime($row['tgl_pengembalian']))
                        : '-';

                    $pesananList[$idPesanan] = [
                        'id' => 'FMR-' . str_pad(
                            (string)$idPesanan,
                            6,
                            '0',
                            STR_PAD_LEFT
                        ),

                        'id_db' => $idPesanan,
                        'nama' => 'Detail Kebaya',
                        'tanggal' => $tanggalMulai . ' - ' . $tanggalKembali,
                        'pengembalian' => $tanggalKembali,
                        'status' => $status,
<<<<<<< HEAD
=======

                        'bisa_edit' => $row['status_pemesanan'] === 'Belum Bayar' && empty($row['deleted_at']),

>>>>>>> cfbcf15a958b162038b4e397db7132a5aba47010
                        'varian' => [],
                        'gambar' => '',
                        'total' => (float)$row['total_harga'],

                        'dibayar' => (float)(
                            $status === 'lunas'
                                ? $row['total_harga']
                                : ($status === 'dp' ? $row['total_dp'] : 0)
                        ),

                        /* Sisa detik untuk membayar (0 = tidak ada hitung mundur) */
                        'sisa' => ($statusDatabase === 'Belum Bayar' && empty($row['deleted_at']))
                            ? max(0, (int)$row['sisa_detik'])
                            : 0
                    ];
                }

                /* MASUKKAN DETAIL PRODUK */
                if (!empty($row['id_detail'])) {

                    $namaProduk = $row['nama_produk'] ?? 'Kebaya';

                    if ($pesananList[$idPesanan]['nama'] === 'Detail Kebaya') {
                        $pesananList[$idPesanan]['nama'] = $namaProduk;
                    } elseif (
                        strpos(
                            $pesananList[$idPesanan]['nama'],
                            $namaProduk
                        ) === false
                    ) {
                        $pesananList[$idPesanan]['nama'] .= ', ' . $namaProduk;
                    }

                    $pesananList[$idPesanan]['varian'][] = [
                        'nama' => $row['warna'] ?? '-',
                        'ukuran' => $row['ukuran'] ?? '-',
                        'jumlah' => (int)$row['jumlah'],
                        'harga' => (float)$row['subtotal']
                    ];

                    /* FOTO VARIAN, FOTO UTAMA, FOTO LAIN */
                    if (empty($pesananList[$idPesanan]['gambar'])) {

                        $calon = array_merge(
                            [$row['foto_warna'], $row['gambar']],
                            explode(',', (string)$row['foto_lain'])
                        );

                        foreach ($calon as $foto) {

                            if (
                                $foto &&
                                is_file(
                                    __DIR__ . '/../assets/img/kebaya/' . basename($foto)
                                )
                            ) {
                                $pesananList[$idPesanan]['gambar'] = $foto;
                                break;
                            }
                        }
                    }
                }
            }

        } else {
            $errorRiwayat = 'Data riwayat gagal dibaca dari database.';
        }

        $stmt->close();

    } else {
        $errorRiwayat = 'Query riwayat gagal disiapkan: ' . $conn->error;
    }

} else {
    $errorRiwayat = 'ID pelanggan tidak ditemukan. Silakan login kembali.';
}

/* =====================================================
   AMBIL NOTA TERBARU PER PESANAN
===================================================== */

$jenisNota = [];

$stmt = $conn->prepare("
    SELECT pb.id_pemesanan, n.jenis_nota
    FROM nota n
    JOIN pembayaran pb ON pb.id_pembayaran = n.id_pembayaran
    JOIN pemesanan p ON p.id_pemesanan = pb.id_pemesanan
    WHERE p.id_pelanggan = ?
    ORDER BY n.id_nota
");

if ($stmt) {
    $stmt->bind_param('i', $idPelanggan);
    $stmt->execute();

    foreach ($stmt->get_result() as $n) {
        $jenisNota[(int)$n['id_pemesanan']] = $n['jenis_nota'];
    }

    $stmt->close();
}

$pesananList = array_values($pesananList);

/* CSRF TESTIMONI */
if (empty($_SESSION['csrf_testi'])) {
    $_SESSION['csrf_testi'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Riwayat Booking | Famira Kebaya</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Kapakana&family=Poppins:wght@300;400;500;600;700;800&display=swap"
      rel="stylesheet">

<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
:root {
    --primary: #8f4f6f;
    --rose: #c48181;
    --blush: #ffc6c6;
    --wine: #932e2e;
    --font-main: "Poppins", sans-serif;
    --font-serif: "Cardo", serif;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0 !important;
    padding: 0 !important;
    width: 100%;
    font-family: var(--font-main);
}

a {
    text-decoration: none;
}

/* =====================================================
   FOOTER - FONT MENGIKUTI HALAMAN UKURAN
===================================================== */

.footer .logo {
    color: #fff;
    font-family: var(--font-serif, 'Cardo', serif) !important;
    font-style: italic !important;
    font-weight: 700 !important;
    font-size: 34px;
    letter-spacing: .5px;
    text-shadow: 0 4px 4px #FFB9B9;
    white-space: nowrap;
}

.footer__tag {
    font-family: var(--font-serif, 'Cardo', serif) !important;
    font-style: italic !important;
    font-weight: 400;
    font-size: 16px;
    line-height: 1.5;
    color: #f8e8ee;
}

/* RESPONSIVE FONT FOOTER */
@media(max-width: 720px) {
    .footer .logo {
        font-size: 23px;
    }

    .footer__tag {
        font-size: 13px;
    }
}

/* =====================================================
   HALAMAN RIWAYAT
===================================================== */

.riwayat-page {
    width: 100%;
    font-family: var(--font-main);
    background: linear-gradient(180deg, #fff 2%, #fff3f3 35%);
    color: #4f3b14;
    min-height: 650px;
    padding-bottom: 70px;
}

.riwayat-page a {
    text-decoration: none;
}

.riwayat-page .wrap {
    max-width: 1315px;
    margin: 0 auto;
    padding: 0 24px;
}

/* BANNER */

.riwayat-page .riwayat-banner {
    width: 100%;
    height: 155px;
    overflow: hidden;
}

.riwayat-page .riwayat-banner img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
    object-position: center;
}

/* FILTER */

.riwayat-page .filter-section {
    margin: 35px auto 25px;
}

.riwayat-page .section-title {
    font: 400 32px/1.2 var(--font-serif);
    color: var(--primary);
    margin: 0 0 22px;
}

.riwayat-page .filter-list {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.riwayat-page .filter-btn {
    border: 1px solid #d99a9a;
    border-radius: 30px;
    padding: 10px 24px;
    background: #fff;
    color: #914d70;
    font-family: var(--font-main);
    font-size: 13px;
    cursor: pointer;
    transition: .3s;
}

.riwayat-page .filter-btn:hover,
.riwayat-page .filter-btn.active {
    background: #914d70;
    color: #fff;
    border-color: #914d70;
}

/* KARTU BOOKING */

.riwayat-page .booking-card {
    background: #fff;
    border: 1px solid var(--blush);
    border-radius: 10px;
    padding: 22px;
    margin-bottom: 22px;
    transition: .3s;
}

.riwayat-page .booking-card:hover {
    box-shadow: 0 10px 22px rgba(255,127,146,.15);
}

.riwayat-page .booking-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding-bottom: 13px;
    border-bottom: 1px solid #f1dada;
    margin-bottom: 16px;
}

.riwayat-page .booking-number {
    font-size: 12px;
    color: #a77a86;
}

.riwayat-page .booking-badges {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.riwayat-page .badge {
    display: inline-block;
    padding: 6px 13px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 500;
}

.riwayat-page .badge-transaksi {
    background: #f8e2e7;
    color: #bd7185;
}

.riwayat-page .badge-dp {
    background: #dff1f8;
    color: #5695b2;
}

.riwayat-page .badge-belum {
    background: #fff0cf;
    color: #b78b36;
}

.riwayat-page .badge-lunas {
    background: #dff2df;
    color: #5c9b65;
}

.riwayat-page .badge-gagal {
    background: #f8e1e1;
    color: #c45c5c;
}

.riwayat-page .countdown {
    min-width: 122px;
    padding: 7px 14px;
    text-align: center;
    background: #f8d7d9;
    color: #b56b6f;
    border-radius: 8px;
}

.riwayat-page .countdown span {
    display: block;
    font-size: 11px;
}

.riwayat-page .countdown strong {
    display: block;
    font-size: 17px;
    font-weight: 700;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.riwayat-page .booking-content {
    display: grid;
    grid-template-columns: 190px minmax(0, 1fr);
    gap: 25px;
}

.riwayat-page .booking-photo {
    width: 190px;
    height: 230px;
    object-fit: cover;
    object-position: center;
    border-radius: 8px;
    background: #f5e8eb;
}

.riwayat-page .booking-info h3 {
    font: 400 24px/1.3 var(--font-serif);
    color: var(--wine);
    margin: 0 0 12px;
}

.riwayat-page .booking-date {
    font-size: 12px;
    color: #987d85;
    margin: 9px 0;
}

.riwayat-page .booking-date span {
    color: var(--rose);
    margin-right: 7px;
}

/* VARIASI */

.riwayat-page .variant-area {
    border-top: 1px solid #f1dada;
    border-bottom: 1px solid #f1dada;
    margin-top: 15px;
    padding: 12px 0;
}

.riwayat-page .variant-heading {
    font-size: 12px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 12px;
}

.riwayat-page .variant-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin: 10px 0;
}

.riwayat-page .variant-left {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 12px;
    color: #59454c;
}

.riwayat-page .variant-left small {
    display: block;
    font-size: 10px;
    color: #9d858d;
    margin-top: 4px;
}

.riwayat-page .variant-color {
    width: 17px;
    height: 17px;
    border-radius: 50%;
    flex-shrink: 0;
}

.riwayat-page .variant-price {
    font-size: 12px;
    font-weight: 600;
    color: var(--primary);
    white-space: nowrap;
}

.riwayat-page .booking-total {
    display: flex;
    justify-content: space-between;
    color: var(--wine);
    font-size: 13px;
    font-weight: 600;
    padding-top: 13px;
}

/* BAGIAN BAWAH */

.riwayat-page .booking-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 17px;
    padding-top: 13px;
    border-top: 1px solid #f1dada;
}

.riwayat-page .booking-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
}

.riwayat-page .booking-actions a {
    display: inline-block;
    border: 1px solid #d99a9a;
    border-radius: 25px;
    color: #914d70;
    font-size: 11px;
    padding: 8px 16px;
    background: #fff;
    transition: .3s;
}

.riwayat-page .booking-actions a:hover {
    background: #914d70;
    color: #fff;
}

.riwayat-page .payment-main {
    display: inline-block;
    min-width: 280px;
    text-align: center;
    padding: 11px 25px;
    background: #bd8589;
    color: #fff;
    border-radius: 8px;
    font-family: var(--font-main);
    font-size: 13px;
    font-weight: 600;
    transition: .3s;
}

.riwayat-page .payment-main:hover {
    background: #914d70;
    color: #fff;
}

.riwayat-page .empty-state {
    display: none;
    text-align: center;
    padding: 50px 20px;
    color: #a47783;
    font-size: 14px;
    background: #fff;
    border: 1px solid var(--blush);
    border-radius: 10px;
}

.riwayat-page .empty-state.show {
    display: block;
}

/* TOMBOL TESTIMONI */

.btn-testi {
    cursor: pointer;
    border: 1px solid #8f4f6f;
    background: #fff;
    color: #8f4f6f;
    border-radius: 999px;
    font-size: 12px;
    padding: 10px 18px;
    font-family: inherit;
}

.booking-card .btn-testi {
    align-self: flex-start;
}

/* RESPONSIVE */

@media(max-width: 900px) {
    .riwayat-page .booking-content {
        grid-template-columns: 150px minmax(0, 1fr);
        gap: 18px;
    }

    .riwayat-page .booking-photo {
        width: 150px;
        height: 200px;
    }
}

@media(max-width: 680px) {
    .riwayat-page .riwayat-banner {
        height: 115px;
    }

    .riwayat-page .wrap {
        padding: 0 16px;
    }

    .riwayat-page .section-title {
        font-size: 26px;
    }

    .riwayat-page .booking-card {
        padding: 13px;
    }

    .riwayat-page .booking-content {
        grid-template-columns: 105px minmax(0, 1fr);
        gap: 12px;
    }

    .riwayat-page .booking-photo {
        width: 105px;
        height: 145px;
    }

    .riwayat-page .booking-info h3 {
        font-size: 18px;
    }

    .riwayat-page .booking-date {
        font-size: 10px;
    }

    .riwayat-page .variant-left,
    .riwayat-page .variant-price {
        font-size: 10px;
    }

    .riwayat-page .filter-btn {
        padding: 8px 14px;
        font-size: 11px;
    }

    .riwayat-page .booking-bottom {
        align-items: stretch;
    }

    .riwayat-page .booking-actions {
        width: 100%;
    }

    .riwayat-page .payment-main {
        width: 100%;
        min-width: 0;
    }
}

/* POPUP TESTIMONI */

.tm {
    margin: auto;
    border: 0;
    padding: 0;
    background: transparent;
    overflow: visible;
    width: min(720px,92vw);
    font-family: 'Poppins',sans-serif;
    color: #8c3560;
}

.tm::backdrop {
    background: rgba(110,50,78,.45);
    backdrop-filter: blur(3px);
}

.tm * {
    box-sizing: border-box;
}

.tm-card {
    position: relative;
    background: #fdf1f1;
    border: 6px solid #f8dbe1;
    border-radius: 36px;
    padding: 72px 42px 40px;
    text-align: center;
    box-shadow: 0 18px 50px rgba(80,20,50,.3);
}

.tm-deco {
    position: absolute;
    width: 170px;
    pointer-events: none;
}

.tm-deco.atas {
    top: 0;
    left: 0;
    border-radius: 30px 0 0 0;
}

.tm-deco.bawah {
    bottom: 0;
    right: 0;
    transform: rotate(180deg);
    border-radius: 30px 0 0 0;
}

.tm-badge {
    position: absolute;
    top: -38px;
    left: 50%;
    transform: translateX(-50%);
    width: 104px;
    height: 104px;
    border-radius: 50%;
    background: #fce6e9;
    display: grid;
    place-items: center;
    box-shadow: 0 3px 10px rgba(140,53,96,.18);
}

.tm-spark {
    position: absolute;
    top: 30px;
    width: 34px;
    fill: #f4b544;
}

.tm-spark.kiri {
    left: calc(50% - 108px);
}

.tm-spark.kanan {
    right: calc(50% - 108px);
    transform: scaleX(-1);
}

.tm-close {
    position: absolute;
    top: 18px;
    right: 18px;
    width: 44px;
    height: 44px;
    border: 0;
    border-radius: 50%;
    background: #94406a;
    color: #fff;
    font-size: 28px;
    line-height: 1;
    cursor: pointer;
    z-index: 2;
}

.tm h2 {
    position: relative;
    margin: 0;
    font: 500 clamp(26px,5vw,42px)/1.25 'Cardo',Georgia,serif;
    color: #8c2f5a;
}

.tm-pita {
    display: flex;
    align-items: center;
    gap: 6px;
    max-width: 470px;
    margin: 6px auto;
}

.tm-pita::before,
.tm-pita::after {
    content: "";
    flex: 1;
    height: 1px;
    background: #e6a9bb;
}

.tm-sub {
    position: relative;
    margin: 0 0 14px;
    font-size: 18px;
    font-weight: 500;
}

.tm-rating {
    position: relative;
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 16px;
    margin-bottom: 18px;
}

.tm-label {
    background: #fadde3;
    border-radius: 30px;
    padding: 11px 22px;
    font-weight: 600;
}

.tm-label b {
    color: #f4b544;
    font-size: 20px;
    margin-right: 8px;
}

.tm-stars {
    display: flex;
    flex-direction: row-reverse;
}

.tm-stars input {
    position: absolute;
    opacity: 0;
    width: 1px;
    height: 1px;
}

.tm-stars label {
    padding: 0 4px;
    cursor: pointer;
}

.tm-stars svg {
    display: block;
    width: 48px;
    height: 48px;
    fill: transparent;
    stroke: #bb95a8;
    stroke-width: 1.6;
    stroke-linejoin: round;
    transition: fill .15s,stroke .15s,transform .15s;
}

.tm-stars label:hover svg {
    transform: scale(1.12);
}

.tm-stars label:hover svg,
.tm-stars label:hover ~ label svg {
    stroke: #f4b544;
    fill: #fbe0a6;
}

.tm-stars input:checked ~ label svg {
    fill: #f8b93b;
    stroke: #eda51f;
}

.tm-stars input:focus-visible + label svg {
    outline: 2px solid #94406a;
    border-radius: 6px;
}

.tm textarea {
    position: relative;
    display: block;
    width: 100%;
    height: 170px;
    resize: vertical;
    padding: 20px 22px;
    border: 2px solid #efb4c4;
    border-radius: 18px;
    background: #fdf1f1;
    font: 400 16px 'Poppins',sans-serif;
    color: #6d2a49;
    outline: 0;
}

.tm textarea::placeholder {
    color: #a9798f;
}

.tm textarea:focus {
    border-color: #94406a;
}

.tm-kirim {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
    margin-top: 22px;
    min-width: min(390px,100%);
    padding: 21px 30px;
    border: 3px solid #f3b9ca;
    border-radius: 50px;
    background: #94406a;
    color: #fff;
    font: 500 19px 'Poppins',sans-serif;
    cursor: pointer;
    box-shadow: 0 5px 12px rgba(148,64,106,.3);
}

.tm-kirim:hover {
    background: #7d3258;
}

@media(max-width: 560px) {
    .tm-card {
        padding: 70px 18px 26px;
        border-radius: 28px;
    }

    .tm-deco {
        width: 100px;
    }

    .tm-stars svg {
        width: 38px;
        height: 38px;
    }
}

@media(max-height: 680px) {
    .tm textarea {
        height: 100px;
    }
}

@media(min-width: 561px) {
    .tm {
        zoom: .7;
    }
}

@media(prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        transition-duration: .01ms !important;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/../include_login/header.php'; ?>

<div class="riwayat-page">

    <!-- BANNER -->
    <section class="riwayat-banner">
        <img src="sakura%20(1).png" alt="Riwayat Booking">
    </section>

    <main class="wrap">

        <!-- FILTER STATUS -->
        <section class="filter-section">

            <h2 class="section-title">Riwayat Booking</h2>

            <div class="filter-list">
                <button class="filter-btn active" data-filter="semua">
                    Semua
                </button>

                <button class="filter-btn" data-filter="lunas">
                    Lunas
                </button>

                <button class="filter-btn" data-filter="dp">
                    Down Payment
                </button>

                <button class="filter-btn" data-filter="belum">
                    Belum Bayar
                </button>
            </div>

        </section>

        <!-- DAFTAR BOOKING -->
        <section id="booking-list">

            <?php if (!empty($errorRiwayat)): ?>

                <div class="empty-state show">
                    <?= htmlspecialchars($errorRiwayat); ?>
                </div>

            <?php elseif (empty($pesananList)): ?>

                <div class="empty-state show">
                    Belum ada riwayat pemesanan.
                    <br><br>
                    Pesanan kebaya yang kamu lakukan akan muncul di sini.
                </div>

            <?php else: ?>

                <?php foreach ($pesananList as $p): ?>

                    <article class="booking-card"
                             data-status="<?= htmlspecialchars($p['status']); ?>">

                        <div class="booking-top">

                            <div class="booking-number">
                                No. Pesanan:
                                <?= htmlspecialchars($p['id']); ?>
                            </div>

                            <div class="booking-badges">

                                <span class="badge badge-transaksi">
                                    Transaksi
                                </span>

                                <?php if ($p['status'] === 'dp'): ?>

                                    <span class="badge badge-dp">
                                        Down Payment 50%
                                    </span>

                                <?php elseif ($p['status'] === 'belum'): ?>

                                    <span class="badge badge-belum">
                                        Belum Bayar
                                    </span>

                                <?php elseif ($p['status'] === 'menunggu'): ?>

                                    <span class="badge badge-dp">
                                        Menunggu Konfirmasi
                                    </span>

                                <?php elseif ($p['status'] === 'gagal'): ?>

                                    <span class="badge badge-gagal">
                                        Gagal
                                    </span>

                                <?php elseif ($p['status'] === 'lunas'): ?>

                                    <span class="badge badge-lunas">
                                        Lunas
                                    </span>

                                <?php endif; ?>

                                <?php if ($p['sisa'] > 0): ?>
                                    <div class="countdown" data-sisa="<?= (int)$p['sisa'] ?>">
                                        <span>sisa waktu</span>
                                        <strong><?= sprintf('%02d : %02d : %02d', intdiv($p['sisa'], 3600), intdiv($p['sisa'] % 3600, 60), $p['sisa'] % 60) ?></strong>
                                    </div>
                                <?php endif; ?>

                            </div>
                        </div>

                        <div class="booking-content">

                            <?php
                            $gambar = !empty($p['gambar'])
                                ? '../assets/img/kebaya/' . rawurlencode(basename($p['gambar']))
                                : 'kebaya.png';
                            ?>

                            <img
                                src="<?= htmlspecialchars($gambar); ?>"
                                alt="<?= htmlspecialchars($p['nama']); ?>"
                                class="booking-photo"
                            >

                            <div class="booking-info">

                                <h3>
                                    <?= htmlspecialchars($p['nama']); ?>
                                </h3>

                                <p class="booking-date">
                                    <span>
                                        <i class="fa-solid fa-box" aria-hidden="true"></i>
                                    </span>
                                    Tanggal sewa:
                                    <?= htmlspecialchars($p['tanggal']); ?>
                                </p>

                                <p class="booking-date">
                                    <span>
                                        <i class="fa-solid fa-clock" aria-hidden="true"></i>
                                    </span>
                                    Diperlukan pengembalian:
                                    <?= htmlspecialchars($p['pengembalian']); ?>
                                </p>

                                <div class="variant-area">

                                    <div class="variant-heading">
                                        Variasi kebaya
                                    </div>

                                    <?php foreach ($p['varian'] as $v): ?>

                                        <div class="variant-item">

                                            <div class="variant-left">

                                                <div>
                                                    <?php
                                                    preg_match(
                                                        '/#[0-9a-fA-F]{6}$/',
                                                        $v['nama'],
                                                        $m
                                                    );
                                                    ?>

                                                    <span
                                                        class="variant-color"
                                                        style="display:block;margin:0 0 6px;background:<?= htmlspecialchars($m[0] ?? '#ccc'); ?>"
                                                    ></span>

                                                    <small style="display:block">
                                                        Ukuran:
                                                        <?= htmlspecialchars($v['ukuran']); ?>

                                                        | Jumlah:
                                                        <?= (int)$v['jumlah']; ?>
                                                        buah
                                                    </small>
                                                </div>

                                            </div>

                                            <div class="variant-price">
                                                <?= rupiah($v['harga']); ?>
                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                                <div class="booking-total">
                                    <span>Total Booking</span>

                                    <span>
                                        <?= rupiah($p['total']); ?>
                                    </span>
                                </div>

                                <?php if ($p['status'] === 'dp'): ?>

                                    <div class="booking-total">
                                        <span>Sudah dibayar</span>

                                        <span>
                                            <?= rupiah($p['dibayar']); ?>
                                        </span>
                                    </div>

                                    <div class="booking-total">
                                        <span>Belum dibayar</span>

                                        <span>
                                            <?= rupiah(max(0, $p['total'] - $p['dibayar'])); ?>
                                        </span>
                                    </div>

                                <?php endif; ?>

                            </div>
                        </div>

                        <div class="booking-bottom">

                            <div class="booking-actions">

                                <a href="detail_pesanan.php?id=<?= urlencode((string)$p['id_db']); ?>">
                                    Lihat Detail
                                </a>

<<<<<<< HEAD
                                <?php if (
                                    isset($jenisNota[$p['id_db']]) &&
                                    $p['status'] !== 'gagal'
                                ): ?>

                                    <a href="nota.php?id=<?= urlencode((string)$p['id_db']); ?>"
                                       target="_blank">

                                        <?= (
                                            $p['status'] === 'lunas' ||
                                            in_array(
                                                $jenisNota[$p['id_db']],
                                                ['Lunas', 'Pelunasan'],
                                                true
                                            )
                                        ) ? 'Nota Lunas' : 'Nota DP' ?>
=======
                                <?php if ($p['bisa_edit']): ?>
                                    <a href="pemesanan.php?edit=<?= (int)$p['id_db'] ?>">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                                    </a>
                                <?php endif; ?>

                                <?php if (isset($jenisNota[$p['id_db']]) && $p['status'] !== 'gagal'): ?>
>>>>>>> cfbcf15a958b162038b4e397db7132a5aba47010

                                    </a>

                                <?php endif; ?>

                                <?php if ($p['status'] === 'lunas'): ?>

                                    <button
                                        type="button"
                                        class="btn-testi"
                                        data-testi-id="<?= (int)$p['id_db']; ?>"
                                    >
                                        Komentar / Testimoni
                                    </button>

                                <?php endif; ?>

                            </div>

                            <?php if ($p['status'] === 'belum'): ?>

                                <a
                                    href="pembayaran.php?id=<?= urlencode((string)$p['id_db']); ?>"
                                    class="payment-main"
                                >
                                    Lakukan Pembayaran
                                </a>

                            <?php elseif ($p['status'] === 'dp'): ?>

                                <a
                                    href="pembayaran.php?id=<?= urlencode((string)$p['id_db']); ?>"
                                    class="payment-main"
                                >
                                    Lunasi Pembayaran
                                </a>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

        <div class="empty-state" id="empty-state">
            Belum ada riwayat booking dengan status ini.
        </div>

    </main>
</div>

<!-- FILTER STATUS -->
<script>
const filterButtons = document.querySelectorAll('.filter-btn');
const bookingCards = document.querySelectorAll('.booking-card');
const emptyState = document.getElementById('empty-state');

filterButtons.forEach(button => {

    button.addEventListener('click', function() {

        filterButtons.forEach(btn => {
            btn.classList.remove('active');
        });

        this.classList.add('active');

        const filter = this.dataset.filter;
        let jumlahTampil = 0;

        bookingCards.forEach(card => {

            const cocok =
                filter === 'semua' ||
                card.dataset.status === filter;

            card.style.display = cocok ? 'block' : 'none';

            if (cocok) {
                jumlahTampil++;
            }
        });

        if (emptyState) {
            emptyState.classList.toggle(
                'show',
                jumlahTampil === 0
            );
        }
    });
});
</script>

<script>
/* HITUNG MUNDUR PEMBAYARAN */
document.querySelectorAll('.countdown').forEach(function (box) {
    const selesai = Date.now() + Number(box.dataset.sisa) * 1000;
    const teks = box.querySelector('strong');
    const dua = n => String(n).padStart(2, '0');

    function jalan() {
        const sisa = Math.max(0, Math.round((selesai - Date.now()) / 1000));
        teks.textContent = dua(Math.floor(sisa / 3600)) + ' : '
            + dua(Math.floor(sisa % 3600 / 60)) + ' : ' + dua(sisa % 60);

        if (sisa === 0) {
            clearInterval(timer);
            location.reload(); // server mengubah status jadi Gagal
        }
    }

    const timer = setInterval(jalan, 1000);
});

/* Kalau halaman dibuka lagi lewat tombol Back, ambil waktu terbaru */
window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
</script>

<?php include __DIR__ . '/../include_login/footer.php'; ?>

<!-- POPUP TESTIMONI -->

<dialog class="tm" id="modalTesti" aria-labelledby="tmJudul">

    <div class="tm-card">

        <svg width="0" height="0" style="position:absolute" aria-hidden="true">
            <symbol id="tm-bunga" viewBox="0 0 170 150">

                <path d="M0 0H165C130 5 118 42 82 46C40 52 36 92 0 140Z"
                      fill="#f9dbe0"/>

                <path d="M45 62Q75 40 140 34M50 60Q58 90 100 98M48 60Q30 90 24 115"
                      stroke="#c97f91"
                      stroke-width="2"
                      fill="none"/>

                <g fill="#e7a3b1" opacity=".8">
                    <path d="M80 40Q82 8 108 4Q108 32 80 40ZM28 100Q6 108 12 136Q36 124 28 100Z"/>
                    <circle cx="138" cy="35" r="9"/>
                    <circle cx="125" cy="57" r="7"/>
                    <circle cx="100" cy="98" r="10"/>
                </g>

                <g fill="#f0b4c0" stroke="#dc8fa0">
                    <g transform="translate(45 60)">
                        <ellipse cy="-19" rx="13" ry="19"/>
                        <ellipse cy="-19" rx="13" ry="19" transform="rotate(72)"/>
                        <ellipse cy="-19" rx="13" ry="19" transform="rotate(144)"/>
                        <ellipse cy="-19" rx="13" ry="19" transform="rotate(216)"/>
                        <ellipse cy="-19" rx="13" ry="19" transform="rotate(288)"/>
                        <circle r="7" fill="#c9687f"/>
                    </g>
                </g>

            </symbol>
        </svg>

        <svg class="tm-deco atas" viewBox="0 0 170 150" aria-hidden="true">
            <use href="#tm-bunga"/>
        </svg>

        <svg class="tm-deco bawah" viewBox="0 0 170 150" aria-hidden="true">
            <use href="#tm-bunga"/>
        </svg>

        <div class="tm-badge" aria-hidden="true">
            <svg width="62" viewBox="0 0 64 60">
                <path fill="#94406a"
                      d="M8 2h48a7 7 0 017 7v31a7 7 0 01-7 7H24L9 59V47H8a7 7 0 01-7-7V9a7 7 0 017-7z"/>

                <path fill="#f8b93b"
                      d="M32 10l4.4 9.2 10 1.3-7.3 7 1.9 10-9-4.900-9 4.900 1.900-10-7.300-7 10-1.300z"/>
            </svg>
        </div>

        <svg class="tm-spark kiri" viewBox="0 0 34 50" aria-hidden="true">
            <path d="M12 0Q14 10 23 12Q14 14 12 24Q10 14 1 12Q10 10 12 0ZM23 24Q25 34 34 36Q25 38 23 48Q21 38 12 36Q21 34 23 24Z"/>
        </svg>

        <svg class="tm-spark kanan" viewBox="0 0 34 50" aria-hidden="true">
            <path d="M12 0Q14 10 23 12Q14 14 12 24Q10 14 1 12Q10 10 12 0ZM23 24Q25 34 34 36Q25 38 23 48Q21 38 12 36Q21 34 23 24Z"/>
        </svg>

        <button type="button" class="tm-close" aria-label="Tutup">
            &times;
        </button>

        <h2 id="tmJudul">Komentar / Testimoni</h2>

        <div class="tm-pita" aria-hidden="true">
            <svg width="44" height="28"
                 viewBox="0 0 44 28"
                 fill="none"
                 stroke="#d9879f"
                 stroke-width="2.500"
                 stroke-linejoin="round">

                <path d="M22 12C14 2 3 1 3 11S15 17 22 12C30 2 41 1 41 11S29 17 22 12ZM22 13L14 26M22 13L30 26"/>
            </svg>
        </div>

        <p class="tm-sub">Ceritakan pengalaman sewa Anda</p>

        <form method="post" action="testimoni.php">

            <input type="hidden"
                   name="csrf"
                   value="<?= htmlspecialchars($_SESSION['csrf_testi']); ?>">

            <input type="hidden" name="id" id="tmId">

            <div class="tm-rating" role="radiogroup" aria-label="Rating Anda">

                <span class="tm-label">
                    <b>&#9733;</b>Rating Anda :
                </span>

                <div class="tm-stars">

                    <?php for ($i = 5; $i >= 1; $i--): ?>

                        <input
                            type="radio"
                            name="rating"
                            id="tm<?= $i ?>"
                            value="<?= $i ?>"
                            required
                        >

                        <label
                            for="tm<?= $i ?>"
                            title="<?= $i ?> bintang"
                            aria-label="<?= $i ?> bintang"
                        >
                            <svg viewBox="0 0 24 24">
                                <path d="M12 2l3 6.3 6.9.9-5 4.800 1.300 6.900L12 17.500l-6.200 3.400L7.100 14l-5-4.800L9 8.300z"/>
                            </svg>
                        </label>

                    <?php endfor; ?>

                </div>
            </div>

            <textarea
                name="komentar"
                maxlength="500"
                required
                aria-label="Komentar"
                placeholder="Tulis komentar atau testimoni Anda di sini..."
            ></textarea>

            <button type="submit" class="tm-kirim">

                <svg width="34" height="34"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.800"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <path d="M22 2L2 10l8 4 4 8zM22 2L10 14"/>
                </svg>

                Kirim Testimoni
            </button>

        </form>

    </div>
</dialog>

<script>
(function () {

    const modal = document.getElementById('modalTesti');

    document.querySelectorAll('.btn-testi').forEach(function (button) {

        button.addEventListener('click', function () {

            modal.querySelector('form').reset();

            document.getElementById('tmId').value =
                button.dataset.testiId || button.dataset.id;

            modal.showModal();
        });
    });

    modal.querySelector('.tm-close').addEventListener('click', function () {
        modal.close();
    });

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            modal.close();
        }
    });

})();

if (location.search.includes('testimoni=ok')) {
    alert('Terima kasih, komentar Anda sudah tampil di beranda.');
}
</script>

</body>
</html>