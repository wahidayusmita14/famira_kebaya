<?php
declare(strict_types=1);
require __DIR__ . '/../api/bootstrap.php';
require_method('POST');

$in    = json_body();
$email = str_field($in, 'email');
$hp    = str_field($in, 'no_hp');
$baru  = raw_field($in, 'password');
$ulang = raw_field($in, 'ulangi');

// 0812-xxx, +62812xxx, dan 62812xxx dianggap sama (sama seperti halaman admin)
function rapikan_hp(string $nomor): string
{
    return preg_replace('/^(62|0)/', '', preg_replace('/\D/', '', $nomor));
}

if ($email === '' || $hp === '' || $baru === '') respond(['message' => 'Semua kolom wajib diisi.'], 422);
if (mb_strlen($baru) < 8) respond(['message' => 'Password baru minimal 8 karakter.'], 422);
if (strlen($baru) > 72) respond(['message' => 'Password maksimal 72 karakter.'], 422);
if ($baru !== $ulang) respond(['message' => 'Ulangi password tidak sama.'], 422);

$s = db()->prepare('SELECT id_pelanggan, no_hp FROM pelanggan WHERE email = ? AND deleted_at IS NULL LIMIT 1');
$s->execute([$email]);
$u = $s->fetch();

if (!$u || rapikan_hp($hp) === '' || rapikan_hp((string) $u['no_hp']) !== rapikan_hp($hp)) {
    respond(['message' => 'Email atau no HP salah.'], 422);
}

$s = db()->prepare('UPDATE pelanggan SET password = ? WHERE id_pelanggan = ?');
$s->execute([password_hash($baru, PASSWORD_DEFAULT), $u['id_pelanggan']]);

respond(['redirect' => 'login.php']);
