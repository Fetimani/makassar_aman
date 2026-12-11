<?php
// admin/log.php - Log Aktivitas Admin (khusus Super Admin)
$page_title = "Log Aktivitas - MAKASSAR AMAN Admin";
$admin_nav  = 'log';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
requireIzin('log');

$aksi_f = isset($_GET['aksi']) ? trim($_GET['aksi']) : '';
$q      = isset($_GET['q']) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$hal    = (isset($_GET['hal']) && ctype_digit((string)$_GET['hal']) && (int)$_GET['hal'] > 0) ? (int)$_GET['hal'] : 1;
$per    = 50;

$daftar_aksi = [];
try {
    $daftar_aksi = $pdo->query("SELECT DISTINCT aksi FROM log_aktivitas ORDER BY aksi")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) { error_log("Log aksi: " . $e->getMessage()); }
if ($aksi_f !== '' && !in_array($aksi_f, $daftar_aksi, true)) $aksi_f = '';

$where = " WHERE 1=1"; $params = [];
if ($aksi_f !== '') { $where .= " AND aksi = :aksi"; $params[':aksi'] = $aksi_f; }
if ($q !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $where .= " AND (detail LIKE :q1 OR username LIKE :q2 OR ip LIKE :q3)";
    $params[':q1'] = $params[':q2'] = $params[':q3'] = $like;
}

$total = 0; $baris = [];
try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM log_aktivitas" . $where);
    $st->execute($params);
    $total = (int)$st->fetchColumn();
    $total_hal = max(1, (int)ceil($total / $per));
    if ($hal > $total_hal) $hal = $total_hal;
    $st = $pdo->prepare("SELECT created_at, username, aksi, detail, ip FROM log_aktivitas" . $where . " ORDER BY id_log DESC LIMIT " . $per . " OFFSET " . (($hal - 1) * $per));
    $st->execute($params);
    $baris = $st->fetchAll();
} catch (PDOException $e) {
    error_log("Log list: " . $e->getMessage());
    $total_hal = 1;
}
$base = array_filter(['aksi' => $aksi_f, 'q' => $q]);

require_once __DIR__ . '/includes/header_admin.php';
?>
<div class="container" style="padding-top: 32px; padding-bottom: 48px;">
    <h1 style="font-size: 24px; font-weight: 800; color: var(--navy); margin-bottom: 4px;">Log Aktivitas</h1>
    <p style="font-size: 13.5px; color: var(--text-muted); margin: 0 0 20px;">Jejak audit tindakan petugas. Data lebih dari 12 bulan dibersihkan otomatis.</p>

    <div class="admin-toolbar-card">
        <form method="GET" action="log.php" class="admin-filter-form">
            <div class="admin-filter-grid">
                <div>
                    <label class="mini" for="la">Jenis aksi</label>
                    <select id="la" name="aksi" class="form-control" style="height: 40px; font-size: 13.5px;">
                        <option value="">Semua aksi</option>
                        <?php foreach ($daftar_aksi as $a): ?><option value="<?= e($a); ?>" <?= $aksi_f === $a ? 'selected' : ''; ?>><?= e($a); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div style="grid-column: span 2;">
                    <label class="mini" for="lq">Cari (detail, username, IP)</label>
                    <input type="text" id="lq" name="q" class="form-control" style="height: 40px; font-size: 13.5px;" value="<?= e($q); ?>">
                </div>
            </div>
            <div class="admin-filter-actions">
                <button type="submit" class="btn btn-primary btn-sm" style="height: 40px; padding: 0 18px;">Terapkan</button>
                <?php if ($aksi_f !== '' || $q !== ''): ?><a href="log.php" class="btn btn-outline-admin btn-sm" style="height:40px;display:inline-flex;align-items:center;">Reset</a><?php endif; ?>
                <span style="font-size:12.5px;color:var(--text-muted);"><?= $total; ?> catatan</span>
            </div>
        </form>
    </div>

    <div class="admin-table-card">
        <div style="overflow-x: auto;">
            <table class="admin-data-table">
                <thead><tr><th>Waktu</th><th>Petugas</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($baris as $r): ?>
                    <tr>
                        <td style="white-space:nowrap;font-size:12.5px;color:var(--text-muted);"><?= e(formatTanggalIndonesia($r['created_at'])); ?></td>
                        <td><?= e($r['username'] !== null && $r['username'] !== '' ? $r['username'] : '-'); ?></td>
                        <td><span class="dinas-chip"><?= e($r['aksi']); ?></span></td>
                        <td style="font-size:13px;max-width:420px;word-break:break-word;"><?= e($r['detail']); ?></td>
                        <td style="font-family:monospace;font-size:12px;"><?= e($r['ip']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($baris)): ?>
                    <tr><td colspan="5" style="text-align:center;padding:40px;color:var(--text-muted);">Belum ada catatan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_hal > 1): ?>
            <div class="pagination">
                <span style="color:var(--text-muted);">Halaman <strong><?= $hal; ?></strong> dari <?= $total_hal; ?></span>
                <div class="pagination-links">
                    <?php if ($hal > 1): ?><a href="log.php?<?= e(http_build_query($base + ['hal' => $hal - 1])); ?>">&laquo; Sebelumnya</a><?php endif; ?>
                    <?php if ($hal < $total_hal): ?><a href="log.php?<?= e(http_build_query($base + ['hal' => $hal + 1])); ?>">Berikutnya &raquo;</a><?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer_admin.php'; ?>
