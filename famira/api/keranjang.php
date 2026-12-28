<?php
declare(strict_types=1);
/**
 * Keranjang (disimpan di session, karena skema database tidak punya tabel keranjang).
 * GET                                  -> isi keranjang
 * POST {action:'add',   id_varian, jumlah}
 * POST {action:'set',   id_varian, jumlah}   (jumlah 0 = hapus)
 * POST {action:'remove',id_varian}
 * POST {action:'clear'}
 */
require __DIR__ . '/bootstrap.php';
$uid = require_login();
require_once __DIR__ . '/../../admin/foto_varian.php';
pastikan_kolom_foto_varian(db());
$_SESSION['keranjang'] ??= [];

function isi_keranjang(): array
{
    $cart = $_SESSION['keranjang'];
    if (!$cart) return ['items' => [], 'total_harga' => 0, 'total_dp' => 0];
    $in = implode(',', array_fill(0, count($cart), '?'));
    $s = db()->prepare(
        "SELECT v.id_varian, v.warna, v.ukuran, v.stok_tersedia, p.id_produk, p.nama_produk, p.harga_sewa, COALESCE(v.gambar, p.gambar) AS gambar
         FROM varian_produk v JOIN produk p ON p.id_produk = v.id_produk WHERE v.id_varian IN ($in)"
    );
    $s->execute(array_map('intval', array_keys($cart)));
    $items = []; $total = 0;
    foreach ($s as $r) {
        $jml = min((int) $cart[$r['id_varian']], (int) $r['stok_tersedia']);
        $sub = $jml * (int) $r['harga_sewa'];
        $total += $sub;
        $items[] = [
            'id_varian' => (int) $r['id_varian'], 'nama' => $r['nama_produk'], 'warna' => $r['warna'], 'ukuran' => $r['ukuran'],
            'jumlah' => $jml, 'stok' => (int) $r['stok_tersedia'], 'harga' => (int) $r['harga_sewa'], 'subtotal' => $sub,
            'gambar' => $r['gambar'] ? 'uploads/' . $r['gambar'] : null,
        ];
    }
    return ['items' => $items, 'total_harga' => $total, 'total_dp' => (int) ceil($total / 2)];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') respond(isi_keranjang());

require_method('POST');
$in     = json_body();
$action = str_field($in, 'action');
$id     = (int) ($in['id_varian'] ?? 0);
$jumlah = (int) ($in['jumlah'] ?? 1);

if ($action === 'clear') {
    $_SESSION['keranjang'] = [];
} elseif ($action === 'remove') {
    unset($_SESSION['keranjang'][$id]);
} elseif ($action === 'add' || $action === 'set') {
    $s = db()->prepare('SELECT stok_tersedia FROM varian_produk WHERE id_varian = ?');
    $s->execute([$id]);
    $stok = $s->fetchColumn();
    if ($stok === false) respond(['message' => 'Varian kebaya tidak ditemukan.'], 404);

    $baru = $action === 'add' ? ($_SESSION['keranjang'][$id] ?? 0) + $jumlah : $jumlah;
    if ($baru <= 0) {
        unset($_SESSION['keranjang'][$id]);
    } elseif ($baru > (int) $stok) {
        respond(['message' => "Stok tersedia hanya $stok pcs."], 422);
    } else {
        $_SESSION['keranjang'][$id] = $baru;
    }
} else {
    respond(['message' => 'Aksi tidak dikenal.'], 422);
}
respond(['message' => 'Keranjang diperbarui.'] + isi_keranjang());
