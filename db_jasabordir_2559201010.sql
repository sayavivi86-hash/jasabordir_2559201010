-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 31, 2026 at 05:28 PM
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
-- Database: `db_jasabordir_2559201010`
--

-- --------------------------------------------------------

--
-- Table structure for table `tbl_detail_pesanan_010`
--

CREATE TABLE `tbl_detail_pesanan_010` (
  `id_detail` varchar(4) NOT NULL,
  `id_pesanan` varchar(4) NOT NULL,
  `id_layanan` varchar(4) NOT NULL,
  `keterangan_desain` varchar(50) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `tarif` decimal(8,2) NOT NULL
) ;

--
-- Dumping data for table `tbl_detail_pesanan_010`
--

INSERT INTO `tbl_detail_pesanan_010` (`id_detail`, `id_pesanan`, `id_layanan`, `keterangan_desain`, `jumlah`, `tarif`) VALUES
('D001', 'PE01', 'L001', 'Bordir logo tut wuri handayani', 100, 15000.00),
('D002', 'PE02', 'L002', 'Lambang organisasi', 20, 35000.00),
('D003', 'P003', 'L003', 'Logo Umko', 40, 30000.00);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_kategori_010`
--

CREATE TABLE `tbl_kategori_010` (
  `id_kategori` varchar(4) NOT NULL,
  `nama_kategori` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_kategori_010`
--

INSERT INTO `tbl_kategori_010` (`id_kategori`, `nama_kategori`) VALUES
('K001', 'Identitas'),
('K002', 'Seragam');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_layanan_010`
--

CREATE TABLE `tbl_layanan_010` (
  `id_layanan` varchar(4) NOT NULL,
  `id_kategori` varchar(4) NOT NULL,
  `nama_layanan` varchar(50) NOT NULL,
  `tarif` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_layanan_010`
--

INSERT INTO `tbl_layanan_010` (`id_layanan`, `id_kategori`, `nama_layanan`, `tarif`) VALUES
('L001', 'K001', 'Bordir Topi', 15000.00),
('L002', 'K002', 'Bordir Atribut Organisasi', 35000.00),
('L003', 'K001', 'Bordir Logo', 30000.00);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pelanggan_010`
--

CREATE TABLE `tbl_pelanggan_010` (
  `id_pelanggan` varchar(4) NOT NULL,
  `nama_pelanggan` varchar(20) NOT NULL,
  `alamat` text NOT NULL,
  `no_hp` varchar(13) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pelanggan_010`
--

INSERT INTO `tbl_pelanggan_010` (`id_pelanggan`, `nama_pelanggan`, `alamat`, `no_hp`) VALUES
('P001', 'SMKN 1 Abung Selatan', 'Kalibalangan', '081111111111'),
('P002', 'Osis SMANSA Kotabumi', 'Kotabumi Selatan', '082222222222'),
('P003', 'Umko', 'Sukajaya', '083344445555');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pembayaran_010`
--

CREATE TABLE `tbl_pembayaran_010` (
  `id_pembayaran` varchar(4) NOT NULL,
  `id_pesanan` varchar(4) NOT NULL,
  `tanggal_bayar` datetime NOT NULL,
  `metode_bayar` enum('Tunai','Transfer','QRIS') NOT NULL,
  `jumlah_bayar` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pembayaran_010`
--

INSERT INTO `tbl_pembayaran_010` (`id_pembayaran`, `id_pesanan`, `tanggal_bayar`, `metode_bayar`, `jumlah_bayar`) VALUES
('B001', 'PE01', '2026-12-28 15:38:00', 'Tunai', 1500000.00),
('B002', 'PE02', '2027-12-01 17:38:00', 'QRIS', 700000.00),
('B003', 'P003', '2026-12-30 21:52:00', 'Tunai', 1200000.00);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pesanan_010`
--

CREATE TABLE `tbl_pesanan_010` (
  `id_pesanan` varchar(4) NOT NULL,
  `id_pelanggan` varchar(4) NOT NULL,
  `tanggal_pesanan` date NOT NULL,
  `tanggal_selesai` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pesanan_010`
--

INSERT INTO `tbl_pesanan_010` (`id_pesanan`, `id_pelanggan`, `tanggal_pesanan`, `tanggal_selesai`) VALUES
('P003', 'P003', '2026-12-30', '2026-12-31'),
('PE01', 'P001', '2026-12-28', '2026-12-29'),
('PE02', 'P002', '2027-12-01', '2026-12-03');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbl_detail_pesanan_010`
--
ALTER TABLE `tbl_detail_pesanan_010`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_layanan` (`id_layanan`);

--
-- Indexes for table `tbl_kategori_010`
--
ALTER TABLE `tbl_kategori_010`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `tbl_layanan_010`
--
ALTER TABLE `tbl_layanan_010`
  ADD PRIMARY KEY (`id_layanan`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `tbl_pelanggan_010`
--
ALTER TABLE `tbl_pelanggan_010`
  ADD PRIMARY KEY (`id_pelanggan`);

--
-- Indexes for table `tbl_pembayaran_010`
--
ALTER TABLE `tbl_pembayaran_010`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_pesanan` (`id_pesanan`);

--
-- Indexes for table `tbl_pesanan_010`
--
ALTER TABLE `tbl_pesanan_010`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD KEY `id_pelanggan` (`id_pelanggan`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tbl_detail_pesanan_010`
--
ALTER TABLE `tbl_detail_pesanan_010`
  ADD CONSTRAINT `fk_detail_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `tbl_layanan_010` (`id_layanan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `tbl_pesanan_010` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tbl_layanan_010`
--
ALTER TABLE `tbl_layanan_010`
  ADD CONSTRAINT `fk_layanan_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `tbl_kategori_010` (`id_kategori`) ON UPDATE CASCADE;

--
-- Constraints for table `tbl_pembayaran_010`
--
ALTER TABLE `tbl_pembayaran_010`
  ADD CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `tbl_pesanan_010` (`id_pesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `tbl_pesanan_010`
--
ALTER TABLE `tbl_pesanan_010`
  ADD CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `tbl_pelanggan_010` (`id_pelanggan`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
