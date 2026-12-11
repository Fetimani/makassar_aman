-- ====================================================================
-- MAKASSAR AMAN v14 - Migrasi manual (CADANGAN)
-- Biasanya TIDAK perlu dijalankan: aplikasi memigrasi sendiri otomatis saat pertama diakses.
-- Jalankan berkas ini lewat phpMyAdmin (tab SQL) hanya jika banner "Migrasi database
-- belum selesai" muncul di panel admin. Aman diulang (memakai IF NOT EXISTS, MariaDB 10.0.2+).
-- ====================================================================

CREATE TABLE IF NOT EXISTS schema_version (
  versi INT NOT NULL PRIMARY KEY,
  diterapkan DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin: peran, aktif, login terakhir, wajib ganti password
-- (admin yang sudah ada otomatis menjadi super_admin lewat DEFAULT berikut + UPDATE di bawah)
ALTER TABLE admin ADD COLUMN IF NOT EXISTS role ENUM('super_admin','operator','viewer') NOT NULL DEFAULT 'super_admin';
ALTER TABLE admin ALTER COLUMN role SET DEFAULT 'operator';
ALTER TABLE admin ADD COLUMN IF NOT EXISTS aktif TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE admin ADD COLUMN IF NOT EXISTS last_login DATETIME NULL DEFAULT NULL;
ALTER TABLE admin ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE admin ALTER COLUMN must_change_password SET DEFAULT 0;

-- Kategori dapat dinonaktifkan
ALTER TABLE kategori ADD COLUMN IF NOT EXISTS aktif TINYINT(1) NOT NULL DEFAULT 1;

-- Dinas / instansi penanggung jawab
CREATE TABLE IF NOT EXISTS dinas (
  id_dinas INT AUTO_INCREMENT PRIMARY KEY,
  nama_dinas VARCHAR(150) NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO dinas (nama_dinas)
  SELECT * FROM (SELECT 'Dinas Pekerjaan Umum' UNION ALL SELECT 'Dinas Perhubungan' UNION ALL SELECT 'Dinas Lingkungan Hidup'
                 UNION ALL SELECT 'Perumda Air Minum' UNION ALL SELECT 'Kantor Kecamatan / Kelurahan') AS d
  WHERE NOT EXISTS (SELECT 1 FROM dinas);

-- Laporan: status baru, penugasan, rujukan duplikat, indeks
ALTER TABLE laporan MODIFY status ENUM('Menunggu','Diproses','Selesai','Ditolak','Duplikat') NOT NULL DEFAULT 'Menunggu';
ALTER TABLE riwayat_status MODIFY status ENUM('Menunggu','Diproses','Selesai','Ditolak','Duplikat') NOT NULL;
ALTER TABLE laporan ADD COLUMN IF NOT EXISTS id_dinas INT NULL DEFAULT NULL;
ALTER TABLE laporan ADD COLUMN IF NOT EXISTS duplikat_dari INT NULL DEFAULT NULL;
ALTER TABLE laporan ADD INDEX IF NOT EXISTS idx_laporan_status_tgl (status, tanggal_laporan);
ALTER TABLE laporan ADD INDEX IF NOT EXISTS idx_laporan_koordinat (latitude, longitude);
ALTER TABLE laporan ADD INDEX IF NOT EXISTS idx_laporan_dinas (id_dinas);

-- Log aktivitas & pembatasan laju
CREATE TABLE IF NOT EXISTS log_aktivitas (
  id_log BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_admin INT NULL,
  username VARCHAR(50) NULL,
  aksi VARCHAR(40) NOT NULL,
  detail VARCHAR(500) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_log_waktu (created_at),
  INDEX idx_log_aksi (aksi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limit (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  aksi VARCHAR(30) NOT NULL,
  kunci VARCHAR(120) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_rate (aksi, kunci, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akun yang sudah ada: jadikan Super Admin & wajibkan ganti password pada login berikutnya
UPDATE admin SET role = 'super_admin', must_change_password = 1;

INSERT IGNORE INTO schema_version (versi) VALUES (14);
