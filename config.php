<?php
date_default_timezone_set('Asia/Jakarta');

// ---------- Aturan sewa ----------
const HARI_SEWA = 3;               // lama sewa standar, sekaligus minimal
const BIAYA_TAMBAHAN_HARI = 5000;  // per hari di atas 3 hari, dihitung per pesanan (bukan per kebaya)

// Lama sewa dalam hari. Tanggal mulai dan tanggal kembali ikut dihitung (4 s/d 6 = 3 hari)
function lama_sewa($mulai, $kembali): int {
    $a = new DateTime(substr((string)$mulai, 0, 10));
    $b = new DateTime(substr((string)$kembali, 0, 10));
    return (int)$a->diff($b)->format('%r%a') + 1;
}

function biaya_tambahan($mulai, $kembali): int {
    return max(0, lama_sewa($mulai, $kembali) - HARI_SEWA) * BIAYA_TAMBAHAN_HARI;
}
require_once __DIR__ . '/famira/api/config.php';
require_once __DIR__ . '/pelanggan_sdh_login/session_shared/session_shared.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
$conn->set_charset('utf8mb4');
require_once __DIR__ . '/admin/soft_delete.php';
pastikan_kolom_soft_delete($conn);
require_once __DIR__ . '/admin/foto_varian.php';
pastikan_kolom_foto_varian($conn);

// Stok tersedia = stok total dikurangi kebaya yang sedang dipesan/disewa (sama dengan hitungan halaman admin).
// Pesanan yang Gagal, dihapus admin, atau kebayanya sudah Selesai (dikembalikan) tidak mengurangi stok.
const SQL_STOK_PELANGGAN = "GREATEST(0, CAST(v.stok_total AS SIGNED) - COALESCE((
    SELECT SUM(d.jumlah) FROM detail_pemesanan d
    JOIN pemesanan o ON o.id_pemesanan = d.id_pemesanan
    WHERE d.id_varian = v.id_varian AND d.status_kebaya <> 'Selesai' AND o.status_pemesanan <> 'Gagal'
      AND o.deleted_at IS NULL), 0))";

// Katalog dari data yang diisi admin. $base = awalan path menuju folder utama.
function katalog_produk(mysqli $conn, string $base = '../'): array {
    $hex = ['hitam'=>'#000000','putih'=>'#FFFFFF','maroon'=>'#932E2E','merah marun'=>'#932E2E','navy'=>'#38469B','pink'=>'#FFA3A3','hijau muda'=>'#9BE275','hijau tua'=>'#306C37','kuning'=>'#FAF07C','cokelat'=>'#7E5A18'];
    $q = $conn->query("SELECT p.id_produk, p.nama_produk, p.harga_sewa, COALESCE(v.gambar, p.gambar) AS gambar, p.deskripsi, v.id_varian, v.warna, v.ukuran, " . SQL_STOK_PELANGGAN . " AS stok_tersedia
        FROM produk p JOIN varian_produk v ON v.id_produk = p.id_produk AND v.deleted_at IS NULL
        WHERE p.deleted_at IS NULL ORDER BY p.id_produk, v.id_varian");
    $out = [];
    $grup = [];   // nama kebaya sama = satu kartu
    while ($r = $q->fetch_assoc()) {
        // tampil hanya jika admin sudah mengisi harga dan foto
        if ($r['harga_sewa'] <= 0 || !$r['gambar'] || !is_file(__DIR__ . '/assets/img/kebaya/' . basename($r['gambar']))) continue;
        $id = $grup[mb_strtolower(trim(preg_replace('/\s+/u', ' ', $r['nama_produk'])))] ??= (int)$r['id_produk'];
        $img = $r['gambar'] ? $base . 'assets/img/kebaya/' . rawurlencode(basename($r['gambar'])) : $base . 'assets/img/kosong.svg';
        $out[$id] ??= ['id'=>$id,'name'=>$r['nama_produk'],'price'=>(int)$r['harga_sewa'],'days'=>3,'stock'=>0,'base'=>0,'img'=>$img,'description'=>(string)$r['deskripsi'],'colors'=>[]];
        if (!$r['id_varian']) continue;
        $w = $r['warna']; $n = (int)$r['stok_tersedia'];
        $out[$id]['colors'][$w] ??= ['name'=>$w,'label'=>label_warna($w),'hex'=>preg_match('/#[0-9a-fA-F]{6}$/', $w, $m) ? $m[0] : ($hex[strtolower($w)] ?? '#CCCCCC'),'img'=>$img,'stock'=>0,'sizes'=>[]];
        $out[$id]['colors'][$w]['sizes'][] = ['id'=>(int)$r['id_varian'],'size'=>$r['ukuran'],'stock'=>$n];
        $out[$id]['colors'][$w]['stock'] += $n; $out[$id]['stock'] += $n;
    }
    foreach ($out as &$p) {
        foreach ($p['colors'] as &$c) usort($c['sizes'], fn($x, $y) => array_search($x['size'], ['S','M','L','XL','XXL']) <=> array_search($y['size'], ['S','M','L','XL','XXL']));
        unset($c);
        $p['colors'] = array_values($p['colors']) ?: [['name'=>'-','hex'=>'#CCCCCC','img'=>$p['img'],'stock'=>0,'sizes'=>[]]];
    }
    return array_values($out);
}

// Koleksi populer di beranda: paling banyak disewa bulan ini (aturan sama dengan "Kebaya Terlaris" di
// dashboard admin). Sisa tempat diisi menurut total sewa sepanjang waktu, lalu produk terbaru.
function koleksi_populer(mysqli $conn, int $batas = 5): array {
    $kunci = fn($nama) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $nama)));
    $q = $conn->query("SELECT p.nama_produk,
            SUM(IF(YEAR(o.tgl_pemesanan) = YEAR(CURDATE()) AND MONTH(o.tgl_pemesanan) = MONTH(CURDATE()), d.jumlah, 0)) AS bulan_ini,
            SUM(d.jumlah) AS total
        FROM detail_pemesanan d
        JOIN pemesanan o     ON o.id_pemesanan = d.id_pemesanan
        JOIN varian_produk v ON v.id_varian = d.id_varian
        JOIN produk p        ON p.id_produk = v.id_produk
        WHERE o.status_pemesanan IN ('DP 50%', 'Lunas') AND o.deleted_at IS NULL AND p.deleted_at IS NULL
        GROUP BY p.id_produk, p.nama_produk");
    $sewa = [];
    foreach ($q as $r) {
        $k = $kunci($r['nama_produk']);
        $sewa[$k] = [($sewa[$k][0] ?? 0) + (int)$r['bulan_ini'], ($sewa[$k][1] ?? 0) + (int)$r['total']];
    }
    $produk = katalog_produk($conn);
    usort($produk, fn($a, $b) => [...($sewa[$kunci($b['name'])] ?? [0, 0]), $b['id']] <=> [...($sewa[$kunci($a['name'])] ?? [0, 0]), $a['id']]);
    return array_slice($produk, 0, $batas);
}

