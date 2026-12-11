<?php
// admin/akun.php - Akun Saya: ubah nama & password
$page_title = "Akun Saya - MAKASSAR AMAN Admin";
$admin_nav  = 'akun';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();

$wajib  = !empty($_SESSION['must_change_pw']);
$errors = [];
$id_me  = (int)$_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
    if (!verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        $errors[] = 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($aksi === 'nama' && !$wajib) {
        $nama = trim(isset($_POST['nama']) ? $_POST['nama'] : '');
        if ($nama === '' || mb_strlen($nama) > 100) {
            $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
        } else {
            $pdo->prepare("UPDATE admin SET nama = ? WHERE id_admin = ?")->execute([$nama, $id_me]);
            $_SESSION['admin_nama'] = $nama;
            logAktivitas($pdo, 'ubah_nama', 'Nama akun diperbarui');
            setFlash('success', 'Nama berhasil diperbarui.');
            header("Location: akun.php"); exit;
        }
    } elseif ($aksi === 'password') {
        $lama = isset($_POST['password_lama']) ? $_POST['password_lama'] : '';
        $baru = isset($_POST['password_baru']) ? $_POST['password_baru'] : '';
        $ulang = isset($_POST['password_ulang']) ? $_POST['password_ulang'] : '';

        $st = $pdo->prepare("SELECT username, password FROM admin WHERE id_admin = ?");
        $st->execute([$id_me]);
        $me = $st->fetch();

        if (!$me || !password_verify($lama, $me['password'])) {
            $errors[] = 'Password saat ini salah.';
            logAktivitas($pdo, 'ganti_password_gagal', 'Password lama salah');
        } else {
            $pesan = validasiPassword($baru, $me['username']);
            if ($pesan !== '') $errors[] = $pesan;
            if ($baru !== $ulang) $errors[] = 'Konfirmasi password baru tidak sama.';
            if ($baru === $lama) $errors[] = 'Password baru harus berbeda dari password saat ini.';
        }

        if (empty($errors)) {
            $pdo->prepare("UPDATE admin SET password = ?, must_change_password = 0 WHERE id_admin = ?")
                ->execute([password_hash($baru, PASSWORD_BCRYPT), $id_me]);
            session_regenerate_id(true);
            $_SESSION['must_change_pw'] = false;
            logAktivitas($pdo, 'ganti_password', 'Password diganti oleh pemilik akun');
            setFlash('success', 'Password berhasil diganti.');
            header("Location: index.php"); exit;
        }
    }
}

$st = $pdo->prepare("SELECT username, nama, role, last_login, created_at FROM admin WHERE id_admin = ?");
$st->execute([$id_me]);
$me = $st->fetch();
$csrf_token = generateCsrfToken();

require_once __DIR__ . '/includes/header_admin.php';
?>
<div class="container" style="padding-top: 32px; padding-bottom: 48px;">
    <h1 style="font-size: 24px; font-weight: 800; color: var(--navy); margin-bottom: 20px;">Akun Saya</h1>

    <?php if ($wajib): ?>
        <div class="flash flash-warning"><strong>Anda wajib mengganti password</strong> sebelum dapat memakai panel admin. Password bawaan atau sementara tidak aman.</div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="form-alert form-alert-danger" style="margin-bottom: 20px;"><?php foreach ($errors as $er): ?><div><?= e($er); ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <div class="admin-detail-grid">
        <div>
            <div class="admin-panel-card">
                <div class="admin-panel-title"><span>Ganti Password</span></div>
                <form method="POST" action="akun.php<?= $wajib ? '?wajib=1' : ''; ?>" class="form-narrow" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token); ?>">
                    <input type="hidden" name="aksi" value="password">
                    <div class="form-group">
                        <label class="form-label" for="pl">Password saat ini</label>
                        <input type="password" id="pl" name="password_lama" class="form-control" required autocomplete="current-password">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="pb">Password baru</label>
                        <input type="password" id="pb" name="password_baru" class="form-control" required autocomplete="new-password">
                        <span class="form-hint">Minimal <?= (int)PASSWORD_MIN; ?> karakter, mengandung huruf dan angka, tidak memuat username.</span>
                    </div>
                    <div class="form-group" style="margin-bottom: 22px;">
                        <label class="form-label" for="pu">Ulangi password baru</label>
                        <input type="password" id="pu" name="password_ulang" class="form-control" required autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Password</button>
                </form>
            </div>
        </div>
        <div>
            <div class="admin-panel-card">
                <div class="admin-panel-title"><span>Profil</span></div>
                <div style="font-size:13.5px;line-height:1.9;color:var(--navy);margin-bottom:14px;">
                    Username: <strong><?= e($me['username']); ?></strong><br>
                    Peran: <span class="badge-role <?= e($me['role']); ?>"><?= e(labelRole($me['role'])); ?></span><br>
                    Login terakhir: <?= e($me['last_login'] ? formatTanggalIndonesia($me['last_login']) : '-'); ?>
                </div>
                <?php if (!$wajib): ?>
                <form method="POST" action="akun.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token); ?>">
                    <input type="hidden" name="aksi" value="nama">
                    <div class="form-group">
                        <label class="form-label" for="nm">Nama tampilan</label>
                        <input type="text" id="nm" name="nama" class="form-control" maxlength="100" required value="<?= e($me['nama']); ?>">
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm">Simpan Nama</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer_admin.php'; ?>
