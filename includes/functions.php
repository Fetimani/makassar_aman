<?php
// includes/functions.php - Fungsi Bantuan (Helper Functions) MAKASSAR AMAN

require_once __DIR__ . '/../config/pengaturan.php';

/**
 * Deteksi HTTPS (termasuk di belakang proxy hosting)
 */
function isHttps() {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') return true;
    if (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false) return true;
    return false;
}

if (session_status() === PHP_SESSION_NONE) {
    // Cookie sesi lebih aman: HttpOnly, SameSite, dan Secure bila HTTPS
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Membersihkan input string untuk mencegah XSS
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/** Singkatan htmlspecialchars */
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/**
 * Menghasilkan kode laporan acak unik (Contoh: MKS-20261109-8472)
 */
function generateKodeLaporan() {
    $datePart = date('Ymd');
    $randomPart = strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    return "MKS-{$datePart}-{$randomPart}";
}

function generateKodeTiket() {
    return generateKodeLaporan();
}

/**
 * Format tanggal Indonesia ramah pengguna
 */
function formatTanggalIndonesia($datetime) {
    if (!$datetime) return '-';
    $timestamp = strtotime($datetime);
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $tgl = date('d', $timestamp);
    $bln = $bulan[(int)date('m', $timestamp)];
    $thn = date('Y', $timestamp);
    $jam = date('H:i', $timestamp);
    return "{$tgl} {$bln} {$thn}, {$jam} WITA";
}

/**
 * Format durasi dari jam ke teks (mis. 53 jam -> "2 hari 5 jam")
 */
function formatDurasi($jam) {
    if ($jam === null || $jam === '') return '-';
    $jam = (int)round($jam);
    if ($jam < 1) return '< 1 jam';
    $hari = intdiv($jam, 24);
    $sisa = $jam % 24;
    if ($hari === 0) return $jam . ' jam';
    return $hari . ' hari' . ($sisa > 0 ? ' ' . $sisa . ' jam' : '');
}

// ====================================================================
// STATUS LAPORAN
// ====================================================================

function statusSemua()  { return ['Menunggu', 'Diproses', 'Selesai', 'Ditolak', 'Duplikat']; }
function statusPublik() { return ['Menunggu', 'Diproses', 'Selesai']; }
function statusFinal()  { return ['Selesai', 'Ditolak', 'Duplikat']; }

/** SQL fragment: hanya status yang tampil di halaman publik (konstanta aman, bukan input pengguna) */
function sqlStatusPublik($alias = '') {
    $col = ($alias !== '' ? $alias . '.' : '') . 'status';
    return $col . " IN ('Menunggu','Diproses','Selesai')";
}

/** Transisi status yang diizinkan dari status tertentu */
function transisiStatus($dari) {
    $peta = [
        'Menunggu' => ['Diproses', 'Ditolak', 'Duplikat'],
        'Diproses' => ['Selesai', 'Ditolak'],
        'Selesai'  => [],
        'Ditolak'  => [],
        'Duplikat' => [],
    ];
    return isset($peta[$dari]) ? $peta[$dari] : [];
}

/**
 * Helper class warna status laporan
 */
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'Selesai':  return 'badge-status-selesai';
        case 'Diproses': return 'badge-status-proses';
        case 'Ditolak':  return 'badge-status-ditolak';
        case 'Duplikat': return 'badge-status-duplikat';
        case 'Menunggu':
        default:         return 'badge-status-menunggu';
    }
}

/** Kelas CSS untuk timeline/penanda per status */
function getStatusClass($status) {
    switch ($status) {
        case 'Selesai':  return 'selesai';
        case 'Diproses': return 'proses';
        case 'Ditolak':  return 'ditolak';
        case 'Duplikat': return 'duplikat';
        default:         return 'menunggu';
    }
}

/** Daftar 15 kecamatan resmi Kota Makassar */
function kecamatanMakassar() {
    return [
        'Biringkanaya', 'Bontoala', 'Kepulauan Sangkarrang', 'Makassar', 'Mamajang',
        'Manggala', 'Mariso', 'Panakkukang', 'Rappocini', 'Tallo', 'Tamalanrea',
        'Tamalate', 'Ujung Pandang', 'Ujung Tanah', 'Wajo'
    ];
}

// ====================================================================
// KEAMANAN: CSRF, IP, PEMBATASAN LAJU, LOG AKTIVITAS
// ====================================================================

