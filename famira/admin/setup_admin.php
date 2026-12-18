<?php
// Buat akun super_admin pertama dari terminal:  php admin/setup_admin.php <username> <password> [no_hp]
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../api/lib.php';
[$self, $u, $p] = $argv + [null, null, null];
if (!$u || !$p || strlen($p) < 8) exit("Pemakaian: php admin/setup_admin.php <username> <password min 8 karakter> [no_hp]\n");
$pdo = db();
$cek = $pdo->prepare('SELECT 1 FROM admin WHERE username = ?'); $cek->execute([$u]);
if ($cek->fetchColumn()) exit("Username '$u' sudah ada.\n");
$pdo->prepare("INSERT INTO admin (username, password, no_hp, role) VALUES (?, ?, ?, 'super_admin')")
    ->execute([$u, password_hash($p, PASSWORD_DEFAULT), $argv[3] ?? null]);
echo "Super admin '$u' dibuat. Login di /admin/login.php\n";
