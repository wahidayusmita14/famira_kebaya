
<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';

/* =========================================
   FUNGSI DASAR
========================================= */

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* =========================================
   CEK SESSION PELANGGAN
========================================= */

$idPelanggan = (int)($_SESSION['id_pelanggan'] ?? 0);

if ($idPelanggan <= 0) {
    $email = $_SESSION['email'] ?? '';

    if ($email !== '') {
        $stmt = $conn->prepare("
            SELECT id_pelanggan
            FROM pelanggan
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $pelanggan = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($pelanggan) {
            $idPelanggan = (int)$pelanggan['id_pelanggan'];

            $_SESSION['id_pelanggan'] = $idPelanggan;
            $_SESSION['user_id'] = $idPelanggan;
        }
    }
}

if ($idPelanggan <= 0) {
    die('ID pelanggan tidak ditemukan. Silakan logout dan login kembali.');
}

$namaPelanggan = $_SESSION['nama_pelanggan']
    ?? $_SESSION['nama_lengkap']
    ?? 'Pelanggan';

$pesanError = '';

/* =========================================
   PERBARUI PESANAN KEDALUWARSA
========================================= */

$conn->query("
    UPDATE pemesanan
    SET status_pemesanan = 'Gagal'
    WHERE status_pemesanan = 'Belum Bayar'
      AND batas_pembayaran IS NOT NULL
      AND batas_pembayaran <= NOW()
");

/* =========================================
   PROSES SIMPAN PEMESANAN
========================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_pemesanan'])
) {

    $items = json_decode($_POST['items_json'] ?? '[]', true);

    $tglMulai = $_POST['tgl_mulai_sewa'] ?? '';
    $tglKembali = $_POST['tgl_pengembalian'] ?? '';

    if (!is_array($items) || count($items) === 0) {

        $pesanError = 'Keranjang masih kosong.';

    } elseif (!$tglMulai || !$tglKembali) {

        $pesanError = 'Tanggal sewa wajib diisi.';

    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglMulai) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglKembali) ||
        $tglKembali <= $tglMulai
    ) {

        $pesanError = 'Tanggal pengembalian harus setelah tanggal mulai sewa.';

    } elseif (
        !isset($_FILES['foto_ktp']) ||
        $_FILES['foto_ktp']['error'] !== UPLOAD_ERR_OK
    ) {

        $pesanError = 'Silakan unggah KTP terlebih dahulu.';

    } else {

        $ktp = $_FILES['foto_ktp'];

        $ext = strtolower(
            pathinfo($ktp['name'], PATHINFO_EXTENSION)
        );

        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

        if (!in_array($ext, $allowed, true)) {

            $pesanError = 'Format KTP tidak diperbolehkan.';

        } elseif ($ktp['size'] > 5 * 1024 * 1024) {

            $pesanError = 'Ukuran KTP maksimal 5 MB.';

        } else {

            $folder = __DIR__ . '/../uploads/ktp/';

            if (!is_dir($folder)) {
                mkdir($folder, 0775, true);
            }

            $namaFile = 'ktp_' . $idPelanggan . '_' .
                time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

            $pathFile = $folder . $namaFile;
            $pathDB = 'uploads/ktp/' . $namaFile;

            if (!move_uploaded_file($ktp['tmp_name'], $pathFile)) {

                $pesanError = 'Gagal menyimpan KTP.';

            } else {
<<<<<<< HEAD
=======
                $namaBukti = 'bukti_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $extBukti;
                $relativeBukti = 'uploads/bukti_pembayaran/' . $namaBukti;
                if (move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $buktiDir . $namaBukti)) {
                    $idPemesanan = (int)$pending['id_pemesanan'];
                    $pilihanBayar = strtolower(trim((string)($_POST['pilihan_pembayaran'] ?? '')));
                    $totalPesanan = (int)($pending['total'] ?? 0);
                    $nominalDp = (int)($pending['dp'] ?? (int)ceil($totalPesanan / 2));
                    if (!in_array($pilihanBayar, ['dp', 'lunas'], true)) {
                        @unlink($buktiDir . $namaBukti);
                        $pesanError = 'Pilih DP 50% atau Lunas terlebih dahulu.';
                    } else {
                    $jumlahBayar = $pilihanBayar === 'lunas' ? $totalPesanan : $nominalDp;
                    $jenisPembayaran = $pilihanBayar === 'lunas' ? 'Pelunasan - Transfer Bank' : 'DP 50% - Transfer Bank';
                    $statusPembayaran = 'Belum Bayar'; // menunggu diperiksa admin
                    $statusPemesananBaru = $pilihanBayar === 'lunas' ? 'Lunas' : 'DP 50%';
                    $metode = 'transfer';
>>>>>>> df03996029ec4b5fca990ebe81168eac068863ae

                $detailPesanan = [];
                $totalHarga = 0;
                $transaksiDimulai = false;

                try {

                    /* CEK PRODUK DAN STOK */

                    foreach ($items as $item) {

                        $namaProduk = trim($item['name'] ?? '');
                        $warna = trim($item['color'] ?? '');
                        $ukuran = trim($item['size'] ?? '');
                        $jumlah = (int)($item['quantity'] ?? 0);

                        if (
                            $namaProduk === '' ||
                            $warna === '' ||
                            $ukuran === '' ||
                            $jumlah <= 0
                        ) {
                            throw new Exception(
                                'Data keranjang tidak valid.'
                            );
                        }

<<<<<<< HEAD
                        $stmt = $conn->prepare("
                            SELECT
                                v.id_varian,
                                v.stok_tersedia,
                                p.harga_sewa
                            FROM varian_produk v
                            JOIN produk p
                                ON p.id_produk = v.id_produk
                            WHERE p.nama_produk = ?
                              AND v.warna = ?
                              AND v.ukuran = ?
                            LIMIT 1
                        ");

                        $stmt->bind_param(
                            "sss",
                            $namaProduk,
                            $warna,
                            $ukuran
                        );

                        $stmt->execute();

                        $varian = $stmt->get_result()->fetch_assoc();

                        $stmt->close();

                        if (!$varian) {
                            throw new Exception(
                                "Varian $namaProduk tidak ditemukan."
                            );
=======
                        if ($okBayar) {
                            $conn->query("UPDATE pemesanan SET status_pemesanan = 'Menunggu Konfirmasi' WHERE id_pemesanan = " . (int)$idPemesanan . " AND status_pemesanan = 'Belum Bayar'");
                            $_SESSION['famira_checkout_pending']['bukti_pembayaran'] = $relativeBukti;
                            $_SESSION['famira_checkout_pending']['status_pembayaran'] = 'Menunggu verifikasi';
                            header('Location: pemesanan.php?bukti=1');
                            exit;
                        } else {
                            @unlink($buktiDir . $namaBukti);
                            $pesanError = 'Bukti gagal disimpan ke database: ' . $errBayar;
>>>>>>> df03996029ec4b5fca990ebe81168eac068863ae
                        }

                        if (
                            $jumlah > (int)$varian['stok_tersedia']
                        ) {
                            throw new Exception(
                                "Stok $namaProduk tidak mencukupi."
                            );
                        }

                        $harga = (int)$varian['harga_sewa'];
                        $subtotal = $harga * $jumlah;

                        $detailPesanan[] = [
                            'id_varian' => (int)$varian['id_varian'],
                            'jumlah' => $jumlah,
                            'harga' => $harga,
                            'subtotal' => $subtotal
                        ];

                        $totalHarga += $subtotal;
                    }
<<<<<<< HEAD

                    if ($totalHarga <= 0) {
                        throw new Exception(
                            'Total pesanan tidak valid.'
                        );
                    }

                    /* DATA PEMESANAN */

                    $totalDP = (int)ceil($totalHarga / 2);

                    $tanggalPesan = date('Y-m-d');

                    $batasPembayaran = date(
                        'Y-m-d H:i:s',
                        time() + 86400
                    );

                    $status = 'Belum Bayar';

                    /* MULAI TRANSAKSI DATABASE */

                    $conn->begin_transaction();
                    $transaksiDimulai = true;

                    /* SIMPAN PEMESANAN */

                    $stmt = $conn->prepare("
                        INSERT INTO pemesanan (
                            id_pelanggan,
                            tgl_pemesanan,
                            tgl_mulai_sewa,
                            tgl_pengembalian,
                            batas_pembayaran,
                            total_harga,
                            total_dp,
                            foto_ktp,
                            status_pemesanan
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "issssiiss",
                        $idPelanggan,
                        $tanggalPesan,
                        $tglMulai,
                        $tglKembali,
                        $batasPembayaran,
                        $totalHarga,
                        $totalDP,
                        $pathDB,
                        $status
                    );

                    $stmt->execute();

                    $idPemesanan = $conn->insert_id;

                    $stmt->close();

                    /* SIMPAN DETAIL PEMESANAN */

                    $stmtDetail = $conn->prepare("
                        INSERT INTO detail_pemesanan (
                            id_pemesanan,
                            id_varian,
                            jumlah,
                            harga_sewa,
                            subtotal
                        )
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    foreach ($detailPesanan as $detail) {

                        $stmtDetail->bind_param(
                            "iiiii",
                            $idPemesanan,
                            $detail['id_varian'],
                            $detail['jumlah'],
                            $detail['harga'],
                            $detail['subtotal']
                        );

                        $stmtDetail->execute();
                    }

                    $stmtDetail->close();

                    /* SELESAIKAN TRANSAKSI */

                    $conn->commit();
                    $transaksiDimulai = false;

                    /* SIMPAN DATA CHECKOUT KE SESSION */

                    $_SESSION['famira_checkout_pending'] = [
                        'id_pemesanan' => $idPemesanan,
                        'total_harga' => $totalHarga,
                        'total_dp' => $totalDP,
                        'batas_pembayaran' => strtotime(
                            $batasPembayaran
                        ),
                        'tgl_mulai_sewa' => $tglMulai,
                        'tgl_pengembalian' => $tglKembali,
                        'foto_ktp' => $pathDB,
                        'items' => $items
                    ];

                    /* PINDAH KE HALAMAN PEMBAYARAN */

                    header('Location: payment_pemesanan.php');
                    exit;

                } catch (Throwable $e) {

                    if ($transaksiDimulai) {
                        $conn->rollback();
                    }

                    if (file_exists($pathFile)) {
                        unlink($pathFile);
                    }

                    $pesanError = 'Pesanan gagal disimpan: ' .
                        $e->getMessage();
=======
                    }
                } else {
                    $pesanError = 'Upload bukti pembayaran gagal. Periksa izin folder uploads/bukti_pembayaran.';
>>>>>>> df03996029ec4b5fca990ebe81168eac068863ae
                }
            }
        }
    }
}
<<<<<<< HEAD
=======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_pemesanan'])) {
    $itemsJson = $_POST['items_json'] ?? '[]';
    $items = json_decode($itemsJson, true);
    if (!is_array($items) || !$items) {
        $pesanError = 'Keranjang masih kosong. Silakan pilih kebaya terlebih dahulu.';
    } elseif (empty($_POST['tanggal_mulai']) || empty($_POST['tanggal_selesai'])) {
        $pesanError = 'Tanggal sewa dan pengembalian wajib dipilih.';
    } elseif (empty($_FILES['foto_ktp']['name']) || $_FILES['foto_ktp']['error'] !== UPLOAD_ERR_OK) {
        $pesanError = 'Silakan upload foto KTP terlebih dahulu.';
    } else {
        $mulai = $_POST['tanggal_mulai'];
        $selesai = $_POST['tanggal_selesai'];
        $d1 = DateTime::createFromFormat('Y-m-d', $mulai);
        $d2 = DateTime::createFromFormat('Y-m-d', $selesai);
        if (!$d1 || !$d2 || $d2 < $d1) {
            $pesanError = 'Tanggal pengembalian harus sama atau setelah tanggal mulai sewa.';
        } else {
            $ext = strtolower(pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            if (!in_array($ext, $allowed, true) || $_FILES['foto_ktp']['size'] > 5 * 1024 * 1024) {
                $pesanError = 'File harus JPG, PNG, WEBP, atau PDF dengan ukuran maksimal 5 MB.';
            } else {
                // Ambil ID pelanggan dari session login. Fallback nama hanya jika cocok tepat di database.
                $idPelanggan = (int)(
                    $_SESSION['id_pelanggan']
                    ?? $_SESSION['user_id']
                    ?? 0
                );
                if ($idPelanggan <= 0 && !empty($_SESSION['email'])) {
                    $stmtUser = $conn->prepare("SELECT id_pelanggan FROM pelanggan WHERE email = ? LIMIT 1");
                    if ($stmtUser) {
                        $emailLogin = (string)$_SESSION['email'];
                        $stmtUser->bind_param('s', $emailLogin);
                        $stmtUser->execute();
                        $userResult = $stmtUser->get_result();
                        if ($userRow = ($userResult ? $userResult->fetch_assoc() : null)) $idPelanggan = (int)$userRow['id_pelanggan'];
                        $stmtUser->close();
                    }
                }
                if ($idPelanggan <= 0 && !empty($_SESSION['nama_pelanggan'])) {
                    $stmtUser = $conn->prepare("SELECT id_pelanggan FROM pelanggan WHERE nama_lengkap = ? LIMIT 2");
                    if ($stmtUser) {
                        $namaLogin = (string)$_SESSION['nama_pelanggan'];
                        $stmtUser->bind_param('s', $namaLogin);
                        $stmtUser->execute();
                        $userResult = $stmtUser->get_result();
                        if ($userResult && $userResult->num_rows === 1 && ($userRow = $userResult->fetch_assoc())) {
                            $idPelanggan = (int)$userRow['id_pelanggan'];
                        }
                        $stmtUser->close();
                    }
                }

                if ($idPelanggan <= 0) {
                    $pesanError = 'ID pelanggan dari sesi login belum ditemukan. Pastikan login menyimpan $_SESSION["id_pelanggan"] sesuai akun pelanggan.';
                } else {
                    $uploadDir = __DIR__ . '/../uploads/ktp/';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                        $pesanError = 'Folder upload KTP tidak dapat dibuat.';
                    } else {
                        $namaFile = 'ktp_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
                        if (move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $uploadDir . $namaFile)) {
                            $relativeKtp = 'uploads/ktp/' . $namaFile;
                            $detailSiap = [];
                            $totalDatabase = 0;
                            $errorItem = '';

                            // Harga dan ID varian diambil dari database, bukan mempercayai harga dari browser.
                            foreach ($items as $item) {
                                $namaProduk = trim((string)($item['name'] ?? ''));
                                $warna = trim((string)($item['color'] ?? ''));
                                $ukuran = trim((string)($item['size'] ?? ''));
                                $jumlah = (int)($item['quantity'] ?? 1);
                                if ($namaProduk === '' || $warna === '' || $ukuran === '' || $jumlah < 1) {
                                    $errorItem = 'Data nama, warna, ukuran, atau jumlah kebaya tidak lengkap.';
                                    break;
                                }
                                $stmtVarian = $conn->prepare("SELECT v.id_varian, p.harga_sewa FROM varian_produk v INNER JOIN produk p ON p.id_produk = v.id_produk WHERE p.nama_produk = ? AND v.warna = ? AND v.ukuran = ? LIMIT 1");
                                if (!$stmtVarian) {
                                    $errorItem = 'Gagal memeriksa varian produk: ' . $conn->error;
                                    break;
                                }
                                $stmtVarian->bind_param('sss', $namaProduk, $warna, $ukuran);
                                $stmtVarian->execute();
                                $varianResult = $stmtVarian->get_result();
                                $varianRow = $varianResult ? $varianResult->fetch_assoc() : null;
                                $stmtVarian->close();
                                if (!$varianRow) {
                                    $errorItem = 'Varian ' . $namaProduk . ' (' . $warna . ', ukuran ' . $ukuran . ') tidak ditemukan di database.';
                                    break;
                                }
                                $hargaDb = (int)$varianRow['harga_sewa'];
                                $subtotalDb = $hargaDb * $jumlah;
                                $totalDatabase += $subtotalDb;
                                $detailSiap[] = [
                                    'id_varian' => (int)$varianRow['id_varian'],
                                    'jumlah' => $jumlah,
                                    'harga_sewa' => $hargaDb,
                                    'subtotal' => $subtotalDb
                                ];
                            }

                            if ($errorItem !== '') {
                                @unlink($uploadDir . $namaFile);
                                $pesanError = $errorItem;
                            } else {
                                $dpDatabase = (int)ceil($totalDatabase / 2);
                                $tglPemesanan = date('Y-m-d H:i:s');
                                $statusPemesanan = 'Belum Bayar';
                                $conn->begin_transaction();
                                try {
                                    $stmtOrder = $conn->prepare("INSERT INTO pemesanan (id_pelanggan, tgl_pemesanan, tgl_mulai_sewa, tgl_pengembalian, total_harga, total_dp, foto_ktp, status_pemesanan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                                    if (!$stmtOrder) throw new Exception('Gagal menyiapkan data pemesanan: ' . $conn->error);
                                    $stmtOrder->bind_param('isssiiss', $idPelanggan, $tglPemesanan, $mulai, $selesai, $totalDatabase, $dpDatabase, $relativeKtp, $statusPemesanan);
                                    if (!$stmtOrder->execute()) throw new Exception('Gagal menyimpan pemesanan: ' . $stmtOrder->error);
                                    $idPemesananBaru = (int)$conn->insert_id;
                                    $stmtOrder->close();

                                    $stmtDetail = $conn->prepare("INSERT INTO detail_pemesanan (id_pemesanan, id_varian, jumlah, harga_sewa, subtotal) VALUES (?, ?, ?, ?, ?)");
                                    if (!$stmtDetail) throw new Exception('Gagal menyiapkan detail pemesanan: ' . $conn->error);
                                    foreach ($detailSiap as $detail) {
                                        $idVarian = $detail['id_varian'];
                                        $jumlahDetail = $detail['jumlah'];
                                        $hargaDetail = $detail['harga_sewa'];
                                        $subtotalDetail = $detail['subtotal'];
                                        $stmtDetail->bind_param('iiiid', $idPemesananBaru, $idVarian, $jumlahDetail, $hargaDetail, $subtotalDetail);
                                        if (!$stmtDetail->execute()) throw new Exception('Gagal menyimpan detail kebaya: ' . $stmtDetail->error);
                                    }
                                    $stmtDetail->close();
                                    $conn->commit();

                                    $_SESSION['famira_checkout_pending'] = [
                                        'id_pemesanan' => $idPemesananBaru,
                                        'items' => $items,
                                        'tanggal_mulai' => $mulai,
                                        'tanggal_selesai' => $selesai,
                                        'foto_ktp' => $relativeKtp,
                                        'total' => $totalDatabase,
                                        'dp' => $dpDatabase,
                                        'dibuat_pada' => date('Y-m-d H:i:s'),
                                        'batas_pembayaran' => time() + 86400,
                                        'status_pembayaran' => 'Menunggu pembayaran'
                                    ];
                                    header('Location: pemesanan.php?tersimpan=1');
                                    exit;
                                } catch (Throwable $e) {
                                    $conn->rollback();
                                    @unlink($uploadDir . $namaFile);
                                    $pesanError = $e->getMessage();
                                }
                            }
                        } else {
                            $pesanError = 'Upload gagal. Periksa izin folder uploads/ktp.';
                        }
                    }
                }
            }
        }
    }
}
$checkoutTersimpan = !empty($_GET['tersimpan']) && !empty($_SESSION['famira_checkout_pending']);
$checkoutPending = $_SESSION['famira_checkout_pending'] ?? [];
$batasPembayaran = (int)($checkoutPending['batas_pembayaran'] ?? 0);
$pembayaranKedaluwarsa = $batasPembayaran > 0 && time() >= $batasPembayaran;
if ($pembayaranKedaluwarsa && !empty($_SESSION['famira_checkout_pending'])) {
    $_SESSION['famira_checkout_pending']['status_pembayaran'] = 'Gagal - batas waktu pembayaran habis';
}
$namaPelanggan = $_SESSION['nama_pelanggan'] ?? 'Pelanggan';
>>>>>>> df03996029ec4b5fca990ebe81168eac068863ae
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pemesanan | Famira Kebaya</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>