/**
 * Generate CSRF Token untuk keamanan form
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifikasi CSRF Token
 */
function verifyCsrfToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/** Alamat IP pengunjung (memperhitungkan proxy/CDN hosting) */
function clientIp() {
    $kandidat = [];
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) $kandidat[] = $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $bagian = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $kandidat[] = trim($bagian[0]);
    }
    if (!empty($_SERVER['REMOTE_ADDR'])) $kandidat[] = $_SERVER['REMOTE_ADDR'];
    foreach ($kandidat as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
    return '0.0.0.0';
}

/** Hitung kejadian dalam rentang menit terakhir */
function rateLimitHitung(PDO $pdo, $aksi, $kunci, $menit) {
    try {
        $menit = (int)$menit;
        $st = $pdo->prepare("SELECT COUNT(*) FROM rate_limit WHERE aksi = ? AND kunci = ? AND created_at > DATE_SUB(NOW(), INTERVAL {$menit} MINUTE)");
        $st->execute([$aksi, substr($kunci, 0, 120)]);
        return (int)$st->fetchColumn();
    } catch (PDOException $e) {
        error_log("rateLimitHitung: " . $e->getMessage());
        return 0; // jika tabel bermasalah, jangan mengunci pengguna sah
    }
}

/** Catat satu kejadian */
function rateLimitCatat(PDO $pdo, $aksi, $kunci) {
    try {
        $st = $pdo->prepare("INSERT INTO rate_limit (aksi, kunci, created_at) VALUES (?, ?, NOW())");
        $st->execute([$aksi, substr($kunci, 0, 120)]);
        // Pembersihan berkala data lama (sekitar 2% request)
        if (mt_rand(1, 50) === 1) {
            $pdo->exec("DELETE FROM rate_limit WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)");
        }
    } catch (PDOException $e) {
        error_log("rateLimitCatat: " . $e->getMessage());
    }
}

/** Hapus catatan untuk kunci tertentu (mis. setelah login berhasil) */
function rateLimitHapus(PDO $pdo, $aksi, $kunci) {
    try {
        $st = $pdo->prepare("DELETE FROM rate_limit WHERE aksi = ? AND kunci = ?");
        $st->execute([$aksi, substr($kunci, 0, 120)]);
    } catch (PDOException $e) {
        error_log("rateLimitHapus: " . $e->getMessage());
    }
}

/** Catat aktivitas admin untuk audit */
function logAktivitas(PDO $pdo, $aksi, $detail = '', $id_admin = null, $username = null) {
    try {
        if ($id_admin === null && isset($_SESSION['admin_id'])) $id_admin = (int)$_SESSION['admin_id'];
        if ($username === null && isset($_SESSION['admin_username'])) $username = $_SESSION['admin_username'];
        $st = $pdo->prepare("INSERT INTO log_aktivitas (id_admin, username, aksi, detail, ip, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $st->execute([
            $id_admin,
            $username !== null ? mb_substr($username, 0, 50) : null,
            mb_substr($aksi, 0, 40),
            mb_substr((string)$detail, 0, 500),
            clientIp(),
        ]);
        if (mt_rand(1, 100) === 1) {
            $pdo->exec("DELETE FROM log_aktivitas WHERE created_at < DATE_SUB(NOW(), INTERVAL 365 DAY)");
        }
    } catch (PDOException $e) {
        error_log("logAktivitas: " . $e->getMessage());
    }
}

// ====================================================================
// FLASH MESSAGE
// ====================================================================

