<?php
// config/pengaturan.php - Pengaturan keamanan & operasional MAKASSAR AMAN
// Ubah angka di bawah ini sesuai kebijakan instansi. Tidak perlu mengubah file lain.

// --- Batas waktu penanganan (SLA) ---
if (!defined('SLA_HARI_MENUNGGU')) define('SLA_HARI_MENUNGGU', 3);   // Menunggu > 3 hari = "Terlambat verifikasi"
if (!defined('SLA_HARI_DIPROSES')) define('SLA_HARI_DIPROSES', 14);  // Diproses & umur laporan > 14 hari = "Penanganan lama"

// --- Keamanan login admin ---
if (!defined('LOGIN_MAKS_PER_IP'))   define('LOGIN_MAKS_PER_IP', 8);    // percobaan gagal per IP
if (!defined('LOGIN_MAKS_PER_USER')) define('LOGIN_MAKS_PER_USER', 5);  // percobaan gagal per username
if (!defined('LOGIN_KUNCI_MENIT'))   define('LOGIN_KUNCI_MENIT', 15);   // lama penguncian (menit)
if (!defined('SESI_TIMEOUT_MENIT'))  define('SESI_TIMEOUT_MENIT', 30);  // keluar otomatis jika tidak aktif
if (!defined('PASSWORD_MIN'))        define('PASSWORD_MIN', 8);

// --- Perlindungan formulir publik ---
if (!defined('LAPOR_MAKS_PER_JAM'))  define('LAPOR_MAKS_PER_JAM', 5);   // laporan per IP per jam
if (!defined('LAPOR_MIN_DETIK'))     define('LAPOR_MIN_DETIK', 4);      // form dikirim lebih cepat dari ini = dianggap bot

// --- Dashboard admin ---
if (!defined('RADIUS_DUPLIKAT_METER')) define('RADIUS_DUPLIKAT_METER', 50);  // radius deteksi laporan serupa
if (!defined('PER_HALAMAN_DEFAULT'))   define('PER_HALAMAN_DEFAULT', 20);
if (!defined('EKSPOR_MAKS_BARIS'))     define('EKSPOR_MAKS_BARIS', 20000);
