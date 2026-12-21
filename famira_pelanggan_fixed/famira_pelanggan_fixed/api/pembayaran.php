<?php
declare(strict_types=1);
/**
 * POST /api/pembayaran.php  (multipart/form-data)
 *   id_pemesanan, jenis ('DP 50%' | 'Pelunasan'), bukti (foto bukti transfer)
 * Nominal dihitung server (tidak bisa dimanipulasi dari browser). Status awal 'Belum Lunas'
 * sampai admin memverifikasi; saat itu status pemesanan berubah & nota terbit.
 */
require __DIR__ . '/bootstrap.php';
$uid = require_login();
require_method('POST');
same_origin();
$pdo = db();

$idP   = (int) ($_POST['id_pemesanan'] ?? 0);
$jenis = trim((string) ($_POST['jenis'] ?? ''));

$own = $pdo->prepare('SELECT 1 FROM pemesanan WHERE id_pemesanan = ? AND id_pelanggan = ?');
$own->execute([$idP, $uid]);
if (!$own->fetchColumn()) respond(['message' => 'Pemesanan tidak ditemukan.'], 404);

try {
    $bukti = save_upload($_FILES['bukti'] ?? null, 'private/bukti');
    $id    = buat_pembayaran($pdo, $idP, $jenis, 'transfer', $bukti);
} catch (RuntimeException $e) {
    if (!empty($bukti)) @unlink(UPLOAD_ROOT . '/' . $bukti);
    respond(['message' => $e->getMessage()], 422);
}
$jml = $pdo->query('SELECT jumlah_bayar FROM pembayaran WHERE id_pembayaran = ' . $id)->fetchColumn();
respond(['message' => 'Bukti pembayaran terkirim. Menunggu verifikasi admin.', 'id_pembayaran' => $id, 'jumlah_bayar' => (int) $jml], 201);