function setFlash($tipe, $pesan) {
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function getFlash() {
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

// ====================================================================
// OTENTIKASI & OTORISASI ADMIN
// ====================================================================

/**
 * Cek apakah session admin sedang aktif
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function adminRole() {
    return isset($_SESSION['admin_role']) ? $_SESSION['admin_role'] : 'viewer';
}

/** Hak akses per peran */
function adminCan($izin) {
    $peran = adminRole();
    $matriks = [
        'super_admin' => ['lihat', 'ekspor', 'kelola_laporan', 'master_data', 'petugas', 'log', 'buka_kembali'],
        'operator'    => ['lihat', 'ekspor', 'kelola_laporan'],
        'viewer'      => ['lihat', 'ekspor'],
    ];
    return isset($matriks[$peran]) && in_array($izin, $matriks[$peran], true);
}

function labelRole($role) {
    $label = ['super_admin' => 'Super Admin', 'operator' => 'Operator', 'viewer' => 'Viewer (hanya lihat)'];
    return isset($label[$role]) ? $label[$role] : $role;
}

/**
 * Proteksi halaman admin: wajib login, sesi tidak kedaluwarsa, akun masih aktif,
 * dan (bila diwajibkan) sudah mengganti password.
 */
function requireAdminLogin() {
    global $pdo;

    // Halaman admin tidak boleh disimpan di cache browser/proxy
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Frame-Options: SAMEORIGIN');
    }

    if (!isAdminLoggedIn()) {
        header("Location: login.php");
        exit;
    }

    // Timeout karena tidak aktif
    $batas = SESI_TIMEOUT_MENIT * 60;
    if (isset($_SESSION['admin_last_activity']) && (time() - (int)$_SESSION['admin_last_activity']) > $batas) {
        $_SESSION = [];
        session_destroy();
        header("Location: login.php?msg=timeout");
        exit;
    }
    $_SESSION['admin_last_activity'] = time();

    // Validasi ulang akun ke database (akun dinonaktifkan / peran diubah langsung berlaku)
    if (isset($pdo) && $pdo instanceof PDO) {
        try {
            $st = $pdo->prepare("SELECT nama, username, role, aktif, must_change_password FROM admin WHERE id_admin = ? LIMIT 1");
            $st->execute([(int)$_SESSION['admin_id']]);
            $a = $st->fetch();
            if (!$a || (int)$a['aktif'] !== 1) {
                $_SESSION = [];
                session_destroy();
                header("Location: login.php?msg=nonaktif");
                exit;
            }
            $_SESSION['admin_role']     = $a['role'];
            $_SESSION['admin_nama']     = $a['nama'];
            $_SESSION['admin_username'] = $a['username'];
            $_SESSION['must_change_pw'] = (int)$a['must_change_password'] === 1;
        } catch (PDOException $e) {
            error_log("requireAdminLogin: " . $e->getMessage());
        }
    }

    // Paksa ganti password bila diwajibkan
    if (!empty($_SESSION['must_change_pw']) && basename($_SERVER['SCRIPT_NAME']) !== 'akun.php' && basename($_SERVER['SCRIPT_NAME']) !== 'logout.php') {
        header("Location: akun.php?wajib=1");
        exit;
    }
}

/** Batasi halaman ke izin tertentu */
function requireIzin($izin) {
    if (!adminCan($izin)) {
        setFlash('danger', 'Anda tidak memiliki hak akses untuk membuka halaman atau aksi tersebut.');
        header("Location: index.php");
        exit;
    }
}

/** Validasi kekuatan password. Mengembalikan pesan galat atau '' jika lolos. */
function validasiPassword($password, $username = '') {
    if (mb_strlen($password) < PASSWORD_MIN) return 'Password minimal ' . PASSWORD_MIN . ' karakter.';
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) return 'Password harus mengandung huruf dan angka.';
    $umum = ['admin123', 'password1', 'password123', '12345678', 'qwerty123', 'makassar123', 'admin1234'];
    if (in_array(strtolower($password), $umum, true)) return 'Password terlalu umum, pilih yang lain.';
    if ($username !== '' && stripos($password, $username) !== false) return 'Password tidak boleh memuat username.';
    return '';
}

/** Password bawaan/umum yang dulu dipakai contoh instalasi: wajib diganti */
function passwordBawaan($password, $username = '') {
    $daftar = ['admin123', 'password', 'admin', 'admin1234', '12345678', 'password123', '123456', 'makassar', 'makassar123'];
    if (in_array(strtolower($password), $daftar, true)) return true;
    return ($username !== '' && strtolower($password) === strtolower($username));
}

/** Buat password sementara acak yang mudah diketik */
function buatPasswordSementara($panjang = 10) {
    $huruf = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    $angka = '23456789';
    $semua = $huruf . $angka;
    $pw = $huruf[random_int(0, strlen($huruf) - 1)] . $angka[random_int(0, strlen($angka) - 1)];
    for ($i = strlen($pw); $i < $panjang; $i++) {
        $pw .= $semua[random_int(0, strlen($semua) - 1)];
    }
    $arr = str_split($pw);
    for ($i = count($arr) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        $t = $arr[$i]; $arr[$i] = $arr[$j]; $arr[$j] = $t;
    }
    return implode('', $arr);
}
