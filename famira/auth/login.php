<?php
declare(strict_types=1);
require __DIR__ . '/../api/bootstrap.php';
require_method('POST');
$in = json_body();
$id = str_field($in, 'identifier');
$pw = raw_field($in, 'password');
$s = db()->prepare('SELECT id_pelanggan, nama_lengkap, email, password FROM pelanggan WHERE (email = ? OR no_hp = ?) AND deleted_at IS NULL LIMIT 1');
$s->execute([$id, $id]);
$u = $s->fetch();
if (!$u || !password_verify($pw, $u['password'])) respond(['message' => 'Email atau password salah.'], 401);
session_regenerate_id(true);
$_SESSION['user_id'] = $_SESSION['id_pelanggan'] = (int) $u['id_pelanggan'];
$_SESSION['nama_lengkap'] = $_SESSION['nama_pelanggan'] = $u['nama_lengkap'];
$_SESSION['email'] = $u['email'];
$_SESSION['role'] = 'pelanggan';
respond(['redirect' => '../pelanggan_sdh_login/beranda.php']);