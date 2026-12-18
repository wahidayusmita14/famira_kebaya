<?php
declare(strict_types=1);
// GET /api/produk.php  -> katalog (produk + warna + stok per ukuran). Publik, tidak perlu login.
require __DIR__ . '/bootstrap.php';
require_method('GET');

$rows = db()->query(
    "SELECT p.id_produk, p.nama_produk, p.harga_sewa, p.gambar,
            v.id_varian, v.warna, v.ukuran, v.stok_tersedia
     FROM produk p
     LEFT JOIN varian_produk v ON v.id_produk = p.id_produk
     ORDER BY p.id_produk, v.warna, FIELD(v.ukuran, 'S','M','L','XL','XXL')"
)->fetchAll();

$produk = [];
foreach ($rows as $r) {
    $id = (int) $r['id_produk'];
    $produk[$id] ??= [
        'id'    => $id,
        'name'  => $r['nama_produk'],
        'price' => (int) $r['harga_sewa'],
        'days'  => DURASI_HARI,
        'stock' => 0,
        'base'  => 0,
        'img'   => $r['gambar'] ? 'uploads/' . $r['gambar'] : null,
        'colors' => [],
    ];
    if ($r['id_varian'] === null) continue;

    $w = $r['warna'];
    $produk[$id]['colors'][$w] ??= ['name' => $w, 'hex' => hex_warna($w), 'img' => $produk[$id]['img'], 'stock' => 0, 'sizes' => new stdClass()];
    $produk[$id]['colors'][$w]['sizes']->{$r['ukuran']} = ['id_varian' => (int) $r['id_varian'], 'stok' => (int) $r['stok_tersedia']];
    $produk[$id]['colors'][$w]['stock'] += (int) $r['stok_tersedia'];
    $produk[$id]['stock']               += (int) $r['stok_tersedia'];
}
foreach ($produk as &$p) $p['colors'] = array_values($p['colors']);
unset($p);

// Ukuran yang disarankan untuk pelanggan yang sedang login (hasil perhitungan saat registrasi)
$suggested = null;
if (!empty($_SESSION['user_id'])) {
    $s = db()->prepare('SELECT rekomendasi_ukuran FROM pelanggan WHERE id_pelanggan = ?');
    $s->execute([(int) $_SESSION['user_id']]);
    $suggested = $s->fetchColumn() ?: null;
}

respond(['products' => array_values($produk), 'sizes' => UKURAN_LIST, 'suggested' => $suggested]);
