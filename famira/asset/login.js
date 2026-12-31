(() => {
  'use strict';

  const form          = document.getElementById('loginForm');
  const identifier    = document.getElementById('identifier');
  const password      = document.getElementById('password');
  const toggleBtn     = document.getElementById('togglePassword');
  const submitBtn     = document.getElementById('submitBtn');
  const formMessage   = document.getElementById('formMessage');

  const loginPanel = document.getElementById('loginPanel');
  const forgotPanel = document.getElementById('forgotPanel');
  const showForgotPassword = document.getElementById('showForgotPassword');
  const backToLogin = document.getElementById('backToLogin');
  const forgotForm = document.getElementById('forgotForm');
  const forgotEmail = document.getElementById('forgotEmail');
  const forgotMessage = document.getElementById('forgotMessage');
  const forgotSubmitBtn = document.getElementById('forgotSubmitBtn');
  const forgotInputs = [...forgotForm.querySelectorAll('.field__input')];
  const forgotToggles = [...forgotForm.querySelectorAll('.field__toggle')];

  const aturMata = (tombol, terlihat) => {
    document.getElementById(tombol.dataset.target).type = terlihat ? 'text' : 'password';
    tombol.setAttribute('aria-pressed', String(terlihat));
    tombol.setAttribute('aria-label', terlihat ? 'Sembunyikan password' : 'Tampilkan password');
    tombol.querySelector('.mata-buka').toggleAttribute('hidden', !terlihat);
    tombol.querySelector('.mata-coret').toggleAttribute('hidden', terlihat);
  };
  forgotToggles.forEach((tombol) => tombol.addEventListener('click', () =>
    aturMata(tombol, tombol.getAttribute('aria-pressed') !== 'true')));
  forgotInputs.forEach((input) => input.addEventListener('input', () => setError(input, '')));

  const resetForgot = () => {
    forgotForm.reset();
    forgotInputs.forEach((input) => setError(input, ''));
    forgotToggles.forEach((tombol) => aturMata(tombol, false));
    forgotMessage.textContent = '';
  };

  showForgotPassword.addEventListener('click', (event) => {
    event.preventDefault();
    resetForgot();
    loginPanel.hidden = true;
    forgotPanel.hidden = false;
    forgotEmail.value = identifier.value.includes('@') ? identifier.value.trim() : '';
    forgotEmail.focus();
  });

  backToLogin.addEventListener('click', () => {
    forgotPanel.hidden = true;
    loginPanel.hidden = false;
    formMessage.textContent = '';
    identifier.focus();
  });

  forgotForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    forgotMessage.textContent = '';

    const [email, hp, baru, ulang] = forgotInputs;
    const cek = [
      [email, /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()) ? '' : 'Masukkan alamat email yang valid.'],
      [hp, hp.value.trim() ? '' : 'No HP wajib diisi.'],
      [baru, baru.value.length >= 8 ? '' : 'Password baru minimal 8 karakter.'],
      [ulang, ulang.value && ulang.value === baru.value ? '' : 'Ulangi password tidak sama.'],
    ];
    cek.forEach(([input, pesan]) => setError(input, pesan));
    if (cek.some(([, pesan]) => pesan)) return;

    forgotSubmitBtn.disabled = true;
    forgotSubmitBtn.textContent = 'Menyimpan...';

    try {
      const response = await fetch(forgotForm.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          email: email.value.trim(),
          no_hp: hp.value.trim(),
          password: baru.value,
          ulangi: ulang.value,
        }),
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok || !data.redirect) {
        throw new Error(data.message || 'Password belum tersimpan. Coba lagi.');
      }
      window.location.href = data.redirect;
    } catch (error) {
      forgotMessage.textContent = error.message || 'Terjadi kesalahan. Coba lagi.';
    } finally {
      forgotSubmitBtn.disabled = false;
      forgotSubmitBtn.textContent = 'Simpan Password';
    }
  });

  /* ---------- Tampilkan / sembunyikan password ---------- */
  toggleBtn.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    toggleBtn.setAttribute('aria-pressed', String(show));
    toggleBtn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    toggleBtn.querySelector('.icon-eye').hidden = show;
    toggleBtn.querySelector('.icon-eye-off').hidden = !show;
  });

  /* ---------- Validasi ---------- */
  const setError = (input, message) => {
    const field = input.closest('.field');
    field.classList.toggle('field--invalid', Boolean(message));
    document.getElementById(`${input.id}Error`).textContent = message;
  };

  const validate = () => {
    let valid = true;

    if (!identifier.value.trim()) {
      setError(identifier, 'Email wajib diisi.');
      valid = false;
    } else {
      setError(identifier, '');
    }

    if (!password.value) {
      setError(password, 'Password wajib diisi.');
      valid = false;
    } else if (password.value.length < 6) {
      setError(password, 'Password minimal 6 karakter.');
      valid = false;
    } else {
      setError(password, '');
    }

    return valid;
  };

  [identifier, password].forEach((input) =>
    input.addEventListener('input', () => setError(input, ''))
  );

  /* ---------- Submit ---------- */
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    formMessage.textContent = '';
    if (!validate()) return;

    submitBtn.disabled = true;
    submitBtn.textContent = 'Memproses...';

    try {
      /* BACKEND: sesuaikan endpoint & format respons API kamu */
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          identifier: identifier.value.trim(),
          password: password.value,
        }),
      });

      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        throw new Error(data.message || 'Email atau password salah.');
      }

      window.location.href = data.redirect || '../pelanggan_sdh_login/beranda.php';
    } catch (error) {
      formMessage.textContent = error.message || 'Terjadi kesalahan. Coba lagi.';
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Masuk';
    }
  });
})();
