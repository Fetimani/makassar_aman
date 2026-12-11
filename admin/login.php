<?php
// admin/login.php - Halaman Masuk (Login) Panel Administrator MAKASSAR AMAN
$page_title = "Login Administrator - MAKASSAR AMAN";

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Frame-Options: SAMEORIGIN');
}

// Jika admin sudah login, alihkan langsung ke dashboard admin
if (isAdminLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error_message   = '';
$success_message = '';
$mode_setup      = false;   // true jika belum ada akun admin sama sekali
$setup_errors    = [];

// Hash tiruan agar waktu respons sama baik username ada maupun tidak
const HASH_TIRUAN = '$2y$10$.VROqqawpW4.9/6Yn8SqEullpZsRSu8ICI.VV/h8VjudsglDNp.Tu';

try {
    $mode_setup = ((int)$pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn() === 0);
} catch (PDOException $e) {
    error_log("Error checking admin table: " . $e->getMessage());
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'logout')   $success_message = "Anda telah berhasil keluar dari sistem.";
    if ($_GET['msg'] === 'timeout')  $error_message   = "Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.";
    if ($_GET['msg'] === 'nonaktif') $error_message   = "Akun Anda tidak aktif atau telah dihapus. Hubungi Super Admin.";
}

$ip = clientIp();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCsrfToken($token)) {
        $error_message = "Sesi keamanan kedaluwarsa. Silakan muat ulang halaman.";

    } elseif ($mode_setup && isset($_POST['aksi']) && $_POST['aksi'] === 'setup') {
        // --- PEMBUATAN AKUN SUPER ADMIN PERTAMA (hanya saat tabel admin kosong) ---
        $nama  = trim(isset($_POST['nama']) ? $_POST['nama'] : '');
        $uname = strtolower(trim(isset($_POST['username']) ? $_POST['username'] : ''));
        $pw1   = isset($_POST['password']) ? $_POST['password'] : '';
        $pw2   = isset($_POST['password2']) ? $_POST['password2'] : '';

        if ($nama === '' || mb_strlen($nama) > 100) $setup_errors[] = "Nama wajib diisi (maksimal 100 karakter).";
        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $uname)) $setup_errors[] = "Username 3-30 karakter: huruf kecil, angka, titik, garis bawah, atau strip.";
        $pesan_pw = validasiPassword($pw1, $uname);
        if ($pesan_pw !== '') $setup_errors[] = $pesan_pw;
        if ($pw1 !== $pw2) $setup_errors[] = "Konfirmasi password tidak sama.";

        if (empty($setup_errors)) {
            try {
                $pdo->beginTransaction();
                $jml = (int)$pdo->query("SELECT COUNT(*) FROM admin FOR UPDATE")->fetchColumn();
                if ($jml !== 0) {
                    $pdo->rollBack();
                    $setup_errors[] = "Akun admin sudah ada. Silakan masuk.";
                } else {
                    $ins = $pdo->prepare("INSERT INTO admin (username, password, nama, role, aktif, must_change_password, created_at) VALUES (?, ?, ?, 'super_admin', 1, 0, NOW())");
                    $ins->execute([$uname, password_hash($pw1, PASSWORD_BCRYPT), $nama]);
                    $pdo->commit();
                    logAktivitas($pdo, 'setup_admin', 'Akun Super Admin pertama dibuat: ' . $uname, null, $uname);
                    $mode_setup = false;
                    $success_message = "Akun Super Admin berhasil dibuat. Silakan masuk.";
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log("Setup admin: " . $e->getMessage());
                $setup_errors[] = "Gagal membuat akun. Coba lagi.";
            }
        }

    } else {
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $kunci_user = 'u:' . strtolower($username);

        if ($username === '' || $password === '') {
            $error_message = "Harap masukkan username dan password Anda.";
        } elseif (rateLimitHitung($pdo, 'login_gagal', $ip, LOGIN_KUNCI_MENIT) >= LOGIN_MAKS_PER_IP
               || rateLimitHitung($pdo, 'login_gagal', $kunci_user, LOGIN_KUNCI_MENIT) >= LOGIN_MAKS_PER_USER) {
            $error_message = "Terlalu banyak percobaan masuk yang gagal. Coba lagi dalam " . LOGIN_KUNCI_MENIT . " menit.";
            logAktivitas($pdo, 'login_terkunci', 'Percobaan masuk ditolak (terkunci) untuk username: ' . mb_substr($username, 0, 50), null, mb_substr($username, 0, 50));
        } else {
            try {
                $stmt = $pdo->prepare("SELECT id_admin, nama, username, password, role, aktif, must_change_password FROM admin WHERE username = :username LIMIT 1");
                $stmt->execute([':username' => $username]);
                $admin = $stmt->fetch();

                $hash  = $admin ? $admin['password'] : HASH_TIRUAN;
                $cocok = password_verify($password, $hash);

                if ($admin && $cocok && (int)$admin['aktif'] === 1) {
                    session_regenerate_id(true);
                    $_SESSION['admin_logged_in']     = true;
                    $_SESSION['admin_id']            = (int)$admin['id_admin'];
                    $_SESSION['admin_nama']          = $admin['nama'];
                    $_SESSION['admin_username']      = $admin['username'];
                    $_SESSION['admin_role']          = $admin['role'];
                    $_SESSION['admin_last_activity'] = time();
                    $_SESSION['csrf_token']          = bin2hex(random_bytes(32));

                    $wajib = ((int)$admin['must_change_password'] === 1) || passwordBawaan($password, $admin['username']);
                    if ($wajib && (int)$admin['must_change_password'] !== 1) {
                        $pdo->prepare("UPDATE admin SET must_change_password = 1 WHERE id_admin = ?")->execute([(int)$admin['id_admin']]);
                    }
                    $_SESSION['must_change_pw'] = $wajib;

                    $pdo->prepare("UPDATE admin SET last_login = NOW() WHERE id_admin = ?")->execute([(int)$admin['id_admin']]);
                    rateLimitHapus($pdo, 'login_gagal', $kunci_user);
                    logAktivitas($pdo, 'login_berhasil', 'Masuk dari IP ' . $ip);

                    header("Location: " . ($wajib ? "akun.php?wajib=1" : "index.php"));
                    exit;
                }

                // Gagal: catat ke pembatas laju dan log (pesan sengaja generik)
                rateLimitCatat($pdo, 'login_gagal', $ip);
                rateLimitCatat($pdo, 'login_gagal', $kunci_user);
                logAktivitas($pdo, 'login_gagal', 'Username: ' . mb_substr($username, 0, 50), null, mb_substr($username, 0, 50));
                $error_message = "Username atau password yang Anda masukkan salah.";
            } catch (PDOException $e) {
                error_log("Error during admin login: " . $e->getMessage());
                $error_message = "Terjadi gangguan sistem saat proses autentikasi.";
            }
        }
    }
}

