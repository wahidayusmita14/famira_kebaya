<?php
declare(strict_types=1);
// GET /api/nota.php?id=5 -> nota (HTML siap cetak). Hanya pemilik pesanan.
require __DIR__ . '/bootstrap.php';
$uid = require_login();
require_method('GET');

$html = render_nota(db(), (int) ($_GET['id'] ?? 0), $uid);
if ($html === null) respond(['message' => 'Nota tidak ditemukan.'], 404);
header('Content-Type: text/html; charset=utf-8');
echo $html;
