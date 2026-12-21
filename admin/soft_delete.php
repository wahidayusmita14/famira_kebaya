<?php
// soft_delete.php - dukungan "soft delete" (data dihapus di admin hanya disembunyikan, tidak dihapus dari database).
//
// Cara kerja: tabel produk, varian_produk, pemesanan, pelanggan, dan admin punya kolom `deleted_at` (DATETIME, boleh NULL).
//   deleted_at IS NULL      -> data aktif, tampil di halaman admin
//   deleted_at berisi waktu -> data "dihapus" di admin: disembunyikan dari semua halaman admin, tetapi barisnya tetap ada di database
//
// File ini otomatis menambahkan kolom tersebut kalau belum ada (aman dijalankan berulang kali).
// Kalau akun database tidak punya izin ALTER, jalankan file migrasi_soft_delete.sql sekali di phpMyAdmin.

function pastikan_kolom_soft_delete($conn) {
    if (!($conn instanceof mysqli)) return;
    if (!empty($_SESSION["soft_delete_siap_v2"])) return;   // sudah dicek di sesi ini

    try {
        $semua_ada = true;
        foreach (["produk", "varian_produk", "pemesanan", "pelanggan", "admin"] as $tabel) {
            $r = $conn->query("SHOW COLUMNS FROM `$tabel` LIKE 'deleted_at'");
            if ($r && $r->num_rows === 0) {
                $conn->query("ALTER TABLE `$tabel` ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL");
            } elseif (!$r) {
                $semua_ada = false;
            }
        }
        if ($semua_ada) $_SESSION["soft_delete_siap_v2"] = 1;
    } catch (Throwable $ex) {
        // Biasanya karena akun database tidak punya izin ALTER TABLE -> jalankan migrasi_soft_delete.sql manual
        error_log("soft_delete: gagal menambah kolom deleted_at: " . $ex->getMessage());
    }
}
