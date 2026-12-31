document.querySelectorAll('input[name=metode]').forEach(r => r.addEventListener('change', () => {
  const tunai = r.value === 'cash';
  document.getElementById('boxBukti').hidden = tunai;
  document.getElementById('bukti').required = !tunai;
}));

// Popup rekening. Pakai "click" karena Transfer bank sudah terpilih sejak awal.
const popup = document.getElementById('popupRek');
document.querySelector('input[name=metode][value=transfer]').addEventListener('click', () => {
  if (popup.open) return;
  document.getElementById('nominalRek').textContent =
    document.querySelector('input[name=pilihan]:checked + span small').textContent;
  popup.showModal();
});
document.getElementById('tutupRek').addEventListener('click', () => popup.close());
popup.addEventListener('click', e => {
  const k = popup.getBoundingClientRect();
  if (e.target === popup && (e.clientX < k.left || e.clientX > k.right || e.clientY < k.top || e.clientY > k.bottom)) popup.close();
});
popup.querySelectorAll('.salin').forEach(b => b.addEventListener('click', async () => {
  const nomor = b.dataset.salin;
  let berhasil = false;
  try { await navigator.clipboard.writeText(nomor); berhasil = true; }
  catch (e) { // cadangan jika situs dibuka tanpa HTTPS
    const t = document.createElement('textarea');
    t.value = nomor; popup.appendChild(t); t.select();
    berhasil = document.execCommand('copy'); t.remove();
  }
  b.textContent = berhasil ? 'Tersalin' : 'Gagal';
  b.classList.toggle('ok', berhasil);
  setTimeout(() => { b.textContent = 'Salin'; b.classList.remove('ok'); }, 1500);
}));
