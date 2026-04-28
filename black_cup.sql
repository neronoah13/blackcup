-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 29, 2026 at 01:28 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `black_cup`
--

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `harga` decimal(10,2) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `tersedia` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id`, `nama_menu`, `kategori`, `harga`, `deskripsi`, `gambar`, `stock`, `tersedia`, `created_at`) VALUES
(1, 'Americano', 'Coffee', 25000.00, 'Espresso pekat dengan tambahan air panas. Bold, bersih, dan memuaskan untuk pecinta kopi murni.', '1777372677_Lets_Meet_for_Coffee.jpg', 50, 1, '2026-04-28 08:54:08'),
(2, 'Cappuccino', 'Coffee', 30000.00, 'Perpaduan sempurna espresso, steamed milk, dan foam susu yang creamy dengan aroma menggoda.', '1777372847_Cappuccino.jpg', 40, 1, '2026-04-28 08:54:08'),
(3, 'Latte', 'Coffee', 32000.00, 'Espresso lembut yang berpadu dengan susu steamed berlimpah. Smooth, ringan, dan mellow di lidah.', '1777373182_Latte.jpg', 40, 1, '2026-04-28 08:54:08'),
(4, 'Espresso', 'Coffee', 20000.00, 'Single shot espresso berkarakter kuat. Dasar dari semua minuman kopi kami yang autentik.', '1777373137_Espresso_Coffee_Recipe.jpg', 60, 1, '2026-04-28 08:54:08'),
(5, 'Cold Brew', 'Coffee', 35000.00, 'Kopi diseduh dingin selama 12 jam menghasilkan rasa halus, manis alami tanpa rasa asam berlebih.', '1777372893_How_To_Make_Cold_Brew_Coffee_Recipe.jpg', 30, 1, '2026-04-28 08:54:08'),
(6, 'Matcha', 'Non Coffee', 32000.00, 'Matcha grade premium Jepang dengan susu creamy. Earthly, sedikit pahit, dan menyegarkan jiwa.', '1777381751_download__14_.jpg', 35, 1, '2026-04-28 08:54:08'),
(7, 'Chocolate', 'Non Coffee', 28000.00, 'Dark chocolate premium yang kaya dan indulgent. Dipadukan susu hangat untuk ketenangan sempurna.', '1777381560_download__13_.jpg', 35, 1, '2026-04-28 08:54:08'),
(8, 'Lemon Tea', 'Non Coffee', 18000.00, 'Teh hitam segar diperas lemon pilihan. Seimbang antara pahit, asam, dan manis yang menyegarkan.', '1777381715_LEMON_TEA.jpg', 50, 1, '2026-04-28 08:54:08'),
(9, 'Croissant', 'Makanan', 25000.00, 'Croissant butter berlapis renyah di luar, lembut bermentega di dalam. Dipanggang segar setiap pagi.', '1777377656_Homemade_French_Croissant_Recipe___MushroomSalus.jpg', 20, 1, '2026-04-28 08:54:08'),
(10, 'Sandwich', 'Makanan', 35000.00, 'Sandwich artisan dengan isian ayam panggang, sayuran segar, dan saus spesial rumahan Black Cup.', '1777381346_Discover_the_Best_Toasted_Italian_Sandwich_Recipe_in_2025.jpg', 15, 1, '2026-04-28 08:54:08'),
(12, 'Manual Brew', 'Coffee', 25000.00, 'Single Origin America yang diseduh dengan alat manual brew', '1777377502_Origami_Drip_Coffee_Dripper_____Alat_Seduh_Kopi_Manual_Brew_Pour_Over_V60_Style.jpg', 50, 1, '2026-04-28 09:03:46'),
(13, 'Kerah', 'Makanan', 33000.00, 'Kentang goreng bumbu rahasia', '1777378311____pinterest__laurenchiangg.jpg', 50, 1, '2026-04-28 09:05:34'),
(14, 'Panik 1', 'Makanan', 25000.00, 'Nasi , 1 Ikan, sayur + freebie', '1777381019_Donna_Jos_Sia.jpg', 50, 1, '2026-04-28 09:06:41'),
(15, 'Panik 2', 'Makanan', 29000.00, 'Nasi, 1 daging, sayur + freebie', '1777381088_download__12_.jpg', 50, 1, '2026-04-28 09:07:31'),
(16, 'Panik 3', 'Makanan', 32000.00, 'Nasi, 2 ikan, sayur + freebie', '1777381099_Donna_Jos_Sia.jpg', 50, 1, '2026-04-28 09:09:29'),
(17, 'Panik 4', 'Makanan', 36000.00, 'Nasi, 2 daging, sayur + freebie', '1777381164_download__12_.jpg', 50, 1, '2026-04-28 09:10:17'),
(18, 'Panik 5', 'Makanan', 40000.00, 'Nasi, 1 ikan, 1 daging, sayur + freebie', '1777381235_Tsani_S_Wismono_di_Instagram___________Bicara_masakan_favorit_keluarga__yang_paling_disuka_dan_paling_sering_dimasak_adalah_nasi_liwet_lengkap_dengan_pendampingnya__Menu____.jpg', 50, 1, '2026-04-28 09:11:08'),
(19, 'Nasgor Tinta Cumi', 'Makanan', 35000.00, NULL, '1777380911_Nasi_Goreng_Cumi_Hitam____.jpg', 50, 1, '2026-04-28 09:12:04'),
(20, 'Nasgor Ayam woku', 'Makanan', 35000.00, NULL, '1777378416_nasi_ayam_woku_komplit.jpg', 50, 1, '2026-04-28 09:12:40'),
(21, 'Nasgor Roa', 'Makanan', 32000.00, NULL, '1777380870_Ide_Masakan_Sisa_Lebaran__Kreatif_dan_Lezat_Sekaligus_.jpg', 50, 1, '2026-04-28 09:13:13'),
(22, 'Nasgor Cakalang', 'Makanan', 32000.00, NULL, '1777378464_NASGOR_CAKALANG_KECOMBRANG_ENAK_INI_ADA_DI_TANGERANG.jpg', 50, 1, '2026-04-28 09:13:35'),
(23, 'Nasgor ikan asin', 'Makanan', 32000.00, NULL, '1777378537_Resep_Nasi_Goreng_Ikan_Asin_dan_Telur_yang_Gurihnya_Nendang.jpg', 50, 1, '2026-04-28 09:13:58'),
(24, 'miegor Rakyat', 'Makanan', 32000.00, NULL, '1777378354_Southeast_Asian_Recipes___Mission_Food_Adventure.jpg', 50, 1, '2026-04-28 09:14:51'),
(25, 'Hambur', 'Makanan', 38000.00, 'Hamburger', '1777377951_Lipton_Onion_Soup_Burger_Recipe.jpg', 50, 1, '2026-04-28 09:16:04'),
(26, 'Cebur', 'Makanan', 42000.00, 'cheese burger', '1777377604_Delicious_Burger.jpg', 50, 1, '2026-04-28 09:16:28'),
(27, 'Sayang', 'Makanan', 38000.00, 'Sandwich ayang', '1777381373_Classic_Chicken_Noodle_Soup.jpg', 50, 1, '2026-04-28 09:17:10'),
(28, 'Pisgor Kipas', 'Makanan', 18000.00, NULL, '1777381294_Resep_Pisang_Goreng_Kriuk_Rangup.jpg', 50, 1, '2026-04-28 09:17:42'),
(29, 'Pisgor Putus-Putus', 'Makanan', 18000.00, NULL, '1777382044_Banana_Fritters__Pisang_Goreng____Asian_Inspirations.jpg', 50, 1, '2026-04-28 09:18:10'),
(30, 'Goroho Stick', 'Makanan', 18000.00, NULL, '1777377856_homemade_crispy_french_fries___highly_recommended_________________________________Victoria_Bakes.jpg', 50, 1, '2026-04-28 09:18:31'),
(31, 'Goroho Tebal', 'Makanan', 18000.00, NULL, '1777377901_download__9_.jpg', 50, 1, '2026-04-28 09:18:51'),
(32, 'Pisang Coklat Keju', 'Makanan', 25000.00, NULL, '1777381262_Pisang_goreng_dengan_taburi_keju_dan_meises.jpg', 50, 1, '2026-04-28 09:19:10'),
(33, 'Kentang Goreng Rakyat', 'Makanan', 25000.00, NULL, '1777378278_download__11_.jpg', 50, 1, '2026-04-28 09:19:47'),
(34, 'Ikang', 'Makanan', 10000.00, NULL, '1777378202_download__10_.jpg', 50, 1, '2026-04-28 09:20:07'),
(35, 'Sayor', 'Makanan', 8000.00, NULL, '1777381399_Tumis_Kangkung_Terasi__Stir_fried_Water_Spinach_with_Roasted_Shrimp_Paste___Cook_Me_Indonesian.jpg', 50, 1, '2026-04-28 09:20:23'),
(36, 'Telur', 'Makanan', 8000.00, NULL, '1777381442___________________________________________________________________________________________.jpg', 50, 1, '2026-04-28 09:20:51'),
(37, 'Daging', 'Makanan', 15000.00, NULL, '1777377764_Smoked_chicken_leg_quarters_are_packed_with_flavor__are_very_easy_to_make__and_super_tender_and_juicy_every_time_.jpg', 50, 1, '2026-04-28 09:21:06'),
(38, 'Gorengan', 'Makanan', 5000.00, NULL, '1777377804_Awas__Ini_Dia_Bahaya_Selalu_Konsumsi_Gorengan_Saat_Buka_Puasa.jpg', 50, 1, '2026-04-28 09:21:42'),
(39, 'Kentang Goreng', 'Makanan', 10000.00, NULL, '1777378264_download__11_.jpg', 50, 1, '2026-04-28 09:22:10'),
(40, 'Nasi Merah', 'Makanan', 15000.00, NULL, '1777380944_Riso_rosso__propriet____valori_nutrizionali__dove_trovarlo_e_migliore_cottura.jpg', 50, 1, '2026-04-28 09:22:34'),
(41, 'Nasi Putih', 'Makanan', 8000.00, NULL, '1777380974_Nasi_putih_yang_sempurna_.jpg', 50, 1, '2026-04-28 09:22:54'),
(42, 'Red Velvet', 'Non Coffee', 22000.00, NULL, '1777381816_This_New_Red_Velvet_Latte_Will_Make_Your_Mornings_A_Whole_Lot_Sweeter.jpg', 50, 1, '2026-04-28 09:24:17'),
(43, 'Taro', 'Non Coffee', 22000.00, NULL, '1777381860_Taro_Milk_Tea_Recipe.jpg', 50, 1, '2026-04-28 09:24:40'),
(44, 'Thai Tea', 'Non Coffee', 18000.00, NULL, '1777381903_Recette_de_Th___Tha__landais__Cha_Yen____Magasin_SAKI__.jpg', 50, 1, '2026-04-28 09:25:14'),
(45, 'Maniso XLI', 'Coffee', 32000.00, 'Kopi Susu Gula Aren dengan 100% Arabica', '1777373377_Es_Kopi_Susu_Aren.jpg', 50, 1, '2026-04-28 09:26:51'),
(46, 'Maniso', 'Coffee', 25000.00, 'Kopi Susu Gula Aren', '1777373270_Es_Kopi_Susu_Aren.jpg', 50, 1, '2026-04-28 09:27:27'),
(47, 'Black or White', 'Coffee', 32000.00, 'Double Shoot Espresso dengan Whipped Cream dan saus Caramel', '1777372688_Coffee_Photography.jpg', 50, 1, '2026-04-28 09:29:03'),
(48, 'Cadbury Mocha', 'Coffee', 32000.00, 'Perpaduan Espresso dan Coklat Cadbury', '1777372804_Mocha.jpg', 50, 1, '2026-04-28 09:30:20'),
(49, 'Bombon', 'Coffee', 16000.00, 'Perpaduan Espresso dan susu kental manis', '1777372738_Caf___Bomb__n.jpg', 50, 1, '2026-04-28 09:31:12'),
(50, 'Spanish Latte', 'Coffee', 25000.00, 'Susu Kental Manis, Espresso dan Fresh Milk', '1777377553_This_Creamy_Spanish_Latte_Tastes_Like_Dessert_in_a_Cup.jpg', 50, 1, '2026-04-28 09:31:57'),
(51, 'Earl Grey', 'Non Coffee', 18000.00, NULL, '1777381603_How_to_Make_the_Perfect_Cup_of_Earl_Grey_Tea_in_Just_5_Minutes.jpg', 50, 1, '2026-04-28 09:32:31'),
(52, 'Chamomile', 'Non Coffee', 18000.00, NULL, '1777381513_Planet_Organic_Chamomile_Tea.jpg', 50, 1, '2026-04-28 09:32:50'),
(53, 'English Breakfast', 'Non Coffee', 18000.00, NULL, '1777381658_Bigelow_English_Breakfast_Tea_Bags___28_Box.jpg', 50, 1, '2026-04-28 09:33:12'),
(55, 'Doppio', 'Coffee', 20000.00, 'Double Shot Espresso', '1777373067_Crafting_The_Perfect_Doppio_Coffee__The_Double_Shot_Delight.jpg', 50, 1, '2026-04-28 09:34:24');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `kode_order` varchar(20) NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `tipe_pesanan` enum('Dine In','Take Away') NOT NULL,
  `metode_pembayaran` enum('Tunai','Non Tunai') NOT NULL,
  `total_harga` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','diproses','selesai','dibatalkan') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_detail`
--

CREATE TABLE `order_detail` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `harga` decimal(10,2) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `kasir_id` int(11) NOT NULL,
  `total_bayar` decimal(10,2) NOT NULL,
  `uang_bayar` decimal(10,2) DEFAULT 0.00,
  `kembalian` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kasir') NOT NULL DEFAULT 'kasir',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'Administrator', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2026-04-28 08:54:08'),
(2, 'Kasir Satu', 'kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', '2026-04-28 08:54:08');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_order` (`kode_order`);

--
-- Indexes for table `order_detail`
--
ALTER TABLE `order_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `kasir_id` (`kasir_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_detail`
--
ALTER TABLE `order_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_detail`
--
ALTER TABLE `order_detail`
  ADD CONSTRAINT `order_detail_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_detail_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`);

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `transaksi_ibfk_2` FOREIGN KEY (`kasir_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
