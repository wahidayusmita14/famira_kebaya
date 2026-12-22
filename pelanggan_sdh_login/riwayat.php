
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
<<<<<<< HEAD

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config.php';

/*
|--------------------------------------------------------------------------
| DATA BOOKING DEMO
| Data disimpan di session supaya status tidak kembali seperti semula
| setiap halaman di-refresh.
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['riwayat_pesanan_demo'])) {

    $batasWaktu = date('Y-m-d H:i:s', strtotime('+1 day'));

    $_SESSION['riwayat_pesanan_demo'] = [
        [
            'id' => 'FMR-202612001',
            'nama' => 'Kebaya Jagan',
            'tanggal' => '20-25 Des 2026',
            'pengembalian' => '25 Des 2026',
            'status' => 'dp',
            'varian' => [
                ['nama' => 'Biru Navy', 'ukuran' => 'M', 'jumlah' => 1, 'harga' => 75000],
                ['nama' => 'Hitam', 'ukuran' => 'M', 'jumlah' => 3, 'harga' => 225000]
            ],
            'total' => 300000,
            'expiry' => $batasWaktu
        ],
        [
            'id' => 'FMR-202612002',
            'nama' => 'Kebaya Jagan',
            'tanggal' => '22-25 Des 2026',
            'pengembalian' => '25 Des 2026',
            'status' => 'belum',
            'varian' => [
                ['nama' => 'Biru Navy', 'ukuran' => 'M', 'jumlah' => 1, 'harga' => 150000]
            ],
            'total' => 150000,
            'expiry' => $batasWaktu
        ],
        [
            'id' => 'FMR-202612003',
            'nama' => 'Kebaya Jagan',
            'tanggal' => '23-27 Des 2026',
            'pengembalian' => '27 Des 2026',
            'status' => 'lunas',
            'varian' => [
                ['nama' => 'Hitam', 'ukuran' => 'M', 'jumlah' => 1, 'harga' => 225000]
            ],
            'total' => 225000,
            'expiry' => ''
        ],
        [
            'id' => 'FMR-202612004',
            'nama' => 'Kebaya Jagan',
            'tanggal' => '15-20 Des 2026',
            'pengembalian' => '20 Des 2026',
            'status' => 'gagal',
            'varian' => [
                ['nama' => 'Biru Navy', 'ukuran' => 'L', 'jumlah' => 1, 'harga' => 150000]
            ],
            'total' => 150000,
            'expiry' => ''
        ]
    ];
}

/*
|--------------------------------------------------------------------------
| CEK BATAS WAKTU
| Jika waktu habis, status otomatis berubah menjadi gagal.
|--------------------------------------------------------------------------
*/

foreach ($_SESSION['riwayat_pesanan_demo'] as &$pesanan) {

    if (
        in_array($pesanan['status'], ['dp', 'belum']) &&
        !empty($pesanan['expiry']) &&
        strtotime($pesanan['expiry']) <= time()
    ) {
        $pesanan['status'] = 'gagal';
    }

}

unset($pesanan);

$pesananList = $_SESSION['riwayat_pesanan_demo'];

function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
=======
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config.php';

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/* Ambil ID pelanggan yang sedang login */
$idPelanggan = (int)($_SESSION['id_pelanggan'] ?? 0);
if ($idPelanggan <= 0 && !empty($_SESSION['email'])) {
    $stmtUser = $conn->prepare("SELECT id_pelanggan FROM pelanggan WHERE email = ? LIMIT 1");
    if ($stmtUser) {
        $emailLogin = (string)$_SESSION['email'];
        $stmtUser->bind_param('s', $emailLogin);
        $stmtUser->execute();
        $userRow = $stmtUser->get_result()->fetch_assoc();
        if ($userRow) $idPelanggan = (int)$userRow['id_pelanggan'];
        $stmtUser->close();
    }
}
if ($idPelanggan <= 0 && !empty($_SESSION['nama_pelanggan'])) {
    $stmtUser = $conn->prepare("SELECT id_pelanggan FROM pelanggan WHERE nama_lengkap = ? LIMIT 2");
    if ($stmtUser) {
        $namaLogin = (string)$_SESSION['nama_pelanggan'];
        $stmtUser->bind_param('s', $namaLogin);
        $stmtUser->execute();
        $resUser = $stmtUser->get_result();
        if ($resUser && $resUser->num_rows === 1 && ($userRow = $resUser->fetch_assoc())) {
            $idPelanggan = (int)$userRow['id_pelanggan'];
        }
        $stmtUser->close();
    }
}

