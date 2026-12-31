<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';

require_method('POST');

$in = json_body();

$token = trim(str_field($in, 'token'));
$password = raw_field($in, 'password');
$confirmPassword = raw_field($in, 'confirm_password');

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    respond(['message' => 'Link reset password tidak valid.'], 400);
}

if (strlen($password) < 8) {
    respond(['message' => 'Password minimal 8 karakter.'], 422);
}

if ($password !== $confirmPassword) {
    respond(['message' => 'Konfirmasi password tidak cocok.'], 422);
}

try {
    $pdo = db();

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT id, id_pelanggan
        FROM password_reset_tokens
        WHERE token_hash = ?
          AND used_at IS NULL
          AND expires_at > NOW()
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch();

    if (!$reset) {
        $pdo->rollBack();

        respond([
            'message' => 'Link reset password sudah kedaluwarsa atau tidak valid.'
        ], 400);
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $update = $pdo->prepare("
        UPDATE pelanggan
        SET password = ?
        WHERE id_pelanggan = ?
    ");

    $update->execute([
        $hashedPassword,
        (int) $reset['id_pelanggan']
    ]);

    $markUsed = $pdo->prepare("
        UPDATE password_reset_tokens
        SET used_at = NOW()
        WHERE id = ?
    ");

    $markUsed->execute([(int) $reset['id']]);

    $pdo->commit();

    respond([
        'message' => 'Password berhasil diubah! Silakan login menggunakan password baru.'
    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Famira reset password: ' . $e->getMessage());

    respond([
        'message' => 'Terjadi kesalahan saat mengubah password. Silakan coba lagi.'
    ], 500);
}
