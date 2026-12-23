
<?php
<<<<<<< HEAD
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/famira/api/config.php';
require_once __DIR__ . '/pelanggan_sdh_login/session_shared/session_shared.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
$conn->set_charset('utf8mb4');
require_once __DIR__ . '/admin/soft_delete.php';
pastikan_kolom_soft_delete($conn);

// Katalog dari data yang diisi admin. $base = awalan path menuju folder utama.
function katalog_produk(mysqli $conn, string $base = '../'): array {
    $hex = ['hitam'=>'#000000','putih'=>'#FFFFFF','maroon'=>'#932E2E','merah marun'=>'#932E2E','navy'=>'#38469B','pink'=>'#FFA3A3','hijau muda'=>'#9BE275','hijau tua'=>'#306C37','kuning'=>'#FAF07C','cokelat'=>'#7E5A18'];
    $q = $conn->query("SELECT p.id_produk, p.nama_produk, p.harga_sewa, p.gambar, p.deskripsi, v.id_varian, v.warna, v.ukuran, v.stok_tersedia
        FROM produk p JOIN varian_produk v ON v.id_produk = p.id_produk AND v.deleted_at IS NULL
        WHERE p.deleted_at IS NULL ORDER BY p.id_produk, v.id_varian");
    $out = [];
    while ($r = $q->fetch_assoc()) {
        // tampil hanya jika admin sudah mengisi harga dan foto
        if ($r['harga_sewa'] <= 0 || !$r['gambar'] || !is_file(__DIR__ . '/assets/img/kebaya/' . basename($r['gambar']))) continue;
        $id = (int)$r['id_produk'];
        $img = $r['gambar'] ? $base . 'assets/img/kebaya/' . rawurlencode(basename($r['gambar'])) : $base . 'assets/img/kosong.svg';
        $out[$id] ??= ['id'=>$id,'name'=>$r['nama_produk'],'price'=>(int)$r['harga_sewa'],'days'=>3,'stock'=>0,'base'=>0,'img'=>$img,'description'=>(string)$r['deskripsi'],'colors'=>[]];
        if (!$r['id_varian']) continue;
        $w = $r['warna']; $n = (int)$r['stok_tersedia'];
        $out[$id]['colors'][$w] ??= ['name'=>$w,'hex'=>preg_match('/#[0-9a-fA-F]{6}$/', $w, $m) ? $m[0] : ($hex[strtolower($w)] ?? '#CCCCCC'),'img'=>$img,'stock'=>0,'sizes'=>[]];
        $out[$id]['colors'][$w]['sizes'][] = ['id'=>(int)$r['id_varian'],'size'=>$r['ukuran'],'stock'=>$n];
        $out[$id]['colors'][$w]['stock'] += $n; $out[$id]['stock'] += $n;
    }
    foreach ($out as &$p) {
        $p['colors'] = array_values($p['colors']) ?: [['name'=>'-','hex'=>'#CCCCCC','img'=>$p['img'],'stock'=>0,'sizes'=>[]]];
    }
    return array_values($out);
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
=======
// =====================================
// CONFIG SESSION FAMIRA KEBAYA
// =====================================

if (session_status() === PHP_SESSION_NONE) {

    // Nama session harus ditentukan sebelum session_start()
    session_name('famira_sid');

    $isHttps = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );
>>>>>>> c30e45beabedad5f78dfc0829d6c6bebc2670272

// Rekomendasi ukuran dari tinggi (cm) & berat (kg) pelanggan yang login, memakai BMI.
function ukuran_saran(mysqli $conn): string {
    $r = $conn->query('SELECT tinggi_badan, berat_badan, rekomendasi_ukuran FROM pelanggan WHERE id_pelanggan = ' . (int)($_SESSION['user_id'] ?? 0))->fetch_assoc();
    if (!$r || $r['tinggi_badan'] <= 0 || $r['berat_badan'] <= 0) return $r['rekomendasi_ukuran'] ?? '-';
    $bmi = $r['berat_badan'] / (($r['tinggi_badan'] / 100) ** 2);
    return $bmi < 18.5 ? 'S' : ($bmi < 23 ? 'M' : ($bmi < 27 ? 'L' : ($bmi < 31 ? 'XL' : 'XXL')));
}

<<<<<<< HEAD
// Halaman admin menulis jenis nota "Lunas"; tambahkan nilai itu bila database lama belum punya.
$kolom = $conn->query("SHOW COLUMNS FROM nota LIKE 'jenis_nota'")->fetch_assoc();
if (!str_contains($kolom['Type'], "'Lunas'")) {
    $conn->query("ALTER TABLE nota MODIFY jenis_nota ENUM('DP 50%','Pelunasan','Lunas') NOT NULL");
}
=======
    session_start();
}

// =====================================
// KONEKSI DATABASE
// =====================================

$host = "localhost";
$user = "root";
$pass = "";
$db   = "famira_kebaya";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
>>>>>>> c30e45beabedad5f78dfc0829d6c6bebc2670272
