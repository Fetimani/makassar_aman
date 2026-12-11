<?php
// includes/migrate.php - Migrasi skema database otomatis (aman dijalankan berulang kali)
// Dipanggil dari config/database.php. Jika skema sudah terbaru, hanya 1 query ringan per request.

if (!defined('SKEMA_VERSI_TERBARU')) define('SKEMA_VERSI_TERBARU', 14);

function mig_kolom_ada(PDO $pdo, $tabel, $kolom) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $st->execute([$tabel, $kolom]);
    return (int)$st->fetchColumn() > 0;
}

function mig_tabel_ada(PDO $pdo, $tabel) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $st->execute([$tabel]);
    return (int)$st->fetchColumn() > 0;
}

function mig_indeks_ada(PDO $pdo, $tabel, $indeks) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?");
    $st->execute([$tabel, $indeks]);
    return (int)$st->fetchColumn() > 0;
}

function mig_enum_memuat(PDO $pdo, $tabel, $kolom, $nilai) {
    $st = $pdo->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $st->execute([$tabel, $kolom]);
    $tipe = (string)$st->fetchColumn();
    return strpos($tipe, "'" . $nilai . "'") !== false;
}

function ensureSchema(PDO $pdo) {
    static $sudah = false;
    if ($sudah) return;
    $sudah = true;

    // Cek cepat: versi skema terpasang
    try {
        $versi = (int)$pdo->query("SELECT COALESCE(MAX(versi), 0) FROM schema_version")->fetchColumn();
        if ($versi >= SKEMA_VERSI_TERBARU) return;
    } catch (PDOException $e) {
        $versi = 0; // tabel schema_version belum ada
    }

    // Kunci agar tidak ada dua request yang memigrasi bersamaan
    $dikunci = false;
    try {
        $dikunci = (int)$pdo->query("SELECT GET_LOCK('mks_migrasi', 0)")->fetchColumn() === 1;
    } catch (PDOException $e) { /* lanjut tanpa kunci */ }
    if (!$dikunci) return;

    $ok = true;
    $jalankan = function ($sql) use ($pdo, &$ok) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            $ok = false;
            error_log("Migrasi gagal: " . $e->getMessage() . " | SQL: " . substr($sql, 0, 120));
        }
    };

    try {
        $jalankan("CREATE TABLE IF NOT EXISTS schema_version (
            versi INT NOT NULL PRIMARY KEY,
            diterapkan DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // --- Tabel admin: peran, status aktif, login terakhir, wajib ganti password ---
        if (!mig_kolom_ada($pdo, 'admin', 'role')) {
            $jalankan("ALTER TABLE admin ADD COLUMN role ENUM('super_admin','operator','viewer') NOT NULL DEFAULT 'operator'");
            // Admin yang sudah ada sebelum migrasi dijadikan Super Admin
            $jalankan("UPDATE admin SET role = 'super_admin'");
        }
        if (!mig_kolom_ada($pdo, 'admin', 'aktif')) {
            $jalankan("ALTER TABLE admin ADD COLUMN aktif TINYINT(1) NOT NULL DEFAULT 1");
        }
        if (!mig_kolom_ada($pdo, 'admin', 'last_login')) {
            $jalankan("ALTER TABLE admin ADD COLUMN last_login DATETIME NULL DEFAULT NULL");
        }
        if (!mig_kolom_ada($pdo, 'admin', 'must_change_password')) {
            $jalankan("ALTER TABLE admin ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0");
            // Paksa ganti password bila masih memakai password bawaan/umum (termasuk 'password' dan 'admin123')
            try {
                $rows = $pdo->query("SELECT id_admin, password FROM admin")->fetchAll();
                $upd = $pdo->prepare("UPDATE admin SET must_change_password = 1 WHERE id_admin = ?");
                $lemah = ['admin123', 'password', 'admin', '12345678', 'password123', '123456'];
                foreach ($rows as $r) {
                    foreach ($lemah as $pw) {
                        if (password_verify($pw, $r['password'])) {
                            $upd->execute([(int)$r['id_admin']]);
                            break;
                        }
                    }
                }
            } catch (PDOException $e) {
                error_log("Migrasi (cek password bawaan) gagal: " . $e->getMessage());
            }
        }

        // --- Kategori: bisa dinonaktifkan ---
        if (!mig_kolom_ada($pdo, 'kategori', 'aktif')) {
            $jalankan("ALTER TABLE kategori ADD COLUMN aktif TINYINT(1) NOT NULL DEFAULT 1");
        }

        // --- Dinas / instansi penanggung jawab ---
        if (!mig_tabel_ada($pdo, 'dinas')) {
            $jalankan("CREATE TABLE dinas (
                id_dinas INT AUTO_INCREMENT PRIMARY KEY,
                nama_dinas VARCHAR(150) NOT NULL,
                aktif TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $jalankan("INSERT INTO dinas (nama_dinas) VALUES
                ('Dinas Pekerjaan Umum'),
                ('Dinas Perhubungan'),
                ('Dinas Lingkungan Hidup'),
                ('Perumda Air Minum'),
                ('Kantor Kecamatan / Kelurahan')");
        }

        // --- Laporan: status baru, penugasan dinas, rujukan duplikat ---
        if (!mig_enum_memuat($pdo, 'laporan', 'status', 'Ditolak')) {
            $jalankan("ALTER TABLE laporan MODIFY status ENUM('Menunggu','Diproses','Selesai','Ditolak','Duplikat') NOT NULL DEFAULT 'Menunggu'");
        }
        if (!mig_enum_memuat($pdo, 'riwayat_status', 'status', 'Ditolak')) {
            $jalankan("ALTER TABLE riwayat_status MODIFY status ENUM('Menunggu','Diproses','Selesai','Ditolak','Duplikat') NOT NULL");
        }
        if (!mig_kolom_ada($pdo, 'laporan', 'id_dinas')) {
            $jalankan("ALTER TABLE laporan ADD COLUMN id_dinas INT NULL DEFAULT NULL");
        }
        if (!mig_kolom_ada($pdo, 'laporan', 'duplikat_dari')) {
            $jalankan("ALTER TABLE laporan ADD COLUMN duplikat_dari INT NULL DEFAULT NULL");
        }
        if (!mig_indeks_ada($pdo, 'laporan', 'idx_laporan_status_tgl')) {
            $jalankan("ALTER TABLE laporan ADD INDEX idx_laporan_status_tgl (status, tanggal_laporan)");
        }
        if (!mig_indeks_ada($pdo, 'laporan', 'idx_laporan_koordinat')) {
            $jalankan("ALTER TABLE laporan ADD INDEX idx_laporan_koordinat (latitude, longitude)");
        }
        if (!mig_indeks_ada($pdo, 'laporan', 'idx_laporan_dinas')) {
            $jalankan("ALTER TABLE laporan ADD INDEX idx_laporan_dinas (id_dinas)");
        }

        // --- Log aktivitas & pembatasan laju ---
        $jalankan("CREATE TABLE IF NOT EXISTS log_aktivitas (
            id_log BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_admin INT NULL,
            username VARCHAR(50) NULL,
            aksi VARCHAR(40) NOT NULL,
            detail VARCHAR(500) NULL,
            ip VARCHAR(45) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_log_waktu (created_at),
            INDEX idx_log_aksi (aksi)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $jalankan("CREATE TABLE IF NOT EXISTS rate_limit (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            aksi VARCHAR(30) NOT NULL,
            kunci VARCHAR(120) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_rate (aksi, kunci, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if ($ok) {
            $pdo->exec("INSERT IGNORE INTO schema_version (versi) VALUES (" . (int)SKEMA_VERSI_TERBARU . ")");
        }
    } catch (PDOException $e) {
        error_log("Migrasi skema error: " . $e->getMessage());
    }

    try { $pdo->query("SELECT RELEASE_LOCK('mks_migrasi')"); } catch (PDOException $e) { /* abaikan */ }
}
