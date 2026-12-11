<?php
// admin/detail-laporan.php - Halaman Kelola & Tindak Lanjut Pengaduan Administrator
$page_title = "Kelola Laporan - MAKASSAR AMAN Admin";
$admin_nav  = 'dashboard';
$enable_leaflet = true;

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_filters.php';

requireAdminLogin();

$id_laporan = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_laporan <= 0) {
    header("Location: index.php");
    exit;
}

$error_msg   = '';
$bisa_kelola = adminCan('kelola_laporan');
$self_url    = 'detail-laporan.php?id=' . $id_laporan;

// ====================================================================
// PROSES AKSI (POST)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : 'status';

    if (!verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        $error_msg = "Sesi keamanan tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.";
    } elseif ($aksi === 'buka_kembali') {
        // ---- Buka kembali laporan berstatus final (Super Admin) ----
        if (!adminCan('buka_kembali')) {
            $error_msg = "Hanya Super Admin yang dapat membuka kembali laporan.";
        } else {
            $alasan = isset($_POST['alasan']) ? trim($_POST['alasan']) : '';
            if (mb_strlen($alasan) < 10) {
                $error_msg = "Alasan membuka kembali wajib diisi (minimal 10 karakter).";
            } else {
                try {
                    $pdo->beginTransaction();
                    $st = $pdo->prepare("SELECT status, kode_laporan FROM laporan WHERE id_laporan = ? FOR UPDATE");
                    $st->execute([$id_laporan]);
                    $cur = $st->fetch();
                    if (!$cur || !in_array($cur['status'], statusFinal(), true)) {
                        $pdo->rollBack();
                        $error_msg = "Laporan ini tidak berstatus final sehingga tidak perlu dibuka kembali.";
                    } else {
                        $pdo->prepare("UPDATE laporan SET status = 'Diproses', duplikat_dari = NULL WHERE id_laporan = ?")->execute([$id_laporan]);
                        $pdo->prepare("INSERT INTO riwayat_status (id_laporan, id_admin, status, tanggapan, tanggal_perubahan) VALUES (?, ?, 'Diproses', ?, NOW())")
                            ->execute([$id_laporan, (int)$_SESSION['admin_id'], 'Laporan dibuka kembali (sebelumnya ' . $cur['status'] . '). Alasan: ' . mb_substr($alasan, 0, 900)]);
                        $pdo->commit();
                        logAktivitas($pdo, 'buka_kembali', $cur['kode_laporan'] . ' dibuka kembali dari ' . $cur['status']);
                        setFlash('success', 'Laporan dibuka kembali dan berstatus Diproses.');
                        header("Location: " . $self_url);
                        exit;
                    }
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log("Buka kembali: " . $e->getMessage());
                    $error_msg = "Terjadi gangguan sistem saat membuka kembali laporan.";
                }
            }
        }
    } elseif (!$bisa_kelola) {
        $error_msg = "Peran Anda hanya dapat melihat laporan, tidak dapat mengubahnya.";
    } else {
        // ---- Perubahan status ----
        $status_baru = isset($_POST['status']) ? trim($_POST['status']) : '';
        $tanggapan   = isset($_POST['tanggapan']) ? trim($_POST['tanggapan']) : '';
        $kode_induk  = isset($_POST['kode_induk']) ? strtoupper(trim($_POST['kode_induk'])) : '';

        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare("SELECT status, kode_laporan FROM laporan WHERE id_laporan = ? FOR UPDATE");
            $st->execute([$id_laporan]);
            $cur = $st->fetch();
            $status_saat_ini = $cur ? $cur['status'] : null;
            $id_induk = null;
            $batal = '';

            if (!$cur) {
                $batal = "Laporan tidak ditemukan.";
            } elseif (in_array($status_saat_ini, statusFinal(), true)) {
                $batal = "Laporan ini berstatus " . $status_saat_ini . " (status akhir) dan tidak dapat diperbarui lagi.";
            } elseif (!in_array($status_baru, transisiStatus($status_saat_ini), true)) {
                $batal = "Status yang dipilih tidak sesuai dengan alur penanganan laporan.";
            } elseif ($status_baru === 'Ditolak' && mb_strlen($tanggapan) < 10) {
                $batal = "Alasan penolakan wajib diisi (minimal 10 karakter) karena akan tampil kepada pelapor.";
            } elseif ($status_baru === 'Duplikat') {
                if (!preg_match('/^MKS-\d{8}-[A-Z0-9]{4}$/', $kode_induk)) {
                    $batal = "Masukkan kode tiket laporan induk dengan format yang benar (MKS-YYYYMMDD-XXXX).";
                } else {
                    $q = $pdo->prepare("SELECT id_laporan, status FROM laporan WHERE kode_laporan = ? LIMIT 1");
                    $q->execute([$kode_induk]);
                    $induk = $q->fetch();
                    if (!$induk) {
                        $batal = "Kode tiket laporan induk tidak ditemukan.";
                    } elseif ((int)$induk['id_laporan'] === $id_laporan) {
                        $batal = "Laporan tidak dapat menjadi duplikat dari dirinya sendiri.";
                    } elseif (in_array($induk['status'], ['Ditolak', 'Duplikat'], true)) {
                        $batal = "Laporan induk berstatus " . $induk['status'] . ". Pilih laporan induk yang valid.";
                    } else {
                        $id_induk = (int)$induk['id_laporan'];
                    }
                }
            }

            if ($batal !== '') {
                $pdo->rollBack();
                $error_msg = $batal;
            } else {
                if ($status_baru === 'Duplikat') {
                    $catatan = 'Laporan ini dinyatakan duplikat dari laporan ' . $kode_induk . '.' . ($tanggapan !== '' ? ' ' . $tanggapan : '');
                } elseif ($tanggapan !== '') {
                    $catatan = $tanggapan;
                } else {
                    $catatan = 'Status pengaduan diperbarui oleh petugas administrator.';
                }
                $catatan = mb_substr($catatan, 0, 2000);

                $pdo->prepare("UPDATE laporan SET status = ?, duplikat_dari = ? WHERE id_laporan = ?")
                    ->execute([$status_baru, $id_induk, $id_laporan]);
                $pdo->prepare("INSERT INTO riwayat_status (id_laporan, id_admin, status, tanggapan, tanggal_perubahan) VALUES (?, ?, ?, ?, NOW())")
                    ->execute([$id_laporan, (int)$_SESSION['admin_id'], $status_baru, $catatan]);
                $pdo->commit();

                logAktivitas($pdo, 'ubah_status', $cur['kode_laporan'] . ': ' . $status_saat_ini . ' -> ' . $status_baru);
                setFlash('success', 'Status laporan berhasil diperbarui menjadi "' . e($status_baru) . '".');
                header("Location: " . $self_url);
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Error updating report status in admin: " . $e->getMessage());
            $error_msg = "Terjadi gangguan sistem saat memperbarui status laporan.";
        }
    }
}