$conn->query("CREATE TABLE IF NOT EXISTS testimoni (id_testimoni INT AUTO_INCREMENT PRIMARY KEY, id_pemesanan INT NOT NULL UNIQUE, rating TINYINT NOT NULL, komentar VARCHAR(500) NOT NULL, dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (id_pemesanan) REFERENCES pemesanan(id_pemesanan) ON DELETE CASCADE) ENGINE=InnoDB");

function daftar_testimoni(mysqli $conn): array {
    return $conn->query("SELECT l.nama_lengkap AS name, DATE_FORMAT(t.dibuat, '%d-%m-%Y') AS meta, '#FF6078' AS color, t.komentar AS quote, t.rating
        FROM testimoni t JOIN pemesanan p ON p.id_pemesanan = t.id_pemesanan JOIN pelanggan l ON l.id_pelanggan = p.id_pelanggan
        ORDER BY t.id_testimoni DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
}

$kolom = $conn->query("SHOW COLUMNS FROM pembayaran LIKE 'status_pembayaran'")->fetch_assoc();
if (!str_contains($kolom['Type'], 'Belum Bayar')) {
    $conn->query("ALTER TABLE pembayaran MODIFY status_pembayaran ENUM('Belum Lunas','Belum Bayar','DP 50%','Lunas') NOT NULL DEFAULT 'Belum Bayar'");
    $conn->query("ALTER TABLE pemesanan MODIFY status_pemesanan ENUM('Belum Bayar','Menunggu Konfirmasi','DP 50%','Lunas','Gagal') NOT NULL DEFAULT 'Belum Bayar'");
}

// Rekomendasi ukuran dari tinggi (cm) & berat (kg) pelanggan yang login, memakai BMI.
function ukuran_saran(mysqli $conn): string {
    $r = $conn->query('SELECT tinggi_badan, berat_badan, rekomendasi_ukuran FROM pelanggan WHERE id_pelanggan = ' . (int)($_SESSION['user_id'] ?? 0))->fetch_assoc();
    if (!$r || $r['tinggi_badan'] <= 0 || $r['berat_badan'] <= 0) return $r['rekomendasi_ukuran'] ?? '-';
    $bmi = $r['berat_badan'] / (($r['tinggi_badan'] / 100) ** 2);
    return $bmi < 18.5 ? 'S' : ($bmi < 23 ? 'M' : ($bmi < 27 ? 'L' : ($bmi < 31 ? 'XL' : 'XXL')));
}

// Halaman admin menulis jenis nota "Lunas"; tambahkan nilai itu bila database lama belum punya.
$kolom = $conn->query("SHOW COLUMNS FROM nota LIKE 'jenis_nota'")->fetch_assoc();
if (!str_contains($kolom['Type'], "'Lunas'")) {
    $conn->query("ALTER TABLE nota MODIFY jenis_nota ENUM('DP 50%','Pelunasan','Lunas') NOT NULL");
}

// ---------- Batas bayar 24 jam: lewat waktu tanpa pembayaran = pesanan batal (Gagal) ----------
// waktu_pesan diisi otomatis oleh MySQL saat pesanan baru disimpan
if ($conn->query("SHOW COLUMNS FROM pemesanan LIKE 'waktu_pesan'")->num_rows === 0) {
    $conn->query("ALTER TABLE pemesanan ADD COLUMN waktu_pesan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
}
$conn->query("UPDATE pemesanan p SET p.status_pemesanan = 'Gagal'
    WHERE p.status_pemesanan = 'Belum Bayar'
      AND p.waktu_pesan <= NOW() - INTERVAL 24 HOUR
      AND NOT EXISTS (SELECT 1 FROM pembayaran b
                      WHERE b.id_pemesanan = p.id_pemesanan
                        AND b.status_pembayaran <> 'Belum Bayar')");