:root {
    --primary: #914d70;
    --dark: #753853;
    --soft: #fff2f2;
    --border: #eadde3;
    --muted: #8a7b82;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #fffafa;
    color: #44333c;
    font-family: 'Plus Jakarta Sans', sans-serif;
}

main {
    width: min(1100px, 92%);
    margin: 50px auto 80px;
}

.page-title {
    text-align: center;
    margin-bottom: 35px;
}

.page-title h1 {
    font-family: 'Playfair Display', serif;
    color: var(--primary);
    font-size: 38px;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 28px;
    margin-bottom: 22px;
}

.panel h2 {
    font-family: 'Playfair Display', serif;
    color: var(--primary);
    margin: 0 0 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.field {
    margin-bottom: 18px;
}

.field label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 9px;
}

.field input {
    width: 100%;
    padding: 13px;
    border: 1px solid var(--border);
    border-radius: 10px;
    font: inherit;
}

.order-summary {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
}

.btn {
    border: 0;
    border-radius: 10px;
    padding: 14px 22px;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
}

.btn-primary {
    color: white;
    background: var(--primary);
}

.btn-primary:hover {
    background: var(--dark);
}

.btn-block {
    width: 100%;
}

.error-box {
    background: #fff0f0;
    color: #a12d37;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
}

