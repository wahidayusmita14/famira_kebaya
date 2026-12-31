'use strict';
/* Katalog berasal dari kebaya yang diinput admin (api/produk.php). Pengunjung belum login:
   semua kebaya bisa dilihat, tombol keranjang dan Submit mengarah ke halaman login. */
const LOGIN_URL = 'login.php';
const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];
const grid  = document.getElementById('productGrid');
const toast = document.getElementById('toast');
const rupiah = (n) => 'Rp. ' + n.toLocaleString('id-ID');

const el = (tag, cls, text) => {
  const node = document.createElement(tag);
  if (cls) node.className = cls;
  if (text !== undefined) node.textContent = text;
  return node;
};

function showToast(message) {
  toast.textContent = message;
  toast.classList.add('is-show');
  clearTimeout(showToast.t);
  showToast.t = setTimeout(() => toast.classList.remove('is-show'), 2400);
}

/* Ganti foto dengan efek fade */
function swapImage(img, src) {
  if (img.src === src) return;
  img.classList.add('is-swapping');
  const next = new Image();
  next.onload = () => { img.src = src; requestAnimationFrame(() => img.classList.remove('is-swapping')); };
  next.src = src;
}


let activeProduct = null;
let activeColor = 0;
let activeSize = null;
let activeQty = 1;
const kebayaModal = document.getElementById('kebayaModal');
const sizeGuideModal = document.getElementById('sizeGuideModal');
const ukuranTersedia = () => SIZES; // Semua ukuran selalu ditampilkan; ukuran tanpa input admin akan disabled
const byId = (id) => document.getElementById(id);
const tampilStok = (n) => {
  byId('modalStock').textContent = n > 0 ? `● Tersedia ${n} pcs` : '● Habis';
  ['modalStock', 'modalProductImage'].forEach((id) => byId(id).classList.toggle('is-habis', n <= 0));
  ['modalCart', 'modalConfirm'].forEach((id) => { byId(id).disabled = n <= 0; });
};

/* Isi popup mengikuti warna yang dipilih */
function renderModal() {
  const color = activeProduct.colors[activeColor];
  byId('modalProductName').textContent = activeProduct.name;
  byId('modalProductImage').src = color.img;
  byId('modalProductImage').alt = `${activeProduct.name} warna ${color.label}`;
  byId('modalQty').textContent = activeQty;
  tampilStok(activeSize ? Number(color.sizes?.[activeSize]?.stok ?? color.sizes?.[activeSize]?.stock ?? 0) : Number(color.stock ?? 0));

  byId('modalColors').replaceChildren(...activeProduct.colors.map((c, i) => {
    const b = el('button', 'kebaya-modal__color'); b.type = 'button'; b.title = c.label;
    b.setAttribute('aria-label', c.label);
    b.setAttribute('aria-pressed', String(i === activeColor));
    const dot = el('span', 'kebaya-modal__dot'); dot.style.background = c.hex; b.append(dot);
    b.addEventListener('click', () => { activeColor = i; activeSize = null; activeQty = 1; renderModal(); });
    return b;
  }));
  byId('modalSizes').replaceChildren(...ukuranTersedia().map((size) => {
    const variant = color.sizes?.[size];
    const n = Number(variant?.stok ?? variant?.stock ?? 0);
    const b = el('button', 'kebaya-modal__size', size); b.type = 'button';
    b.disabled = n < 1; if (b.disabled) b.title = 'Stok habis';
    b.setAttribute('aria-pressed', String(activeSize === size));
    b.addEventListener('click', () => { activeSize = size; activeQty = 1; renderModal(); });
    return b;
  }));
}
function openProduct(p, colorIndex) {
  activeProduct = p; activeColor = colorIndex; activeSize = null; activeQty = 1;
  byId('modalProductPrice').textContent = `${rupiah(p.price)} / ${p.days} hari`;
  byId('modalDescription').textContent = p.description || 'Kebaya pilihan Famira.';
  renderModal();
  kebayaModal.hidden = false;
  document.body.classList.add('modal-open');
}
function closeProduct() {
  kebayaModal.hidden = true;
  sizeGuideModal.hidden = true;
  document.body.classList.remove('modal-open');
}
function openGuide() { sizeGuideModal.hidden = false; document.body.classList.add('modal-open'); }
function closeGuide() {
  sizeGuideModal.hidden = true;
  if (kebayaModal.hidden) document.body.classList.remove('modal-open');
}
kebayaModal.querySelectorAll('[data-modal-close]').forEach((b) => b.addEventListener('click', closeProduct));
sizeGuideModal.querySelectorAll('[data-size-guide-close]').forEach((b) => b.addEventListener('click', closeGuide));
byId('openSizeGuide').addEventListener('click', openGuide);
byId('openGuideFromHero').addEventListener('click', openGuide);
document.addEventListener('keydown', (e) => {
  if (e.key !== 'Escape') return;
  if (!sizeGuideModal.hidden) closeGuide(); else if (!kebayaModal.hidden) closeProduct();
});
byId('qtyMinus').addEventListener('click', () => { activeQty = Math.max(1, activeQty - 1); byId('modalQty').textContent = activeQty; });
byId('qtyPlus').addEventListener('click', () => {
  if (!activeProduct) return;
  const color = activeProduct.colors[activeColor];
  const maks = activeSize ? color.sizes[activeSize].stok : color.stock;
  if (activeQty < maks) activeQty++; else showToast('Jumlah sudah mencapai stok tersedia.');
  byId('modalQty').textContent = activeQty;
});

