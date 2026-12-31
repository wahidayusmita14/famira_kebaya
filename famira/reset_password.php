
<?php
$token = $_GET['token'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Famira Kebaya</title>

    <link rel="stylesheet" href="asset/reset_password.css?v=<?= (int) @filemtime(__DIR__ . '/asset/reset_password.css') ?>">
</head>

<body>

<div class="container">
    <h2>Reset Password</h2>
    <p>Silakan buat password baru untuk akun Famira kamu.</p>

    <form id="resetForm">
        <label>Password Baru</label>
        <input type="password" id="password"
               minlength="8" required
               placeholder="Masukkan password baru">

        <label>Konfirmasi Password</label>
        <input type="password" id="confirm_password"
               minlength="8" required
               placeholder="Ulangi password baru">

        <button type="submit">Simpan Password</button>
    </form>

    <div id="message"></div>
</div>

<script>
window.DATA_reset_password_1_1 = <?= json_encode($token) ?>;
</script>
<script src="asset/reset_password.js?v=<?= (int) @filemtime(__DIR__ . '/asset/reset_password.js') ?>"></script>

</body>
</html>
