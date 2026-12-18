# Famira Kebaya — Backend PHP (pelanggan + admin)

## Pasang (Laragon)
1. Letakkan folder ini di `C:\laragon\www\famira\` (atau nama lain).
2. Impor `database/famira_kebaya.sql` (skema Anda), lalu opsional `database/seed_contoh.sql` (6 kebaya contoh dari katalog).
3. `api/config.php` → `DB_NAME` sudah `famira_kebaya` (sebelumnya `famira_kebaya_new`, tidak cocok dengan skema Anda).
4. Buat admin pertama dari terminal Laragon, di folder proyek:
   `php admin/setup_admin.php admin PasswordKuat123 08123456789`
5. Buka `http://localhost/famira/koleksi.html` (pelanggan) dan `http://localhost/famira/admin/login.php` (admin).
6. Uji: buka `http://localhost/famira/uploads/private/` — harus 403. Itu folder KTP & bukti bayar (Apache/.htaccess). Jika memakai Nginx, tambahkan aturan `location /uploads/private { deny all; }`.

## Alur
Pelanggan daftar (ukuran disarankan dihitung otomatis dari TB/BB) → pilih kebaya → keranjang → checkout (tanggal sewa + foto KTP; stok langsung dikurangi) → unggah bukti DP/pelunasan →
Admin verifikasi di panel → status pemesanan berubah (Belum Bayar → DP 50% → Lunas) & nota terbit → admin tandai kebaya "Berlangsung" (diambil) lalu "Selesai" (kembali; stok pulih).

## Endpoint pelanggan (JSON)
| Endpoint | Metode | Fungsi |
|---|---|---|
| `auth/register.php`, `auth/login.php`, `auth/logout.php`, `auth/me.php` | POST/GET | akun (sudah ada) |
| `api/produk.php` | GET | katalog + stok per warna/ukuran (publik) |
| `api/keranjang.php` | GET/POST | `action`: add, set, remove, clear (wajib login) |
| `api/pemesanan.php` | GET / POST | riwayat / checkout (`tgl_mulai_sewa`, `foto_ktp`) |
| `api/pembayaran.php` | POST | `id_pemesanan`, `jenis` (`DP 50%`/`Pelunasan`), `bukti` |
| `api/nota.php?id=` | GET | nota HTML siap cetak (hanya pemilik) |

## Panel admin (`/admin/`)
Dashboard · Pemesanan (verifikasi/tolak pembayaran, catat tunai, status kebaya, lihat KTP & bukti, nota) · Produk (+ upload foto) · Varian & stok · Pelanggan · Akun (super_admin kelola admin).

## Catatan
- Bug yang diperbaiki: `auth/login.php` & `auth/register.php` diawali baris kosong sebelum `<?php` → fatal error `strict_types`.
- Foto: skema hanya punya satu `gambar` per produk, jadi semua warna memakai foto itu. Selama belum diunggah, `koleksi.html` memakai foto bawaan yang namanya sama.
- Skema tidak punya status "Dibatalkan": pesanan yang tidak dibayar tetap menahan stok sampai admin menanganinya. Disarankan menambah status itu nanti.
- Rumus ukuran (`recommend_size` di `api/lib.php`) memakai BMI; sesuaikan dengan size chart toko.
- `beranda.html` masih data statis (popup produknya memakai id teks, bukan id database); halaman yang tersambung ke API baru `koleksi.html`.
- `CHECKOUT_URL` di `koleksi.html` (`pemesanan.html`) perlu disesuaikan dengan halaman checkout pelanggan setelah login.
