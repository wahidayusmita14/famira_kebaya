
<?php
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

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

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
