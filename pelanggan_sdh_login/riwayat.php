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
   HANYA PESANAN MILIK PELANGGAN YANG LOGIN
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

            d.id_detail,
            d.id_varian,
            d.jumlah,
            d.harga_sewa,
            d.subtotal,

            v.warna,
            v.ukuran,

            pr.nama_produk,
            pr.gambar,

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

                /* Buat kartu pesanan satu kali */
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

                        'varian' => [],

                        'gambar' => '',

                        'total' => (float)$row['total_harga'],

                        'dibayar' => (float)($status === 'lunas' ? $row['total_harga'] : ($status === 'dp' ? $row['total_dp'] : 0)),

                        'expiry' => ''
                    ];
                }

                /* Masukkan detail produk */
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

                    if (
                        empty($pesananList[$idPesanan]['gambar'])
                        && !empty($row['gambar'])
                    ) {
                        $pesananList[$idPesanan]['gambar'] = $row['gambar'];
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

/* Nota yang sudah dibuat admin (yang terbaru per pesanan) */
$jenisNota = [];
$stmt = $conn->prepare("SELECT pb.id_pemesanan, n.jenis_nota FROM nota n
    JOIN pembayaran pb ON pb.id_pembayaran = n.id_pembayaran
    JOIN pemesanan p ON p.id_pemesanan = pb.id_pemesanan
    WHERE p.id_pelanggan = ? ORDER BY n.id_nota");
$stmt->bind_param('i', $idPelanggan);
$stmt->execute();
foreach ($stmt->get_result() as $n) {
    $jenisNota[(int)$n['id_pemesanan']] = $n['jenis_nota'];
}
$stmt->close();

/* Ubah menjadi array biasa */
$pesananList = array_values($pesananList);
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

* {
    box-sizing: border-box;
}

body {
    margin: 0 !important;
    padding: 0 !important;
    width: 100%;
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
</style>
<style>.variant-left{display:flex;align-items:flex-start}.variant-item{align-items:center}.booking-card .btn-testi{border-radius:999px;font-size:12px;padding:10px 18px;align-self:flex-start}</style>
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
                                    <span class="badge badge-dp">Menunggu Konfirmasi</span>
                                <?php elseif ($p['status'] === 'gagal'): ?>
                                    <span class="badge badge-dp">Gagal</span>
                                <?php elseif ($p['status'] === 'lunas'): ?>

                                    <span class="badge badge-lunas">
                                        Lunas
                                    </span>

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
                                    <span>▣</span>
                                    Tanggal sewa:
                                    <?= htmlspecialchars($p['tanggal']); ?>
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

                                                <div>
                                                    <?php preg_match('/#[0-9a-fA-F]{6}$/', $v['nama'], $m); ?>
                                                    <span class="variant-color" style="display:block;margin:0 0 6px;background:<?= $m[0] ?? '#ccc' ?>"></span>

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

                                <?php if (isset($jenisNota[$p['id_db']]) && $p['status'] !== 'gagal'): ?>

                                    <a href="nota.php?id=<?= urlencode((string)$p['id_db']); ?>" target="_blank">
                                        <?= ($p['status'] === 'lunas' || in_array($jenisNota[$p['id_db']], ['Lunas', 'Pelunasan'], true)) ? 'Nota Lunas' : 'Nota DP' ?>
                                    </a>

                                <?php endif; ?>

                                <?php if ($p['status'] === 'lunas'): ?>
                                    <button type="button" class="btn-testi" data-id="<?= (int)$p['id_db'] ?>">Komentar / Testimoni</button>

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

<script>
/* FILTER STATUS */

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

<?php include __DIR__ . '/../include_login/footer.php'; ?>

<dialog id="dlgTesti" style="border:0;border-radius:16px;padding:24px;width:min(420px,90vw)">
<form method="post" action="testimoni.php" style="display:grid;gap:12px">
<h3 style="margin:0">Komentar / Testimoni</h3>
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_testi'] ??= bin2hex(random_bytes(16))) ?>">
<input type="hidden" name="id" id="testiId">
<label>Penilaian <select name="rating"><option value="5">★★★★★</option><option value="4">★★★★</option><option value="3">★★★</option><option value="2">★★</option><option value="1">★</option></select></label>
<textarea name="komentar" rows="4" maxlength="500" required placeholder="Ceritakan pengalaman sewa Anda"></textarea>
<button type="submit">Kirim komentar</button>
<button type="button" onclick="this.closest('dialog').close()">Batal</button>
</form></dialog>
<style>.btn-testi{cursor:pointer;border:1px solid #8f4f6f;background:#fff;color:#8f4f6f;border-radius:8px;padding:8px 12px;font:inherit}</style>
<script>
document.querySelectorAll('.btn-testi').forEach(b => b.addEventListener('click', () => { document.getElementById('testiId').value = b.dataset.id; document.getElementById('dlgTesti').showModal(); }));
if (location.search.includes('testimoni=ok')) alert('Terima kasih, komentar Anda sudah tampil di beranda.');
</script>
</body>
</html>
