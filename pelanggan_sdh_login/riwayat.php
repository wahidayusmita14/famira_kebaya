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
            (SELECT GROUP_CONCAT(x.gambar) FROM varian_produk x WHERE x.id_produk = pr.id_produk) AS foto_lain,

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

                        'bisa_edit' => $row['status_pemesanan'] === 'Belum Bayar' && empty($row['deleted_at']),

                        'varian' => [],

                        'gambar' => '',

                        'total' => (float)$row['total_harga'],

                        'dibayar' => (float)($status === 'lunas' ? $row['total_harga'] : ($status === 'dp' ? $row['total_dp'] : 0)),

                        /* Sisa detik untuk membayar (0 = tidak ada hitung mundur) */
                        'sisa' => ($statusDatabase === 'Belum Bayar' && empty($row['deleted_at']))
                            ? max(0, (int)$row['sisa_detik'])
                            : 0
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

                    /* Foto warna yang dipesan, lalu foto utama, lalu foto lain dari kebaya yang sama.
                       Hanya file yang benar-benar ada yang dipakai. */
                    if (empty($pesananList[$idPesanan]['gambar'])) {
                        $calon = array_merge(
                            [$row['foto_warna'], $row['gambar']],
                            explode(',', (string)$row['foto_lain'])
                        );
                        foreach ($calon as $foto) {
                            if ($foto && is_file(__DIR__ . '/../assets/img/kebaya/' . basename($foto))) {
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

<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Kapakana&family=Poppins:wght@300;400;500;600;700;800&display=swap"
      rel="stylesheet">

<link rel="stylesheet" href="asset/riwayat.css?v=<?= (int) @filemtime(__DIR__ . '/asset/riwayat.css') ?>">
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
                                    <span><i class="fa-solid fa-box" aria-hidden="true"></i></span>
                                    Tanggal sewa:
                                    <?= htmlspecialchars($p['tanggal']); ?>
                                </p>

                                <p class="booking-date">
                                    <span><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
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

                                <?php if ($p['bisa_edit']): ?>
                                    <a href="pemesanan.php?edit=<?= (int)$p['id_db']; ?>">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                                    </a>
                                <?php endif; ?>

                                <?php if (
                                    isset($jenisNota[$p['id_db']]) &&
                                    $p['status'] !== 'gagal'
                                ): ?>
                                    <a href="nota.php?id=<?= urlencode((string)$p['id_db']); ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        <?= (
                                            $p['status'] === 'lunas' ||
                                            in_array(
                                                $jenisNota[$p['id_db']],
                                                ['Lunas', 'Pelunasan'],
                                                true
                                            )
                                        ) ? 'Nota Lunas' : 'Nota DP' ?>
                                    </a>
                                <?php endif; ?>

                                <?php if ($p['status'] === 'lunas'): ?>
                                    <button type="button" class="btn-testi" data-testi-id="<?= (int)$p['id_db'] ?>">Komentar / Testimoni</button>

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

<script src="asset/riwayat.js?v=<?= (int) @filemtime(__DIR__ . '/asset/riwayat.js') ?>"></script>

<script src="asset/riwayat-2.js?v=<?= (int) @filemtime(__DIR__ . '/asset/riwayat-2.js') ?>"></script>

<?php include __DIR__ . '/../include_login/footer.php'; ?>

<?php // Pop up testimoni. Include di riwayat.php (setelah session_start / guard.php), sebelum </body>
if (empty($_SESSION['csrf_testi'])) $_SESSION['csrf_testi'] = bin2hex(random_bytes(32));
?>
<link rel="stylesheet" href="asset/riwayat-2.css?v=<?= (int) @filemtime(__DIR__ . '/asset/riwayat-2.css') ?>">

<dialog class="tm" id="modalTesti" aria-labelledby="tmJudul">
  <div class="tm-card">
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
      <symbol id="tm-bunga" viewBox="0 0 170 150">
        <path d="M0 0H165C130 5 118 42 82 46C40 52 36 92 0 140Z" fill="#f9dbe0"/>
        <path d="M45 62Q75 40 140 34M50 60Q58 90 100 98M48 60Q30 90 24 115" stroke="#c97f91" stroke-width="2" fill="none"/>
        <g fill="#e7a3b1" opacity=".8">
          <path d="M80 40Q82 8 108 4Q108 32 80 40ZM28 100Q6 108 12 136Q36 124 28 100Z"/>
          <circle cx="138" cy="35" r="9"/><circle cx="125" cy="57" r="7"/><circle cx="100" cy="98" r="10"/>
        </g>
        <g fill="#f0b4c0" stroke="#dc8fa0">
          <g transform="translate(45 60)">
            <ellipse cy="-19" rx="13" ry="19"/><ellipse cy="-19" rx="13" ry="19" transform="rotate(72)"/>
            <ellipse cy="-19" rx="13" ry="19" transform="rotate(144)"/><ellipse cy="-19" rx="13" ry="19" transform="rotate(216)"/>
            <ellipse cy="-19" rx="13" ry="19" transform="rotate(288)"/><circle r="7" fill="#c9687f"/>
          </g>
        </g>
      </symbol>
    </svg>
    <svg class="tm-deco atas" viewBox="0 0 170 150" aria-hidden="true"><use href="#tm-bunga"/></svg>
    <svg class="tm-deco bawah" viewBox="0 0 170 150" aria-hidden="true"><use href="#tm-bunga"/></svg>

    <div class="tm-badge" aria-hidden="true">
      <svg width="62" viewBox="0 0 64 60"><path fill="#94406a" d="M8 2h48a7 7 0 017 7v31a7 7 0 01-7 7H24L9 59V47H8a7 7 0 01-7-7V9a7 7 0 017-7z"/><path fill="#f8b93b" d="M32 10l4.4 9.2 10 1.3-7.3 7 1.9 10-9-4.900-9 4.900 1.900-10-7.300-7 10-1.300z"/></svg>
    </div>
    <svg class="tm-spark kiri" viewBox="0 0 34 50" aria-hidden="true"><path d="M12 0Q14 10 23 12Q14 14 12 24Q10 14 1 12Q10 10 12 0ZM23 24Q25 34 34 36Q25 38 23 48Q21 38 12 36Q21 34 23 24Z"/></svg>
    <svg class="tm-spark kanan" viewBox="0 0 34 50" aria-hidden="true"><path d="M12 0Q14 10 23 12Q14 14 12 24Q10 14 1 12Q10 10 12 0ZM23 24Q25 34 34 36Q25 38 23 48Q21 38 12 36Q21 34 23 24Z"/></svg>

    <button type="button" class="tm-close" aria-label="Tutup">&times;</button>

    <h2 id="tmJudul">Komentar / Testimoni</h2>
    <div class="tm-pita" aria-hidden="true">
      <svg width="44" height="28" viewBox="0 0 44 28" fill="none" stroke="#d9879f" stroke-width="2.500" stroke-linejoin="round"><path d="M22 12C14 2 3 1 3 11S15 17 22 12C30 2 41 1 41 11S29 17 22 12ZM22 13L14 26M22 13L30 26"/></svg>
    </div>
    <p class="tm-sub">Ceritakan pengalaman sewa Anda</p>

    <form method="post" action="testimoni.php">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_testi']) ?>">
      <input type="hidden" name="id" id="tmId">
      <div class="tm-rating" role="radiogroup" aria-label="Rating Anda">
        <span class="tm-label"><b>&#9733;</b>Rating Anda :</span>
        <div class="tm-stars">
          <?php for ($i = 5; $i >= 1; $i--): ?>
          <input type="radio" name="rating" id="tm<?= $i ?>" value="<?= $i ?>" required>
          <label for="tm<?= $i ?>" title="<?= $i ?> bintang" aria-label="<?= $i ?> bintang"><svg viewBox="0 0 24 24"><path d="M12 2l3 6.3 6.9.9-5 4.800 1.300 6.900L12 17.500l-6.200 3.400L7.100 14l-5-4.800L9 8.300z"/></svg></label>
          <?php endfor; ?>
        </div>
      </div>
      <textarea name="komentar" maxlength="500" required aria-label="Komentar" placeholder="Tulis komentar atau testimoni Anda di sini..."></textarea>
      <button type="submit" class="tm-kirim">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.800" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L2 10l8 4 4 8zM22 2L10 14"/></svg>
        Kirim Testimoni
      </button>
    </form>
  </div>
</dialog>

<script src="asset/riwayat-3.js?v=<?= (int) @filemtime(__DIR__ . '/asset/riwayat-3.js') ?>"></script>

<link rel="stylesheet" href="asset/riwayat-3.css?v=<?= (int) @filemtime(__DIR__ . '/asset/riwayat-3.css') ?>">
<script src="asset/riwayat-4.js?v=<?= (int) @filemtime(__DIR__ . '/asset/riwayat-4.js') ?>"></script>
</body>
</html>