@media(max-width:650px) {
    .form-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .panel {
        padding: 20px;
    }
}

</style>
</head>

<body>

<?php
<?php include 'includes/header.php'; ?>

if (file_exists($headerFile)) {
    require $headerFile;
}
?>

<main>

    <div class="page-title">
        <h1>Pemesanan Kebaya</h1>
        <p>Lengkapi data penyewaan sebelum melakukan pembayaran.</p>
    </div>

    <?php if ($pesanError): ?>
        <div class="error-box">
            <?= h($pesanError) ?>
        </div>
    <?php endif; ?>

    <form
        method="POST"
        enctype="multipart/form-data"
        id="orderForm"
    >

        <section class="panel">

            <h2>Data Penyewaan</h2>

            <div class="form-grid">

                <div class="field">
                    <label>Nama Pelanggan</label>

                    <input
                        type="text"
                        value="<?= h($namaPelanggan) ?>"
                        readonly
                    >
                </div>

                <div class="field">
                    <label>Tanggal Pemesanan</label>

                    <input
                        type="text"
                        value="<?= date('d-m-Y') ?>"
                        readonly
                    >
                </div>

                <div class="field">
                    <label>Tanggal Mulai Sewa</label>

                    <input
                        type="date"
                        name="tgl_mulai_sewa"
                        id="tglMulai"
                        required
                    >
                </div>

                <div class="field">
                    <label>Tanggal Pengembalian</label>

                    <input
                        type="date"
                        name="tgl_pengembalian"
                        id="tglKembali"
                        required
                    >
                </div>

            </div>

        </section>

        <section class="panel">

            <h2>Daftar Kebaya</h2>

            <div id="cartItems">
                Memuat keranjang...
            </div>

            <div class="order-summary">

                <strong>Total Harga</strong>

                <strong id="totalHarga">
                    Rp0
                </strong>

            </div>

        </section>

        <section class="panel">

            <h2>Unggah KTP</h2>

            <p style="font-size:13px;color:#8a7b82">
                Format JPG, JPEG, PNG, WEBP, atau PDF.
                Maksimal 5 MB.
            </p>

            <div class="field">

                <label>Foto KTP</label>

                <input
                    type="file"
                    name="foto_ktp"
                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                    required
                >

            </div>

        </section>

        <input
            type="hidden"
            name="items_json"
            id="itemsJson"
        >

        <button
            type="submit"
            name="submit_pemesanan"
            class="btn btn-primary btn-block"
        >
            Submit Pemesanan
        </button>

    </form>

