<?php
// admin/master-data.php - Kelola Kategori (khusus Super Admin)
$page_title = "Kategori - MAKASSAR AMAN Admin";
$admin_nav  = 'master';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
requireIzin('master_data');

$tab = 'kategori';
$self = 'master-data.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
    $id   = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if (!verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        setFlash('danger', 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        try {
            if ($tab === 'kategori') {
                $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
                $desk = isset($_POST['deskripsi']) ? trim($_POST['deskripsi']) : '';

                if ($aksi === 'tambah' || $aksi === 'simpan') {
                    if ($nama === '' || mb_strlen($nama) > 100) {
                        setFlash('danger', 'Nama kategori wajib diisi (maksimal 100 karakter).');
                    } elseif (mb_strlen($desk) > 500) {
                        setFlash('danger', 'Deskripsi maksimal 500 karakter.');
                    } else {
                        $dup = $pdo->prepare("SELECT COUNT(*) FROM kategori WHERE nama_kategori = ? AND id_kategori <> ?");
                        $dup->execute([$nama, $aksi === 'simpan' ? $id : 0]);
                        if ((int)$dup->fetchColumn() > 0) {
                            setFlash('danger', 'Sudah ada kategori dengan nama tersebut.');
                        } elseif ($aksi === 'tambah') {
                            $pdo->prepare("INSERT INTO kategori (nama_kategori, deskripsi, aktif) VALUES (?, ?, 1)")->execute([$nama, $desk !== '' ? $desk : null]);
                            logAktivitas($pdo, 'kategori_tambah', $nama);
                            setFlash('success', 'Kategori "' . e($nama) . '" ditambahkan.');
                        } else {
                            $pdo->prepare("UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?")->execute([$nama, $desk !== '' ? $desk : null, $id]);
                            logAktivitas($pdo, 'kategori_ubah', "ID $id -> $nama");
                            setFlash('success', 'Kategori diperbarui.');
                        }
                    }
                } elseif ($aksi === 'toggle') {
                    $cur = $pdo->prepare("SELECT nama_kategori, aktif FROM kategori WHERE id_kategori = ?");
                    $cur->execute([$id]);
                    $k = $cur->fetch();
                    if (!$k) {
                        setFlash('danger', 'Kategori tidak ditemukan.');
                    } else {
                        $baru = (int)$k['aktif'] === 1 ? 0 : 1;
                        if ($baru === 0) {
                            $sisa = (int)$pdo->query("SELECT COUNT(*) FROM kategori WHERE aktif = 1")->fetchColumn();
                            if ($sisa <= 1) {
                                setFlash('danger', 'Minimal harus ada satu kategori aktif agar warga dapat membuat laporan.');
                                header("Location: " . $self); exit;
                            }
                        }
                        $pdo->prepare("UPDATE kategori SET aktif = ? WHERE id_kategori = ?")->execute([$baru, $id]);
                        logAktivitas($pdo, $baru ? 'kategori_aktif' : 'kategori_nonaktif', $k['nama_kategori']);
                        setFlash('success', 'Kategori "' . e($k['nama_kategori']) . '" ' . ($baru ? 'diaktifkan.' : 'dinonaktifkan (tidak muncul di formulir warga; laporan lama tetap aman).'));
                    }
                } elseif ($aksi === 'hapus') {
                    $c = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE id_kategori = ?");
                    $c->execute([$id]);
                    if ((int)$c->fetchColumn() > 0) {
                        setFlash('danger', 'Kategori sudah dipakai laporan, tidak dapat dihapus. Nonaktifkan saja.');
                    } else {
                        $nm = $pdo->prepare("SELECT nama_kategori FROM kategori WHERE id_kategori = ?");
                        $nm->execute([$id]);
                        $nama_h = $nm->fetchColumn();
                        $sisa = (int)$pdo->query("SELECT COUNT(*) FROM kategori WHERE aktif = 1 AND id_kategori <> " . (int)$id)->fetchColumn();
                        if ($sisa < 1) {
                            setFlash('danger', 'Minimal harus ada satu kategori aktif.');
                        } else {
                            $pdo->prepare("DELETE FROM kategori WHERE id_kategori = ?")->execute([$id]);
                            logAktivitas($pdo, 'kategori_hapus', (string)$nama_h);
                            setFlash('success', 'Kategori dihapus.');
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            error_log("Master data: " . $e->getMessage());
            setFlash('danger', 'Terjadi gangguan sistem saat menyimpan perubahan.');
        }
    }
    header("Location: " . $self);
    exit;
}

$items = [];
try {
    $items = $pdo->query("SELECT k.id_kategori AS id, k.nama_kategori AS nama, k.deskripsi, k.aktif, COUNT(l.id_laporan) AS jml
        FROM kategori k LEFT JOIN laporan l ON l.id_kategori = k.id_kategori GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi, k.aktif ORDER BY k.id_kategori")->fetchAll();
} catch (PDOException $e) {
    error_log("Master data list: " . $e->getMessage());
}
$csrf_token = generateCsrfToken();

require_once __DIR__ . '/includes/header_admin.php';
?>
<div class="container" style="padding-top: 32px; padding-bottom: 48px;">
    <h1 style="font-size: 24px; font-weight: 800; color: var(--navy); margin-bottom: 4px;">Kategori Laporan</h1>
    <p style="font-size: 13.5px; color: var(--text-muted); margin: 0 0 20px;">Kelola daftar kategori permasalahan yang tampil di formulir warga.</p>

    <div class="item-card" style="border-top: 3px solid var(--primary);">
        <form method="POST" action="<?= e($self); ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrf_token); ?>">
            <input type="hidden" name="aksi" value="tambah">
            <div class="item-card-grid">
                <div>
                    <label class="form-label" for="tn">Tambah kategori baru</label>
                    <input type="text" id="tn" name="nama" class="form-control" required maxlength="100" placeholder="Contoh: Trotoar Rusak">
                </div>
                <div>
                    <label class="form-label" for="td">Deskripsi singkat (opsional)</label>
                    <input type="text" id="td" name="deskripsi" class="form-control" maxlength="500">
                </div>
                <div><button type="submit" class="btn btn-primary btn-sm" style="height: 42px;">+ Tambah</button></div>
            </div>
        </form>
    </div>

    <?php foreach ($items as $it): $aktif = (int)$it['aktif'] === 1; ?>
        <div class="item-card <?= $aktif ? '' : 'is-nonaktif'; ?>">
            <form method="POST" action="<?= e($self); ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrf_token); ?>">
                <input type="hidden" name="id" value="<?= (int)$it['id']; ?>">
                <div class="item-card-grid">
                    <div>
                        <label class="form-label">Nama</label>
                        <input type="text" name="nama" class="form-control" required maxlength="100" value="<?= e($it['nama']); ?>">
                    </div>
                    <div>
                        <label class="form-label">Deskripsi</label>
                        <input type="text" name="deskripsi" class="form-control" maxlength="500" value="<?= e($it['deskripsi']); ?>">
                    </div>
                    <div class="item-actions">
                        <button type="submit" name="aksi" value="simpan" class="btn-ghost-sm">Simpan</button>
                        <button type="submit" name="aksi" value="toggle" class="btn-ghost-sm"><?= $aktif ? 'Nonaktifkan' : 'Aktifkan'; ?></button>
                        <?php if ((int)$it['jml'] === 0): ?>
                            <button type="submit" name="aksi" value="hapus" class="btn-ghost-sm danger" onclick="return confirm('Hapus permanen &quot;<?= e(addslashes($it['nama'])); ?>&quot;?');">Hapus</button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="item-meta">
                    <span><?= $aktif ? 'Aktif' : '<span class="badge-off">Nonaktif</span>'; ?></span>
                    <span><?= (int)$it['jml']; ?> laporan terkait</span>
                </div>
            </form>
        </div>
    <?php endforeach; ?>
    <?php if (empty($items)): ?><p style="color: var(--text-muted);">Belum ada data.</p><?php endif; ?>

    <p class="panel-note">
        Kategori nonaktif tidak muncul di formulir warga, tetapi laporan lama tetap tersimpan. Kategori yang sudah dipakai laporan tidak dapat dihapus. Nama pada kartu layanan di beranda bersifat tetap dan tidak ikut berubah dari sini.
    </p>
</div>
<?php require_once __DIR__ . '/includes/footer_admin.php'; ?>
