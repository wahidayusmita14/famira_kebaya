<?php
declare(strict_types=1);
/**
 * Fungsi bersama untuk sisi pelanggan (api/, auth/) dan sisi admin (admin/).
 * File ini TIDAK mengirim header / memulai session, jadi aman dipakai di mana saja.
 */
require_once __DIR__ . '/config.php';

const UPLOAD_ROOT  = __DIR__ . '/../uploads';
const UKURAN_LIST  = ['S', 'M', 'L', 'XL', 'XXL'];
const DURASI_HARI  = 3;   // H-1 ambil, H acara, H+1 kembali

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function rupiah($n): string
{
    return 'Rp. ' . number_format((float) $n, 0, ',', '.');
}

function esc($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Rekomendasi ukuran dari tinggi (cm) & berat (kg) memakai BMI. Silakan kalibrasi sesuai size chart toko. */
function recommend_size(float $tinggi, float $berat): string
{
    $bmi = $berat / (($tinggi / 100) ** 2);
    if ($bmi < 18.5) return 'S';
    if ($bmi < 23)   return 'M';
    if ($bmi < 27)   return 'L';
    if ($bmi < 31)   return 'XL';
    return 'XXL';
}

/** Kode warna untuk swatch di katalog (tabel varian hanya menyimpan nama warna). */
function hex_warna(string $nama): string
{
    if (preg_match('/#[0-9a-fA-F]{6}$/', $nama, $m)) return $m[0];
    static $map = [
        'hitam' => '#000000', 'putih' => '#FFFFFF', 'merah marun' => '#932E2E', 'navy' => '#38469B',
        'pink' => '#FFA3A3', 'hijau muda' => '#9BE275', 'hijau tua' => '#306C37', 'kuning' => '#FAF07C',
        'cokelat' => '#7E5A18', 'biru' => '#3B6FD4', 'merah' => '#D32F2F', 'ungu' => '#7B4FA3',
    ];
    return $map[mb_strtolower(trim($nama))] ?? '#CCCCCC';
}

/**
 * Simpan upload gambar (JPG/PNG/WebP, maks 4 MB) dengan nama acak.
 * $dir contoh: 'produk' (publik) atau 'private/ktp' (dikunci .htaccess).
 * @return string|null path relatif terhadap /uploads, mis. 'produk/ab12.jpg'
 */
function save_upload(?array $f, string $dir, bool $required = true): ?string
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) throw new RuntimeException('File wajib diunggah.');
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK)   throw new RuntimeException('Upload gagal (kode ' . $f['error'] . ').');
    if ($f['size'] > 4 * 1024 * 1024)    throw new RuntimeException('Ukuran file maksimal 4 MB.');

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Format file harus JPG, PNG, atau WebP.');

    $target = UPLOAD_ROOT . '/' . $dir;
    if (!is_dir($target) && !mkdir($target, 0755, true)) throw new RuntimeException('Folder upload tidak bisa dibuat.');
    if (str_starts_with($dir, 'private')) {
        $ht = UPLOAD_ROOT . '/private/.htaccess';
        if (!is_file($ht)) file_put_contents($ht, "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$target/$name")) throw new RuntimeException('File gagal disimpan.');
    return "$dir/$name";
}

/* ======================================================================
 *  PEMESANAN
 * ==================================================================== */

/**
 * Buat pemesanan dari daftar item [id_varian => jumlah]. Stok tersedia langsung dikurangi (dikunci per baris).
 * @throws RuntimeException pesan siap tampil ke pelanggan
 */
