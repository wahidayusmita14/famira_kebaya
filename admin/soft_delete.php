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

// ---------- Role admin: super_admin (hanya 1, pemilik toko) dan admin ----------
// Kalau sudah ada super admin, dia tetap. Kalau belum ada, akun yang PERTAMA daftar yang dijadikan super admin.
// Selain satu akun itu, semuanya menjadi admin biasa.
function pastikan_satu_super_admin($conn) {
    $r = $conn->query("SELECT id_admin FROM admin WHERE deleted_at IS NULL
                       ORDER BY (role = 'super_admin') DESC, id_admin ASC LIMIT 1");
    $pemilik = $r->fetch_assoc();
    if (!$pemilik) return;   // belum ada akun sama sekali

    $id = (int) $pemilik["id_admin"];
    $conn->query("UPDATE admin SET role = IF(id_admin = $id, 'super_admin', 'admin')");
}

// Daftar akun lewat halaman publik hanya boleh saat tabel admin masih kosong (pemasangan pertama)
function belum_ada_admin($conn) {
    return (int) $conn->query("SELECT COUNT(*) AS n FROM admin")->fetch_assoc()["n"] === 0;
}