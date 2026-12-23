CREATE DATABASE IF NOT EXISTS famira_kebaya CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE famira_kebaya;
CREATE TABLE admin (id_admin INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, no_hp VARCHAR(15), role ENUM('super_admin','admin') NOT NULL DEFAULT 'admin') ENGINE=InnoDB;
CREATE TABLE produk (id_produk INT AUTO_INCREMENT PRIMARY KEY, nama_produk VARCHAR(50) NOT NULL, harga_sewa INT UNSIGNED NOT NULL, gambar VARCHAR(255)) ENGINE=InnoDB;
CREATE TABLE varian_produk (id_varian INT AUTO_INCREMENT PRIMARY KEY, id_produk INT NOT NULL, warna VARCHAR(20) NOT NULL, ukuran VARCHAR(5) NOT NULL, stok_total INT UNSIGNED NOT NULL DEFAULT 0, stok_tersedia INT UNSIGNED NOT NULL DEFAULT 0,
 CONSTRAINT fk_varian_produk FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON UPDATE CASCADE ON DELETE RESTRICT, CONSTRAINT chk_stok CHECK (stok_tersedia <= stok_total)) ENGINE=InnoDB;
CREATE TABLE pelanggan (id_pelanggan INT AUTO_INCREMENT PRIMARY KEY, nama_lengkap VARCHAR(100) NOT NULL, email VARCHAR(50) NOT NULL UNIQUE, no_hp VARCHAR(15) NOT NULL, password VARCHAR(255) NOT NULL, alamat VARCHAR(150), berat_badan DECIMAL(5,2), tinggi_badan DECIMAL(5,2), rekomendasi_ukuran VARCHAR(5)) ENGINE=InnoDB;
CREATE TABLE pemesanan (id_pemesanan INT AUTO_INCREMENT PRIMARY KEY, id_pelanggan INT NOT NULL, tgl_pemesanan DATE NOT NULL, tgl_mulai_sewa DATE NOT NULL, tgl_pengembalian DATE NOT NULL, total_harga INT UNSIGNED NOT NULL, total_dp INT UNSIGNED NOT NULL DEFAULT 0, foto_ktp VARCHAR(255),
 status_pemesanan ENUM('Belum Bayar','DP 50%','Lunas') NOT NULL DEFAULT 'Belum Bayar',
 CONSTRAINT fk_pemesanan_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan) ON UPDATE CASCADE ON DELETE RESTRICT) ENGINE=InnoDB;
CREATE TABLE detail_pemesanan (id_detail INT AUTO_INCREMENT PRIMARY KEY, id_pemesanan INT NOT NULL, id_varian INT NOT NULL, jumlah INT UNSIGNED NOT NULL, harga_sewa INT UNSIGNED NOT NULL, subtotal DECIMAL(12,2) NOT NULL,
 status_kebaya ENUM('Belum Diambil','Berlangsung','Selesai') NOT NULL DEFAULT 'Belum Diambil',
 CONSTRAINT fk_detail_pemesanan FOREIGN KEY (id_pemesanan) REFERENCES pemesanan(id_pemesanan) ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_detail_varian FOREIGN KEY (id_varian) REFERENCES varian_produk(id_varian) ON UPDATE CASCADE ON DELETE RESTRICT) ENGINE=InnoDB;
CREATE TABLE pembayaran (id_pembayaran INT AUTO_INCREMENT PRIMARY KEY, id_pemesanan INT NOT NULL, jenis_pembayaran VARCHAR(50) NOT NULL, metode ENUM('cash','transfer') NOT NULL, jumlah_bayar INT UNSIGNED NOT NULL, bukti_pembayaran VARCHAR(255),
 status_pembayaran ENUM('Belum Lunas','Lunas') NOT NULL DEFAULT 'Belum Lunas',
 CONSTRAINT fk_pembayaran_pemesanan FOREIGN KEY (id_pemesanan) REFERENCES pemesanan(id_pemesanan) ON UPDATE CASCADE ON DELETE RESTRICT) ENGINE=InnoDB;
CREATE TABLE nota (id_nota INT AUTO_INCREMENT PRIMARY KEY, id_pembayaran INT NOT NULL, id_admin INT NOT NULL, tgl_terbit DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, jenis_nota ENUM('DP 50%','Pelunasan') NOT NULL, file_nota VARCHAR(255),
 CONSTRAINT fk_nota_pembayaran FOREIGN KEY (id_pembayaran) REFERENCES pembayaran(id_pembayaran) ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_nota_admin FOREIGN KEY (id_admin) REFERENCES admin(id_admin) ON UPDATE CASCADE ON DELETE RESTRICT) ENGINE=InnoDB;

-- Penyesuaian yang dibutuhkan halaman admin
ALTER TABLE produk ADD COLUMN deskripsi TEXT NULL AFTER nama_produk;
ALTER TABLE varian_produk MODIFY warna VARCHAR(40) NOT NULL;
ALTER TABLE pemesanan MODIFY tgl_pemesanan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS testimoni (
    id_testimoni INT AUTO_INCREMENT PRIMARY KEY,
    id_pemesanan INT NOT NULL UNIQUE,
    rating TINYINT NOT NULL,
    komentar VARCHAR(500) NOT NULL,
    dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pemesanan) REFERENCES pemesanan(id_pemesanan) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE pembayaran MODIFY status_pembayaran ENUM('Belum Lunas','Belum Bayar','DP 50%','Lunas') NOT NULL DEFAULT 'Belum Bayar';
ALTER TABLE pemesanan MODIFY status_pemesanan ENUM('Belum Bayar','Menunggu Konfirmasi','DP 50%','Lunas','Gagal') NOT NULL DEFAULT 'Belum Bayar';
ALTER TABLE nota MODIFY jenis_nota ENUM('DP 50%','Pelunasan','Lunas') NOT NULL;