$pesananList = [];
$errorRiwayat = '';

if ($idPelanggan > 0) {
    $sqlRiwayat = "
        SELECT
            p.id_pemesanan, p.tgl_mulai_sewa, p.tgl_pengembalian,
            p.total_harga, p.total_dp, p.status_pemesanan,
            d.jumlah, d.harga_sewa, d.subtotal,
            pr.nama_produk, pr.gambar,
            v.warna, v.ukuran,
            pay.status_pembayaran, pay.jumlah_bayar
        FROM pemesanan p
        LEFT JOIN detail_pemesanan d ON d.id_pemesanan = p.id_pemesanan
        LEFT JOIN varian_produk v ON v.id_varian = d.id_varian
        LEFT JOIN produk pr ON pr.id_produk = v.id_produk
        LEFT JOIN (
            SELECT pb1.*
            FROM pembayaran pb1
            INNER JOIN (
                SELECT id_pemesanan, MAX(id_pembayaran) AS max_id
                FROM pembayaran GROUP BY id_pemesanan
            ) pb2 ON pb2.max_id = pb1.id_pembayaran
        ) pay ON pay.id_pemesanan = p.id_pemesanan
        WHERE p.id_pelanggan = ?
        ORDER BY p.id_pemesanan DESC
    ";
    $stmtRiwayat = $conn->prepare($sqlRiwayat);
    if ($stmtRiwayat) {
        $stmtRiwayat->bind_param('i', $idPelanggan);
        if ($stmtRiwayat->execute()) {
            $hasil = $stmtRiwayat->get_result();
            while ($row = $hasil->fetch_assoc()) {
                $id = (int)$row['id_pemesanan'];
                if (!isset($pesananList[$id])) {
                    $statusDb = $row['status_pemesanan'] ?? 'Belum Bayar';
                    $statusBayar = $row['status_pembayaran'] ?? '';
                    if ($statusDb === 'Lunas') {
                        $status = 'lunas';
                    } elseif ($statusDb === 'DP 50%') {
                        $status = 'dp';
                    } else {
                        $status = 'belum';
                    }
                    $mulai = !empty($row['tgl_mulai_sewa']) ? date('d M Y', strtotime($row['tgl_mulai_sewa'])) : '-';
                    $akhir = !empty($row['tgl_pengembalian']) ? date('d M Y', strtotime($row['tgl_pengembalian'])) : '-';
                    $pesananList[$id] = [
                        'id' => 'FMR-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT),
                        'id_db' => $id,
                        'nama' => $row['nama_produk'] ?: 'Detail produk tidak tersedia',
                        'tanggal' => $mulai . ' - ' . $akhir,
                        'pengembalian' => $akhir,
                        'status' => $status,
                        'varian' => [],
                        'total' => (int)$row['total_harga'],
                        'dibayar' => (int)($row['jumlah_bayar'] ?? 0),
                        'expiry' => ''
                    ];
                }
                if (!empty($row['nama_produk'])) {
                    $pesananList[$id]['varian'][] = [
                        'nama' => $row['warna'] ?? '-',
                        'ukuran' => $row['ukuran'] ?? '-',
                        'jumlah' => (int)$row['jumlah'],
                        'harga' => (int)$row['subtotal']
                    ];
                    if (count($pesananList[$id]['varian']) === 1 && !empty($row['gambar'])) {
                        $pesananList[$id]['gambar'] = $row['gambar'];
                    }
                }
            }
        } else {
            $errorRiwayat = 'Data riwayat gagal dibaca: ' . $stmtRiwayat->error;
        }
        $stmtRiwayat->close();
    } else {
        $errorRiwayat = 'Query riwayat gagal disiapkan: ' . $conn->error;
    }
}
$pesananList = array_values($pesananList);
>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Riwayat Booking | Famira Kebaya</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Kapakana&family=Poppins:wght@300;400;500;600&display=swap"
      rel="stylesheet">
<style>
:root {
    --primary: #8f4f6f;
    --rose: #c48181;
    --blush: #ffc6c6;
    --wine: #932e2e;
    --font-main: "Poppins", sans-serif;
    --font-serif: "Cardo", serif;
}

.riwayat-page,
.riwayat-page * {
    box-sizing: border-box;
}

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

/* BANNER SAKURA */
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
    align-items: center;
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

/* TOMBOL BAYAR */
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

.riwayat-page .booking-countdown {
    font-size: 11px;
    color: #a17e87;
}

