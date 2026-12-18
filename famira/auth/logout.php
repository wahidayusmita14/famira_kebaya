<?php
declare(strict_types=1);

require __DIR__ . '/../api/bootstrap.php';

require_method('POST');

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $p['path'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'] ?: 'Lax',
    ]);
}
session_destroy();

respond(['message' => 'Berhasil keluar.', 'redirect' => 'login.html']);
