<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';

$pesanError = '';

/* Simpan bukti pembayaran ke tabel pembayaran */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_bukti_pembayaran'])) {
    $pending = $_SESSION['famira_checkout_pending'] ?? [];
    if (empty($pending['id_pemesanan'])) {
        $pesanError = 'Data pemesanan belum tersimpan di database. Silakan ulangi proses pemesanan.';
    } elseif (!empty($pending['batas_pembayaran']) && time() >= (int)$pending['batas_pembayaran']) {
        $_SESSION['famira_checkout_pending']['status_pembayaran'] = 'Gagal - batas waktu pembayaran habis';
        $pesanError = 'Pembayaran gagal karena batas waktu 24 jam telah habis.';
    } elseif (empty($_FILES['bukti_pembayaran']['name']) || $_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK) {
        $pesanError = 'Silakan pilih bukti pembayaran terlebih dahulu.';
    } else {
        $extBukti = strtolower(pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION));
        $allowedBukti = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        if (!in_array($extBukti, $allowedBukti, true) || $_FILES['bukti_pembayaran']['size'] > 5 * 1024 * 1024) {
            $pesanError = 'Bukti pembayaran harus JPG, PNG, WEBP, atau PDF dengan ukuran maksimal 5 MB.';
        } else {
            $buktiDir = __DIR__ . '/../uploads/bukti_pembayaran/';
            if (!is_dir($buktiDir) && !mkdir($buktiDir, 0775, true) && !is_dir($buktiDir)) {
                $pesanError = 'Folder upload bukti pembayaran tidak dapat dibuat.';
            } else {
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

                    // Jika bukti pernah dikirim, perbarui baris pembayaran yang sama.
                    $cekBayar = $conn->prepare("SELECT id_pembayaran FROM pembayaran WHERE id_pemesanan = ? ORDER BY id_pembayaran DESC LIMIT 1");
                    if (!$cekBayar) {
                        $pesanError = 'Gagal menyiapkan penyimpanan pembayaran: ' . $conn->error;
                    } else {
                        $cekBayar->bind_param('i', $idPemesanan);
                        $cekBayar->execute();
                        $hasilBayar = $cekBayar->get_result();
                        $barisBayar = $hasilBayar ? $hasilBayar->fetch_assoc() : null;
                        $cekBayar->close();

                        if ($barisBayar) {
                            $idPembayaran = (int)$barisBayar['id_pembayaran'];
                            $stmtBayar = $conn->prepare("UPDATE pembayaran SET jenis_pembayaran = ?, metode = ?, jumlah_bayar = ?, bukti_pembayaran = ?, status_pembayaran = ? WHERE id_pembayaran = ?");
                            if ($stmtBayar) {
                                $stmtBayar->bind_param('ssissi', $jenisPembayaran, $metode, $jumlahBayar, $relativeBukti, $statusPembayaran, $idPembayaran);
                                $okBayar = $stmtBayar->execute();
                                $errBayar = $stmtBayar->error;
                                $stmtBayar->close();
                            } else {
                                $okBayar = false;
                                $errBayar = $conn->error;
                            }
                        } else {
                            $stmtBayar = $conn->prepare("INSERT INTO pembayaran (id_pemesanan, jenis_pembayaran, metode, jumlah_bayar, bukti_pembayaran, status_pembayaran) VALUES (?, ?, ?, ?, ?, ?)");
                            if ($stmtBayar) {
                                $stmtBayar->bind_param('ississ', $idPemesanan, $jenisPembayaran, $metode, $jumlahBayar, $relativeBukti, $statusPembayaran);
                                $okBayar = $stmtBayar->execute();
                                $errBayar = $stmtBayar->error;
                                $stmtBayar->close();
                            } else {
                                $okBayar = false;
                                $errBayar = $conn->error;
                            }
                        }

                        if ($okBayar) {
                            $conn->query("UPDATE pemesanan SET status_pemesanan = 'Menunggu Konfirmasi' WHERE id_pemesanan = " . (int)$idPemesanan . " AND status_pemesanan = 'Belum Bayar'");
                            $_SESSION['famira_checkout_pending']['bukti_pembayaran'] = $relativeBukti;
                            $_SESSION['famira_checkout_pending']['status_pembayaran'] = 'Menunggu verifikasi';
                            header('Location: riwayat.php');
                            exit;
                        } else {
                            @unlink($buktiDir . $namaBukti);
                            $pesanError = 'Bukti gagal disimpan ke database: ' . $errBayar;
                        }
                    }
                    }
                } else {
                    $pesanError = 'Upload bukti pembayaran gagal. Periksa izin folder uploads/bukti_pembayaran.';
                }
            }
        }
    }
}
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
        if (!$d1 || !$d2 || $d2 < $d1 || lama_sewa($mulai, $selesai) < HARI_SEWA) {
            $pesanError = 'Lama sewa minimal 3 hari. Periksa tanggal mulai dan tanggal pengembalian.';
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

                            // Jumlah yang dipesan tidak boleh melebihi stok yang tersisa
                            if ($errorItem === '') {
                                $minta = [];
                                foreach ($detailSiap as $d) $minta[$d['id_varian']] = ($minta[$d['id_varian']] ?? 0) + $d['jumlah'];
                                foreach ($minta as $idVar => $banyak) {
                                    $sisa = $conn->query("SELECT " . SQL_STOK_PELANGGAN . " AS stok, p.nama_produk, v.ukuran
                                        FROM varian_produk v JOIN produk p ON p.id_produk = v.id_produk WHERE v.id_varian = " . (int)$idVar)->fetch_assoc();
                                    if ($banyak > (int)$sisa['stok']) {
                                        $errorItem = 'Stok ' . $sisa['nama_produk'] . ' ukuran ' . $sisa['ukuran'] . ' tinggal ' . (int)$sisa['stok'] . '.';
                                        break;
                                    }
                                }
                            }

                            if ($errorItem !== '') {
                                @unlink($uploadDir . $namaFile);
                                $pesanError = $errorItem;
                            } else {
                                // Lebih dari 3 hari: tambah biaya per hari (per pesanan), DP dihitung dari total yang sudah ditambah
                                $totalDatabase += biaya_tambahan($mulai, $selesai);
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
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pemesanan | Famira Kebaya</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="asset/pemesanan.css?v=<?= (int) @filemtime(__DIR__ . '/asset/pemesanan.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<?php include __DIR__ . '/../include_login/header.php'; ?>
<main class="order-page">
  <div class="crumb">Beranda / Keranjang / Form Pemesanan</div>
  <h1 class="page-title">Formulir Pemesanan</h1>
  <p class="page-sub">Lengkapi data sewa kebaya dengan benar, lalu cek kembali sebelum mengirim pesanan.</p>
  <?php if ($pesanError): ?><div class="notice"><?= htmlspecialchars($pesanError) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" id="orderForm">
    <input type="hidden" name="items_json" id="itemsJson">
    <input type="hidden" name="total_harga" id="totalHargaInput">
    <input type="hidden" name="total_dp" id="totalDpInput">
    <div class="section-pill"><i class="fa-solid fa-receipt" aria-hidden="true"></i> Detail Pesanan</div>
    <div class="order-layout">
      <section class="panel">
        <div id="itemsList" class="items-list"><div class="empty">Memuat kebaya pilihan...</div></div>
        <div class="summary">
          <div class="summary-row"><span>Jumlah Kebaya</span><strong id="jumlahKebaya">0 pcs</strong></div>
          <div class="summary-row" id="barisTambahan" style="display:none"><span id="labelTambahan">Biaya tambahan</span><strong id="biayaTambahan">Rp 0</strong></div>
          <div class="summary-row total"><span>Total Harga</span><strong id="totalHarga">Rp 0</strong></div>
          <div class="summary-row"><span>DP (50%)</span><strong id="totalDP">Rp 0</strong></div>
        </div>
        <div class="add-more-wrap"><a class="add-more-link" href="koleksi.php">＋ Tambah kebaya dari koleksi</a></div>
      </section>
      <section>
        <div class="form-card">
          <h2 class="form-title">1. Periode Penyewaan</h2>
          <div class="form-row">
            <div class="field"><label for="tanggalMulai">Tanggal Mulai Sewa</label><input type="date" id="tanggalMulai" name="tanggal_mulai" required></div>
            <div class="field"><label for="tanggalSelesai">Tanggal Pengembalian</label><input type="date" id="tanggalSelesai" name="tanggal_selesai" required></div>
          </div>
          <a class="calendar-link" href="kalender_sewa.php"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Pilih tanggal melalui kalender</a>
        </div>
        <div class="form-card">
          <h2 class="form-title">2. Upload Foto KTP</h2>
          <div class="upload-box"><div class="field"><label for="fotoKtp">Upload Foto KTP / Identitas</label><input type="file" id="fotoKtp" name="foto_ktp" accept=".jpg,.jpeg,.png,.webp,.pdf" required><small>Format JPG, PNG, WEBP, atau PDF. Maksimal 5 MB.</small></div><small id="fileName">Belum ada file dipilih.</small></div>
        </div>
        <div class="dp-box">Bayar lunas / DP minimal 50%<br><span style="font-size:11px;font-weight:400">Nominal DP dihitung otomatis dari total harga kebaya.</span></div>
        <div class="actions"><a href="keranjang_multiple.php" class="btn btn-cancel">Batal</a><button type="submit" name="submit_pemesanan" class="btn btn-next">Lanjutkan Pembayaran</button></div>
      </section>
    </div>
  </form>
</main>

<!-- Popup 1: Metode Pembayaran -->
<div class="payment-modal" id="paymentMethodModal" <?php if (!$checkoutTersimpan || $pembayaranKedaluwarsa): ?>hidden<?php endif; ?>>
  <section class="payment-dialog" role="dialog" aria-modal="true" aria-labelledby="paymentMethodTitle">
    <button class="payment-close" type="button" data-payment-close aria-label="Tutup">×</button>
    <h2 class="payment-heading" id="paymentMethodTitle">Metode Pembayaran</h2>
    <p class="payment-subtitle">Silahkan pembayaran dengan:</p>
    <button class="payment-choice" type="button" id="chooseBankTransfer">
      <span><span class="payment-choice-title">Transfer Bank</span><span class="bank-logos"><span class="bank-logo">BCA</span><span class="bank-logo">BRI</span><span class="bank-logo">DANA</span><span class="bank-logo">mandiri</span></span></span>
      <span aria-hidden="true">›</span>
    </button>
    <button class="payment-choice" type="button" id="chooseCash">
      <span><span class="payment-choice-title">Bayar di Tempat (Cash)</span><span class="payment-choice-desc">Pembayaran dilakukan langsung di tempat sesuai ketentuan Famira Kebaya.</span></span>
      <span aria-hidden="true">›</span>
    </button>
    <div class="payment-note">Pastikan pembayaran dilakukan sesuai nominal yang tertera. Simpan bukti pembayaran untuk proses verifikasi.</div>
  </section>
</div>

<!-- Popup 2: Rekening Transfer Bank -->
<div class="payment-modal" id="bankTransferModal" hidden>
  <section class="payment-dialog transfer-dialog" role="dialog" aria-modal="true" aria-labelledby="bankTransferTitle">
    <button class="payment-close" type="button" data-payment-close aria-label="Tutup">×</button>
    <h2 class="payment-heading" id="bankTransferTitle">Transfer Bank</h2>
    <p class="payment-subtitle">Pilih nominal pembayaran terlebih dahulu</p>
    <div class="pay-type-grid">
      <label class="pay-type-option"><input type="radio" name="pilihan_pembayaran_ui" value="dp" checked><span><strong>DP 50%</strong><small id="labelNominalDp">50% dari total</small></span></label>
      <label class="pay-type-option"><input type="radio" name="pilihan_pembayaran_ui" value="lunas"><span><strong>Lunas</strong><small id="labelNominalLunas">Bayar seluruh total</small></span></label>
    </div>
    <div class="payment-note" id="nominalTerpilih">Nominal yang harus dibayar: DP 50%</div>
    <p class="payment-subtitle" style="margin-top:16px">Pilih salah satu rekening tujuan</p>
    <div class="bank-grid">
      <div class="bank-card"><span class="bank-name"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> BCA</span><span class="bank-number">0000000000 (CONTOH)</span><button class="copy-bank" type="button" data-copy="0000000000" aria-label="Salin nomor BCA" title="Salin nomor rekening"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h2"/></svg></button></div>
      <div class="bank-card"><span class="bank-name"><i class="fa-solid fa-wallet" aria-hidden="true"></i> DANA</span><span class="bank-number">0812 0000 0000 (CONTOH)</span><button class="copy-bank" type="button" data-copy="081200000000" aria-label="Salin nomor DANA" title="Salin nomor DANA"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h2"/></svg></button></div>
      <div class="bank-card"><span class="bank-name"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> BRI</span><span class="bank-number">1111111111 (CONTOH)</span><button class="copy-bank" type="button" data-copy="1111111111" aria-label="Salin nomor BRI" title="Salin nomor rekening"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h2"/></svg></button></div>
      <div class="bank-card"><span class="bank-name"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> mandiri</span><span class="bank-number">2222222222 (CONTOH)</span><button class="copy-bank" type="button" data-copy="2222222222" aria-label="Salin nomor Mandiri" title="Salin nomor rekening"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h2"/></svg></button></div>
    </div>
    <p class="payment-note">Nomor rekening di atas hanya contoh untuk tampilan tugas, bukan rekening aktif. Jangan melakukan transfer ke nomor tersebut.</p>
    <div class="transfer-deadline"><span>Selesaikan pembayaran dalam:</span><span class="countdown"><span id="countHours">23</span><span id="countMinutes">59</span><span id="countSeconds">23</span></span></div>
    <?php if ($pembayaranKedaluwarsa): ?>
      <div class="payment-expired" id="paymentExpired">Pembayaran gagal. Batas waktu 24 jam telah habis. Silakan buat pemesanan baru.</div>
    <?php elseif (!empty($_GET['bukti'])): ?>
      <div class="payment-success">Bukti pembayaran berhasil diunggah dan menunggu verifikasi.</div>
    <?php endif; ?>
    <form class="proof-upload" id="proofUploadForm" method="post" enctype="multipart/form-data" <?php if ($pembayaranKedaluwarsa): ?>hidden<?php endif; ?>>
      <input type="hidden" name="pilihan_pembayaran" id="pilihanPembayaranInput" value="dp">
      <div class="proof-upload-head">
        <span class="proof-upload-title">Bukti Pembayaran</span>
        <span class="proof-upload-status" id="proofUploadStatus">Belum ada file</span>
      </div>
      <label class="proof-drop" for="buktiPembayaran">
        <span class="proof-upload-icon" id="proofUploadIcon">↑</span>
        <span id="proofUploadText">Klik untuk upload bukti pembayaran</span>
        <input type="file" id="buktiPembayaran" name="bukti_pembayaran" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
      </label>
      <div class="proof-file-preview" id="proofFilePreview">
        <img id="proofImagePreview" alt="Pratinjau bukti pembayaran" hidden>
        <span class="proof-file-info"><strong id="proofFileName">Nama file</strong><small id="proofFileSize">File siap dikirim</small></span>
        <span class="proof-file-check">✓</span>
      </div>
      <span class="proof-file-name">Format JPG, PNG, WEBP, atau PDF · Maksimal 5 MB</span>
      <button class="proof-submit" type="submit" name="upload_bukti_pembayaran">Kirim bukti pembayaran</button>
    </form>
  </section>
</div>

<div class="flower">❀</div>
<?php include __DIR__ . '/../include_login/footer.php'; ?>
<script>
window.DATA_pemesanan_1_1 = <?= (int)($checkoutPending['total'] ?? 0) ?>;
window.DATA_pemesanan_1_2 = <?= (int)($checkoutPending['dp'] ?? 0) ?>;
window.DATA_pemesanan_1_3 = <?= json_encode($batasPembayaran) ?>;
window.DATA_pemesanan_1_4 = <?= $pembayaranKedaluwarsa ? 'true' : 'false' ?>;
</script>
<script src="asset/pemesanan.js?v=<?= (int) @filemtime(__DIR__ . '/asset/pemesanan.js') ?>"></script>
</body>
</html>