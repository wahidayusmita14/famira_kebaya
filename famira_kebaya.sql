-- phpMyAdmin SQL Dump
-- version 6.0.0-dev+20261210.06191e3123
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 28, 2026 at 07:16 AM
-- Server version: 8.4.3
-- PHP Version: 8.4.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `famira_kebaya`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--
CREATE TABLE `admin` (
  `id_admin` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_hp` varchar(15) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'admin',
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id_admin`, `username`, `password`, `no_hp`, `role`, `deleted_at`) VALUES
(1, 'admin1', '$2y$12$um93i4GGZOlT4LdvQbyZ6uJaHjXISa8OrLSanVRUaKdN7hhsqUao2', '0857-0075-1234', 'admin', NULL),
(2, 'superadmin1', '$2y$12$0UhOToDrICG4Bih0fF4fne.pzS0wRmz8LB7mHlVsjT2j3W42MIxri', '082324133538', 'super_admin', NULL),
(3, 'admin2', '$2y$12$i5HsxtE2M/HGTZz0G/ZEBeMrtTJLZniJzJnZnoZhUf6b3n3.V5/gm', '08123456789', 'admin', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `detail_pemesanan`
--
CREATE TABLE `detail_pemesanan` (
  `id_detail` int NOT NULL,
  `id_pemesanan` int NOT NULL,
  `id_varian` int NOT NULL,
  `jumlah` int UNSIGNED NOT NULL,
  `harga_sewa` int UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `status_kebaya` enum('Berlangsung','Selesai') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Berlangsung'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_pemesanan`
--

INSERT INTO `detail_pemesanan` (`id_detail`, `id_pemesanan`, `id_varian`, `jumlah`, `harga_sewa`, `subtotal`, `status_kebaya`) VALUES
(2, 1, 2, 1, 75000, 75000.00, 'Selesai'),
(3, 2, 2, 1, 75000, 75000.00, 'Selesai'),
(4, 3, 3, 2, 75000, 150000.00, 'Selesai'),
(5, 4, 4, 1, 75000, 75000.00, 'Selesai'),
(6, 4, 5, 1, 75000, 75000.00, 'Selesai'),
(7, 4, 3, 1, 75000, 75000.00, 'Selesai'),
(8, 5, 2, 1, 75000, 75000.00, 'Selesai');

-- --------------------------------------------------------

--
-- Table structure for table `nota`
--
CREATE TABLE `nota` (
  `id_nota` int NOT NULL,
  `id_pembayaran` int NOT NULL,
  `id_admin` int NOT NULL,
  `tgl_terbit` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `jenis_nota` enum('DP 50%','Pelunasan','Lunas') NOT NULL,
  `file_nota` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `nota`
--

INSERT INTO `nota` (`id_nota`, `id_pembayaran`, `id_admin`, `tgl_terbit`, `jenis_nota`, `file_nota`) VALUES
(1, 1, 1, '2026-12-18 09:54:01', 'Pelunasan', 'uploads/nota/NOTA-T002-1-LUNAS.html'),
(2, 2, 1, '2026-12-18 09:55:41', 'DP 50%', 'uploads/nota/NOTA-T001-2-DP.html'),
(3, 3, 1, '2026-12-22 11:25:23', 'DP 50%', 'uploads/nota/NOTA-T003-3-DP.html'),
(4, 4, 3, '2026-12-24 09:39:40', 'DP 50%', 'uploads/nota/NOTA-T004-4-DP.html'),
(5, 5, 3, '2026-12-24 09:50:36', 'Lunas', 'uploads/nota/NOTA-T004-5-LUNAS.html'),
(6, 6, 3, '2026-12-24 11:47:47', 'DP 50%', 'uploads/nota/NOTA-T005-6-DP.html');

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--
CREATE TABLE `pelanggan` (
  `id_pelanggan` int NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(50) NOT NULL,
  `no_hp` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `alamat` varchar(150) DEFAULT NULL,
  `berat_badan` decimal(5,2) DEFAULT NULL,
  `tinggi_badan` decimal(5,2) DEFAULT NULL,
  `rekomendasi_ukuran` varchar(5) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `nama_lengkap`, `email`, `no_hp`, `password`, `alamat`, `berat_badan`, `tinggi_badan`, `rekomendasi_ukuran`, `deleted_at`) VALUES
(1, 'Kharisma Damayanti', 'kharisma@gmail.com', '082324133538', 'risma123', 'Jl. Basuki Rahmat no.02 Karanganyar', 50.00, 160.00, 'M', '2026-12-21 10:33:16'),
(3, 'Wahida Yusmita A', 'wahidayusmita@gmail.com', '0812345667', 'mita123', 'Jl. Basuki Rahmat Karanganyar', 50.00, 162.00, 'M', NULL),
(4, 'Fani Nur', 'faninur@gmail.com', '0987644312', 'faninur123', 'Jl. Basuki Rahmat 02 Karanganyar', 55.00, 161.00, 'M', NULL),
(5, 'Kharisma Damayanti', 'damayantikharisma@gmail.com', '08123456789', '$2y$12$3AxRaXGVQJlcrqrzd9J36ul.Ij89nrXfYpp0pOAadPbt7vc8pzdM6', 'Jl. Basuki Rahmat no.02 Karanganyar', 50.00, 160.00, 'M', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--
CREATE TABLE `pembayaran` (
  `id_pembayaran` int NOT NULL,
  `id_pemesanan` int NOT NULL,
  `jenis_pembayaran` varchar(50) NOT NULL,
  `metode` enum('cash','transfer') NOT NULL,
  `jumlah_bayar` int UNSIGNED NOT NULL,
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `status_pembayaran` enum('Belum Bayar','DP 50%','Lunas') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Belum Bayar'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_pemesanan`, `jenis_pembayaran`, `metode`, `jumlah_bayar`, `bukti_pembayaran`, `status_pembayaran`) VALUES
(1, 2, 'Transfer', 'transfer', 75000, 'bukti', 'Lunas'),
(2, 1, 'Transfer', 'transfer', 75000, 'bukti', 'Lunas'),
(3, 3, 'Transfer', 'transfer', 75000, 'bukti', 'Lunas'),
(4, 4, 'DP 50% - Transfer Bank', 'transfer', 112500, 'uploads/bukti_pembayaran/bukti_20261224093805_eeb2fb2d5a.png', 'Lunas'),
(5, 4, 'Pelunasan - Transfer Bank', 'transfer', 112500, 'uploads/bukti_pembayaran/bukti_e9354c7afc021274.png', 'Lunas'),
(6, 5, 'DP 50% - Transfer Bank', 'transfer', 37500, 'uploads/bukti_pembayaran/bukti_20261224114703_839a8663b3.png', 'Lunas'),
(7, 5, 'Pelunasan - Cash', 'cash', 37500, NULL, 'Lunas');

-- --------------------------------------------------------

--
-- Table structure for table `pemesanan`
--
CREATE TABLE `pemesanan` (
  `id_pemesanan` int NOT NULL,
  `id_pelanggan` int NOT NULL,
  `tgl_pemesanan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tgl_mulai_sewa` date NOT NULL,
  `tgl_pengembalian` date NOT NULL,
  `total_harga` int UNSIGNED NOT NULL,
  `total_dp` int UNSIGNED NOT NULL DEFAULT '0',
  `foto_ktp` varchar(255) DEFAULT NULL,
  `status_pemesanan` enum('Belum Bayar','DP 50%','Lunas','Menunggu Konfirmasi','Gagal') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Belum Bayar',
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pemesanan`
--

INSERT INTO `pemesanan` (`id_pemesanan`, `id_pelanggan`, `tgl_pemesanan`, `tgl_mulai_sewa`, `tgl_pengembalian`, `total_harga`, `total_dp`, `foto_ktp`, `status_pemesanan`, `deleted_at`) VALUES
(1, 1, '2026-12-17 00:00:00', '2026-12-20', '2026-12-22', 75000, 75000, '', 'Lunas', NULL),
(2, 3, '2026-12-18 00:00:00', '2026-12-21', '2026-12-23', 75000, 37500, '', 'Lunas', '2026-12-21 10:02:21'),
(3, 4, '2026-12-22 09:32:31', '2026-12-23', '2026-12-25', 150000, 150000, '', 'Lunas', NULL),
(4, 5, '2026-12-24 09:37:29', '2026-12-25', '2026-12-27', 225000, 225000, '', 'Lunas', NULL),
(5, 5, '2026-12-24 11:46:41', '2026-12-28', '2026-12-30', 75000, 75000, '', 'Lunas', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--
CREATE TABLE `produk` (
  `id_produk` int NOT NULL,
  `nama_produk` varchar(50) NOT NULL,
  `harga_sewa` int UNSIGNED NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `deskripsi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id_produk`, `nama_produk`, `harga_sewa`, `gambar`, `deskripsi`, `deleted_at`) VALUES
(1, 'Kebaya Kutubaru', 75000, 'kebaya_cd33d64bb06284f2.jpg', 'Kebaya dengan detail bordir floral yang menghiasi bagian dada hingga depan pakaian.', NULL),
(2, 'Kebaya Jagan', 75000, 'kebaya_cf97e58f592393a5.jpg', 'Kebaya dengan ciri khas kerah tinggi yang menutupi bagian leher, memiliki potongan ramping dan desain yang sederhana.', NULL),
(3, 'Kebaya Payet Modern', 75000, 'kebaya_3f34fee4af81a2ad.jpg', 'Kebaya dengan detail taburan payet berkilau yang menghiasi bagian permukaan kain. Memiliki tekstur dekoratif dengan perpaduan bordir dan ornamen payet yang memberikan tampilan mewah dan elegan.', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `testimoni`
--
CREATE TABLE `testimoni` (
  `id_testimoni` int NOT NULL,
  `id_pemesanan` int NOT NULL,
  `rating` tinyint NOT NULL,
  `komentar` varchar(500) NOT NULL,
  `dibuat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `testimoni`
--

INSERT INTO `testimoni` (`id_testimoni`, `id_pemesanan`, `rating`, `komentar`, `dibuat`) VALUES
(1, 4, 5, 'Kebayanya cukup baguss dan berkualitas, pelayanannya juga cukup oke dan ramah', '2026-12-24 10:39:56');

-- --------------------------------------------------------

--
-- Table structure for table `varian_produk`
--
CREATE TABLE `varian_produk` (
  `id_varian` int NOT NULL,
  `id_produk` int NOT NULL,
  `warna` varchar(20) NOT NULL,
  `ukuran` varchar(5) NOT NULL,
  `stok_total` int UNSIGNED NOT NULL DEFAULT '0',
  `stok_tersedia` int UNSIGNED NOT NULL DEFAULT '0',
  `deleted_at` datetime DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL
) ;

--
-- Dumping data for table `varian_produk`
--

INSERT INTO `varian_produk` (`id_varian`, `id_produk`, `warna`, `ukuran`, `stok_total`, `stok_tersedia`, `deleted_at`, `gambar`) VALUES
(1, 1, 'Navy', 'M', 15, 5, '2026-12-21 10:00:02', NULL),
(2, 2, 'Navy|#0D1B4C', 'M', 5, 5, NULL, NULL),
(3, 1, '#000000', 'M', 5, 5, NULL, NULL),
(4, 3, '#800000', 'M', 6, 6, NULL, NULL),
(5, 3, '#800000', 'L', 5, 5, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `detail_pemesanan`
--
ALTER TABLE `detail_pemesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_detail_pemesanan` (`id_pemesanan`),
  ADD KEY `fk_detail_varian` (`id_varian`);

--
-- Indexes for table `nota`
--
ALTER TABLE `nota`
  ADD PRIMARY KEY (`id_nota`),
  ADD KEY `fk_nota_pembayaran` (`id_pembayaran`),
  ADD KEY `fk_nota_admin` (`id_admin`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `fk_pembayaran_pemesanan` (`id_pemesanan`);

--
-- Indexes for table `pemesanan`
--
ALTER TABLE `pemesanan`
  ADD PRIMARY KEY (`id_pemesanan`),
  ADD KEY `fk_pemesanan_pelanggan` (`id_pelanggan`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`);

--
-- Indexes for table `testimoni`
--
ALTER TABLE `testimoni`
  ADD PRIMARY KEY (`id_testimoni`),
  ADD UNIQUE KEY `id_pemesanan` (`id_pemesanan`);

--
-- Indexes for table `varian_produk`
--
ALTER TABLE `varian_produk`
  ADD PRIMARY KEY (`id_varian`),
  ADD KEY `fk_varian_produk` (`id_produk`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `detail_pemesanan`
--
ALTER TABLE `detail_pemesanan`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `nota`
--
ALTER TABLE `nota`
  MODIFY `id_nota` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pemesanan`
--
ALTER TABLE `pemesanan`
  MODIFY `id_pemesanan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `testimoni`
--
ALTER TABLE `testimoni`
  MODIFY `id_testimoni` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `varian_produk`
--
ALTER TABLE `varian_produk`
  MODIFY `id_varian` int NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pemesanan`
--
ALTER TABLE `detail_pemesanan`
  ADD CONSTRAINT `fk_detail_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_varian` FOREIGN KEY (`id_varian`) REFERENCES `varian_produk` (`id_varian`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `nota`
--
ALTER TABLE `nota`
  ADD CONSTRAINT `fk_nota_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_nota_pembayaran` FOREIGN KEY (`id_pembayaran`) REFERENCES `pembayaran` (`id_pembayaran`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `pemesanan`
--
ALTER TABLE `pemesanan`
  ADD CONSTRAINT `fk_pemesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `testimoni`
--
ALTER TABLE `testimoni`
  ADD CONSTRAINT `testimoni_ibfk_1` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON DELETE CASCADE;

--
-- Constraints for table `varian_produk`
--
ALTER TABLE `varian_produk`
  ADD CONSTRAINT `fk_varian_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
