-- Data contoh sesuai katalog di koleksi.html (opsional). Stok awal 2 pcs untuk tiap warna & ukuran.
USE famira_kebaya;
INSERT INTO produk (nama_produk, harga_sewa) VALUES
 ('Kebaya Kutubaru Putih',75000),('Kebaya Modern Navy',75000),('Kebaya Encim Hijau',75000),
 ('Kebaya Jagan Navy',75000),('Kebaya Payet Navy',75000),('Kebaya Queen Hijau Tua',75000);
INSERT INTO varian_produk (id_produk, warna, ukuran, stok_total, stok_tersedia)
SELECT p.id_produk, w.warna, u.ukuran, 2, 2 FROM produk p
JOIN (SELECT 1 id,'Hitam' warna UNION SELECT 1,'Merah Marun' UNION SELECT 1,'Putih'
      UNION SELECT 2,'Navy' UNION SELECT 2,'Pink'
      UNION SELECT 3,'Hijau Muda' UNION SELECT 3,'Pink' UNION SELECT 3,'Kuning'
      UNION SELECT 4,'Navy' UNION SELECT 4,'Merah Marun'
      UNION SELECT 5,'Navy' UNION SELECT 5,'Cokelat'
      UNION SELECT 6,'Hijau Tua' UNION SELECT 6,'Hitam') w ON w.id = p.id_produk
JOIN (SELECT 'S' ukuran UNION SELECT 'M' UNION SELECT 'L' UNION SELECT 'XL' UNION SELECT 'XXL') u;
