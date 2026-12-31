(() => {
  'use strict';

  const form        = document.getElementById('registerForm');
  const submitBtn   = document.getElementById('submitBtn');
  const formMessage = document.getElementById('formMessage');
  const password    = document.getElementById('password');
  const toggleBtn   = document.getElementById('togglePassword');

  /* ---------- Tampilkan / sembunyikan password ---------- */
  toggleBtn.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    toggleBtn.setAttribute('aria-pressed', String(show));
    toggleBtn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    toggleBtn.querySelector('.icon-eye').hidden = show;
    toggleBtn.querySelector('.icon-eye-off').hidden = !show;
  });

  /* ---------- Aturan validasi (id input -> fungsi, return pesan error atau '') ---------- */
  const inRange = (value, min, max, label) => {
    const n = parseFloat(value);
    if (value === '') return `${label} wajib diisi.`;
    if (Number.isNaN(n) || n < min || n > max) return `${label} harus antara ${min}–${max}.`;
    return '';
  };

  const rules = {
    nama:     (v) => (!v.trim() ? 'Nama lengkap wajib diisi.' : v.trim().length < 3 ? 'Nama minimal 3 karakter.' : ''),
    alamat:   (v) => (!v.trim() ? 'Alamat wajib diisi.' : v.trim().length < 5 ? 'Alamat terlalu pendek.' : ''),
    email:    (v) => (!v.trim() ? 'Email wajib diisi.' : !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? 'Format email tidak valid.' : ''),
    hp:       (v) => (!v.trim() ? 'No handphone wajib diisi.' : !/^(\+62|62|0)8\d{7,12}$/.test(v.replace(/[\s-]/g, '')) ? 'Contoh format: 081234567890.' : ''),
    password: (v) => (!v ? 'Password wajib diisi.' : v.length < 8 ? 'Password minimal 8 karakter.' : ''),
    tinggi:   (v) => inRange(v, 50, 250, 'Tinggi badan'),
    berat:    (v) => inRange(v, 10, 300, 'Berat badan'),
  };

  const setError = (input, message) => {
    const field = input.closest('.field');
    field.classList.toggle('field--invalid', Boolean(message));
    field.querySelector('.field__error').textContent = message;
  };

  const validateField = (id) => {
    const input = document.getElementById(id);
    const message = rules[id](input.value);
    setError(input, message);
    return !message;
  };

  Object.keys(rules).forEach((id) => {
    const input = document.getElementById(id);
    input.addEventListener('input', () => setError(input, ''));
    input.addEventListener('blur', () => { if (input.value) validateField(id); });
  });

  /* ---------- Submit ---------- */
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    formMessage.textContent = '';
    formMessage.classList.remove('is-success');

    const allValid = Object.keys(rules).map(validateField).every(Boolean);
    if (!allValid) {
      form.querySelector('.field--invalid input')?.focus();
      return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Memproses...';

    /* BACKEND: sesuaikan nama field dengan API kamu */
    const payload = {
      nama_lengkap: form.nama_lengkap.value.trim(),
      alamat:       form.alamat.value.trim(),
      email:        form.email.value.trim(),
      no_hp:        form.no_hp.value.replace(/[\s-]/g, ''),
      password:     form.password.value,
      tinggi_badan: parseFloat(form.tinggi_badan.value),
      berat_badan:  parseFloat(form.berat_badan.value),
    };

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await response.json().catch(() => ({}));

      if (!response.ok) throw new Error(data.message || 'Pendaftaran gagal. Coba lagi.');

      formMessage.classList.add('is-success');
      formMessage.textContent = 'Pendaftaran berhasil! Mengarahkan ke halaman login...';
      setTimeout(() => { window.location.href = data.redirect || 'login.php'; }, 1200);
    } catch (error) {
      formMessage.textContent = error.message || 'Terjadi kesalahan. Coba lagi.';
      submitBtn.disabled = false;
      submitBtn.textContent = 'Daftar';
    }
  });
})();
  