// ====================================================================
// DATA HALAMAN
// ====================================================================
$laporan = null;
try {
    $stmtDetail = $pdo->prepare("
        SELECT l.*, k.nama_kategori, x.kode_laporan AS kode_induk, x.id_laporan AS id_induk
        FROM laporan l
        JOIN kategori k ON l.id_kategori = k.id_kategori
        LEFT JOIN laporan x ON l.duplikat_dari = x.id_laporan
        WHERE l.id_laporan = :id
        LIMIT 1
    ");
    $stmtDetail->execute([':id' => $id_laporan]);
    $laporan = $stmtDetail->fetch();
    if (!$laporan) {
        setFlash('warning', 'Laporan tidak ditemukan.');
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Error fetching report detail: " . $e->getMessage());
    header("Location: index.php");
    exit;
}

$riwayat_list = [];
try {
    $stmtRiwayat = $pdo->prepare("
        SELECT r.*, a.nama AS nama_petugas, a.username AS user_petugas
        FROM riwayat_status r
        LEFT JOIN admin a ON r.id_admin = a.id_admin
        WHERE r.id_laporan = :id
        ORDER BY r.tanggal_perubahan DESC, r.id_riwayat DESC
    ");
    $stmtRiwayat->execute([':id' => $id_laporan]);
    $riwayat_list = $stmtRiwayat->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching riwayat: " . $e->getMessage());
}

// Laporan duplikat yang merujuk ke laporan ini
$anak_duplikat = [];
try {
    $st = $pdo->prepare("SELECT id_laporan, kode_laporan FROM laporan WHERE duplikat_dari = ? ORDER BY tanggal_laporan ASC LIMIT 20");
    $st->execute([$id_laporan]);
    $anak_duplikat = $st->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching duplikat anak: " . $e->getMessage());
}

// Deteksi laporan serupa (kategori sama, dalam radius)
$serupa = [];
try {
    $lat = (float)$laporan['latitude']; $lng = (float)$laporan['longitude'];
    $r = (int)RADIUS_DUPLIKAT_METER;
    $dLat = $r / 111320.0;
    $dLng = $r / (111320.0 * max(0.2, cos(deg2rad($lat))));
    $st = $pdo->prepare("
        SELECT l.id_laporan, l.kode_laporan, l.status, l.tanggal_laporan, l.alamat,
               (6371000 * ACOS(LEAST(1, COS(RADIANS(:lat1)) * COS(RADIANS(l.latitude)) * COS(RADIANS(l.longitude) - RADIANS(:lng))
                + SIN(RADIANS(:lat2)) * SIN(RADIANS(l.latitude))))) AS jarak
        FROM laporan l
        WHERE l.id_laporan <> :id AND l.id_kategori = :kat
          AND l.status IN ('Menunggu','Diproses','Selesai')
          AND l.latitude BETWEEN :la1 AND :la2 AND l.longitude BETWEEN :lo1 AND :lo2
        HAVING jarak <= :r
        ORDER BY jarak ASC LIMIT 5
    ");
    $st->execute([
        ':lat1' => $lat, ':lat2' => $lat, ':lng' => $lng, ':id' => $id_laporan, ':kat' => (int)$laporan['id_kategori'],
        ':la1' => $lat - $dLat, ':la2' => $lat + $dLat, ':lo1' => $lng - $dLng, ':lo2' => $lng + $dLng, ':r' => $r,
    ]);
    $serupa = $st->fetchAll();
} catch (PDOException $e) {
    error_log("Error deteksi serupa: " . $e->getMessage());
}

$foto_url = null;
if (!empty($laporan['foto'])) {
    $foto_name = basename($laporan['foto']);
    if (file_exists(__DIR__ . '/../assets/uploads/laporan/' . $foto_name)) {
        $foto_url = '../assets/uploads/laporan/' . rawurlencode($foto_name);
    } elseif (file_exists(__DIR__ . '/../uploads/laporan/' . $foto_name)) {
        $foto_url = '../uploads/laporan/' . rawurlencode($foto_name);
    }
}

$status_now   = $laporan['status'];
$is_final     = in_array($status_now, statusFinal(), true);
$pilihan      = transisiStatus($status_now);
$csrf_token   = generateCsrfToken();
$pilih_post   = isset($_POST['status']) ? $_POST['status'] : '';

$deskripsi_pilihan = [
    'Diproses' => ['Tandai Sedang Diproses', 'Laporan sudah diverifikasi dan mulai ditangani.'],
    'Selesai'  => ['Tandai Selesai Ditangani', 'Perbaikan telah rampung. Status ini bersifat final.'],
    'Ditolak'  => ['Tolak / Tidak Valid', 'Laporan tidak dapat ditindaklanjuti (palsu, di luar kewenangan, dsb.). Alasan wajib dan tampil ke pelapor.'],
    'Duplikat' => ['Tandai Duplikat', 'Laporan sama dengan laporan lain yang sudah ada. Wajib mengisi kode tiket laporan induk.'],
];

require_once __DIR__ . '/includes/header_admin.php';
?>

<div class="container" style="padding-top: 32px; padding-bottom: 48px;">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
        <div style="font-size: 13.5px; color: var(--text-muted);">
            <a href="index.php" style="color: var(--primary); text-decoration: none;">&larr; Dashboard</a>
            <span style="margin: 0 6px;">/</span>
            <span>Kelola Laporan #<strong><?= e($laporan['kode_laporan']); ?></strong></span>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= e(urlGoogleMaps($laporan['latitude'], $laporan['longitude'])); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-admin">&#128205; Google Maps</a>
            <a href="../cek-status.php?kode=<?= urlencode($laporan['kode_laporan']); ?>" class="btn btn-sm btn-outline-admin">Lihat Tampilan Publik</a>
        </div>
    </div>

    <?php if (!empty($error_msg)): ?>
        <div class="form-alert form-alert-danger" style="margin-bottom: 24px;"><?= e($error_msg); ?></div>
    <?php endif; ?>

    <?php if (!$bisa_kelola): ?>
        <div class="flash flash-info">Anda masuk sebagai <strong><?= e(labelRole(adminRole())); ?></strong>. Anda dapat melihat detail laporan, tetapi tidak dapat mengubah status atau penugasan.</div>
    <?php endif; ?>

    <div class="admin-detail-grid">
        <!-- Kolom Kiri -->
        <div>
            <div class="admin-panel-card">
                <div class="admin-panel-title">
                    <span>Informasi Pengaduan</span>
                    <span class="badge-status <?= e(getStatusBadgeClass($status_now)); ?>" style="font-size: 12px;">Status: <?= e($status_now); ?></span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div>
                        <div class="result-label">Kode Tiket</div>
                        <div style="font-family: monospace; font-size: 16px; font-weight: 800; color: var(--navy);"><?= e($laporan['kode_laporan']); ?></div>
                    </div>
                    <div>
                        <div class="result-label">Waktu Masuk</div>
                        <div style="font-size: 13.5px; color: var(--navy);"><?= e(formatTanggalIndonesia($laporan['tanggal_laporan'])); ?></div>
                    </div>
                </div>

                <div style="margin-bottom: 16px;">
                    <div class="result-label">Kategori Permasalahan</div>
                    <div style="font-size: 15px; font-weight: 700; color: var(--primary);"><?= e($laporan['nama_kategori']); ?></div>
                </div>

                <div style="margin-bottom: 16px;">
                    <div class="result-label">Lokasi Kejadian</div>
                    <div style="font-size: 14px; font-weight: 600; color: var(--navy);"><?= e($laporan['alamat']); ?>, Kec. <?= e($laporan['kecamatan']); ?></div>
                </div>

                <?php if (!empty($laporan['kode_induk'])): ?>
                    <div class="flash flash-warning" style="margin-bottom: 16px;">
                        Laporan ini duplikat dari
                        <a href="detail-laporan.php?id=<?= (int)$laporan['id_induk']; ?>" style="font-weight:800;"><?= e($laporan['kode_induk']); ?></a>.
                    </div>
                <?php endif; ?>
                <?php if (!empty($anak_duplikat)): ?>
                    <div class="flash flash-info" style="margin-bottom: 16px;">
                        <?= count($anak_duplikat); ?> laporan lain dinyatakan duplikat dari laporan ini:
                        <?php foreach ($anak_duplikat as $i => $ad): ?>
                            <a href="detail-laporan.php?id=<?= (int)$ad['id_laporan']; ?>" style="font-weight:700;"><?= e($ad['kode_laporan']); ?></a><?= $i < count($anak_duplikat) - 1 ? ', ' : ''; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div style="margin-bottom: 8px;">
                    <div class="result-label">Deskripsi Permasalahan Warga</div>
                    <div style="background: var(--bg-subtle); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 14px 16px; font-size: 13.5px; color: var(--navy); line-height: 1.6;"><?= nl2br(e($laporan['deskripsi'])); ?></div>
                </div>
            </div>

            <!-- Tindak lanjut -->
            <div class="admin-panel-card" style="border-top: 3px solid <?= $status_now === 'Selesai' ? '#16a34a' : ($is_final ? '#6b7280' : 'var(--primary)'); ?>;">
                <div class="admin-panel-title">
                    <span>Tindak Lanjut &amp; Pembaruan Status</span>
                    <span style="font-size: 12px; color: var(--text-muted); font-weight: normal;">Khusus Petugas</span>
                </div>

                <?php if ($is_final): ?>
                    <div class="locked-status-banner">
                        <div class="locked-status-icon"><?= $status_now === 'Selesai' ? '&#10003;' : '&#9632;'; ?></div>
                        <h4 class="locked-status-title">Laporan Berstatus <?= e($status_now); ?></h4>
                        <p class="locked-status-desc">
                            Status <strong><?= e($status_now); ?></strong> adalah status akhir. Perubahan status biasa tidak dapat dilakukan.
                        </p>
                        <div class="locked-status-meta">Riwayat seluruh penanganan tercatat pada jejak di bawah ini.</div>
                    </div>
                    <?php if (adminCan('buka_kembali')): ?>
                        <details style="margin-top: 16px;">
                            <summary style="cursor:pointer;font-size:13px;font-weight:700;color:var(--primary);">Buka kembali laporan (khusus Super Admin)</summary>
                            <form method="POST" action="<?= e($self_url); ?>" style="margin-top: 12px;">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf_token); ?>">
                                <input type="hidden" name="aksi" value="buka_kembali">
                                <div class="form-group">
                                    <label for="alasan" class="form-label">Alasan membuka kembali</label>
                                    <textarea name="alasan" id="alasan" class="form-control" style="min-height: 80px;" required minlength="10" placeholder="Contoh: Pelapor menyatakan perbaikan belum dilakukan dan foto terbaru dilampirkan..."></textarea>
                                    <span class="form-hint">Laporan akan kembali berstatus Diproses dan alasan tercatat pada riwayat publik.</span>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Buka kembali laporan ini?');">Buka Kembali</button>
                            </form>
                        </details>
                    <?php endif; ?>

                <?php elseif (!$bisa_kelola): ?>
                    <p style="font-size:13.5px;color:var(--text-muted);margin:0;">Peran Anda tidak memiliki izin mengubah laporan.</p>

                <?php else: ?>
                    <form action="<?= e($self_url); ?>" method="POST" id="formStatus">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf_token); ?>">
                        <input type="hidden" name="aksi" value="status">

                        <div class="status-choice" id="statusChoice">
                            <?php foreach ($pilihan as $idx => $opt): ?>
                                <label class="<?= ($pilih_post === $opt || ($pilih_post === '' && $idx === 0)) ? 'is-selected' : ''; ?>">
                                    <input type="radio" name="status" value="<?= e($opt); ?>" <?= ($pilih_post === $opt || ($pilih_post === '' && $idx === 0)) ? 'checked' : ''; ?>>
                                    <span>
                                        <span class="sc-title"><?= e($deskripsi_pilihan[$opt][0]); ?></span><br>
                                        <span class="sc-desc"><?= e($deskripsi_pilihan[$opt][1]); ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="field-conditional" id="fieldInduk">
                            <label for="kode_induk" class="form-label">Kode tiket laporan induk</label>
                            <input type="text" name="kode_induk" id="kode_induk" class="form-control" placeholder="MKS-YYYYMMDD-XXXX" maxlength="20" style="font-family: monospace; text-transform: uppercase;" value="<?= isset($_POST['kode_induk']) ? e($_POST['kode_induk']) : ''; ?>">
                            <span class="form-hint">Laporan asli yang sudah ada dan valid. Anda bisa memilih dari daftar "Laporan Serupa" di kanan.</span>
                        </div>

                        <div class="form-group" style="margin-bottom: 24px;">
                            <label for="tanggapan" class="form-label" id="labelTanggapan">Catatan / Tanggapan Resmi Petugas</label>
                            <textarea name="tanggapan" id="tanggapan" class="form-control" style="min-height: 90px;" maxlength="1800" placeholder="Contoh: Laporan telah diterima dan dijadwalkan penanganannya pada hari ini..."><?= isset($_POST['tanggapan']) ? e($_POST['tanggapan']) : ''; ?></textarea>
                            <span class="form-hint" id="hintTanggapan">Tanggapan ini dapat dibaca oleh masyarakat saat memantau status pengaduan.</span>
                        </div>

                        <button type="submit" class="btn btn-primary" style="padding: 12px 24px;" id="btnStatus" onclick="return konfirmasiStatus();">
                            <span>Simpan Perubahan Status &rarr;</span>
                        </button>
                    </form>

                <?php endif; ?>
            </div>

            <!-- Riwayat -->
            <div class="admin-panel-card">
                <div class="admin-panel-title">
                    <span>Jejak Riwayat Penanganan</span>
                    <span style="font-size: 12px; color: var(--text-muted); font-weight: normal;"><?= count($riwayat_list); ?> Catatan</span>
                </div>
                <?php if (!empty($riwayat_list)): ?>
                    <ul class="timeline-list">
                        <?php foreach ($riwayat_list as $rw): ?>
                            <li class="timeline-item <?= e(getStatusClass($rw['status'])); ?>">
                                <div class="timeline-dot"></div>
                                <div class="timeline-content">
                                    <div class="timeline-meta">
                                        <span class="badge-status <?= e(getStatusBadgeClass($rw['status'])); ?>" style="font-size: 11.5px;"><?= e($rw['status']); ?></span>
                                        <span class="timeline-time"><?= e(formatTanggalIndonesia($rw['tanggal_perubahan'])); ?></span>
                                    </div>
                                    <div class="timeline-note">
                                        <?php if (!empty($rw['tanggapan'])): ?>
                                            <?= nl2br(e($rw['tanggapan'])); ?>
                                        <?php else: ?>
                                            <em style="color: var(--text-light);">Tanpa catatan tambahan.</em>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 11.5px; color: var(--text-muted); margin-top: 6px;">
                                        Oleh: <strong><?= !empty($rw['nama_petugas']) ? e($rw['nama_petugas']) : 'Sistem Otomatis'; ?></strong>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p style="font-size: 13px; color: var(--text-muted);">Belum ada riwayat tercatat.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Kolom Kanan -->
        <div>
            <div class="admin-panel-card">
                <div class="admin-panel-title"><span>Foto Bukti Kerusakan</span></div>
                <?php if ($foto_url): ?>
                    <div style="border-radius: var(--radius-sm); overflow: hidden; border: 1px solid var(--border-color); background: var(--bg-subtle);">
                        <a href="<?= e($foto_url); ?>" target="_blank" rel="noopener" title="Klik untuk memperbesar">
                            <img src="<?= e($foto_url); ?>" alt="Bukti Foto" style="width: 100%; height: 220px; object-fit: cover; display: block;">
                        </a>
                        <div style="padding: 10px 14px; background: #ffffff; font-size: 12.5px; display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Foto bukti warga</span>
                            <a href="<?= e($foto_url); ?>" target="_blank" rel="noopener" style="color: var(--primary); font-weight: 600;">Lihat Penuh &nearr;</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="padding: 32px 16px; text-align: center; background: var(--bg-subtle); border: 1px dashed var(--border-color); border-radius: var(--radius-sm); color: var(--text-muted); font-size: 13px;">Tidak ada foto yang dilampirkan pada laporan ini.</div>
                <?php endif; ?>
            </div>

            <div class="admin-panel-card">
                <div class="admin-panel-title"><span>Laporan Serupa di Sekitar</span><span style="font-size:12px;color:var(--text-muted);font-weight:normal;">&le; <?= (int)RADIUS_DUPLIKAT_METER; ?> m, kategori sama</span></div>
                <?php if (!empty($serupa)): ?>
                    <ul class="similar-list">
                        <?php foreach ($serupa as $sp): ?>
                            <li class="similar-item">
                                <div class="si-top">
                                    <a class="si-kode" href="detail-laporan.php?id=<?= (int)$sp['id_laporan']; ?>"><?= e($sp['kode_laporan']); ?></a>
                                    <span class="si-jarak"><?= (int)round($sp['jarak']); ?> m</span>
                                </div>
                                <div style="margin-top:4px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                    <span class="badge-status <?= e(getStatusBadgeClass($sp['status'])); ?>" style="font-size:11px;"><?= e($sp['status']); ?></span>
                                    <span style="font-size:12px;color:var(--text-muted);"><?= e(formatTanggalIndonesia($sp['tanggal_laporan'])); ?></span>
                                </div>
                                <div style="font-size:12px;color:var(--text-muted);margin-top:4px;"><?= e(mb_strimwidth($sp['alamat'], 0, 70, '...')); ?></div>
                                <?php if ($bisa_kelola && $status_now === 'Menunggu'): ?>
                                    <div class="si-aksi no-print">
                                        <button type="button" class="btn-ghost-sm" data-induk="<?= e($sp['kode_laporan']); ?>" onclick="pilihDuplikat(this)">Tandai laporan ini duplikat dari <?= e($sp['kode_laporan']); ?></button>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p style="font-size:13px;color:var(--text-muted);margin:0;">Tidak ditemukan laporan lain dengan kategori sama dalam radius <?= (int)RADIUS_DUPLIKAT_METER; ?> meter.</p>
                <?php endif; ?>
            </div>

            <div class="admin-panel-card">
                <div class="admin-panel-title"><span>Titik Lokasi Geografis</span></div>
                <div style="font-family: monospace; font-size: 12px; color: var(--navy); margin-bottom: 10px;">
                    Koordinat: <?= (float)$laporan['latitude']; ?>, <?= (float)$laporan['longitude']; ?>
                </div>
                <div style="height: 260px; border-radius: var(--radius-sm); overflow: hidden; border: 1px solid var(--border-color);" id="adminMiniMap"></div>
            </div>
        </div>
    </div>
</div>

<script>
function pilihDuplikat(btn) {
    var radio = document.querySelector('input[name="status"][value="Duplikat"]');
    var induk = document.getElementById('kode_induk');
    if (!radio || !induk) return;
    radio.checked = true;
    radio.dispatchEvent(new Event('change', { bubbles: true }));
    induk.value = btn.getAttribute('data-induk');
    document.getElementById('formStatus').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function konfirmasiStatus() {
    var r = document.querySelector('input[name="status"]:checked');
    if (!r) { alert('Pilih status terlebih dahulu.'); return false; }
    if (r.value === 'Selesai') return confirm('Tandai laporan sebagai Selesai? Status ini bersifat final.');
    if (r.value === 'Ditolak') return confirm('Tolak laporan ini? Alasan akan tampil kepada pelapor dan status bersifat final.');
    if (r.value === 'Duplikat') return confirm('Tandai laporan ini sebagai duplikat? Status ini bersifat final.');
    return true;
}

document.addEventListener('DOMContentLoaded', function () {
    // Pilihan status: tampilkan kolom kondisional
    var radios = document.querySelectorAll('input[name="status"]');
    var fieldInduk = document.getElementById('fieldInduk');
    var labelT = document.getElementById('labelTanggapan');
    var hintT = document.getElementById('hintTanggapan');
    function segarkan() {
        var terpilih = document.querySelector('input[name="status"]:checked');
        document.querySelectorAll('.status-choice label').forEach(function (l) {
            var inp = l.querySelector('input');
            l.classList.toggle('is-selected', inp && inp.checked);
        });
        if (!terpilih || !fieldInduk) return;
        fieldInduk.classList.toggle('is-visible', terpilih.value === 'Duplikat');
        if (terpilih.value === 'Ditolak') {
            labelT.textContent = 'Alasan Penolakan (wajib)';
            hintT.textContent = 'Alasan ini tampil kepada pelapor di halaman cek status. Minimal 10 karakter.';
        } else if (terpilih.value === 'Duplikat') {
            labelT.textContent = 'Catatan Tambahan (opsional)';
            hintT.textContent = 'Keterangan kode laporan induk ditambahkan otomatis.';
        } else {
            labelT.textContent = 'Catatan / Tanggapan Resmi Petugas';
            hintT.textContent = 'Tanggapan ini dapat dibaca oleh masyarakat saat memantau status pengaduan.';
        }
    }
    radios.forEach(function (r) { r.addEventListener('change', segarkan); });
    segarkan();

    // Peta mini
    const lat = <?= (float)$laporan['latitude']; ?>;
    const lng = <?= (float)$laporan['longitude']; ?>;
    if (document.getElementById('adminMiniMap') && typeof L !== 'undefined') {
        const miniMap = L.map('adminMiniMap', { center: [lat, lng], zoom: 16, scrollWheelZoom: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(miniMap);
        const pinIcon = L.divIcon({
            className: 'custom-pin-container',
            html: '<div class="custom-pin <?= e(getStatusClass($status_now)); ?>"><div class="custom-pin-inner">&#8226;</div></div>',
            iconSize: [32, 32],
            iconAnchor: [16, 32]
        });
        const popup = document.createElement('div');
        const b = document.createElement('b'); b.textContent = <?= json_encode($laporan['nama_kategori'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
        popup.appendChild(b); popup.appendChild(document.createElement('br'));
        popup.appendChild(document.createTextNode(<?= json_encode($laporan['alamat'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>));
        L.marker([lat, lng], { icon: pinIcon }).addTo(miniMap).bindPopup(popup).openPopup();
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer_admin.php'; ?>