function buat_pemesanan(PDO $pdo, int $idPelanggan, array $items, string $tglMulai, ?string $fotoKtp): array
{
    $d = DateTime::createFromFormat('!Y-m-d', $tglMulai);
    if (!$d || $d->format('Y-m-d') !== $tglMulai) throw new RuntimeException('Tanggal mulai sewa tidak valid.');
    if ($d < new DateTime('today'))              throw new RuntimeException('Tanggal mulai sewa tidak boleh sebelum hari ini.');
    if (!$items)                                  throw new RuntimeException('Keranjang masih kosong.');

    $selesai = (clone $d)->modify('+' . (DURASI_HARI - 1) . ' days')->format('Y-m-d');
    ksort($items);                                   // urutan kunci konsisten -> cegah deadlock

    $pdo->beginTransaction();
    try {
        $baris = []; $total = 0;
        foreach ($items as $idVarian => $jumlah) {
            $jumlah = (int) $jumlah;
            if ($jumlah < 1) throw new RuntimeException('Jumlah tidak valid.');
            $s = $pdo->prepare(
                'SELECT v.id_varian, v.warna, v.ukuran, v.stok_tersedia, p.nama_produk, p.harga_sewa
                 FROM varian_produk v JOIN produk p ON p.id_produk = v.id_produk
                 WHERE v.id_varian = ? FOR UPDATE'
            );
            $s->execute([(int) $idVarian]);
            $v = $s->fetch();
            if (!$v) throw new RuntimeException('Salah satu kebaya sudah tidak tersedia.');
            if ($v['stok_tersedia'] < $jumlah) {
                throw new RuntimeException("Stok {$v['nama_produk']} {$v['warna']} ({$v['ukuran']}) tinggal {$v['stok_tersedia']}.");
            }
            $pdo->prepare('UPDATE varian_produk SET stok_tersedia = stok_tersedia - ? WHERE id_varian = ?')
                ->execute([$jumlah, $v['id_varian']]);
            $sub = $jumlah * (int) $v['harga_sewa'];
            $total += $sub;
            $baris[] = [$v['id_varian'], $jumlah, (int) $v['harga_sewa'], $sub];
        }
        $dp = (int) ceil($total / 2);
        $pdo->prepare(
            'INSERT INTO pemesanan (id_pelanggan, tgl_pemesanan, tgl_mulai_sewa, tgl_pengembalian, total_harga, total_dp, foto_ktp)
             VALUES (?, CURDATE(), ?, ?, ?, ?, ?)'
        )->execute([$idPelanggan, $tglMulai, $selesai, $total, $dp, $fotoKtp]);
        $id = (int) $pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO detail_pemesanan (id_pemesanan, id_varian, jumlah, harga_sewa, subtotal) VALUES (?, ?, ?, ?, ?)');
        foreach ($baris as [$vid, $jml, $harga, $sub]) $ins->execute([$id, $vid, $jml, $harga, $sub]);

        $pdo->commit();
        return ['id_pemesanan' => $id, 'total_harga' => $total, 'total_dp' => $dp, 'tgl_pengembalian' => $selesai];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/* ======================================================================
 *  PEMBAYARAN & NOTA
 * ==================================================================== */

/** Total pembayaran yang sudah diverifikasi (status 'Lunas'). */
function total_terbayar(PDO $pdo, int $idPemesanan): int
{
    $s = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE id_pemesanan = ? AND status_pembayaran = 'Lunas'");
    $s->execute([$idPemesanan]);
    return (int) $s->fetchColumn();
}

/** Samakan pemesanan.status_pemesanan dengan total pembayaran terverifikasi. */
function sinkron_status_pemesanan(PDO $pdo, int $idPemesanan): void
{
    $s = $pdo->prepare('SELECT total_harga, total_dp FROM pemesanan WHERE id_pemesanan = ?');
    $s->execute([$idPemesanan]);
    $p = $s->fetch();
    if (!$p) return;
    $paid   = total_terbayar($pdo, $idPemesanan);
    $status = $paid >= $p['total_harga'] ? 'Lunas' : ($paid >= $p['total_dp'] ? 'DP 50%' : 'Belum Bayar');
    $pdo->prepare('UPDATE pemesanan SET status_pemesanan = ? WHERE id_pemesanan = ?')->execute([$status, $idPemesanan]);
}

/**
 * Hitung nominal & validasi sebelum pembayaran dibuat (dipakai pelanggan maupun admin).
 * Pembayaran 'DP 50%' hanya boleh sekali (pertama); 'Pelunasan' = sisa tagihan.
 * @return int jumlah yang harus dibayar
 */
function hitung_tagihan(PDO $pdo, int $idPemesanan, string $jenis): int
{
    $s = $pdo->prepare('SELECT total_harga, total_dp FROM pemesanan WHERE id_pemesanan = ? FOR UPDATE');
    $s->execute([$idPemesanan]);
    $p = $s->fetch();
    if (!$p) throw new RuntimeException('Pemesanan tidak ditemukan.');

    $q = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE id_pemesanan = ? AND status_pembayaran = 'Belum Lunas'");
    $q->execute([$idPemesanan]);
    if ($q->fetchColumn() > 0) throw new RuntimeException('Masih ada pembayaran yang menunggu verifikasi admin.');

    $paid = total_terbayar($pdo, $idPemesanan);
    if ($paid >= $p['total_harga']) throw new RuntimeException('Pemesanan ini sudah lunas.');

    if ($jenis === 'DP 50%') {
        if ($paid > 0) throw new RuntimeException('DP sudah dibayar. Silakan lakukan pelunasan.');
        return (int) $p['total_dp'];
    }
    if ($jenis === 'Pelunasan') return (int) $p['total_harga'] - $paid;
    throw new RuntimeException('Jenis pembayaran tidak dikenal.');
}

/** Catat pembayaran baru. Pelanggan: metode transfer + bukti, status 'Belum Lunas'. Admin kasir: cash, langsung diverifikasi. */
function buat_pembayaran(PDO $pdo, int $idPemesanan, string $jenis, string $metode, ?string $bukti): int
{
    $pdo->beginTransaction();
    try {
        $jumlah = hitung_tagihan($pdo, $idPemesanan, $jenis);
        $pdo->prepare('INSERT INTO pembayaran (id_pemesanan, jenis_pembayaran, metode, jumlah_bayar, bukti_pembayaran) VALUES (?, ?, ?, ?, ?)')
            ->execute([$idPemesanan, $jenis, $metode, $jumlah, $bukti]);
        $id = (int) $pdo->lastInsertId();
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Verifikasi pembayaran -> status Lunas, perbarui status pemesanan, terbitkan nota. @return int id_nota */
function verifikasi_pembayaran(PDO $pdo, int $idPembayaran, int $idAdmin): int
{
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT * FROM pembayaran WHERE id_pembayaran = ? FOR UPDATE');
        $s->execute([$idPembayaran]);
        $b = $s->fetch();
        if (!$b) throw new RuntimeException('Pembayaran tidak ditemukan.');

        $n = $pdo->prepare('SELECT id_nota FROM nota WHERE id_pembayaran = ?');
        $n->execute([$idPembayaran]);
        if ($existing = $n->fetchColumn()) { $pdo->commit(); return (int) $existing; }

        $pdo->prepare("UPDATE pembayaran SET status_pembayaran = 'Lunas' WHERE id_pembayaran = ?")->execute([$idPembayaran]);
        sinkron_status_pemesanan($pdo, (int) $b['id_pemesanan']);

        $jenisNota = $b['jenis_pembayaran'] === 'DP 50%' ? 'DP 50%' : 'Pelunasan';
        $pdo->prepare('INSERT INTO nota (id_pembayaran, id_admin, jenis_nota) VALUES (?, ?, ?)')->execute([$idPembayaran, $idAdmin, $jenisNota]);
        $idNota = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE nota SET file_nota = ? WHERE id_nota = ?')->execute(['api/nota.php?id=' . $idNota, $idNota]);

        $pdo->commit();
        return $idNota;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Ubah status_kebaya satu detail. Hanya maju: Belum Diambil -> Berlangsung -> Selesai.
 * 'Berlangsung' butuh minimal DP terverifikasi. 'Selesai' mengembalikan stok_tersedia.
 */
function ubah_status_kebaya(PDO $pdo, int $idDetail, string $baru): void
{
    $urutan = ['Belum Diambil' => 0, 'Berlangsung' => 1, 'Selesai' => 2];
    if (!isset($urutan[$baru])) throw new RuntimeException('Status tidak valid.');

    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare(
            'SELECT d.*, p.status_pemesanan FROM detail_pemesanan d
             JOIN pemesanan p ON p.id_pemesanan = d.id_pemesanan WHERE d.id_detail = ? FOR UPDATE'
        );
        $s->execute([$idDetail]);
        $d = $s->fetch();
        if (!$d) throw new RuntimeException('Detail tidak ditemukan.');
        if ($urutan[$baru] !== $urutan[$d['status_kebaya']] + 1) {
            throw new RuntimeException("Status hanya bisa maju satu langkah dari '{$d['status_kebaya']}'.");
        }
        if ($baru === 'Berlangsung' && $d['status_pemesanan'] === 'Belum Bayar') {
            throw new RuntimeException('Kebaya belum bisa diambil: DP belum dibayar/diverifikasi.');
        }
        $pdo->prepare('UPDATE detail_pemesanan SET status_kebaya = ? WHERE id_detail = ?')->execute([$baru, $idDetail]);
        if ($baru === 'Selesai') {
            $pdo->prepare('UPDATE varian_produk SET stok_tersedia = LEAST(stok_total, stok_tersedia + ?) WHERE id_varian = ?')
                ->execute([$d['jumlah'], $d['id_varian']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** HTML nota siap cetak. Parameter $idPelanggan: batasi ke pemilik (null = admin, tanpa batas). */
function render_nota(PDO $pdo, int $idNota, ?int $idPelanggan = null): ?string
{
    $s = $pdo->prepare(
        'SELECT n.*, b.jenis_pembayaran, b.metode, b.jumlah_bayar, a.username AS admin,
                o.id_pemesanan, o.tgl_mulai_sewa, o.tgl_pengembalian, o.total_harga, o.total_dp, o.id_pelanggan,
                c.nama_lengkap, c.no_hp, c.alamat
         FROM nota n
         JOIN pembayaran b ON b.id_pembayaran = n.id_pembayaran
         JOIN pemesanan o  ON o.id_pemesanan  = b.id_pemesanan
         JOIN pelanggan c  ON c.id_pelanggan  = o.id_pelanggan
         JOIN admin a      ON a.id_admin      = n.id_admin
         WHERE n.id_nota = ?'
    );
    $s->execute([$idNota]);
    $n = $s->fetch();
    if (!$n || ($idPelanggan !== null && (int) $n['id_pelanggan'] !== $idPelanggan)) return null;

    $it = $pdo->prepare(
        'SELECT p.nama_produk, v.warna, v.ukuran, d.jumlah, d.harga_sewa, d.subtotal
         FROM detail_pemesanan d JOIN varian_produk v ON v.id_varian = d.id_varian
         JOIN produk p ON p.id_produk = v.id_produk WHERE d.id_pemesanan = ?'
    );
    $it->execute([$n['id_pemesanan']]);

    $rows = '';
    foreach ($it as $r) {
        $rows .= '<tr><td>' . esc($r['nama_produk']) . ' - ' . esc($r['warna']) . ' (' . esc($r['ukuran']) . ')</td><td class="r">'
              . (int) $r['jumlah'] . '</td><td class="r">' . rupiah($r['harga_sewa']) . '</td><td class="r">' . rupiah($r['subtotal']) . '</td></tr>';
    }
    $paid = total_terbayar($pdo, (int) $n['id_pemesanan']);
    $no   = 'NT-' . str_pad((string) $n['id_nota'], 5, '0', STR_PAD_LEFT);

    return '<!doctype html><html lang="id"><meta charset="utf-8"><title>' . $no . '</title><style>
      body{font:14px/1.5 system-ui,sans-serif;max-width:640px;margin:24px auto;padding:0 16px;color:#222}
      h1{margin:0;font-size:22px;letter-spacing:1px}table{width:100%;border-collapse:collapse;margin:14px 0}
      th,td{padding:6px 8px;border-bottom:1px solid #ddd;text-align:left}.r{text-align:right}
      .tot td{border:0;font-weight:600}.badge{display:inline-block;padding:2px 10px;border:1px solid #222;border-radius:99px}
      @media print{button{display:none}}</style>
      <h1>FAMIRA_KEBAYA</h1><p>Nota ' . esc($n['jenis_nota']) . ' &middot; <b>' . $no . '</b><br>Terbit: ' . esc($n['tgl_terbit']) . ' &middot; Admin: ' . esc($n['admin']) . '</p>
      <p><b>' . esc($n['nama_lengkap']) . '</b><br>' . esc($n['no_hp']) . '<br>' . esc($n['alamat']) . '</p>
      <p>Pemesanan #' . (int) $n['id_pemesanan'] . ' &middot; Sewa ' . esc($n['tgl_mulai_sewa']) . ' s/d ' . esc($n['tgl_pengembalian']) . '</p>
      <table><tr><th>Kebaya</th><th class="r">Jml</th><th class="r">Harga</th><th class="r">Subtotal</th></tr>' . $rows . '</table>
      <table class="tot"><tr><td>Total sewa</td><td class="r">' . rupiah($n['total_harga']) . '</td></tr>
      <tr><td>Dibayar pada nota ini (' . esc($n['metode']) . ')</td><td class="r">' . rupiah($n['jumlah_bayar']) . '</td></tr>
      <tr><td>Total terbayar</td><td class="r">' . rupiah($paid) . '</td></tr>
      <tr><td>Sisa tagihan</td><td class="r">' . rupiah(max(0, $n['total_harga'] - $paid)) . '</td></tr></table>
      <p><span class="badge">' . ($paid >= $n['total_harga'] ? 'LUNAS' : 'BELUM LUNAS') . '</span></p>
      <button onclick="print()">Cetak</button></html>';
}
