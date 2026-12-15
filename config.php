<?php
// config.php - Konfigurasi database Famira Kebaya

$host = "localhost";
$user = "root";      // default XAMPP/Laragon
$pass = "";          // default kosong
$db   = "famira_kebaya";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

// Mulai session sekali di sini agar semua halaman bisa pakai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}