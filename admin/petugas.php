<?php
// admin/petugas.php - Kelola Petugas (khusus Super Admin)
$page_title = "Kelola Petugas - MAKASSAR AMAN Admin";
$admin_nav  = 'petugas';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
requireIzin('petugas');

$id_me = (int)$_SESSION['admin_id'];
$roles = ['super_admin', 'operator', 'viewer'];

/** Jumlah Super Admin aktif selain id tertentu */
function superAdminLain(PDO $pdo, $kecuali_id) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM admin WHERE role = 'super_admin' AND aktif = 1 AND id_admin <> ?");
    $st->execute([(int)$kecuali_id]);
    return (int)$st->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
    $id   = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if (!verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        setFlash('danger', 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        try {
            if ($aksi === 'tambah') {
                $nama  = trim(isset($_POST['nama']) ? $_POST['nama'] : '');
                $uname = strtolower(trim(isset($_POST['username']) ? $_POST['username'] : ''));
                $role  = isset($_POST['role']) ? $_POST['role'] : '';
                if ($nama === '' || mb_strlen($nama) > 100) {
                    setFlash('danger', 'Nama wajib diisi (maksimal 100 karakter).');
                } elseif (!preg_match('/^[a-z0-9._-]{3,30}$/', $uname)) {
                    setFlash('danger', 'Username 3-30 karakter: huruf kecil, angka, titik, garis bawah, atau strip.');
                } elseif (!in_array($role, $roles, true)) {
                    setFlash('danger', 'Peran tidak valid.');
                } else {
                    $c = $pdo->prepare("SELECT COUNT(*) FROM admin WHERE username = ?");
                    $c->execute([$uname]);
                    if ((int)$c->fetchColumn() > 0) {
                        setFlash('danger', 'Username sudah dipakai.');
                    } else {
                        $pw = buatPasswordSementara();
                        $pdo->prepare("INSERT INTO admin (username, password, nama, role, aktif, must_change_password, created_at) VALUES (?, ?, ?, ?, 1, 1, NOW())")
                            ->execute([$uname, password_hash($pw, PASSWORD_BCRYPT), $nama, $role]);
                        logAktivitas($pdo, 'petugas_tambah', "$uname ($role)");
                        setFlash('success', 'Akun <strong>' . e($uname) . '</strong> dibuat. Password sementara (hanya tampil sekali, salin sekarang): <code class="pw-sementara">' . e($pw) . '</code> &mdash; petugas wajib menggantinya saat login pertama.');
                    }
                }
            } elseif (in_array($aksi, ['simpan', 'toggle', 'reset'], true)) {
                $st = $pdo->prepare("SELECT id_admin, username, role, aktif FROM admin WHERE id_admin = ?");
                $st->execute([$id]);
                $t = $st->fetch();
                if (!$t) {
                    setFlash('danger', 'Akun tidak ditemukan.');
                } elseif ($aksi === 'simpan') {
                    $role = isset($_POST['role']) ? $_POST['role'] : '';
                    if (!in_array($role, $roles, true)) {
                        setFlash('danger', 'Peran tidak valid.');
                    } elseif ($id === $id_me && $role !== $t['role']) {
                        setFlash('danger', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
                    } elseif ($t['role'] === 'super_admin' && $role !== 'super_admin' && superAdminLain($pdo, $id) < 1) {
                        setFlash('danger', 'Harus tersisa minimal satu Super Admin aktif.');
                    } else {
                        $pdo->prepare("UPDATE admin SET role = ? WHERE id_admin = ?")->execute([$role, $id]);
                        logAktivitas($pdo, 'petugas_ubah', $t['username'] . ': ' . $t['role'] . ' -> ' . $role);
                        setFlash('success', 'Peran ' . e($t['username']) . ' diperbarui.');
                    }
                } elseif ($aksi === 'toggle') {
                    $baru = (int)$t['aktif'] === 1 ? 0 : 1;
                    if ($id === $id_me) {
                        setFlash('danger', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
                    } elseif ($baru === 0 && $t['role'] === 'super_admin' && superAdminLain($pdo, $id) < 1) {
                        setFlash('danger', 'Harus tersisa minimal satu Super Admin aktif.');
                    } else {
                        $pdo->prepare("UPDATE admin SET aktif = ? WHERE id_admin = ?")->execute([$baru, $id]);
                        logAktivitas($pdo, $baru ? 'petugas_aktif' : 'petugas_nonaktif', $t['username']);
                        setFlash('success', 'Akun ' . e($t['username']) . ($baru ? ' diaktifkan.' : ' dinonaktifkan dan langsung tidak bisa masuk.'));
                    }
                } elseif ($aksi === 'reset') {
                    if ($id === $id_me) {
                        setFlash('danger', 'Ganti password Anda sendiri melalui menu Akun Saya.');
                    } else {
                        $pw = buatPasswordSementara();
                        $pdo->prepare("UPDATE admin SET password = ?, must_change_password = 1 WHERE id_admin = ?")->execute([password_hash($pw, PASSWORD_BCRYPT), $id]);
                        logAktivitas($pdo, 'petugas_reset_password', $t['username']);
                        setFlash('success', 'Password <strong>' . e($t['username']) . '</strong> direset. Password sementara (hanya tampil sekali): <code class="pw-sementara">' . e($pw) . '</code>');
                    }
                }
            }
        } catch (PDOException $e) {
            error_log("Petugas: " . $e->getMessage());
            setFlash('danger', 'Terjadi gangguan sistem saat menyimpan perubahan.');
        }
    }
    header("Location: petugas.php");
    exit;
}

$daftar = [];
try {
    $daftar = $pdo->query("SELECT id_admin, username, nama, role, aktif, last_login, created_at FROM admin ORDER BY aktif DESC, role ASC, nama ASC")->fetchAll();
} catch (PDOException $e) {
    error_log("Petugas list: " . $e->getMessage());
}
$csrf_token = generateCsrfToken();

require_once __DIR__ . '/includes/header_admin.php';
?>
<div class="container" style="padding-top: 32px; padding-bottom: 48px;">
    <h1 style="font-size: 24px; font-weight: 800; color: var(--navy); margin-bottom: 4px;">Kelola Petugas</h1>
    <p style="font-size: 13.5px; color: var(--text-muted); margin: 0 0 20px;">
        <strong>Super Admin</strong>: semua fitur. <strong>Operator</strong>: kelola laporan, penugasan, ekspor. <strong>Viewer</strong>: hanya melihat dan mengekspor.
    </p>

    <div class="item-card" style="border-top: 3px solid var(--primary);">
        <form method="POST" action="petugas.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e($csrf_token); ?>">
            <input type="hidden" name="aksi" value="tambah">
            <div class="item-card-grid petugas">
                <div><label class="form-label" for="pn">Nama lengkap</label><input type="text" id="pn" name="nama" class="form-control" required maxlength="100"></div>
                <div><label class="form-label" for="pu">Username</label><input type="text" id="pu" name="username" class="form-control" required maxlength="30" pattern="[a-z0-9._-]{3,30}" placeholder="huruf kecil/angka"></div>
                <div>
                    <label class="form-label" for="pr">Peran</label>
                    <select id="pr" name="role" class="form-control">
                        <option value="operator">Operator</option>
                        <option value="viewer">Viewer (hanya lihat)</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                <div><button type="submit" class="btn btn-primary btn-sm" style="height: 42px;">+ Buat Akun</button></div>
            </div>
            <p class="panel-note">Password sementara dibuat otomatis dan ditampilkan sekali. Petugas wajib menggantinya saat login pertama.</p>
        </form>
    </div>

    <?php foreach ($daftar as $p): $aktif = (int)$p['aktif'] === 1; $saya = (int)$p['id_admin'] === $id_me; ?>
        <div class="item-card <?= $aktif ? '' : 'is-nonaktif'; ?>">
            <form method="POST" action="petugas.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf_token); ?>">
                <input type="hidden" name="id" value="<?= (int)$p['id_admin']; ?>">
                <div class="item-card-grid petugas">
                    <div>
                        <div class="form-label">Nama</div>
                        <strong><?= e($p['nama']); ?></strong><?= $saya ? ' <span style="font-size:11px;color:var(--primary);">(Anda)</span>' : ''; ?><br>
                        <span style="font-family:monospace;font-size:12.5px;color:var(--text-muted);"><?= e($p['username']); ?></span>
                    </div>
                    <div>
                        <label class="form-label">Peran</label>
                        <select name="role" class="form-control" <?= $saya ? 'disabled' : ''; ?>>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= e($r); ?>" <?= $p['role'] === $r ? 'selected' : ''; ?>><?= e(labelRole($r)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <div class="form-label">Status</div>
                        <?= $aktif ? '<span class="badge-role operator" style="background:#d1fae5;color:#065f46;">Aktif</span>' : '<span class="badge-off">Nonaktif</span>'; ?>
                    </div>
                    <div class="item-actions">
                        <?php if (!$saya): ?>
                            <button type="submit" name="aksi" value="simpan" class="btn-ghost-sm">Simpan Peran</button>
                            <button type="submit" name="aksi" value="toggle" class="btn-ghost-sm <?= $aktif ? 'danger' : ''; ?>" onclick="return confirm('<?= $aktif ? 'Nonaktifkan' : 'Aktifkan'; ?> akun ini?');"><?= $aktif ? 'Nonaktifkan' : 'Aktifkan'; ?></button>
                            <button type="submit" name="aksi" value="reset" class="btn-ghost-sm" onclick="return confirm('Reset password akun ini? Password lama langsung tidak berlaku.');">Reset Password</button>
                        <?php else: ?>
                            <a href="akun.php" class="btn-ghost-sm">Akun Saya</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="item-meta">
                    <span>Login terakhir: <?= e($p['last_login'] ? formatTanggalIndonesia($p['last_login']) : 'belum pernah'); ?></span>
                    <span>Dibuat: <?= e($p['created_at'] ? formatTanggalIndonesia($p['created_at']) : '-'); ?></span>
                </div>
            </form>
        </div>
    <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/includes/footer_admin.php'; ?>
