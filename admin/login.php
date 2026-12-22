<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | Famira Kebaya</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">

</head>
<body>

  <main class="login-card">
    <header class="login-header">
      <svg class="logo" viewBox="0 0 47 47" aria-hidden="true">
        <g fill="#FFB9B9">
          <circle cx="23.5" cy="13" r="10"/>
          <circle cx="34" cy="21" r="10"/>
          <circle cx="30" cy="33" r="10"/>
          <circle cx="17" cy="33" r="10"/>
          <circle cx="13" cy="21" r="10"/>
          <circle cx="23.5" cy="24" r="10"/>
        </g>
        <circle cx="23.5" cy="24" r="6.5" fill="#fff"/>
      </svg>

      <p class="brand" aria-label="Famira Kebaya">FAMIRA⌢KEBAYA</p>
      <h1 class="title">Selamat Datang</h1>
      <p class="subtitle">Masuk ke panel pengelolaan penyewaan kebaya</p>
    </header>

    <form class="login-form" id="loginForm" method="post">
      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               placeholder="Masukkan username" autocomplete="username" required>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="Masukkan password" autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn-login" id="btnLogin">Masuk ke Dashboard</button>

      <p class="message" id="message" role="status"></p>
      <p style="text-align:center;font-size:12px"><a href="register.php" style="color:var(--maroon)">Daftar akun admin baru</a></p>
    </form>
  </main>

  <script>
    // ===== PENGATURAN BACK END =====
    // Isi dengan endpoint login kamu, contoh: "/api/login"
    // Kalau masih kosong, halaman berjalan dalam mode demo.
    const LOGIN_URL = "proses_login.php";

    const form = document.getElementById("loginForm");
    const button = document.getElementById("btnLogin");
    const message = document.getElementById("message");

    form.addEventListener("submit", async (event) => {
      event.preventDefault();

      const data = {
        username: form.username.value.trim(),
        password: form.password.value
      };

      if (!data.username || !data.password) {
        message.textContent = "Username dan password wajib diisi.";
        return;
      }

      if (!LOGIN_URL) {
        message.textContent = "Mode demo: form aktif, back end belum disambungkan.";
        return;
      }

      button.disabled = true;
      button.textContent = "Memproses...";
      message.textContent = "";

      try {
        const response = await fetch(LOGIN_URL, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json"
          },
          body: JSON.stringify(data)
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
          message.textContent = result.message || "Username atau password salah.";
          return;
        }

        window.location.href = result.redirect || "/dashboard";
      } catch (error) {
        message.textContent = "Tidak bisa terhubung ke server. Coba lagi.";
      } finally {
        button.disabled = false;
        button.textContent = "Masuk ke Dashboard";
      }
    });
  </script>

</body>
</html>