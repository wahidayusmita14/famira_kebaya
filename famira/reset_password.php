
<?php
$token = $_GET['token'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Famira Kebaya</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #fdf5f9;
            font-family: Arial, sans-serif;
        }

        .container {
            width: 90%;
            max-width: 420px;
            padding: 35px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,.08);
        }

        h2 {
            text-align: center;
            color: #914f75;
        }

        p {
            text-align: center;
            color: #777;
            font-size: 14px;
        }

        label {
            display: block;
            margin-top: 18px;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #ddd;
            border-radius: 7px;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: #914f75;
            color: white;
            cursor: pointer;
        }

        #message {
            margin-top: 15px;
            text-align: center;
        }
    </style>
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
const token = <?= json_encode($token) ?>;

document.getElementById('resetForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const password = document.getElementById('password').value;
    const confirm_password = document.getElementById('confirm_password').value;
    const message = document.getElementById('message');

    if (password !== confirm_password) {
        message.textContent = 'Konfirmasi password tidak cocok.';
        return;
    }

    try {
        const response = await fetch('auth/reset_password.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                token,
                password,
                confirm_password
            })
        });

        const result = await response.json();
        message.textContent = result.message;

        if (response.ok) {
            document.getElementById('resetForm').reset();
        }
    } catch (error) {
        message.textContent = 'Terjadi kesalahan. Silakan coba lagi.';
    }
});
</script>

</body>
</html>
