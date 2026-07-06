-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Feb 17, 2026 at 03:52 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_pemesanan_makanan`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` varchar(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`) VALUES
('2', 'admin', 'admin123');

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detil` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `id_menu` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detil`, `id_pesanan`, `id_menu`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(9, 9, 4, 1, 5000.00, 5000.00),
(10, 9, 5, 2, 10000.00, 20000.00);

-- --------------------------------------------------------

--
-- Table structure for table `keranjang_sementara`
--

CREATE TABLE `keranjang_sementara` (
  `id_keranjang` int(11) NOT NULL,
  `session_id` varchar(100) NOT NULL,
  `id_menu` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id_menu` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` decimal(10,2) NOT NULL,
  `kategori` enum('makanan','minuman') NOT NULL,
  `ketersediaan` tinyint(1) NOT NULL DEFAULT 1,
  `gambar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id_menu`, `nama_menu`, `deskripsi`, `harga`, `kategori`, `ketersediaan`, `gambar`, `created_at`) VALUES
(3, 'Nasi Penyetan', '', 17000.00, 'makanan', 1, 'menu_6991e2b4d669e.webp', '2026-02-03 14:35:03'),
(4, 'es teh', '', 5000.00, 'minuman', 1, 'menu_6991e2d710825.jpeg', '2026-02-15 09:07:38'),
(5, 'Nasi Pecel', 'pecel murah meriah', 10000.00, 'makanan', 1, 'menu_6991e27a480dc.jpeg', '2026-02-15 15:05:40'),
(6, 'sek sato', '', 12000.00, 'makanan', 1, 'menu_69930f9b80b7f.jpeg', '2026-02-16 12:37:47');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int(11) NOT NULL,
  `kode_pesanan` varchar(50) NOT NULL,
  `nama_pemesan` varchar(100) NOT NULL,
  `no_hp_pemesan` varchar(20) NOT NULL,
  `jenis_pesanan` enum('ambil','pesan_antar') NOT NULL,
  `pengambilan` enum('Ambil di Tempat','Diantar') DEFAULT 'Ambil di Tempat',
  `alamat_pengiriman` text DEFAULT NULL,
  `ongkos_kirim` decimal(10,2) DEFAULT 0.00,
  `status` enum('pesanan_dalam_antrian','pesanan_diproses','pesanan_siap_diambil','pesanan_diantar','selesai','dibatalkan') NOT NULL DEFAULT 'pesanan_dalam_antrian',
  `total_harga` decimal(10,2) NOT NULL,
  `metode_pembayaran` enum('tunai','transfer') NOT NULL,
  `id_rekening` int(11) DEFAULT NULL,
  `jumlah_bayar` decimal(10,2) DEFAULT 0.00 COMMENT 'Jumlah cash yang diterima (untuk pembayaran Tunai)',
  `status_pembayaran` enum('belum_bayar','sudah_bayar') NOT NULL DEFAULT 'belum_bayar',
  `uang_tunai` decimal(10,2) DEFAULT 0.00,
  `uang_kembalian` decimal(10,2) DEFAULT 0.00,
  `catatan_pelanggan` text DEFAULT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `kode_pesanan`, `nama_pemesan`, `no_hp_pemesan`, `jenis_pesanan`, `pengambilan`, `alamat_pengiriman`, `ongkos_kirim`, `status`, `total_harga`, `metode_pembayaran`, `id_rekening`, `status_pembayaran`, `uang_tunai`, `uang_kembalian`, `catatan_pelanggan`, `bukti_transfer`, `created_at`, `updated_at`) VALUES
(9, 'PSN20260217150159207', 'udin', '0855', 'ambil', 'Ambil di Tempat', '', 0.00, 'selesai', 25000.00, 'tunai', NULL, 'belum_bayar', 0.00, 0.00, '', '', '2026-02-17 14:01:59', '2026-02-17 14:42:19');

-- --------------------------------------------------------

--
-- Table structure for table `rekening`
--

CREATE TABLE `rekening` (
  `id_rekening` int(11) NOT NULL,
  `tipe` enum('bank','e_wallet') NOT NULL DEFAULT 'bank',
  `nama` varchar(100) NOT NULL COMMENT 'Nama bank atau e-wallet',
  `nomor` varchar(50) NOT NULL COMMENT 'No rekening atau no HP',
  `atas_nama` varchar(100) NOT NULL,
  `cabang` varchar(100) DEFAULT NULL COMMENT 'Khusus bank',
  `keterangan` text DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `urutan` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rekening`
--

INSERT INTO `rekening` (`id_rekening`, `tipe`, `nama`, `nomor`, `atas_nama`, `cabang`, `keterangan`, `aktif`, `urutan`, `created_at`) VALUES
(2, 'bank', 'Mandiri', '1234567890', 'CV. Pemesanan Makanan', 'KCU Jakarta', NULL, 1, 1, '2026-02-14 14:27:02'),
(3, 'bank', 'BCA', '1234567890', 'CV. Pemesanan Makanan', 'KCU Jakarta', NULL, 1, 3, '2026-02-14 14:27:02'),
(4, 'bank', 'BNI', '1234567890', 'CV. Pemesanan Makanan', 'KCU Jakarta', NULL, 1, 4, '2026-02-14 14:27:02'),
(5, 'e_wallet', 'DANA', '081234567890', 'CV. Pemesanan Makanan', NULL, NULL, 1, 5, '2026-02-14 14:27:02'),
(6, 'e_wallet', 'OVO', '081234567890', 'CV. Pemesanan Makanan', NULL, NULL, 1, 6, '2026-02-14 14:27:02'),
(7, 'e_wallet', 'GoPay', '081234567890', 'CV. Pemesanan Makanan', NULL, NULL, 1, 7, '2026-02-14 14:27:02'),
(8, 'e_wallet', 'ShopeePay', '081234567890', 'CV. Pemesanan Makanan', NULL, NULL, 1, 8, '2026-02-14 14:27:02'),
(9, 'e_wallet', 'LinkAja', '081234567890', 'CV. Pemesanan Makanan', NULL, NULL, 1, 9, '2026-02-14 14:27:02');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_status`
--

CREATE TABLE `riwayat_status` (
  `id_riwayat` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `status_sebelum` varchar(50) DEFAULT NULL,
  `status_sesudah` varchar(50) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `riwayat_status`
--

INSERT INTO `riwayat_status` (`id_riwayat`, `id_pesanan`, `status_sebelum`, `status_sesudah`, `catatan`, `dibuat_pada`) VALUES
(13, 9, NULL, 'pesanan_dalam_antrian', NULL, '2026-02-17 14:01:59'),
(14, 9, 'pesanan_dalam_antrian', 'pesanan_diproses', NULL, '2026-02-17 14:15:03'),
(15, 9, 'pesanan_diproses', 'pesanan_siap_diambil', NULL, '2026-02-17 14:15:33'),
(16, 9, 'pesanan_siap_diambil', 'selesai', NULL, '2026-02-17 14:16:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detil`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_menu` (`id_menu`);

--
-- Indexes for table `keranjang_sementara`
--
ALTER TABLE `keranjang_sementara`
  ADD PRIMARY KEY (`id_keranjang`),
  ADD KEY `id_menu` (`id_menu`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id_menu`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  ADD KEY `id_rekening` (`id_rekening`);

--
-- Indexes for table `rekening`
--
ALTER TABLE `rekening`
  ADD PRIMARY KEY (`id_rekening`);

--
-- Indexes for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `id_pesanan` (`id_pesanan`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detil` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `keranjang_sementara`
--
ALTER TABLE `keranjang_sementara`
  MODIFY `id_keranjang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id_menu` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `rekening`
--
ALTER TABLE `rekening`
  MODIFY `id_rekening` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  MODIFY `id_riwayat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `detail_pesanan_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `detail_pesanan_ibfk_2` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `keranjang_sementara`
--
ALTER TABLE `keranjang_sementara`
  ADD CONSTRAINT `keranjang_sementara_ibfk_1` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`id_rekening`) REFERENCES `rekening` (`id_rekening`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD CONSTRAINT `riwayat_status_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
