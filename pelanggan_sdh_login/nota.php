<?php
// Nota pelanggan = nota yang sama persis dengan yang dibuat admin.
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../admin/fungsi.php';

$id = (int)($_GET['id'] ?? 0);              // id pemesanan
$u  = (int)$_SESSION['user_id'];

// Nota terbaru, hanya untuk pesanan milik pelanggan yang login
$s = $conn->prepare("SELECT n.id_nota FROM nota n
    JOIN pembayaran pb ON pb.id_pembayaran = n.id_pembayaran
    JOIN pemesanan p ON p.id_pemesanan = pb.id_pemesanan
    WHERE p.id_pemesanan = ? AND p.id_pelanggan = ? AND p.deleted_at IS NULL AND p.status_pemesanan <> 'Gagal'
    ORDER BY n.id_nota DESC LIMIT 1");
$s->bind_param('ii', $id, $u);
$s->execute();
$n = $s->get_result()->fetch_assoc();

$html = $n ? html_nota($conn, (int)$n['id_nota']) : null;
if ($html === null) {
    http_response_code(404);
    echo 'Nota belum tersedia. <a href="riwayat.php">Kembali ke Riwayat</a>';
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
echo $html;
