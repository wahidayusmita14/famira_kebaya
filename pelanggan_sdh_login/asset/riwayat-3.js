(function () {
  const m = document.getElementById('modalTesti');
  document.querySelectorAll('.btn-testi').forEach(function (b) {
    b.addEventListener('click', function () {
      m.querySelector('form').reset();
      document.getElementById('tmId').value = b.dataset.testiId || b.dataset.id;
      m.showModal();
    });
  });
  m.querySelector('.tm-close').addEventListener('click', () => m.close());
  m.addEventListener('click', e => { if (e.target === m) m.close(); }); // klik luar = tutup
})();
