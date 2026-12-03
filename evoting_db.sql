-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 07:10 AM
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
-- Database: `evoting_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$wCK2Jn3eBqLWroz8EdttWOdAthBjFAueEI.7NFleb3Lh8hJSo543C');

-- --------------------------------------------------------

--
-- Table structure for table `candidates`
--

CREATE TABLE `candidates` (
  `id` int(11) NOT NULL,
  `nomor_urut` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `visi` text NOT NULL,
  `misi` text NOT NULL,
  `biodata` text DEFAULT NULL,
  `pengalaman_organisasi` text DEFAULT NULL,
  `prestasi` text DEFAULT NULL,
  `program_kerja` text DEFAULT NULL,
  `slogan` varchar(255) DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `candidates`
--

INSERT INTO `candidates` (`id`, `nomor_urut`, `nama`, `kelas`, `foto`, `visi`, `misi`, `biodata`, `pengalaman_organisasi`, `prestasi`, `program_kerja`, `slogan`, `video_url`) VALUES
(1, 1, 'Raka Pratama Putra', 'XI RPL 1', 'kandidat-1.png', 'Mewujudkan OSIS yang inovatif, transparan, berkarakter Pancasila, dan adaptif terhadap perkembangan teknologi digital sekolah.', '1. Mengoptimalkan program literasi digital dan kelas teknologi bagi seluruh siswa.\n2. Membuka kanal aspirasi siswa berbasis digital yang responsif dan transparan.\n3. Mengadakan pekan kreativitas pelajar untuk mewadahi minat bakat akademik maupun non-akademik.', 'Siswa aktif jurusan Rekayasa Perangkat Lunak yang memiliki ketertarikan kuat pada kepemimpinan organisasi, pengembangan aplikasi sekolah, dan kolaborasi antarsiswa.', '- Sekretaris OSIS Periode Sebelumnya\n- Ketua Klub Coding & Web Development\n- Koordinator Acara Pekan IT Sekolah', '- Juara 1 LKS Web Technologies Tingkat Kota\n- Finalis Olimpiade Sains Terapan Nasional\n- Siswa Teladan Bidang Teknologi', '1. Portal Aspirasi Siswa Digital 24/7\n2. Bootcamp & Klinik Desain/Pemrograman Mingguan\n3. Transparansi Anggaran & Kegiatan OSIS Terbuka', 'Inovasi Digital, Prestasi Nyata untuk Sekolah Kita!', NULL),
(2, 2, 'Nadia Kusuma Wardani', 'XI TKJ 2', 'kandidat-2.png', 'Menjadikan organisasi siswa sebagai rumah kolaborasi yang inklusif, berprestasi, dan peduli terhadap lingkungan sekolah.', '1. Membangun sinergi aktif antar-ekstrakurikuler melalui program kerja kolaboratif.\n2. Menggerakkan budaya sekolah bersih, hijau, dan ramah lingkungan.\n3. Memperkuat kegiatan sosial kemasyarakatan serta kepedulian antarsesama siswa.', 'Pelajar aktif jurusan Teknik Komputer dan Jaringan yang berdedikasi membangun budaya kerja sama lintas ekstrakurikuler dan kepedulian lingkungan sekolah.', '- Bendahara OSIS Periode Sebelumnya\n- Ketua Ekstrakurikuler Pecinta Alam\n- Panitia Bakti Sosial Sekolah', '- Juara 2 Lomba Jaringan Komputer Regional\n- Penggerak Program Sekolah Adiwiyata\n- Juara 1 Debat Bahasa Indonesia Tingkat Provinsi', '1. Festival Kolaborasi Ekstrakurikuler Tahunan\n2. Gerakan Jumat Bersih & Bank Sampah Digital\n3. Program Mentoring Kakak Asuh untuk Siswa Baru', 'Bersama Berkarya, Inklusif, dan Peduli Sesama!', NULL),
(3, 3, 'Dimas Arya Nugroho', 'XI DKV 1', 'kandidat_20261203_104248_b2dc5bc509cc.jpg', 'Menciptakan lingkungan sekolah yang solid, berintegritas, kreatif, serta menjunjung tinggi sportivitas dan kedisiplinan.', '1. Menghidupkan kembali forum diskusi pelajar lintas angkatan setiap bulan.\r\n2. Menyelenggarakan kompetisi olahraga, seni, dan e-sport antar-kelas yang sportif.\r\n3. Meningkatkan kualitas publikasi dan dokumentasi kegiatan sekolah secara profesional.', 'Siswa jurusan Desain Komunikasi Visual yang aktif di bidang seni, media publikasi sekolah, dan olahraga pelajar.', '- Koordinator Seksi Publikasi & Dokumentasi OSIS\r\n- Wakil Ketua Tim Basket Sekolah\r\n- Ketua Tim Kreatif Majalah Dinding Digital', '- Juara 1 Lomba Desain Poster Pendidikan Nasional\r\n- Kapten Tim Basket Juara 2 POPDA\r\n- Sutradara Terbaik Festival Film Pelajar', '1. Liga Olahraga & E-Sport Pelajar Antar-Kelas\r\n2. Studio Kreatif & Media Informasi OSIS\r\n3. Forum Dialog Bulanan Perwakilan Kelas', 'Solid, Sportif, Kreatif Tanpa Batas!', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `import_logs`
--

CREATE TABLE `import_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `filename` varchar(255) NOT NULL,
  `total_rows` int(11) NOT NULL DEFAULT 0,
  `success_count` int(11) NOT NULL DEFAULT 0,
  `failed_count` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `status_pemilihan` enum('dibuka','ditutup') NOT NULL DEFAULT 'ditutup',
  `waktu_mulai` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `status_pemilihan`, `waktu_mulai`, `waktu_selesai`) VALUES