/* Belum login: keranjang dan Submit langsung ke halaman login */
['modalCart', 'modalConfirm'].forEach((id) =>
  byId(id).addEventListener('click', () => { window.location.href = LOGIN_URL; }));

function renderCard(p, index) {
  let dipilih = p.base;
  const card = el('article', 'card'); card.style.setProperty('--card-index', index);
  const media = el('div', 'card__media');
  const img = el('img', 'card__img'); img.loading = 'lazy'; media.append(img);
  const name = el('h2', 'card__name');
  const price = el('p', 'card__price'); price.append(el('b', '', rupiah(p.price)), ` / ${p.days} hari`);
  const rowColor = el('div', 'row row--colors'); const label = el('span'); const stok = el('span'); rowColor.append(label, stok);
  const swatches = el('div', 'swatches'); swatches.setAttribute('role', 'radiogroup'); swatches.setAttribute('aria-label', `Pilihan warna ${p.name}`);
  const sizes = el('div', 'sizes');

  const pilihWarna = (i) => {
    dipilih = i;
    const c = p.colors[i];
    if (img.getAttribute('src')) swapImage(img, c.img); else img.src = c.img;
    img.alt = `${p.name} warna ${c.label}`;
    name.textContent = p.name;
    label.textContent = `warna : ${c.label}`;
    stok.textContent = c.stock > 0 ? `${c.stock} stok` : 'habis';
    media.classList.toggle('is-habis', c.stock <= 0);
    [...swatches.children].forEach((s, k) => s.setAttribute('aria-checked', String(k === i)));
    sizes.replaceChildren(...ukuranTersedia().map((nama) => {
      const b = el('button', 'size', nama); b.type = 'button'; b.dataset.size = nama;
      const variant = c.sizes?.[nama];
      const stokUkuran = Number(variant?.stok ?? variant?.stock ?? 0);
      b.disabled = stokUkuran < 1; b.style.opacity = b.disabled ? '.35' : '';
      b.addEventListener('click', () => [...sizes.children].forEach((x) => x.setAttribute('aria-pressed', String(x === b))));
      return b;
    }));
  };
  p.colors.forEach((c, i) => {
    const b = el('button', 'swatch'); b.type = 'button'; b.style.background = c.hex; b.title = c.label;
    b.setAttribute('role', 'radio'); b.setAttribute('aria-label', c.label);
    b.addEventListener('click', () => pilihWarna(i));
    swatches.append(b);
  });
  pilihWarna(dipilih);

  const rowSize = el('div', 'row row--sizes'); rowSize.append(el('span', '', 'ukuran :'), sizes);
  const btn = el('button', 'btn-choose', 'Pilih Kebaya'); btn.type = 'button';
  btn.addEventListener('click', () => openProduct(p, dipilih));
  const body = el('div', 'card__body');
  body.append(name, price, rowColor, swatches, el('div', 'divider'), rowSize, btn);
  card.append(media, body); return card;
}

async function muatKatalog() {
  try {
    const res = await fetch('api/produk.php', { credentials: 'same-origin' });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const { products } = await res.json();
    if (!products.length) { grid.replaceChildren(el('p', '', 'Belum ada kebaya yang tersedia.')); return; }
    products.forEach((p) => { p.base = Math.max(0, p.colors.findIndex((c) => c.stock > 0)); });
    grid.replaceChildren(...products.map(renderCard));
  } catch (err) {
    console.warn('Katalog gagal dimuat', err);
    grid.replaceChildren(el('p', '', 'Katalog sedang tidak tersedia. Muat ulang halaman untuk mencoba lagi.'));
  }
}
muatKatalog();
