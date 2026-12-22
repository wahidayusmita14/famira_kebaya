
<?php
// session_shared.php

if (session_status() === PHP_SESSION_NONE) {
    session_name('famira_sid');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Samakan nama session untuk seluruh halaman
if (isset($_SESSION['user_id'])) {
    $_SESSION['id_pelanggan'] = $_SESSION['user_id'];
}

if (isset($_SESSION['nama_lengkap'])) {
    $_SESSION['nama_pelanggan'] = $_SESSION['nama_lengkap'];
}

// Fungsi pengecekan login
function pelangganSudahLogin(): bool {
    return !empty($_SESSION['user_id'])
        && ($_SESSION['role'] ?? '') === 'pelanggan';
}