$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title); ?></title>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="../assets/css/style-mulus-v8.css?v=1">
</head>
<body style="background-color: var(--bg-page);">
    <div class="admin-login-wrapper">
        <div class="admin-login-card">
            <!-- Header Logo & Judul -->
            <div class="admin-login-header">
                <div class="brand-logo" style="margin: 0 auto; width: 50px; height: 50px;">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2L3 7V12C3 17.52 6.84 22.74 12 24C17.16 22.74 21 17.52 21 12V7L12 2Z" fill="currentColor"/>
                        <path d="M10 15.5L6.5 12L7.91 10.59L10 12.67L16.09 6.58L17.5 8L10 15.5Z" fill="#5C1116"/>
                    </svg>
                </div>
                <h1 class="admin-login-title">MAKASSAR<span>AMAN</span></h1>
                <p class="admin-login-subtitle"><?= $mode_setup ? 'Pengaturan Awal: Buat Akun Super Admin' : 'Masuk ke Panel Administrator Pengaduan'; ?></p>
            </div>

            <!-- Notifikasi Pesan Sukses Logout -->
            <?php if (!empty($success_message)): ?>
                <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: var(--radius-sm); padding: 12px 14px; font-size: 13px; color: #166534; margin-bottom: 20px;">
                    <?= htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- Notifikasi Pesan Galat -->
            <?php if (!empty($error_message)): ?>
                <div class="form-alert form-alert-danger" style="margin-bottom: 20px; padding: 10px 14px; font-size: 13px;">
                    <?= htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($setup_errors)): ?>
                <div class="form-alert form-alert-danger" style="margin-bottom: 20px; padding: 10px 14px; font-size: 13px;">
                    <?php foreach ($setup_errors as $se): ?><div><?= htmlspecialchars($se); ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($mode_setup): ?>
            <!-- Formulir Pembuatan Akun Super Admin Pertama -->
            <form action="login.php" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="aksi" value="setup">
                <p style="font-size:13px;color:var(--text-muted);margin:0 0 16px;line-height:1.55;">Belum ada akun administrator. Buat akun Super Admin pertama. Tidak ada akun bawaan demi keamanan.</p>
                <div class="form-group">
                    <label for="nama" class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" id="nama" class="form-control" maxlength="100" required value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" name="username" id="username" class="form-control" maxlength="30" required value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control" required>
                    <span class="form-hint">Minimal <?= (int)PASSWORD_MIN; ?> karakter, mengandung huruf dan angka.</span>
                </div>
                <div class="form-group" style="margin-bottom: 24px;">
                    <label for="password2" class="form-label">Ulangi Password</label>
                    <input type="password" name="password2" id="password2" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; height: 44px; font-size: 14.5px;">Buat Akun Super Admin &rarr;</button>
            </form>
            <?php else: ?>
            <!-- Formulir Login -->
            <form action="login.php" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">

                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" name="username" id="username" class="form-control" placeholder="Masukkan username admin..." value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required autofocus>
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password..." required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; height: 44px; font-size: 14.5px;">
                    Masuk ke Dashboard Admin &rarr;
                </button>
            </form>

            <?php endif; ?>

            <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--border-color); text-align: center;">
                <a href="../index.php" style="font-size: 13px; color: var(--text-muted); text-decoration: none;">
                    &larr; Kembali ke Beranda Publik
                </a>
            </div>
        </div>
    </div>
</body>
</html>

