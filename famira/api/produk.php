<?php
declare(strict_types=1);
// GET /api/produk.php  -> katalog (produk + warna + stok per ukuran). Publik, tidak perlu login.
require __DIR__ . '/bootstrap.php';
require_method('GET');
require_once __DIR__ . '/../../stok.php';
require_once __DIR__ . '/../../admin/foto_varian.php';
pastikan_kolom_foto_varian(db());

$rows = db()->query(
    "SELECT p.id_produk, p.nama_produk, p.harga_sewa, COALESCE(v.gambar, p.gambar) AS gambar, p.deskripsi,
<<<<<<< HEAD
            v.id_varian, v.warna, v.ukuran,
            GREATEST(0, CAST(v.stok_total AS SIGNED) - COALESCE((
                SELECT SUM(d.jumlah) FROM detail_pemesanan d
                JOIN pemesanan o ON o.id_pemesanan = d.id_pemesanan
                WHERE d.id_varian = v.id_varian AND d.status_kebaya <> 'Selesai' AND o.status_pemesanan <> 'Gagal'
                  AND o.deleted_at IS NULL), 0)) AS stok_tersedia
=======
            v.id_varian, v.warna, v.ukuran, " . sql_stok_sisa() . " AS stok_tersedia
>>>>>>> f3f1a01b8d19513062902d6aabf9dc8d66fe0ca3
     FROM produk p
     JOIN varian_produk v ON v.id_produk = p.id_produk AND v.deleted_at IS NULL
     WHERE p.deleted_at IS NULL
     ORDER BY p.id_produk, v.id_varian, FIELD(v.ukuran, 'S','M','L','XL','XXL')"
)->fetchAll();

$produk = [];
$grup = [];   // nama sama = satu card
foreach ($rows as $r) {
    if ($r['harga_sewa'] <= 0 || !$r['gambar'] || !is_file(__DIR__ . '/../../assets/img/kebaya/' . basename($r['gambar']))) continue;
    $kunci = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $r['nama_produk'])));
    $id = $grup[$kunci] ??= (int) $r['id_produk'];
    $produk[$id] ??= [
        'id'    => $id,
        'name'  => $r['nama_produk'],
        'price' => (int) $r['harga_sewa'],
        'description' => (string) $r['deskripsi'],
        'days'  => DURASI_HARI,
        'stock' => 0,
        'base'  => 0,
        'img'   => $r['gambar'] ? '../assets/img/kebaya/' . rawurlencode(basename($r['gambar'])) : null,
        'colors' => [],
    ];
    if ($r['id_varian'] === null) continue;

    $w = $r['warna'];
    $produk[$id]['colors'][$w] ??= ['name' => $w, 'label' => label_warna($w), 'hex' => hex_warna($w), 'img' => '../assets/img/kebaya/' . rawurlencode(basename($r['gambar'])), 'stock' => 0, 'sizes' => new stdClass()];
    $lama = $produk[$id]['colors'][$w]['sizes']->{$r['ukuran']}['stok'] ?? 0;
    $produk[$id]['colors'][$w]['sizes']->{$r['ukuran']} = ['id_varian' => (int) $r['id_varian'], 'stok' => $lama + (int) $r['stok_tersedia']];
    $produk[$id]['colors'][$w]['stock'] += (int) $r['stok_tersedia'];
    $produk[$id]['stock']               += (int) $r['stok_tersedia'];
}
foreach ($produk as &$p) $p['colors'] = array_values($p['colors']);
unset($p);

$suggested = null; // hanya tampil di halaman pelanggan yang sudah login

respond(['products' => array_values($produk), 'sizes' => UKURAN_LIST, 'suggested' => $suggested]);