</main>

<script>
<<<<<<< HEAD
const CART_KEY='famira_cart_multiple_v1';
const DATE_KEY='famira_rental_dates_v1';
const money=n=>'Rp '+Number(n||0).toLocaleString('id-ID');
const list=document.getElementById('itemsList');
let cart=[];
try{cart=JSON.parse(localStorage.getItem(CART_KEY)||'[]');if(!Array.isArray(cart))cart=[];}catch(e){cart=[];}
function save(){localStorage.setItem(CART_KEY,JSON.stringify(cart));render();}
function render(){list.replaceChildren();let qty=0,total=0;
 if(!cart.length){list.innerHTML='<div class="empty">Keranjang masih kosong.<br><a href="koleksi.php">Pilih kebaya dari koleksi</a></div>';}
 cart.forEach((item,i)=>{let q=Number(item.quantity||1),price=Number(item.price||0);qty+=q;total+=q*price;
  const row=document.createElement('article');row.className='order-item';
  const img=document.createElement('img');img.src=item.image||'';img.alt=item.name||'Kebaya';img.onerror=()=>{img.style.visibility='hidden'};
  const info=document.createElement('div');
  const name=document.createElement('div');name.className='item-name';name.textContent=item.name||'Kebaya';
  const meta=document.createElement('div');meta.className='item-meta';meta.textContent=' Ukuran: '+(item.size||'-');const bulat=document.createElement('i');bulat.style.cssText='display:inline-block;width:14px;height:14px;border-radius:50%;border:1px solid #0003;background:'+(item.colorHex||(String(item.color).match(/#[0-9a-f]{6}$/i)||['#ccc'])[0]);meta.prepend(bulat);
  const pr=document.createElement('div');pr.className='item-price';pr.textContent=money(price)+' / kebaya';
  const tools=document.createElement('div');tools.className='qty-tools';
  const minus=document.createElement('button');minus.type='button';minus.textContent='−';minus.onclick=()=>{item.quantity=Math.max(1,q-1);save()};
  const out=document.createElement('output');out.textContent=q+' pcs';
  const plus=document.createElement('button');plus.type='button';plus.textContent='+';plus.onclick=()=>{item.quantity=q+1;save()};
  tools.append(minus,out,plus);info.append(name,meta,pr,tools);
  const remove=document.createElement('button');remove.type='button';remove.className='item-remove';remove.textContent='×';remove.title='Hapus kebaya';remove.onclick=()=>{cart.splice(i,1);save()};
  row.append(img,info,remove);list.append(row);
 });
 const dp=Math.ceil(total/2);document.getElementById('jumlahKebaya').textContent=qty+' pcs';document.getElementById('totalHarga').textContent=money(total);document.getElementById('totalDP').textContent=money(dp);document.getElementById('itemsJson').value=JSON.stringify(cart);document.getElementById('totalHargaInput').value=total;document.getElementById('totalDpInput').value=dp;
}
const start=document.getElementById('tanggalMulai'),end=document.getElementById('tanggalSelesai');
function loadDates(){try{const d=JSON.parse(localStorage.getItem(DATE_KEY)||'{}');if(d.start)start.value=d.start;if(d.end)end.value=d.end;}catch(e){}}
function storeDates(){localStorage.setItem(DATE_KEY,JSON.stringify({start:start.value,end:end.value}));}
start.addEventListener('change',()=>{end.min=start.value;if(end.value&&end.value<start.value)end.value='';storeDates()});end.addEventListener('change',storeDates);
document.getElementById('fotoKtp').addEventListener('change',e=>{document.getElementById('fileName').textContent=e.target.files[0]?.name||'Belum ada file dipilih.'});
document.getElementById('orderForm').addEventListener('submit',e=>{if(!cart.length){e.preventDefault();alert('Keranjang masih kosong.');return;}if(!start.value||!end.value||end.value<start.value){e.preventDefault();alert('Pilih periode sewa yang benar.');return;}storeDates();});
=======
>>>>>>> c30e45beabedad5f78dfc0829d6c6bebc2670272

const CART_KEY = 'famira_cart_multiple_v1';

function rupiah(value) {
    return 'Rp' + Number(value || 0).toLocaleString('id-ID');
}

function loadCart() {

    let cart = [];

    try {
        cart = JSON.parse(
            localStorage.getItem(CART_KEY) || '[]'
        );
    } catch (e) {
        cart = [];
    }

    if (!Array.isArray(cart)) {
        cart = [];
    }

    const container = document.getElementById('cartItems');
    const itemsInput = document.getElementById('itemsJson');
    const totalElement = document.getElementById('totalHarga');

    let total = 0;

    container.innerHTML = '';

    if (cart.length === 0) {
        container.textContent = 'Keranjang masih kosong.';
    }

    cart.forEach(item => {

        const quantity = Number(item.quantity || 1);
        const price = Number(item.price || 0);
        const subtotal = quantity * price;

        total += subtotal;

        const row = document.createElement('div');
        row.className = 'order-summary';

        const info = document.createElement('div');

        const name = document.createElement('strong');
        name.textContent = item.name || 'Kebaya';

        const detail = document.createElement('div');

        detail.style.color = '#8a7b82';
        detail.style.fontSize = '12px';
        detail.style.marginTop = '5px';

        detail.textContent =
            'Warna: ' + (item.color || '-') +
            ' | Ukuran: ' + (item.size || '-') +
            ' | Jumlah: ' + quantity;

        info.appendChild(name);
        info.appendChild(detail);

        const priceElement = document.createElement('strong');
        priceElement.textContent = rupiah(subtotal);

        row.appendChild(info);
        row.appendChild(priceElement);

        container.appendChild(row);
    });

    itemsInput.value = JSON.stringify(cart);

    totalElement.textContent = rupiah(total);
}

loadCart();

/* VALIDASI TANGGAL */

const mulai = document.getElementById('tglMulai');
const kembali = document.getElementById('tglKembali');

const today = new Date();

const todayString = new Date(
    today.getTime() - today.getTimezoneOffset() * 60000
).toISOString().split('T')[0];

mulai.min = todayString;
kembali.min = todayString;

mulai.addEventListener('change', function() {

    kembali.min = this.value;

    if (
        kembali.value &&
        kembali.value <= this.value
    ) {
        kembali.value = '';
    }

});

/* VALIDASI SEBELUM SUBMIT */

document.getElementById('orderForm').addEventListener(
    'submit',
    function(e) {

        const cart = JSON.parse(
            document.getElementById('itemsJson').value || '[]'
        );

        if (!cart.length) {

            e.preventDefault();

            alert(
                'Keranjang masih kosong. Pilih kebaya terlebih dahulu.'
            );

            return;
        }

        if (
            !mulai.value ||
            !kembali.value ||
            kembali.value <= mulai.value
        ) {

            e.preventDefault();

            alert('Periksa kembali tanggal penyewaan.');
        }

    }
);

</script>

<?php
<?php include 'includes/footer.php'; ?>

if (file_exists($footerFile)) {
    require $footerFile;
}
?>

</body>
</html>
