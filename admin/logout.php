<?php
// Keluar dari akun: hapus semua data session, lalu kembali ke halaman login
session_start();

$_SESSION = [];                                   // kosongkan data login

if (ini_get("session.use_cookies")) {             // hapus cookie session di browser
    $c = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $c["path"], $c["domain"], $c["secure"], $c["httponly"]);
}

session_destroy();                                // hapus session di server

header("Cache-Control: no-store");
header("Location: login.php");
exit; 