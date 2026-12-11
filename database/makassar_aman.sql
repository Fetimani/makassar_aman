-- ====================================================================
-- SISTEM INFORMASI MAKASSAR AMAN
-- Skrip Inisialisasi Database dan Tabel
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ====================================================================

-- 1. Pembuatan Basis Data
CREATE DATABASE IF NOT EXISTS `makassar_aman`
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE `makassar_aman`;

-- --------------------------------------------------------------------
-- 2. Tabel Admin
-- Fungsi: Menyimpan kredensial dan data otentikasi administrator sistem.
-- Password disimpan dalam bentuk hash aman menggunakan password_hash() PHP.
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin` (
    `id_admin` INT AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 3. Tabel Kategori
-- Fungsi: Menyimpan master data kategori permasalahan infrastruktur
-- yang dapat dilaporkan oleh warga.
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kategori` (
    `id_kategori` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_kategori` VARCHAR(100) NOT NULL,
    `deskripsi` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 4. Tabel Laporan
-- Fungsi: Menyimpan informasi pelaporan infrastruktur dari warga,
-- termasuk data lokasi spasial (latitude & longitude), alamat,
-- foto bukti, kode tiket unik pelaporan, dan status terkini.
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `laporan` (
    `id_laporan` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_laporan` VARCHAR(50) NOT NULL UNIQUE,
    `id_kategori` INT NOT NULL,
    `deskripsi` TEXT NOT NULL,
    `foto` VARCHAR(255) DEFAULT NULL,
    `alamat` TEXT NOT NULL,
    `kecamatan` VARCHAR(100) NOT NULL,
    `latitude` DECIMAL(10, 8) NOT NULL,
    `longitude` DECIMAL(11, 8) NOT NULL,
    `status` ENUM('Menunggu', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    `tanggal_laporan` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_laporan_kategori`
        FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 5. Tabel Riwayat Status
-- Fungsi: Menyimpan log jejak perubahan status laporan dari waktu ke
-- waktu beserta catatan/tanggapan dari admin yang menangani.
-- Kolom id_admin boleh bernilai NULL (misalnya saat status awal 'Menunggu'
-- pertama kali terbuat secara otomatis oleh sistem).
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `riwayat_status` (
    `id_riwayat` INT AUTO_INCREMENT PRIMARY KEY,
    `id_laporan` INT NOT NULL,
    `id_admin` INT DEFAULT NULL,
    `status` ENUM('Menunggu', 'Diproses', 'Selesai') NOT NULL,
    `tanggapan` TEXT DEFAULT NULL,
    `tanggal_perubahan` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_riwayat_laporan`
        FOREIGN KEY (`id_laporan`) REFERENCES `laporan` (`id_laporan`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_riwayat_admin`
        FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 6. Data Awal Kategori Permasalahan Infrastruktur
-- Memasukkan 4 kategori utama yang ditentukan ke dalam tabel kategori.
-- --------------------------------------------------------------------
INSERT INTO `kategori` (`nama_kategori`, `deskripsi`) VALUES
('Jalan Rusak', 'Laporan mengenai jalan berlubang, aspal retak, amblas, atau kerusakan jalan lainnya yang membahayakan pengguna jalan.'),
('Lampu Jalan Mati', 'Laporan mengenai fasilitas Penerangan Jalan Umum (PJU) yang padam, rusak, berkedip, atau tiang lampu roboh.'),
('Genangan Air', 'Laporan genangan air di ruas jalan atau pemukiman yang mengganggu lalu lintas akibat drainase tidak memadai saat hujan.'),
('Saluran Tersumbat', 'Laporan saluran air, gorong-gorong, atau selokan yang tersumbat oleh sampah, sedimen lumpur, atau material bangunan.');



-- --------------------------------------------------------------------
-- 7. Data Awal Administrator & 15 Simulasi Laporan Realistis Kota Makassar
-- Komposisi: 5 Menunggu | 5 Diproses | 5 Selesai
-- --------------------------------------------------------------------
-- Akun administrator TIDAK ditanam di sini demi keamanan.
-- Buka /admin/login.php: jika belum ada akun, sistem meminta Anda membuat Super Admin pertama.

INSERT IGNORE INTO `laporan` (`id_laporan`, `kode_laporan`, `id_kategori`, `deskripsi`, `foto`, `alamat`, `kecamatan`, `latitude`, `longitude`, `status`, `tanggal_laporan`) VALUES
(1, 'MKS-20261128-1041', 1, 'Terdapat lubang aspal cukup dalam berdiameter sekitar 60 cm di jalur lambat depan gerbang kampus yang membahayakan pengendara motor saat malam hari.', NULL, 'Jl. Perintis Kemerdekaan Km. 10 (Depan Pintu 1 Unhas)', 'Tamalanrea', -5.13421000, 119.48795000, 'Menunggu', '2026-11-28 08:15:00'),
(2, 'MKS-20261129-2084', 2, 'Tiga titik lampu Penerangan Jalan Umum (PJU) padam total sejak 4 hari lalu sehingga ruas jalan menjadi sangat gelap dan rawan kecelakaan.', NULL, 'Jl. Sultan Alauddin No. 112 (Dekat Kampus UNM Gunung Sari)', 'Rappocini', -5.16742000, 119.43812000, 'Menunggu', '2026-11-29 19:40:00'),
(3, 'MKS-20261130-3192', 3, 'Genangan air setinggi 25 cm menutupi badan jalan setiap kali hujan turun lebih dari 30 menit karena air dari saluran tidak mengalir lancar.', NULL, 'Jl. A.P. Pettarani (Simpang Jl. Boulevard)', 'Panakkukang', -5.14891000, 119.45184000, 'Menunggu', '2026-11-30 15:20:00'),
(4, 'MKS-20261201-4510', 4, 'Saluran drainase tersumbat tumpukan sampah plastik dan sedimen lumpur padat sehingga berbau menyengat dan meluap ke trotoar warga.', NULL, 'Jl. Veteran Utara (Dekat Pasar Terong)', 'Bontoala', -5.12945000, 119.42391000, 'Menunggu', '2026-12-01 09:50:00'),
(5, 'MKS-20261202-5627', 1, 'Permukaan jalan paving block amblas dan bergelombang di area akses menuju dermaga penyeberangan pulau.', NULL, 'Jl. Nusantara Baru (Dekat Pelabuhan Paotere)', 'Ujung Tanah', -5.11185000, 119.41742000, 'Menunggu', '2026-12-02 11:05:00'),
(6, 'MKS-20261120-6103', 1, 'Aspal jalan retak memanjang dan berlubang di lajur kiri setelah dilalui kendaraan bertonase berat.', NULL, 'Jl. Urip Sumoharjo Km. 4 (Depan Kantor Gubernur)', 'Panakkukang', -5.13892000, 119.44461000, 'Diproses', '2026-11-20 10:12:00'),
(7, 'MKS-20261122-7219', 2, 'Tiang lampu jalan miring dan lampu berkedip-kedip di jalur pedestrian kawasan anjungan pantai.', NULL, 'Jl. Penghibur (Area Anjungan Pantai Losari)', 'Ujung Pandang', -5.14365000, 119.40748000, 'Diproses', '2026-11-22 20:15:00'),
(8, 'MKS-20261124-8345', 4, 'Gorong-gorong di pertigaan jalan tersumbat endapan pasir dan akar pohon sehingga menghambat aliran air pemukiman.', NULL, 'Jl. Antang Raya (Depan Pasar Antang)', 'Manggala', -5.16582000, 119.48653000, 'Diproses', '2026-11-24 08:45:00'),
(9, 'MKS-20261125-9412', 3, 'Genangan air hujan bertahan cukup lama di tikungan jalan poros dan mengganggu arus kendaraan roda dua.', NULL, 'Jl. Poros BTP Blok A (Tamalanrea Indah)', 'Tamalanrea', -5.13984000, 119.50342000, 'Diproses', '2026-11-25 14:30:00'),
(10, 'MKS-20261126-1589', 1, 'Lubang jalan di dekat perlintasan jembatan menyebabkan kemacetan pada jam berangkat kerja pagi hari.', NULL, 'Jl. Teuku Umar Raya (Dekat Tol Reformasi)', 'Tallo', -5.11562000, 119.43421000, 'Diproses', '2026-11-26 07:55:00'),
(11, 'MKS-20261015-2674', 1, 'Jalan berlubang cukup lebar di depan area pertokoan yang membahayakan pengendara saat melintas.', NULL, 'Jl. Dr. Sam Ratulangi No. 78', 'Mamajang', -5.15791000, 119.41764000, 'Selesai', '2026-10-15 09:10:00'),
(12, 'MKS-20261022-3781', 2, 'Lampu penerangan jalan di lorong pemukiman padam total selama seminggu.', NULL, 'Jl. Rajawali (Lorong 12 Pesisir)', 'Mariso', -5.16184000, 119.40615000, 'Selesai', '2026-10-22 18:45:00'),
(13, 'MKS-20261102-4895', 4, 'Saluran got tertutup material sisa bangunan dan sampah rumah tangga di depan ruko.', NULL, 'Jl. Sulawesi (Kawasan Niaga Kota Lama)', 'Wajo', -5.12583000, 119.41328000, 'Selesai', '2026-11-02 11:20:00'),
(14, 'MKS-20261108-5920', 3, 'Genangan air di jalur utama menuju bandara saat curah hujan tinggi.', NULL, 'Jl. Perintis Kemerdekaan Km. 17 (Kawasan Sudiang)', 'Biringkanaya', -5.10742000, 119.51583000, 'Selesai', '2026-11-08 16:05:00'),
(15, 'MKS-20261114-6038', 1, 'Aspal mengelupas dan berlubang di jalur menuju kawasan wisata pesisir selatan.', NULL, 'Jl. Metro Tanjung Bunga (Dekat Mall GTC)', 'Tamalate', -5.18215000, 119.41492000, 'Selesai', '2026-11-14 13:40:00');

INSERT IGNORE INTO `riwayat_status` (`id_riwayat`, `id_laporan`, `id_admin`, `status`, `tanggapan`, `tanggal_perubahan`) VALUES
(1, 1, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-28 08:15:00'),
(2, 2, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-29 19:40:00'),
(3, 3, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-30 15:20:00'),
(4, 4, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-12-01 09:50:00'),
(5, 5, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-12-02 11:05:00'),
(6, 6, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-20 10:12:00'),
(7, 6, 1, 'Diproses', 'Laporan telah diverifikasi. Tim Satgas Penambalan Jalan Dinas PU telah dijadwalkan melakukan pengaspalan ulang.', '2026-11-21 09:30:00'),
(8, 7, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-22 20:15:00'),
(9, 7, 1, 'Diproses', 'Petugas teknisi PJU Dinas Perhubungan sedang melakukan pengecekan jaringan kabel dan penggantian komponen lampu.', '2026-11-23 14:10:00'),
(10, 8, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-24 08:45:00'),
(11, 8, 1, 'Diproses', 'Tim kebersihan drainase kecamatan telah diterjunkan ke lokasi untuk pengerukan sedimen lumpur.', '2026-11-25 10:00:00'),
(12, 9, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-25 14:30:00'),
(13, 9, 1, 'Diproses', 'Survei teknis elevasi saluran air sedang dilakukan oleh tim lapangan di kawasan BTP.', '2026-11-27 11:15:00'),
(14, 10, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-26 07:55:00'),
(15, 10, 1, 'Diproses', 'Material cold-mix aspal telah disiapkan untuk penambalan darurat di titik lokasi.', '2026-11-27 15:45:00'),
(16, 11, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-10-15 09:10:00'),
(17, 11, 1, 'Diproses', 'Tim teknis Dinas PU melakukan pengukuran dan pembersihan lubang aspal di Jl. Ratulangi.', '2026-10-16 10:20:00'),
(18, 11, 1, 'Selesai', 'Perbaikan dan pengaspalan ulang telah rampung dilaksanakan. Jalan kembali aman dilalui.', '2026-10-18 16:30:00'),
(19, 12, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-10-22 18:45:00'),
(20, 12, 1, 'Diproses', 'Teknisi PJU melakukan penggantian unit lampu LED dan penyambungan ulang jalur kelistrikan.', '2026-10-23 13:00:00'),
(21, 12, 1, 'Selesai', 'Lampu penerangan jalan telah menyala normal kembali.', '2026-10-24 19:15:00'),
(22, 13, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-02 11:20:00'),
(23, 13, 1, 'Diproses', 'Satgas drainase melakukan pembongkaran sumbatan dan pengangkutan sampah dari dalam got.', '2026-11-03 08:40:00'),
(24, 13, 1, 'Selesai', 'Saluran drainase telah dibersihkan dan aliran air kembali lancar.', '2026-11-04 15:10:00'),
(25, 14, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-08 16:05:00'),
(26, 14, 1, 'Diproses', 'Normalisasi tali air dan penyedotan genangan dilakukan oleh tim lapangan.', '2026-11-09 09:00:00'),
(27, 14, 1, 'Selesai', 'Saluran pembuangan air menuju kanal telah dinormalisasi dan genangan surut sepenuhnya.', '2026-11-11 14:25:00'),
(28, 15, NULL, 'Menunggu', 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.', '2026-11-14 13:40:00'),
(29, 15, 1, 'Diproses', 'Tim pemeliharaan jalan melakukan pengupasan aspal rusak dan pemadatan lapisan dasar.', '2026-11-15 10:50:00'),
(30, 15, 1, 'Selesai', 'Pengaspalan selesai dikerjakan dan arus lalu lintas kembali lancar.', '2026-11-17 16:00:00');
