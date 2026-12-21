if (new URLSearchParams(location.search).has('ok')) localStorage.removeItem('famira_cart_multiple_v1');
document.querySelectorAll('form[data-kirim]').forEach(f => f.addEventListener('submit', () => {
  const b = f.querySelector('.fk-btn'); b.disabled = true; b.textContent = 'Mengirim…';
}));
