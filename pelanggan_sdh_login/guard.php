<?php
require_once __DIR__ . '/../config.php';
if (!pelangganSudahLogin()) { header('Location: ../famira/login.php'); exit; }
// Akun yang dihapus admin saat masih login langsung dikeluarkan
if (!$conn->query('SELECT 1 FROM pelanggan WHERE deleted_at IS NULL AND id_pelanggan = ' . (int)$_SESSION['user_id'])->num_rows) {
    $_SESSION = []; session_destroy();
    header('Location: ../famira/login.php'); exit;
}