<?php
declare(strict_types=1);
/**
 * GET  /api/pemesanan.php          -> riwayat pesanan pelanggan (+ detail, pembayaran, nota)
 * GET  /api/pemesanan.php?id=12    -> satu pesanan
 * POST /api/pemesanan.php          -> checkout isi keranjang. multipart/form-data:
 *        tgl_mulai_sewa (YYYY-MM-DD), foto_ktp (file gambar)
 */
require __DIR__ . '/bootstrap.php';
$uid = require_login();
$pdo = db();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    same_origin();
    try {
        $ktp = save_upload($_FILES['foto_ktp'] ?? null, 'private/ktp');
        $res = buat_pemesanan($pdo, $uid, $_SESSION['keranjang'] ?? [], trim((string) ($_POST['tgl_mulai_sewa'] ?? '')), $ktp);
    } catch (RuntimeException $e) {
        if (!empty($ktp)) @unlink(UPLOAD_ROOT . '/' . $ktp);   // jangan menyisakan KTP bila pesanan gagal
        respond(['message' => $e->getMessage()], 422);
    }
    $_SESSION['keranjang'] = [];
    respond(['message' => 'Pesanan dibuat. Silakan lakukan pembayaran.'] + $res, 201);
}

require_method('GET');
$where = 'o.id_pelanggan = ?'; $args = [$uid];
if (isset($_GET['id'])) { $where .= ' AND o.id_pemesanan = ?'; $args[] = (int) $_GET['id']; }

$s = $pdo->prepare("SELECT o.id_pemesanan, o.tgl_pemesanan, o.tgl_mulai_sewa, o.tgl_pengembalian, o.total_harga, o.total_dp,
                           o.status_pemesanan FROM pemesanan o WHERE $where ORDER BY o.id_pemesanan DESC");
$s->execute($args);
$orders = $s->fetchAll();

$det = $pdo->prepare('SELECT d.id_detail, p.nama_produk, v.warna, v.ukuran, d.jumlah, d.harga_sewa, d.subtotal, d.status_kebaya
                      FROM detail_pemesanan d JOIN varian_produk v ON v.id_varian = d.id_varian
                      JOIN produk p ON p.id_produk = v.id_produk WHERE d.id_pemesanan = ?');
$pay = $pdo->prepare('SELECT b.id_pembayaran, b.jenis_pembayaran, b.metode, b.jumlah_bayar, b.status_pembayaran, n.id_nota, n.file_nota
                      FROM pembayaran b LEFT JOIN nota n ON n.id_pembayaran = b.id_pembayaran
                      WHERE b.id_pemesanan = ? ORDER BY b.id_pembayaran');
foreach ($orders as &$o) {
    $det->execute([$o['id_pemesanan']]); $o['detail']     = $det->fetchAll();
    $pay->execute([$o['id_pemesanan']]); $o['pembayaran'] = $pay->fetchAll();
    $o['terbayar'] = total_terbayar($pdo, (int) $o['id_pemesanan']);
    $o['sisa']     = max(0, (int) $o['total_harga'] - $o['terbayar']);
}
respond(['orders' => $orders]);
