<?php
/* Foto per warna (kolom varian_produk.gambar) dan nama warna. Dipakai admin, API, dan halaman pelanggan. */

function pastikan_kolom_foto_varian($db) {
    static $sudah = false;
    if ($sudah) return;
    $r = $db->query("SHOW COLUMNS FROM varian_produk LIKE 'gambar'");
    $ada = $db instanceof PDO ? $r->fetch() : $r->fetch_assoc();
    if (!$ada) $db->query("ALTER TABLE varian_produk ADD COLUMN gambar VARCHAR(255) NULL DEFAULT NULL");
    $sudah = true;
}

/** Tebakan nama warna terdekat dari kode hex (hanya untuk data lama yang belum punya nama). */
function namaWarnaTerdekat($hex) {
    $daftar = [
        "Hitam" => "#000000", "Putih" => "#FFFFFF", "Abu-abu" => "#808080", "Merah" => "#E53935",
        "Maroon" => "#800000", "Merah Muda" => "#FF8FB8", "Pink" => "#FF4D94", "Fuchsia" => "#C2185B",
        "Oranye" => "#FB8C00", "Kuning" => "#FDD835", "Emas" => "#D4AF37", "Krem" => "#F5E6C8",
        "Coklat" => "#6D4C41", "Hijau" => "#43A047", "Hijau Muda" => "#88FB54", "Hijau Tua" => "#1B5E20",
        "Tosca" => "#00A8A0", "Biru" => "#1E66F5", "Biru Muda" => "#90C3FE", "Navy" => "#0D1B4C",
        "Ungu" => "#7B1FA2", "Lavender" => "#C9A8F0", "Peach" => "#FFCBA4", "Salem" => "#FA8072",
    ];
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) $hex)) $hex = "#CCCCCC";
    [$r, $g, $b] = sscanf($hex, "#%02x%02x%02x");
    $terbaik = "Hitam"; $jarak = PHP_INT_MAX;
    foreach ($daftar as $nama => $h) {
        [$r2, $g2, $b2] = sscanf($h, "#%02x%02x%02x");
        $rata = ($r + $r2) / 2;   // jarak warna berbobot (lebih dekat dengan persepsi mata)
        $d = (2 + $rata / 256) * ($r - $r2) ** 2 + 4 * ($g - $g2) ** 2 + (2 + (255 - $rata) / 256) * ($b - $b2) ** 2;
        if ($d < $jarak) { $jarak = $d; $terbaik = $nama; }
    }
    return $terbaik;
}

/** Nama warna yang ditampilkan ke pelanggan, mis. "#88FB54" menjadi "Hijau Muda". */
function label_warna($tersimpan) {
    $s = trim((string) $tersimpan);
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $s)) return namaWarnaTerdekat($s);
    return preg_match('/^(.+)\|#[0-9a-fA-F]{6}$/su', $s, $m) ? trim($m[1]) : $s;
}
