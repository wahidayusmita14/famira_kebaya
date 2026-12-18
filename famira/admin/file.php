<?php
// Menyajikan file privat (KTP & bukti bayar) hanya untuk admin. Path diambil dari database, bukan dari URL.
require __DIR__ . '/_init.php';
admin_required();
$id = (int) ($_GET['id'] ?? 0);
$sql = ['ktp' => 'SELECT foto_ktp FROM pemesanan WHERE id_pemesanan = ?', 'bukti' => 'SELECT bukti_pembayaran FROM pembayaran WHERE id_pembayaran = ?'][$_GET['t'] ?? ''] ?? null;
if (!$sql) { http_response_code(400); exit; }
$s = db()->prepare($sql); $s->execute([$id]);
$rel = $s->fetchColumn();
$path = $rel ? realpath(UPLOAD_ROOT . '/' . $rel) : false;
if (!$path || !str_starts_with($path, realpath(UPLOAD_ROOT . '/private'))) { http_response_code(404); exit('File tidak ada.'); }
header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
header('Cache-Control: private, no-store');
readfile($path);
