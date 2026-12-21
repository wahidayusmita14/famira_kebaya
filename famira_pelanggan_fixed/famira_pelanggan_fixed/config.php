<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
    session_name('famira_sid');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Lax'
    ]);
    session_start();
}
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli('127.0.0.1', 'root', '', 'famira_kebaya', 3306);
if ($conn->connect_errno) {
    http_response_code(500);
    exit('Koneksi database gagal. Periksa database famira_kebaya dan pengaturan di config.php. Detail: ' . htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8'));
}
$conn->set_charset('utf8mb4');