.riwayat-page .booking-countdown strong {
    color: #bd667c;
    font-size: 13px;
    font-weight: 600;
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

<div class="riwayat-page">

    <!-- BANNER SAKURA -->
    <section class="riwayat-banner">
        <img src="sakura%20(1).png" alt="Riwayat Booking">
    </section>

    <main class="wrap">

        <!-- FILTER STATUS -->
        <section class="filter-section">

            <h2 class="section-title">Riwayat Booking</h2>

            <div class="filter-list">
                <button class="filter-btn active" data-filter="semua">Semua</button>
                <button class="filter-btn" data-filter="lunas">Lunas</button>
                <button class="filter-btn" data-filter="dp">Down Payment</button>
                <button class="filter-btn" data-filter="belum">Belum Bayar</button>
                <button class="filter-btn" data-filter="gagal">Gagal</button>
            </div>

        </section>

        <!-- DAFTAR BOOKING -->
        <section id="booking-list">

<<<<<<< HEAD
=======
            <?php if ($errorRiwayat !== ''): ?>
                <div class="empty-state show"><?= htmlspecialchars($errorRiwayat); ?></div>
            <?php elseif (!$pesananList): ?>
                <div class="empty-state show">Belum ada riwayat pemesanan.</div>
            <?php endif; ?>

>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
            <?php foreach ($pesananList as $p): ?>

            <article class="booking-card"
                     data-status="<?= htmlspecialchars($p['status']); ?>">

                <div class="booking-top">

                    <div class="booking-number">
                        No. Pesanan: <?= htmlspecialchars($p['id']); ?>
                    </div>

                    <div class="booking-badges">

                        <span class="badge badge-transaksi">Transaksi</span>

                        <?php if ($p['status'] === 'dp'): ?>
                            <span class="badge badge-dp">Down Payment 50%</span>

                        <?php elseif ($p['status'] === 'belum'): ?>
                            <span class="badge badge-belum">Belum Bayar</span>

                        <?php elseif ($p['status'] === 'lunas'): ?>
                            <span class="badge badge-lunas">Lunas</span>

                        <?php else: ?>
                            <span class="badge badge-gagal">Gagal</span>
                        <?php endif; ?>

                    </div>
                </div>

                <div class="booking-content">

<<<<<<< HEAD
                    <img src="kebaya.png"
                         alt="Kebaya Jagan"
=======
                    <img src="<?= htmlspecialchars(!empty($p['gambar']) ? '../' . ltrim($p['gambar'], '/') : 'kebaya.png'); ?>"
                         alt="<?= htmlspecialchars($p['nama']); ?>"
>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
                         class="booking-photo">

                    <div class="booking-info">

                        <h3><?= htmlspecialchars($p['nama']); ?></h3>

                        <p class="booking-date">
                            <span>▣</span>
                            Tanggal sewa: <?= htmlspecialchars($p['tanggal']); ?>
                        </p>

                        <p class="booking-date">
                            <span>◷</span>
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

                                    <span class="variant-color"
                                        style="background:<?= $v['nama'] === 'Hitam' ? '#222' : '#183b79'; ?>">
                                    </span>

                                    <div>
                                        <strong><?= htmlspecialchars($v['nama']); ?></strong>

                                        <small>
                                            Ukuran: <?= htmlspecialchars($v['ukuran']); ?>
                                            | Jumlah: <?= (int)$v['jumlah']; ?> buah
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
                            <span><?= rupiah($p['total']); ?></span>
                        </div>

                        <?php if ($p['status'] === 'dp'): ?>

                            <div class="booking-total">
                                <span>Sudah dibayar</span>
<<<<<<< HEAD
                                <span><?= rupiah($p['total'] * 0.5); ?></span>
=======
                                <span><?= rupiah($p['dibayar']); ?></span>
>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
                            </div>

                            <div class="booking-total">
                                <span>Belum dibayar</span>
<<<<<<< HEAD
                                <span><?= rupiah($p['total'] * 0.5); ?></span>
=======
                                <span><?= rupiah(max(0, $p['total'] - $p['dibayar'])); ?></span>
>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
                            </div>

                        <?php endif; ?>

                    </div>
                </div>

                <div class="booking-bottom">

                    <div class="booking-actions">

<<<<<<< HEAD
                        <a href="detail_pesanan.php?id=<?= urlencode($p['id']); ?>">
=======
                        <a href="detail_pesanan.php?id=<?= urlencode((string)($p['id_db'] ?? $p['id'])); ?>">
>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
                            Lihat Detail
                        </a>

                        <?php if ($p['status'] === 'dp'): ?>

<<<<<<< HEAD
                            <a href="pembayaran.php?id=<?= urlencode($p['id']); ?>">
=======
                            <a href="pembayaran.php?id=<?= urlencode((string)($p['id_db'] ?? $p['id'])); ?>">
>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
                                Bukti Transaksi
                            </a>

                        <?php endif; ?>

                        <?php if ($p['status'] === 'lunas'): ?>

<<<<<<< HEAD
                            <a href="nota.php?id=<?= urlencode($p['id']); ?>">
=======
                            <a href="nota.php?id=<?= urlencode((string)($p['id_db'] ?? $p['id'])); ?>">
>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
                                Cetak Nota
                            </a>

                        <?php endif; ?>

                    </div>

                    <?php if ($p['status'] === 'belum'): ?>

<<<<<<< HEAD
                        <a href="pembayaran.php?id=<?= urlencode($p['id']); ?>"
=======
                        <a href="pembayaran.php?id=<?= urlencode((string)($p['id_db'] ?? $p['id'])); ?>"
>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
                           class="payment-main">
                            Lakukan Pembayaran
                        </a>

                    <?php elseif ($p['status'] === 'dp'): ?>

<<<<<<< HEAD
                        <a href="pembayaran.php?id=<?= urlencode($p['id']); ?>"
=======
                        <a href="pembayaran.php?id=<?= urlencode((string)($p['id_db'] ?? $p['id'])); ?>"
>>>>>>> 91196352371c3deee8397c5bb172c95e442644b9
                           class="payment-main">
                            Lunasi Pembayaran
                        </a>

                    <?php endif; ?>

                    <?php if (
                        !empty($p['expiry']) &&
                        in_array($p['status'], ['dp', 'belum'])
                    ): ?>

                        <div class="booking-countdown">
                            Batas pembayaran:
                            <strong class="timer"
                                data-expiry="<?= htmlspecialchars($p['expiry']); ?>">
                                24:00:00
                            </strong>
                        </div>

                    <?php elseif ($p['status'] === 'gagal'): ?>

                        <div class="booking-countdown">
                            <strong>Waktu pembayaran telah habis</strong>
                        </div>

                    <?php endif; ?>

                </div>

            </article>

            <?php endforeach; ?>

        </section>

        <div class="empty-state" id="empty-state">
            Belum ada riwayat booking dengan status ini.
        </div>

    </main>
</div>

<script>
// FILTER STATUS
const filterButtons = document.querySelectorAll('.filter-btn');
const bookingCards = document.querySelectorAll('.booking-card');
const emptyState = document.getElementById('empty-state');

filterButtons.forEach(button => {

    button.addEventListener('click', function() {

        filterButtons.forEach(btn => btn.classList.remove('active'));
        this.classList.add('active');

        const filter = this.dataset.filter;
        let jumlahTampil = 0;

        bookingCards.forEach(card => {

            const cocok = filter === 'semua' ||
                          card.dataset.status === filter;

            card.style.display = cocok ? 'block' : 'none';

            if (cocok) jumlahTampil++;
        });

        emptyState.classList.toggle('show', jumlahTampil === 0);
    });

});


// COUNTDOWN 24 JAM
let waktuHabis = false;

function updateTimers() {

    document.querySelectorAll('.timer').forEach(timer => {

        const expiry = new Date(
            timer.dataset.expiry.replace(' ', 'T')
        ).getTime();

        const now = new Date().getTime();
        const distance = expiry - now;

        if (distance <= 0) {
            timer.textContent = '00:00:00';
            waktuHabis = true;
            return;
        }

        const hours = Math.floor(distance / 3600000);
        const minutes = Math.floor((distance % 3600000) / 60000);
        const seconds = Math.floor((distance % 60000) / 1000);

        timer.textContent =
            String(hours).padStart(2, '0') + ':' +
            String(minutes).padStart(2, '0') + ':' +
            String(seconds).padStart(2, '0');
    });

    /*
       Ketika countdown habis, halaman dimuat ulang.
       PHP kemudian memeriksa expiry dan mengubah status
       menjadi gagal di session.
    */

    if (waktuHabis) {
        window.location.reload();
    }
}

updateTimers();
setInterval(updateTimers, 1000);
</script>

<?php include __DIR__ . '/../include_login/footer.php'; ?>

</body>
</html>
