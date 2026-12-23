
<?php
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
                }
            }
        }
    }
}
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
$headerFile = __DIR__ . '/../include_login/header.php';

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
$footerFile = __DIR__ . '/../include_login/footer.php';

if (file_exists($footerFile)) {
    require $footerFile;
}
?>

</body>
</html>