(1, 'ditutup', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `voters`
--

CREATE TABLE `voters` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `token` varchar(50) NOT NULL,
  `rfid_uid` varchar(100) DEFAULT NULL,
  `status_memilih` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `voters`
--

INSERT INTO `voters` (`id`, `nama`, `kelas`, `token`, `rfid_uid`, `status_memilih`) VALUES
(1, 'Ahmad Fauzan', 'XII RPL 1', 'EV001A', 'A1B2C3D4', 1),
(2, 'Siti Nurhaliza', 'XII RPL 1', 'EV002B', 'B2C3D4E5', 1),
(3, 'Budi Santoso', 'XII RPL 2', 'EV003C', 'C3D4E5F6', 0),
(4, 'Citra Dewi Lestari', 'XI RPL 1', 'EV004D', 'D4E5F6A1', 1),
(5, 'Eko Prasetyo', 'XI TKJ 1', 'EV005E', NULL, 0),
(6, 'Fitri Handayani', 'XI DKV 1', 'EV006F', NULL, 0),
(7, 'Gilang Ramadhan', 'X RPL 1', 'EV007G', '0009393068', 0),
(8, 'Hana Permata Sari', 'X TKJ 2', 'EV008H', '0009325146', 0);

-- --------------------------------------------------------

--
-- Table structure for table `voter_participation`
--

CREATE TABLE `voter_participation` (
  `id` int(11) NOT NULL,
  `voter_id` int(11) NOT NULL,
  `voted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `voter_participation`
--

INSERT INTO `voter_participation` (`id`, `voter_id`, `voted_at`) VALUES
(1, 1, '2026-12-03 08:05:34'),
(2, 2, '2026-12-03 12:33:55'),
(3, 4, '2026-12-03 13:05:18');

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

CREATE TABLE `votes` (
  `id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `votes`
--

INSERT INTO `votes` (`id`, `candidate_id`, `created_at`) VALUES
(5, 1, '2026-12-03 08:05:34'),
(6, 1, '2026-12-03 12:33:55'),
(7, 3, '2026-12-03 13:05:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_admins_username` (`username`);

--
-- Indexes for table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_candidates_nomor_urut` (`nomor_urut`);

--
-- Indexes for table `import_logs`
--
ALTER TABLE `import_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_import_logs_admin` (`admin_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `voters`
--
ALTER TABLE `voters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_voters_token` (`token`),
  ADD UNIQUE KEY `uq_voters_rfid_uid` (`rfid_uid`),
  ADD KEY `idx_voters_kelas` (`kelas`),
  ADD KEY `idx_voters_status` (`status_memilih`);

--
-- Indexes for table `voter_participation`
--
ALTER TABLE `voter_participation`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_participation_voter_id` (`voter_id`);

--
-- Indexes for table `votes`
--
ALTER TABLE `votes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_votes_candidate_id` (`candidate_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `import_logs`
--
ALTER TABLE `import_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `voters`
--
ALTER TABLE `voters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `voter_participation`
--
ALTER TABLE `voter_participation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `votes`
--
ALTER TABLE `votes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `import_logs`
--
ALTER TABLE `import_logs`
  ADD CONSTRAINT `fk_import_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `voter_participation`
--
ALTER TABLE `voter_participation`
  ADD CONSTRAINT `fk_participation_voter` FOREIGN KEY (`voter_id`) REFERENCES `voters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `votes`
--
ALTER TABLE `votes`
  ADD CONSTRAINT `fk_votes_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
