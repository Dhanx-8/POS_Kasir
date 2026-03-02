-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 02 Mar 2026 pada 16.16
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pos_kasir`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id` int(11) UNSIGNED NOT NULL,
  `toko_id` int(11) NOT NULL,
  `transaksi_id` int(11) UNSIGNED NOT NULL,
  `produk_id` int(11) UNSIGNED NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga` int(11) UNSIGNED NOT NULL,
  `subtotal` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id`, `toko_id`, `transaksi_id`, `produk_id`, `jumlah`, `harga`, `subtotal`) VALUES
(1, 1, 1, 1, 5, 3000, 15000),
(2, 1, 8, 1, 3, 3000, 9000),
(3, 2, 9, 22, 1, 3000, 3000),
(4, 2, 10, 23, 4, 8500, 34000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `nama_kategori` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id`, `nama_kategori`) VALUES
(5, 'Alat Kebersihan'),
(1, 'Makanan'),
(2, 'Minuman'),
(4, 'Peralatan'),
(3, 'Snack');

-- --------------------------------------------------------

--
-- Struktur dari tabel `produk`
--

CREATE TABLE `produk` (
  `id` int(11) UNSIGNED NOT NULL,
  `toko_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `barcode` varchar(20) NOT NULL,
  `nama_produk` varchar(100) NOT NULL,
  `kategori_id` tinyint(3) UNSIGNED DEFAULT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `harga_beli` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `harga_jual` int(11) UNSIGNED NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `stok_minimal` int(11) NOT NULL DEFAULT 5,
  `satuan` varchar(10) NOT NULL DEFAULT 'pcs',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `produk`
--

INSERT INTO `produk` (`id`, `toko_id`, `user_id`, `barcode`, `nama_produk`, `kategori_id`, `nama_kategori`, `harga_beli`, `harga_jual`, `stok`, `stok_minimal`, `satuan`, `created_at`) VALUES
(1, 1, 1, '8991234567890', 'Indomie Goreng', 1, 'Makanan', 0, 3000, 992, 5, 'pcs', '2026-02-21 13:59:15'),
(2, 1, 1, '8991234567893', 'Pocari Sweat', 2, 'Minuman', 0, 5000, 100, 5, 'pcs', '2026-02-21 14:02:19'),
(21, 1, 0, '8992775001132', 'Indomie Soto', 1, 'Makanan', 0, 3500, 5, 5, 'pcs', '2026-02-21 14:29:24'),
(22, 2, 0, '8996001600243', 'Aqua 600ml', 2, 'Minuman', 0, 3000, 199, 5, 'pcs', '2026-02-21 14:29:24'),
(23, 2, 0, '8991002101122', 'Kopiko 78g', 2, 'Minuman', 0, 8500, 36, 5, 'pcs', '2026-02-21 14:29:24'),
(24, 1, 1, '8991234567892', 'Mizone', 2, 'Minuman', 0, 5000, 100, 5, 'pcs', '2026-02-22 01:42:28'),
(25, 1, 1, '8991234567895', 'Telur', 1, 'Makanan', 0, 4000, 50, 5, 'pcs', '2026-02-22 01:59:37');

-- --------------------------------------------------------

--
-- Struktur dari tabel `setting`
--

CREATE TABLE `setting` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `nama_toko` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `footer_nota` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stok_masuk`
--

CREATE TABLE `stok_masuk` (
  `id` int(11) UNSIGNED NOT NULL,
  `produk_id` int(11) UNSIGNED NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_beli` int(11) UNSIGNED NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `user_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `tanggal` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `toko`
--

CREATE TABLE `toko` (
  `id` int(11) NOT NULL,
  `kode_toko` varchar(20) NOT NULL,
  `nama_toko` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `toko`
--

INSERT INTO `toko` (`id`, `kode_toko`, `nama_toko`, `alamat`, `telepon`, `created_at`) VALUES
(1, 'TKO001', 'Toko Makmur Pusat', 'Jl. Raya No. 123, Jakarta', '021-5550001', '2026-02-21 14:21:18'),
(2, 'TKO002', 'Toko Makmur Cabang Bogor', 'Jl. Pajajaran No. 45, Bogor', '0251-555002', '2026-02-21 14:21:18'),
(3, 'TKO003', 'Toko Makmur Cabang Depok', 'Jl. Margonda No. 78, Depok', '021-5550003', '2026-02-21 14:21:18');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int(11) UNSIGNED NOT NULL,
  `toko_id` int(11) NOT NULL,
  `no_transaksi` varchar(20) NOT NULL,
  `total_harga` int(11) UNSIGNED NOT NULL,
  `jumlah_bayar` int(11) UNSIGNED DEFAULT NULL,
  `kembalian` int(11) UNSIGNED DEFAULT NULL,
  `metode_bayar` enum('tunai','qris','debit','transfer') DEFAULT 'tunai',
  `user_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `tanggal` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transaksi`
--

INSERT INTO `transaksi` (`id`, `toko_id`, `no_transaksi`, `total_harga`, `jumlah_bayar`, `kembalian`, `metode_bayar`, `user_id`, `tanggal`) VALUES
(1, 1, 'TRX202602218861', 15000, 20000, 5000, 'tunai', 1, '2026-02-21 14:02:37'),
(8, 1, 'TRX202602225391', 9000, 9100, 100, 'tunai', 1, '2026-02-22 06:17:42'),
(9, 2, 'TRX202602226544', 3000, 5000, 2000, 'tunai', 2, '2026-02-22 06:19:51'),
(10, 2, 'TRX202602221750', 34000, 50000, 16000, 'tunai', 2, '2026-02-22 12:07:02');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `toko_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` text DEFAULT NULL,
  `nama_toko` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `email` text DEFAULT NULL,
  `role` enum('super_admin','admin','kasir') NOT NULL DEFAULT 'kasir',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `toko_id`, `username`, `password`, `nama_lengkap`, `nama_toko`, `alamat`, `telepon`, `email`, `role`, `created_at`) VALUES
(1, 1, 'admin', '$2y$10$Q8Qv145RqEyoTS6BhWq13uMg.XRgq0TDFjBBS7Q9.PssXD8hI0n3m', NULL, 'Toko Admin', 'Jln.swakarsa 4 Nomor 1', '085894078040', 'widhi.dhana80@gmail.com', 'admin', '2026-02-21 11:22:26'),
(2, 2, 'admin2', '$2y$10$LuozZuKhEAX5jAk1gNxGBeEpkU7SEjZ78mC7hX6XTo/CFt/V4CQzu', NULL, 'Toko 2', 'Jln.swakarsa 3 Nomor 1', '085894078041', 'widhi.dhana81@gmail.com', 'admin', '2026-02-21 14:09:13'),
(4, 1, 'kasir1', '$2y$10$Z70aR2k5UxlROwiZgKYB4.7kuDn6bUbnVfmTXmzp0uUBilGrdsA7O', 'kasir1', '', NULL, NULL, NULL, 'kasir', '2026-02-21 14:52:01'),
(5, 1, 'kasir2', '$2y$10$rpHcIimsjLEijaIVR3l9U.fQmzxfI6WuZ/nZNQ4K7Q5wRbJZkU4bG', 'kasir2', '', NULL, NULL, NULL, 'kasir', '2026-02-22 00:34:05');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaksi_id` (`transaksi_id`),
  ADD KEY `produk_id` (`produk_id`),
  ADD KEY `cari_detail` (`transaksi_id`,`produk_id`),
  ADD KEY `idx_toko_id` (`toko_id`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indeks untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD KEY `kategori_id` (`kategori_id`),
  ADD KEY `cari_produk` (`nama_produk`,`barcode`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_toko_id` (`toko_id`);

--
-- Indeks untuk tabel `setting`
--
ALTER TABLE `setting`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `stok_masuk`
--
ALTER TABLE `stok_masuk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `produk_id` (`produk_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `toko`
--
ALTER TABLE `toko`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_toko` (`kode_toko`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_transaksi` (`no_transaksi`),
  ADD KEY `tanggal` (`tanggal`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `cari_transaksi` (`no_transaksi`,`tanggal`),
  ADD KEY `idx_toko_id` (`toko_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `username_2` (`username`,`toko_id`),
  ADD KEY `idx_toko_id` (`toko_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `produk`
--
ALTER TABLE `produk`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT untuk tabel `stok_masuk`
--
ALTER TABLE `stok_masuk`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `toko`
--
ALTER TABLE `toko`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `detail_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_ibfk_2` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE NO ACTION;

--
-- Ketidakleluasaan untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD CONSTRAINT `produk_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `stok_masuk`
--
ALTER TABLE `stok_masuk`
  ADD CONSTRAINT `stok_ibfk_1` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stok_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE NO ACTION;

--
-- Ketidakleluasaan untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE NO ACTION;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
