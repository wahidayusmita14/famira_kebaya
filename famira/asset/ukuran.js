'use strict';

const STEPS = [
    {
        title: 'Pilih Model, Warna & Ukuran',
        text: 'Cek ketersediaan stok warna dan ukuran favoritmu langsung melalui katalog.'
    },
    {
        title: 'Tentukan Tenggat Acara',
        text: 'Durasi sewa standar adalah 3 hari (H-1 pengambilan, hari H acara, H+1 pengembalian).'
    },
    {
        title: 'Fitting & Pengambilan',
        text: 'Konsultasikan ukuran dan lakukan fitting. Penyesuaian jahitan sementara dapat dibicarakan dengan tim kami.'
    },
    {
        title: 'Pembayaran',
        text: 'Lakukan pembayaran dengan memilih bayar lunas atau DP minimal 50% dari total harga kebaya. Nominal DP akan dihitung secara otomatis oleh sistem berdasarkan total biaya sewa.'
    },
    {
        title: 'Pengembalian',
        text: 'Kembalikan kebaya sesuai jadwal yang telah disepakati dalam kondisi baik dan lengkap.'
    }
];

const SIZES = [
    ['S', '84-88 cm', '68-72 cm', '90-94 cm', '65 cm'],
    ['M', '90-94 cm', '74-78 cm', '96-100 cm', '67 cm'],
    ['L', '96-100 cm', '80-84 cm', '102-106 cm', '68 cm'],
    ['XL', '102-106 cm', '86-90 cm', '108-112 cm', '70 cm'],
    ['XXL', '108-114 cm', '92-98 cm', '114-120 cm', '72 cm']
];

const createElement = (tag, className, content) => {
    const node = document.createElement(tag);

    if (className) {
        node.className = className;
    }

    if (content !== undefined) {
        node.textContent = content;
    }

    return node;
};

/* Membuat daftar langkah penyewaan */
const stepsContainer = document.getElementById('steps');

STEPS.forEach((step, index) => {
    const li = createElement('li', 'step shine reveal');

    li.style.setProperty('--d', `${index * 0.09}s`);

    const number = createElement(
        'span',
        'step__no',
        String(index + 1).padStart(2, '0')
    );

    const content = createElement('div');

    content.append(
        createElement('h3', 'step__title', step.title),
        createElement('p', 'step__text', step.text)
    );

    li.append(number, content);
    stepsContainer.appendChild(li);
});

/* Membuat tabel ukuran */
const sizeBody = document.getElementById('sizeBody');

SIZES.forEach(row => {
    const tr = document.createElement('tr');

    row.forEach(value => {
        tr.appendChild(createElement('td', '', value));
    });

    sizeBody.appendChild(tr);
});

/* Animasi muncul saat elemen masuk ke layar */
const revealItems = document.querySelectorAll('.reveal');

if ('IntersectionObserver' in window) {

    const observer = new IntersectionObserver((entries) => {

        entries.forEach(entry => {

            if (entry.isIntersecting) {
                entry.target.classList.add('is-in');
                observer.unobserve(entry.target);
            }

        });

    }, {
        threshold: 0.12
    });

    revealItems.forEach(item => observer.observe(item));

} else {

    revealItems.forEach(item => {
        item.classList.add('is-in');
    });

}
