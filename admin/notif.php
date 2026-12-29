<?php
// notif.php - dipanggil otomatis oleh app.js setiap beberapa detik selama halaman admin terbuka.
// Hasilnya JSON: jumlah pesanan yang perlu perhatian admin + daftar pesanan terbaru.
require "../config.php";
require "fungsi.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

if (empty($_SESSION["admin"])) {
    http_response_code(401);
    echo json_encode(["galat" => "login"]);
    exit;
}
session_write_close();   // supaya polling tidak menahan halaman lain yang sedang dibuka

try {
    // Sekalian: "Belum Bayar" + bukti -> "Menunggu Verifikasi", dan ubah yang belum bayar > 24 jam menjadi Gagal
    jalankan_pemeliharaan($conn);

    $hitung = ambil_satu($conn, "SELECT
        SUM(status_pemesanan = 'Belum Bayar') AS belum_bayar,
        SUM(status_pemesanan = '" . STATUS_MENUNGGU . "') AS verifikasi
        FROM pemesanan WHERE deleted_at IS NULL");

    $baris = ambil_semua($conn, "SELECT o.id_pemesanan, o.status_pemesanan, o.total_harga, pl.nama_lengkap
        FROM pemesanan o
        JOIN pelanggan pl ON pl.id_pelanggan = o.id_pelanggan
        WHERE o.status_pemesanan IN ('Belum Bayar', '" . STATUS_MENUNGGU . "')
        AND o.deleted_at IS NULL
        ORDER BY o.id_pemesanan DESC
        LIMIT 30");

    $daftar = [];
    foreach ($baris as $b) {
        // Nominal yang ditampilkan. Belum bayar: total harga pesanan
        $nominal = rupiah($b["total_harga"]);

        // Menunggu verifikasi: nominal sesuai pilihan pelanggan (DP 50% / Lunas),
        // diambil dari pembayaran terakhir pesanan ini, bukan dari total harga
        if ($b["status_pemesanan"] === STATUS_MENUNGGU) {
            $bayar = ambil_satu($conn, "SELECT jenis_pembayaran, jumlah_bayar FROM pembayaran
                WHERE id_pemesanan = " . (int)$b["id_pemesanan"] . "
                ORDER BY id_pembayaran DESC LIMIT 1");

            if ($bayar) {
                if (strpos($bayar["jenis_pembayaran"], "DP") === 0) {
                    $pilihan = "DP 50%";
                } elseif ((int)$bayar["jumlah_bayar"] >= (int)$b["total_harga"]) {
                    $pilihan = "Lunas";        // langsung bayar penuh
                } else {
                    $pilihan = "Pelunasan";    // membayar sisa setelah DP
                }
                $nominal = $pilihan . " " . rupiah($bayar["jumlah_bayar"]);
            }
        }

        $daftar[] = [
            "id"     => (int)$b["id_pemesanan"],
            "kode"   => kode_transaksi((int)$b["id_pemesanan"]),
            "nama"   => $b["nama_lengkap"],
            "status" => $b["status_pemesanan"],
            "total"  => $nominal,
        ];
    }

    echo json_encode([
        "belum_bayar" => (int)($hitung["belum_bayar"] ?? 0),
        "verifikasi"  => (int)($hitung["verifikasi"] ?? 0),
        "daftar"      => $daftar,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    echo json_encode(["galat" => "server"]);
}
