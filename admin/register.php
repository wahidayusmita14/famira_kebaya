<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Admin | Famira Kebaya</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">

  <style>
    .login-form .field + .field { margin-top: 10px; }
    .tautan { text-align: center; font-size: 12px; color: var(--maroon-soft); }
    .tautan a { color: var(--maroon); }
  </style>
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
      <h1 class="title">Daftar Akun</h1>
      <p class="subtitle">Buat akun admin panel penyewaan kebaya</p>
    </header>

    <form class="login-form" id="registerForm" method="post">
      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Masukkan username" autocomplete="username" maxlength="50" required>
      </div>

      <div class="field">
        <label for="no_hp">No. HP (opsional)</label>
        <input type="tel" id="no_hp" name="no_hp" placeholder="Contoh: 081234567890" autocomplete="tel" maxlength="15" pattern="\+?[0-9]{8,14}">
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required>
      </div>

      <div class="field">
        <label for="konfirmasi">Konfirmasi Password</label>
        <input type="password" id="konfirmasi" name="konfirmasi" placeholder="Ulangi password" autocomplete="new-password" minlength="8" required>
      </div>

      <button type="submit" class="btn-login" id="btnDaftar">Daftar</button>
      <p class="message" id="message" role="status"></p>
      <p class="tautan">Sudah punya akun? <a href="login.php">Masuk</a></p>
    </form>
  </main>

  <script>
    const form = document.getElementById("registerForm");
    const button = document.getElementById("btnDaftar");
    const message = document.getElementById("message");

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      const data = Object.fromEntries(new FormData(form));

      if (data.password !== data.konfirmasi) {
        message.textContent = "Konfirmasi password tidak sama.";
        return;
      }

      button.disabled = true;
      button.textContent = "Memproses...";
      message.textContent = "";
      let berhasil = false;

      try {
        const response = await fetch("proses_register.php", {
          method: "POST",
          headers: { "Content-Type": "application/json", "Accept": "application/json" },
          body: JSON.stringify(data)
        });
        const result = await response.json();
        message.textContent = result.message;
        berhasil = response.ok && result.success;
        if (berhasil) setTimeout(() => window.location.href = "login.php", 1500);
      } catch (error) {
        message.textContent = "Tidak bisa terhubung ke server. Coba lagi.";
      } finally {
        if (!berhasil) {
          button.disabled = false;
          button.textContent = "Daftar";
        }
      }
    });
  </script>

</body>
</html>