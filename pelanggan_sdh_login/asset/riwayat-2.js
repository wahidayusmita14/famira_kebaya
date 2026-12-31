/* HITUNG MUNDUR PEMBAYARAN */
document.querySelectorAll('.countdown').forEach(function (box) {
    const selesai = Date.now() + Number(box.dataset.sisa) * 1000;
    const teks = box.querySelector('strong');
    const dua = n => String(n).padStart(2, '0');

    function jalan() {
        const sisa = Math.max(0, Math.round((selesai - Date.now()) / 1000));
        teks.textContent = dua(Math.floor(sisa / 3600)) + ' : '
            + dua(Math.floor(sisa % 3600 / 60)) + ' : ' + dua(sisa % 60);

        if (sisa === 0) {
            clearInterval(timer);
            location.reload(); // server mengubah status jadi Gagal
        }
    }

    const timer = setInterval(jalan, 1000);
});

/* Kalau halaman dibuka lagi lewat tombol Back, ambil waktu terbaru */
window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
