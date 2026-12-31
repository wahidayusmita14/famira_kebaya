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
<style>
:root{--primary:#914d70;--wine:#932e2e;--rose:#c48181;--soft:#fff2f2;--blush:#ffc6c6;--font-main:'Poppins',sans-serif;--font-serif:'Cardo',serif}
*{box-sizing:border-box}body{margin:0;background:#fffafa;color:#65434b;font-family:var(--font-main)}button,input{font:inherit}.order-page{max-width:1180px;margin:34px auto 58px;padding:0 24px}.crumb{font-size:12px;color:#b77b86;margin-bottom:18px}.page-title{text-align:center;font:italic 36px var(--font-serif);color:var(--wine);margin:0}.page-sub{text-align:center;color:#a77b80;font:16px var(--font-serif);margin:8px 0 28px}.section-pill{display:inline-flex;align-items:center;gap:8px;padding:9px 18px;border-radius:24px;background:#ffdede;color:#8d4c5c;font-size:13px;font-weight:600;margin-bottom:12px}.order-layout{display:grid;grid-template-columns:1.05fr .95fr;gap:34px;align-items:start}.panel{background:#fff;border:1px solid #f0d5d9;border-radius:16px;padding:18px;box-shadow:0 4px 14px #f5dfe3}.items-list{display:grid;gap:12px}.order-item{display:grid;grid-template-columns:84px 1fr auto;gap:12px;align-items:center;border:1px solid #f0d1d6;border-radius:12px;padding:9px;background:#fffafa}.order-item img{width:84px;height:96px;object-fit:cover;border-radius:9px;background:#f7e9e9}.item-name{font:700 17px var(--font-serif);color:#8c4d5b}.item-meta{font-size:11px;color:#a77b80;margin-top:4px}.item-price{font-size:12px;color:#a75d6a;margin-top:6px}.qty-tools{display:flex;align-items:center;gap:8px;margin-top:7px}.qty-tools button,.add-more{border:1px solid #e8b8c0;background:#fff;border-radius:50%;width:24px;height:24px;color:#a65d6d;cursor:pointer}.qty-tools output{font-size:12px}.item-remove{border:0;background:transparent;color:#b77b86;cursor:pointer;font-size:18px}.summary{margin-top:16px;padding-top:14px;border-top:1px solid #edcbd1}.summary-row{display:flex;justify-content:space-between;gap:12px;font-size:13px;padding:6px 0}.summary-row.total{font-weight:600;color:#8f4f6f;font-size:15px}.add-more-wrap{display:flex;justify-content:flex-end;margin-top:12px}.add-more-link{border:0;border-radius:20px;background:#f8e5e8;color:#8f4f6f;padding:8px 14px;text-decoration:none;font-size:12px}.form-title{font:700 18px var(--font-serif);color:#8c4d5b;margin:0 0 14px}.form-card{background:#fffafa;border:1px solid #f2d6da;border-radius:12px;padding:14px;margin-bottom:14px}.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}.field label{display:block;font-size:11px;color:#a66c78;margin-bottom:6px}.field input[type=date],.field input[type=file]{width:100%;border:1px solid #e8c4ca;background:#fff;border-radius:8px;padding:10px;color:#77545a;font-size:12px}.calendar-link{display:inline-flex;align-items:center;gap:7px;margin-top:10px;color:#a45e6c;text-decoration:none;font-size:12px}.upload-box{border:1px dashed #e2aeb8;background:#fff;border-radius:10px;padding:13px}.upload-box small{display:block;color:#a77b80;font-size:10px;margin-top:7px}.dp-box{padding:18px;text-align:center;background:#fff;border:1px solid #f0d5d9;border-radius:12px;color:#9b6570;font-size:14px;font-weight:600}.actions{display:flex;justify-content:flex-end;gap:12px;margin-top:18px}.btn{border:0;border-radius:22px;padding:10px 25px;cursor:pointer;text-decoration:none;font-size:12px}.btn-cancel{background:#fff;border:1px solid #d99aa5;color:#a35e6b}.btn-next{background:linear-gradient(90deg,#c48181,#ec7185);color:white;box-shadow:0 3px 8px #e8c3ca}.notice{padding:12px 15px;border-radius:10px;margin-bottom:16px;font-size:12px;background:#fff0f0;color:#9b4c5b}.notice.success{background:#eaf8ef;color:#32734a}.empty{text-align:center;padding:35px 10px;color:#a77b80;font-size:13px}.empty a{color:#914d70}.flower{position:fixed;right:3%;bottom:14%;font-size:100px;color:#f2d8df;opacity:.35;pointer-events:none;z-index:-1}

/* Popup metode pembayaran Famira */
.payment-modal[hidden]{display:none!important}
.payment-modal{position:fixed;inset:0;z-index:3000;display:flex;align-items:center;justify-content:center;padding:18px;background:rgba(55,28,36,.30)}
.payment-dialog{position:relative;width:min(100%,470px);max-height:90vh;overflow:auto;background:#fff8f8;border:1px solid #dfbfc5;border-radius:13px;padding:22px 24px;box-shadow:0 12px 38px rgba(80,35,48,.18)}
.payment-dialog.transfer-dialog{width:min(100%,780px);padding:25px 28px}
.payment-close{position:absolute;right:13px;top:12px;width:25px;height:25px;border:0;border-radius:50%;background:#1d1718;color:#fff;font-size:17px;line-height:1;cursor:pointer}
.payment-heading{font:italic 24px var(--font-serif);color:#a45f70;margin:0 30px 4px 0}
.payment-subtitle{font:12px var(--font-serif);color:#9f7a7e;margin:0 0 16px}
.payment-choice{width:100%;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 14px;margin:9px 0;border:1px solid #efd6da;border-radius:10px;background:#fff;color:#77545a;text-align:left;cursor:pointer}
.payment-choice:hover,.bank-card:hover{border-color:#d88c9b;background:#fff5f6}
.payment-choice-title{font-size:12px;font-weight:600}
.payment-choice-desc{display:block;font-size:10px;color:#a77b80;margin-top:4px}
.bank-logos{display:flex;gap:7px;align-items:center;flex-wrap:wrap;margin-top:7px}
.bank-logo{font-size:10px;font-weight:700;padding:3px 6px;border-radius:4px;background:#f3f1fa;color:#31538a}
.payment-note{padding:11px 12px;border:1px solid #efd6da;border-radius:9px;background:#fff0f2;color:#9a7078;font-size:10px;line-height:1.6;margin-top:12px}
.bank-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:16px 0 20px}
.bank-card{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:10px;padding:11px 12px;border:1px solid #ead3d8;border-radius:9px;background:#fff;min-width:0}
.bank-name{font-size:13px;font-weight:700;color:#34558b}
.bank-number{font-size:10px;color:#795b61;overflow-wrap:anywhere}
.copy-bank{width:30px;height:30px;display:grid;place-items:center;border:1px solid #ead3d8;border-radius:7px;background:#fff7f8;color:#9d5969;cursor:pointer;flex-shrink:0}
.copy-bank:hover{background:#ffe9ed;border-color:#d995a2}.copy-bank svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.copy-bank.copied{background:#edf8ef;color:#36724b;border-color:#b9ddc0}
.transfer-deadline{display:flex;justify-content:flex-end;align-items:center;gap:8px;color:#a46b76;font-size:10px;margin:14px 0}
.countdown{display:flex;gap:5px}
.countdown span{min-width:31px;padding:5px 4px;text-align:center;border-radius:5px;background:#ffe1e4;color:#8f4f5d;font-weight:600;font-size:12px}
.proof-upload{max-width:360px;margin:15px auto 0;text-align:center}
.proof-upload-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:7px;text-align:left}
.proof-upload-title{font-size:11px;font-weight:600;color:#914d70}
.proof-upload-status{padding:4px 9px;border-radius:20px;background:#ffe9ef;color:#a16a75;font-size:9px;font-weight:600;white-space:nowrap}
.proof-drop{position:relative;display:flex;align-items:center;justify-content:center;gap:9px;min-height:48px;padding:10px 12px;border:1.5px dashed #d995a2;border-radius:8px;background:#fff1f4;color:#a16a75;cursor:pointer;font-size:11px;transition:background .2s ease,border-color .2s ease,box-shadow .2s ease}
.proof-drop:hover{border-color:#b45d7b;background:#ffe8ee;box-shadow:0 3px 10px rgba(148,64,106,.08)}
.proof-upload-icon{display:grid;place-items:center;flex:none;width:25px;height:25px;border-radius:50%;background:#f9dce5;color:#94406a;font-size:17px;font-weight:600}
.proof-drop input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer}
.proof-file-preview{display:none;align-items:center;gap:8px;margin-top:7px;padding:7px 9px;border:1px solid #a9d9b8;border-radius:8px;background:#f1faf3;text-align:left}
.proof-file-preview.active{display:flex}
.proof-file-preview img{width:36px;height:36px;flex:none;object-fit:cover;border-radius:5px;background:#fff;border:1px solid #c9e5d0}
.proof-file-info{flex:1;min-width:0}
.proof-file-info strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#286b40;font-size:10px}
.proof-file-info small{display:block;margin-top:2px;color:#648d70;font-size:9px}
.proof-file-check{display:grid;place-items:center;width:21px;height:21px;flex:none;border-radius:50%;background:#d8f1df;color:#238344;font-size:13px;font-weight:700}
.proof-file-name{display:block;font-size:9px;color:#9b737b;margin-top:6px}
.proof-upload.has-file .proof-upload-status{background:#dff3e5;color:#27834a}
.proof-upload.has-file .proof-drop{border-color:#8fc99e;background:#f0faf3;color:#34764b}
.proof-upload.has-file .proof-upload-icon{background:#dff3e5;color:#27834a}
.proof-submit{width:100%;margin-top:7px;border:0;border-radius:6px;padding:9px;background:linear-gradient(90deg,#c48181,#e76f84);color:white;font-size:11px;cursor:pointer}
.payment-expired{padding:13px 15px;margin:12px 0;border-radius:10px;background:#ffe4e4;border:1px solid #e5a5a5;color:#a22d3d;font-size:12px;font-weight:600;text-align:center}.proof-upload[hidden]{display:none!important}
.payment-success{padding:10px 12px;background:#edf8ef;color:#36724b;border-radius:8px;font-size:11px;margin:12px 0}
.pay-type-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:10px 0}.pay-type-option{display:flex;align-items:center;gap:9px;padding:12px;border:1px solid #efd6da;border-radius:9px;background:#fff;cursor:pointer;color:#80505d}.pay-type-option:has(input:checked){border-color:#bd8589;background:#fff0f2}.pay-type-option input{accent-color:#914d70}.pay-type-option strong,.pay-type-option small{display:block}.pay-type-option strong{font-size:12px}.pay-type-option small{font-size:10px;color:#a77b80;margin-top:3px}
@media(max-width:560px){.payment-dialog,.payment-dialog.transfer-dialog{padding:20px 16px}.bank-grid{grid-template-columns:1fr}.transfer-deadline{justify-content:center}}

@media(max-width:800px){.order-layout{grid-template-columns:1fr}.order-page{margin-top:24px}.form-row{grid-template-columns:1fr}.page-title{font-size:30px}}@media(max-width:480px){.order-item{grid-template-columns:68px 1fr auto}.order-item img{width:68px;height:82px}.actions{flex-wrap:wrap}.btn{flex:1;text-align:center}}
</style>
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
 // Biaya hari tambahan, sekali per pesanan (angkanya sama dengan config.php)
 const ekstra=Math.max(0,lamaSewa()-3), biaya=cart.length?ekstra*5000:0;
 total+=biaya;
 document.getElementById('barisTambahan').style.display=biaya?'':'none';
 document.getElementById('labelTambahan').textContent='Biaya tambahan ('+ekstra+' hari)';
 document.getElementById('biayaTambahan').textContent=money(biaya);
 const dp=Math.ceil(total/2);document.getElementById('jumlahKebaya').textContent=qty+' pcs';document.getElementById('totalHarga').textContent=money(total);document.getElementById('totalDP').textContent=money(dp);document.getElementById('itemsJson').value=JSON.stringify(cart);document.getElementById('totalHargaInput').value=total;document.getElementById('totalDpInput').value=dp;
}
const start=document.getElementById('tanggalMulai'),end=document.getElementById('tanggalSelesai');
function loadDates(){try{const d=JSON.parse(localStorage.getItem(DATE_KEY)||'{}');if(d.start)start.value=d.start;if(d.end)end.value=d.end;}catch(e){}}
function storeDates(){localStorage.setItem(DATE_KEY,JSON.stringify({start:start.value,end:end.value}));}
// Lama sewa (hari), tanggal mulai dan kembali ikut dihitung
function lamaSewa(){const a=document.getElementById('tanggalMulai').value,b=document.getElementById('tanggalSelesai').value;return a&&b?Math.round((Date.parse(b)-Date.parse(a))/86400000)+1:0;}
// Tanggal kembali paling cepat = hari ke-3; kalau kurang, diisi otomatis
function aturTanggal(){if(start.value){const d=new Date(start.value+'T00:00:00Z');d.setUTCDate(d.getUTCDate()+2);end.min=d.toISOString().slice(0,10);if(!end.value||end.value<end.min)end.value=end.min;storeDates();}render();}
start.addEventListener('change',aturTanggal);end.addEventListener('change',aturTanggal);
document.getElementById('fotoKtp').addEventListener('change',e=>{document.getElementById('fileName').textContent=e.target.files[0]?.name||'Belum ada file dipilih.'});
document.getElementById('orderForm').addEventListener('submit',e=>{if(!cart.length){e.preventDefault();alert('Keranjang masih kosong.');return;}if(lamaSewa()<3){e.preventDefault();alert('Lama sewa minimal 3 hari.');return;}storeDates();});

const paymentMethodModal=document.getElementById('paymentMethodModal');
const bankTransferModal=document.getElementById('bankTransferModal');
const showPaymentModal=()=>{paymentMethodModal.hidden=false;document.body.style.overflow='hidden';};
const closePaymentModals=()=>{paymentMethodModal.hidden=true;bankTransferModal.hidden=true;document.body.style.overflow='';};
document.querySelectorAll('[data-payment-close]').forEach(btn=>btn.addEventListener('click',closePaymentModals));
paymentMethodModal.addEventListener('click',e=>{if(e.target===paymentMethodModal)closePaymentModals();});
bankTransferModal.addEventListener('click',e=>{if(e.target===bankTransferModal)closePaymentModals();});
document.getElementById('chooseBankTransfer').addEventListener('click',()=>{paymentMethodModal.hidden=true;bankTransferModal.hidden=false;startPaymentCountdown();});
const pendingTotal = <?= (int)($checkoutPending['total'] ?? 0) ?>;
const pendingDp = <?= (int)($checkoutPending['dp'] ?? 0) ?>;
const moneyPayment = n => 'Rp ' + Number(n||0).toLocaleString('id-ID');
const paymentChoiceInput = document.getElementById('pilihanPembayaranInput');
function updatePaymentChoice(){
 const selected=document.querySelector('input[name="pilihan_pembayaran_ui"]:checked')?.value||'dp';
 paymentChoiceInput.value=selected;
 document.getElementById('nominalTerpilih').textContent='Nominal yang harus dibayar: '+(selected==='lunas'?'Lunas ':'DP 50% ')+moneyPayment(selected==='lunas'?pendingTotal:pendingDp);
}
document.getElementById('labelNominalDp').textContent=moneyPayment(pendingDp);
document.getElementById('labelNominalLunas').textContent=moneyPayment(pendingTotal);
document.querySelectorAll('input[name="pilihan_pembayaran_ui"]').forEach(r=>r.addEventListener('change',updatePaymentChoice));
updatePaymentChoice();
document.getElementById('chooseCash').addEventListener('click',()=>{closePaymentModals();alert('Metode bayar di tempat dipilih. Silakan konfirmasi langsung kepada pihak Famira Kebaya.');location.href='riwayat.php';});
const proofInput=document.getElementById('buktiPembayaran');
const proofForm=document.getElementById('proofUploadForm');
const proofStatus=document.getElementById('proofUploadStatus');
const proofText=document.getElementById('proofUploadText');
const proofPreview=document.getElementById('proofFilePreview');
const proofImage=document.getElementById('proofImagePreview');
const proofName=document.getElementById('proofFileName');
const proofSize=document.getElementById('proofFileSize');
let proofObjectUrl=null;
proofInput.addEventListener('change',()=>{
 const file=proofInput.files && proofInput.files[0];
 if(!file){proofForm.classList.remove('has-file');proofPreview.classList.remove('active');proofStatus.textContent='Belum ada file';proofText.textContent='Klik untuk upload bukti pembayaran';return;}
 const allowed=['image/jpeg','image/png','image/webp','application/pdf'];
 if(!allowed.includes(file.type) || file.size>5*1024*1024){
   alert('File harus JPG, PNG, WEBP, atau PDF dengan ukuran maksimal 5 MB.');
   proofInput.value='';proofForm.classList.remove('has-file');proofPreview.classList.remove('active');
   proofStatus.textContent='Belum ada file';proofText.textContent='Klik untuk upload bukti pembayaran';return;
 }
 proofForm.classList.add('has-file');proofPreview.classList.add('active');
 proofStatus.textContent='✓ File terpilih';proofText.textContent='Bukti pembayaran berhasil dipilih';
 proofName.textContent=file.name;proofSize.textContent=(file.size/1024).toFixed(0)+' KB · Siap dikirim';
 if(proofObjectUrl)URL.revokeObjectURL(proofObjectUrl);
 if(file.type.startsWith('image/')){proofObjectUrl=URL.createObjectURL(file);proofImage.src=proofObjectUrl;proofImage.hidden=false;}
 else{proofImage.removeAttribute('src');proofImage.hidden=true;}
});
async function copyBankNumber(button){
 const value=button.dataset.copy||'';
 try{
   if(navigator.clipboard && window.isSecureContext){await navigator.clipboard.writeText(value);}
   else{
     const temp=document.createElement('textarea');temp.value=value;temp.style.position='fixed';temp.style.opacity='0';document.body.appendChild(temp);temp.select();
     const copied=document.execCommand('copy');temp.remove();if(!copied)throw new Error('Copy gagal');
   }
   const old=button.innerHTML;button.classList.add('copied');button.title='Berhasil disalin';button.setAttribute('aria-label','Berhasil disalin');
   button.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';
   setTimeout(()=>{button.innerHTML=old;button.classList.remove('copied');button.title='Salin nomor rekening';button.setAttribute('aria-label','Salin nomor rekening');},1400);
 }catch(err){alert('Nomor tidak berhasil disalin. Silakan salin secara manual: '+value);}
}
document.querySelectorAll('.copy-bank').forEach(button=>button.addEventListener('click',()=>copyBankNumber(button)));
const paymentDeadline = <?= json_encode($batasPembayaran) ?>;
const paymentExpiredOnLoad = <?= $pembayaranKedaluwarsa ? 'true' : 'false' ?>;
let countdownTimer=null;
function startPaymentCountdown(){
 if(countdownTimer)clearInterval(countdownTimer);
 const update=()=>{
   let remaining=Math.max(0,paymentDeadline-Math.floor(Date.now()/1000));
   const h=Math.floor(remaining/3600),m=Math.floor((remaining%3600)/60),sec=remaining%60;
   document.getElementById('countHours').textContent=String(h).padStart(2,'0');
   document.getElementById('countMinutes').textContent=String(m).padStart(2,'0');
   document.getElementById('countSeconds').textContent=String(sec).padStart(2,'0');
   if(remaining<=0){
     clearInterval(countdownTimer);countdownTimer=null;
     const form=document.getElementById('proofUploadForm');
     if(form)form.hidden=true;
     let notice=document.getElementById('paymentExpired');
     if(!notice){
       notice=document.createElement('div');notice.id='paymentExpired';notice.className='payment-expired';
       notice.textContent='Pembayaran gagal. Batas waktu 24 jam telah habis. Silakan buat pemesanan baru.';
       document.querySelector('.transfer-deadline').after(notice);
     }
   }
 };
 update();
 if(paymentDeadline>Math.floor(Date.now()/1000))countdownTimer=setInterval(update,1000);
}
if(paymentExpiredOnLoad){
 bankTransferModal.hidden=false;document.body.style.overflow='hidden';startPaymentCountdown();
}else if(new URLSearchParams(location.search).get('tersimpan')==='1'||new URLSearchParams(location.search).get('bukti')==='1'){
 showPaymentModal();
}

loadDates();aturTanggal();
</script>
</body>
</html>