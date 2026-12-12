-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 09, 2026 at 02:03 PM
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
-- Database: `dbpetshop_2559201019`
--

-- --------------------------------------------------------

--
-- Table structure for table `tbl_detail_layanan_1019`
--

CREATE TABLE `tbl_detail_layanan_1019` (
  `id_detail` varchar(4) NOT NULL,
  `id_penitipan` varchar(4) NOT NULL,
  `id_layanan` varchar(4) NOT NULL,
  `jumlah` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_detail_layanan_1019`
--

INSERT INTO `tbl_detail_layanan_1019` (`id_detail`, `id_penitipan`, `id_layanan`, `jumlah`) VALUES
('D001', 'N001', 'L001', 1),
('D002', 'N002', 'L002', 1),
('D003', 'N003', 'L003', 1),
('D004', 'N004', 'L001', 3),
('D005', 'N005', 'L005', 2);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_hewan_1019`
--

CREATE TABLE `tbl_hewan_1019` (
  `id_hewan` varchar(4) NOT NULL,
  `id_pemilik` varchar(4) NOT NULL,
  `jenis_hewan` varchar(20) NOT NULL,
  `nama_hewan` varchar(25) NOT NULL,
  `ras` varchar(20) NOT NULL,
  `umur` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_hewan_1019`
--

INSERT INTO `tbl_hewan_1019` (`id_hewan`, `id_pemilik`, `jenis_hewan`, `nama_hewan`, `ras`, `umur`) VALUES
('H001', 'P001', 'Kucing', 'Stoberi', 'Persia', 2),
('H002', 'P002', 'Anjing', 'Bubu', 'Golden Retriever', 4),
('H003', 'P003', 'Kucing', 'Comel', 'Domestik', 1),
('H004', 'P004', 'Kelinci', 'Bunny', 'Holland Lop', 1),
('H005', 'P005', 'Anjing', 'Cici', 'Pomeranian', 3);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_kandang_1019`
--

CREATE TABLE `tbl_kandang_1019` (
  `id_kandang` varchar(4) NOT NULL,
  `kode_kandang` varchar(4) NOT NULL,
  `kategori` varchar(20) NOT NULL,
  `kapasitas` int(11) NOT NULL,
  `tarif_per_hari` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_kandang_1019`
--

INSERT INTO `tbl_kandang_1019` (`id_kandang`, `kode_kandang`, `kategori`, `kapasitas`, `tarif_per_hari`) VALUES
('K001', 'A01', 'Kucing', 2, 35000.00),
('K002', 'A02', 'Kucing', 2, 35000.00),
('K003', 'B01', 'Anjing Kecil', 1, 50000.00),
('K004', 'B02', 'Anjing Besar', 1, 75000.00),
('K005', 'C01', 'Kelinci', 3, 25000.00);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_layanan_1019`
--

CREATE TABLE `tbl_layanan_1019` (
  `id_layanan` varchar(4) NOT NULL,
  `nama_layanan` enum('Mandi','Grooming','Vitamin','') NOT NULL,
  `tarif_layanan` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_layanan_1019`
--

INSERT INTO `tbl_layanan_1019` (`id_layanan`, `nama_layanan`, `tarif_layanan`) VALUES
('L001', 'Mandi', 40000.00),
('L002', 'Grooming', 75000.00),
('L003', 'Vitamin', 25000.00),
('L004', 'Mandi', 40000.00),
('L005', 'Grooming', 75000.00);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pembayaran_1019`
--

CREATE TABLE `tbl_pembayaran_1019` (
  `id_bayar` varchar(4) NOT NULL,
  `id_penitipan` varchar(4) NOT NULL,
  `metode_bayar` enum('Cash','Qris','Transfer','E-wallet') NOT NULL,
  `tanggal_bayar` datetime NOT NULL,
  `status_bayar` enum('Menunggu','Berhasil','Gagal','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pembayaran_1019`
--

INSERT INTO `tbl_pembayaran_1019` (`id_bayar`, `id_penitipan`, `metode_bayar`, `tanggal_bayar`, `status_bayar`) VALUES
('B001', 'N001', 'Cash', '2026-11-09 13:49:02', 'Berhasil'),
('B002', 'N002', 'Qris', '2026-11-09 13:49:02', 'Berhasil'),
('B003', 'N003', 'Transfer', '2026-11-09 13:49:02', 'Menunggu'),
('B004', 'N004', 'E-wallet', '2026-11-09 13:49:02', 'Berhasil'),
('B005', 'N005', 'Qris', '2026-11-09 13:49:02', 'Gagal');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pemilik_1019`
--

CREATE TABLE `tbl_pemilik_1019` (
  `id_pemilik` varchar(4) NOT NULL,
  `nama_pemilik` varchar(25) NOT NULL,
  `alamat` text NOT NULL,
  `no_hp` varchar(13) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pemilik_1019`
--

INSERT INTO `tbl_pemilik_1019` (`id_pemilik`, `nama_pemilik`, `alamat`, `no_hp`) VALUES
('P001', 'Khalisa', 'Jl. Sultan Kuaso No. 12', '081234567801'),
('P002', 'Eriyaz', 'Jl. Pelangi No. 24', '081234567802'),
('P003', 'Caca', 'Jl. Matahari No. 26', '081234567803'),
('P004', 'Aca', 'Jl. Melati No. 14', '081234567804'),
('P005', 'Calista', 'Jl. Lavender No. 10', '081234567805');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_penitipan_1019`
--

CREATE TABLE `tbl_penitipan_1019` (
  `id_penitipan` varchar(4) NOT NULL,
  `id_hewan` varchar(4) NOT NULL,
  `id_kandang` varchar(4) NOT NULL,
  `id_petugas` varchar(4) NOT NULL,
  `tanggal_masuk` date NOT NULL,
  `tanggal_rencana_keluar` date NOT NULL,
  `biaya_penitipan` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_penitipan_1019`
--

INSERT INTO `tbl_penitipan_1019` (`id_penitipan`, `id_hewan`, `id_kandang`, `id_petugas`, `tanggal_masuk`, `tanggal_rencana_keluar`, `biaya_penitipan`) VALUES
('N001', 'H001', 'K001', 'PT01', '2026-11-01', '2026-11-04', 105000.00),
('N002', 'H002', 'K004', 'PT02', '2026-11-02', '2026-11-06', 300000.00),
('N003', 'H003', 'K002', 'PT03', '2026-11-03', '2026-11-05', 70000.00),
('N004', 'H004', 'K005', 'PT01', '2026-11-04', '2026-11-07', 75000.00),
('N005', 'H005', 'K003', 'PT02', '2026-11-05', '2026-11-08', 150000.00);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_petugas_1019`
--

CREATE TABLE `tbl_petugas_1019` (
  `id_petugas` varchar(4) NOT NULL,
  `nama_petugas` varchar(25) NOT NULL,
  `alamat` text NOT NULL,
  `no_hp` varchar(12) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_petugas_1019`
--

INSERT INTO `tbl_petugas_1019` (`id_petugas`, `nama_petugas`, `alamat`, `no_hp`) VALUES
('PT01', 'Anya', 'Jl. Jendral Ahmad Yani No.41', '08521234501'),
('PT02', 'Dita', 'Jl. Soekarno Hatta No. 02', '08521234502'),
('PT03', 'Sabil', 'Jl. Sudirman No. 21', '08521234503');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbl_detail_layanan_1019`
--
ALTER TABLE `tbl_detail_layanan_1019`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_penitipan` (`id_penitipan`),
  ADD KEY `id_layanan` (`id_layanan`);

--
-- Indexes for table `tbl_hewan_1019`
--
ALTER TABLE `tbl_hewan_1019`
  ADD PRIMARY KEY (`id_hewan`),
  ADD KEY `id_pemilik` (`id_pemilik`);

--
-- Indexes for table `tbl_kandang_1019`
--
ALTER TABLE `tbl_kandang_1019`
  ADD PRIMARY KEY (`id_kandang`);

--
-- Indexes for table `tbl_layanan_1019`
--
ALTER TABLE `tbl_layanan_1019`
  ADD PRIMARY KEY (`id_layanan`);

--
-- Indexes for table `tbl_pembayaran_1019`
--
ALTER TABLE `tbl_pembayaran_1019`
  ADD PRIMARY KEY (`id_bayar`),
  ADD KEY `id_penitipan` (`id_penitipan`);

--
-- Indexes for table `tbl_pemilik_1019`
--
ALTER TABLE `tbl_pemilik_1019`
  ADD PRIMARY KEY (`id_pemilik`);

--
-- Indexes for table `tbl_penitipan_1019`
--
ALTER TABLE `tbl_penitipan_1019`
  ADD PRIMARY KEY (`id_penitipan`),
  ADD KEY `id_hewan` (`id_hewan`),
  ADD KEY `id_kandang` (`id_kandang`),
  ADD KEY `id_petugas` (`id_petugas`);

--
-- Indexes for table `tbl_petugas_1019`
--
ALTER TABLE `tbl_petugas_1019`
  ADD PRIMARY KEY (`id_petugas`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tbl_detail_layanan_1019`
--
ALTER TABLE `tbl_detail_layanan_1019`
  ADD CONSTRAINT `tbl_detail_layanan_1019_ibfk_1` FOREIGN KEY (`id_layanan`) REFERENCES `tbl_layanan_1019` (`id_layanan`),
  ADD CONSTRAINT `tbl_detail_layanan_1019_ibfk_2` FOREIGN KEY (`id_penitipan`) REFERENCES `tbl_penitipan_1019` (`id_penitipan`);

--
-- Constraints for table `tbl_hewan_1019`
--
ALTER TABLE `tbl_hewan_1019`
  ADD CONSTRAINT `tbl_hewan_1019_ibfk_1` FOREIGN KEY (`id_pemilik`) REFERENCES `tbl_pemilik_1019` (`id_pemilik`);

--
-- Constraints for table `tbl_pembayaran_1019`
--
ALTER TABLE `tbl_pembayaran_1019`
  ADD CONSTRAINT `tbl_pembayaran_1019_ibfk_1` FOREIGN KEY (`id_penitipan`) REFERENCES `tbl_penitipan_1019` (`id_penitipan`);

--
-- Constraints for table `tbl_penitipan_1019`
--
ALTER TABLE `tbl_penitipan_1019`
  ADD CONSTRAINT `tbl_penitipan_1019_ibfk_1` FOREIGN KEY (`id_petugas`) REFERENCES `tbl_petugas_1019` (`id_petugas`),
  ADD CONSTRAINT `tbl_penitipan_1019_ibfk_2` FOREIGN KEY (`id_kandang`) REFERENCES `tbl_kandang_1019` (`id_kandang`),
  ADD CONSTRAINT `tbl_penitipan_1019_ibfk_3` FOREIGN KEY (`id_hewan`) REFERENCES `tbl_hewan_1019` (`id_hewan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
