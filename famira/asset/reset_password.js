const token = window.DATA_reset_password_1_1;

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
