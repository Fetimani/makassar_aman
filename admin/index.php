<?php
// admin/index.php - Dashboard Manajemen Laporan Administrator MAKASSAR AMAN
$page_title = "Dashboard Pengaduan - MAKASSAR AMAN Admin";
$admin_nav  = 'dashboard';
$enable_chartjs = true;

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_filters.php';

requireAdminLogin();

$f = adminFilterDariRequest($_GET);
$per_opsi = [20, 50, 100];
$per  = (isset($_GET['per']) && in_array((int)$_GET['per'], $per_opsi, true)) ? (int)$_GET['per'] : PER_HALAMAN_DEFAULT;
$hal  = (isset($_GET['hal']) && ctype_digit((string)$_GET['hal']) && (int)$_GET['hal'] > 0) ? (int)$_GET['hal'] : 1;

$url_params = adminFilterUntukUrl($f);
if ($per !== PER_HALAMAN_DEFAULT) $url_params['per'] = $per;

$kategori_list = ambilKategoriAdmin($pdo);


// ====================================================================
// METRIK
// ====================================================================
$m = ['total'=>0,'Menunggu'=>0,'Diproses'=>0,'Selesai'=>0,'Ditolak'=>0,'Duplikat'=>0];
$rata_jam = null;
try {
    $row = $pdo->query("SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status='Menunggu'),0) AS menunggu,
        COALESCE(SUM(status='Diproses'),0) AS proses,
        COALESCE(SUM(status='Selesai'),0) AS selesai,
        COALESCE(SUM(status='Ditolak'),0) AS ditolak,
        COALESCE(SUM(status='Duplikat'),0) AS duplikat
        FROM laporan")->fetch();
    if ($row) {
        $m['total'] = (int)$row['total']; $m['Menunggu'] = (int)$row['menunggu']; $m['Diproses'] = (int)$row['proses'];
        $m['Selesai'] = (int)$row['selesai']; $m['Ditolak'] = (int)$row['ditolak']; $m['Duplikat'] = (int)$row['duplikat'];
    }
    $rata_jam = $pdo->query("SELECT AVG(TIMESTAMPDIFF(HOUR, l.tanggal_laporan, r.t))
        FROM laporan l
        JOIN (SELECT id_laporan, MIN(tanggal_perubahan) AS t FROM riwayat_status WHERE status = 'Selesai' GROUP BY id_laporan) r
          ON r.id_laporan = l.id_laporan
        WHERE l.status = 'Selesai'")->fetchColumn();
    if ($rata_jam === false) $rata_jam = null;
} catch (PDOException $e) {
    error_log("Error in admin index metrics: " . $e->getMessage());
}

// ====================================================================
// DATA GRAFIK (hanya laporan valid: bukan Ditolak/Duplikat)
// ====================================================================
$ch_kec = ['labels' => [], 'data' => []];
$ch_kat = ['labels' => [], 'data' => []];
$ch_tren = ['labels' => [], 'data' => []];
try {
    $st = $pdo->query("SELECT kecamatan, COUNT(*) AS jml FROM laporan WHERE " . sqlStatusPublik() . " AND kecamatan <> '' GROUP BY kecamatan ORDER BY jml DESC, kecamatan ASC LIMIT 10");
    foreach ($st->fetchAll() as $r) { $ch_kec['labels'][] = $r['kecamatan']; $ch_kec['data'][] = (int)$r['jml']; }

    $st = $pdo->query("SELECT k.nama_kategori, COUNT(l.id_laporan) AS jml FROM kategori k LEFT JOIN laporan l ON l.id_kategori = k.id_kategori AND " . sqlStatusPublik('l') . " GROUP BY k.id_kategori, k.nama_kategori ORDER BY k.id_kategori");
    foreach ($st->fetchAll() as $r) { $ch_kat['labels'][] = $r['nama_kategori']; $ch_kat['data'][] = (int)$r['jml']; }

    $bln = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
    $tren = [];
    for ($i = 5; $i >= 0; $i--) {
        $dt = new DateTime("first day of -$i month");
        $tren[$dt->format('Y-m')] = ['label' => $bln[$dt->format('m')] . ' ' . $dt->format('y'), 'n' => 0];
    }
    $st = $pdo->query("SELECT DATE_FORMAT(tanggal_laporan, '%Y-%m') AS p, COUNT(*) AS jml FROM laporan WHERE " . sqlStatusPublik() . " AND tanggal_laporan >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY p");
    foreach ($st->fetchAll() as $r) { if (isset($tren[$r['p']])) $tren[$r['p']]['n'] = (int)$r['jml']; }
    foreach ($tren as $t) { $ch_tren['labels'][] = $t['label']; $ch_tren['data'][] = $t['n']; }
} catch (PDOException $e) {
    error_log("Error in admin charts: " . $e->getMessage());
}

// ====================================================================
// DAFTAR LAPORAN (dengan filter, urutan, paginasi)
// ====================================================================
$params = [];
$where  = adminBangunWhere($f, $params);

$total_hasil = 0;
try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM laporan l" . $where);
    $st->execute($params);
    $total_hasil = (int)$st->fetchColumn();
} catch (PDOException $e) {
    error_log("Error counting admin laporan: " . $e->getMessage());
}
$total_hal = max(1, (int)ceil($total_hasil / $per));
if ($hal > $total_hal) $hal = $total_hal;
$offset = ($hal - 1) * $per;

$laporan_list = [];
try {
    $arah = ($f['urut'] === 'terlama') ? 'ASC' : 'DESC';
    $sql = "SELECT l.id_laporan, l.kode_laporan, l.alamat, l.kecamatan, l.latitude, l.longitude, l.status, l.tanggal_laporan,
                   k.nama_kategori
            FROM laporan l
            JOIN kategori k ON l.id_kategori = k.id_kategori"
         . $where . " ORDER BY l.tanggal_laporan {$arah}, l.id_laporan {$arah} LIMIT " . (int)$per . " OFFSET " . (int)$offset;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $laporan_list = $st->fetchAll();
} catch (PDOException $e) {
    error_log("Error querying admin laporan: " . $e->getMessage());
}

$is_filtered = !empty(adminFilterUntukUrl($f));
$csrf_token  = generateCsrfToken();
$bisa_kelola = adminCan('kelola_laporan');

function urlDashboard(array $base, array $tambah = []) {
    $p = array_merge($base, $tambah);
    return 'index.php' . (!empty($p) ? '?' . http_build_query($p) : '');
}
$ekspor_url = 'export.php' . (!empty($url_params) ? '?' . http_build_query($url_params) : '');

require_once __DIR__ . '/includes/header_admin.php';
?>

<div class="container" style="padding-top: 32px; padding-bottom: 48px;">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
        <div>
            <h1 style="font-size: 24px; font-weight: 800; color: var(--navy); margin-bottom: 4px;">Dashboard Manajemen Pengaduan</h1>
            <p style="font-size: 13.5px; color: var(--text-muted); margin: 0;">
                Kelola status penanganan pengaduan infrastruktur Kota Makassar dan berikan tanggapan resmi dinas terkait.
            </p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;" class="no-print">
            <a href="<?= e($ekspor_url); ?>" class="btn btn-sm btn-outline-admin">&#11015; Ekspor CSV</a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-admin">&#128424; Cetak Rekap</button>
            <?php if ($bisa_kelola): ?>
                <a href="../buat-laporan.php" class="btn btn-sm btn-outline-primary">+ Input Pengaduan Baru</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- KPI utama -->
    <div class="stats-grid" style="margin-bottom: 28px;">
        <a class="stat-card total stat-link" href="index.php">
            <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg></div>
            <div class="stat-info"><span class="stat-label">Total Pengaduan</span><span class="stat-number"><?= $m['total']; ?></span></div>
        </a>
        <a class="stat-card menunggu stat-link" href="<?= e(urlDashboard([], ['status' => 'Menunggu'])); ?>">
            <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></div>
            <div class="stat-info"><span class="stat-label">Perlu Verifikasi</span><span class="stat-number"><?= $m['Menunggu']; ?></span></div>
        </a>
        <a class="stat-card proses stat-link" href="<?= e(urlDashboard([], ['status' => 'Diproses'])); ?>">
            <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline></svg></div>
            <div class="stat-info"><span class="stat-label">Sedang Ditangani</span><span class="stat-number"><?= $m['Diproses']; ?></span></div>
        </a>
        <a class="stat-card selesai stat-link" href="<?= e(urlDashboard([], ['status' => 'Selesai'])); ?>">
            <div class="stat-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></div>
            <div class="stat-info"><span class="stat-label">Telah Selesai</span><span class="stat-number"><?= $m['Selesai']; ?></span></div>
        </a>
    </div>

    <!-- KPI sekunder -->
    <div class="stats-grid stats-grid-sekunder stats-grid-tiga" style="margin-bottom: 28px;">
        <a class="stat-card durasi stat-link" href="index.php">
            <div class="stat-icon">&#9201;</div>
            <div class="stat-info"><span class="stat-label">Rata-rata Waktu Penyelesaian</span><span class="stat-number stat-number-kecil"><?= e(formatDurasi($rata_jam)); ?></span></div>
        </a>
        <a class="stat-card ditolak stat-link" href="<?= e(urlDashboard([], ['status' => 'Ditolak'])); ?>">
            <div class="stat-icon">&times;</div>
            <div class="stat-info"><span class="stat-label">Ditolak / Tidak Valid</span><span class="stat-number"><?= $m['Ditolak']; ?></span></div>
        </a>
        <a class="stat-card duplikat stat-link" href="<?= e(urlDashboard([], ['status' => 'Duplikat'])); ?>">
            <div class="stat-icon">&#9783;</div>
            <div class="stat-info"><span class="stat-label">Laporan Duplikat</span><span class="stat-number"><?= $m['Duplikat']; ?></span></div>
        </a>
    </div>

    <!-- Grafik -->
    <div class="admin-chart-grid no-print">
        <div class="admin-chart-card"><h3>10 Kecamatan dengan Laporan Terbanyak</h3><div class="admin-chart-box"><canvas id="chKec"></canvas></div></div>
        <div class="admin-chart-card"><h3>Laporan per Kategori</h3><div class="admin-chart-box"><canvas id="chKat"></canvas></div></div>
        <div class="admin-chart-card"><h3>Tren 6 Bulan Terakhir</h3><div class="admin-chart-box"><canvas id="chTren"></canvas></div></div>
    </div>

    <!-- Tabel -->
    <div class="admin-table-card">
        <div style="padding: 16px 20px; background-color: #ffffff; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
            <div style="font-weight: 700; font-size: 14.5px; color: var(--navy);">Daftar Pengaduan</div>
            <div style="font-size: 12.5px; color: var(--text-muted);">
                <?php if ($total_hasil > 0): ?>
                    Menampilkan <strong><?= $offset + 1; ?>&ndash;<?= $offset + count($laporan_list); ?></strong> dari <strong><?= $total_hasil; ?></strong> laporan
                <?php else: ?>
                    <strong>0</strong> laporan
                <?php endif; ?>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th style="width: 40px;">No</th>
                        <th>Kode Tiket</th>
                        <th>Waktu Masuk</th>
                        <th>Kategori</th>
                        <th>Lokasi Permasalahan</th>
                        <th>Status</th>
                        <th style="text-align: right;" class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($laporan_list)): ?>
                    <?php $no = $offset + 1; foreach ($laporan_list as $row):  ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <strong style="font-family: monospace; font-size: 13.5px; color: var(--navy);"><?= e($row['kode_laporan']); ?></strong>
                            </td>
                            <td style="font-size: 12.5px; color: var(--text-muted); white-space: nowrap;"><?= e(formatTanggalIndonesia($row['tanggal_laporan'])); ?></td>
                            <td>
                                <span style="font-size: 12px; font-weight: 600; color: var(--primary); background: var(--primary-light); padding: 3px 8px; border-radius: var(--radius-full); white-space: nowrap;"><?= e($row['nama_kategori']); ?></span>
                            </td>
                            <td>
                                <strong>Kec. <?= e($row['kecamatan']); ?></strong><br>
                                <span style="font-size: 12px; color: var(--text-muted);"><?= e(mb_strimwidth($row['alamat'], 0, 45, '...')); ?></span><br>
                                <a class="link-peta" href="<?= e(urlGoogleMaps($row['latitude'], $row['longitude'])); ?>" target="_blank" rel="noopener noreferrer">&#128205; Buka di Google Maps</a>
                            </td>
                            <td><span class="badge-status <?= e(getStatusBadgeClass($row['status'])); ?>" style="font-size: 12px;"><?= e($row['status']); ?></span></td>
                            <td style="text-align: right; white-space: nowrap;" class="no-print">
                                <a href="detail-laporan.php?id=<?= (int)$row['id_laporan']; ?>" class="btn btn-sm btn-primary"><span><?= $bisa_kelola ? 'Kelola' : 'Lihat'; ?> &rarr;</span></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 48px 20px; color: var(--text-muted);">
                            <?= $is_filtered ? 'Tidak ada laporan yang sesuai dengan filter.' : 'Belum ada pengaduan infrastruktur yang masuk ke dalam sistem.'; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_hal > 1): ?>
        <div class="pagination no-print">
            <span style="color: var(--text-muted);">Halaman <strong><?= $hal; ?></strong> dari <?= $total_hal; ?></span>
            <div class="pagination-links">
                <?php if ($hal > 1): ?><a href="<?= e(urlDashboard($url_params, ['hal' => $hal - 1])); ?>">&laquo; Sebelumnya</a><?php else: ?><span class="is-disabled">&laquo; Sebelumnya</span><?php endif; ?>
                <?php
                $awal = max(1, $hal - 2); $akhir = min($total_hal, $hal + 2);
                if ($awal > 1) { echo '<a href="' . e(urlDashboard($url_params, ['hal' => 1])) . '">1</a>'; if ($awal > 2) echo '<span class="is-disabled">&hellip;</span>'; }
                for ($i = $awal; $i <= $akhir; $i++) {
                    echo $i === $hal ? '<span class="is-current">' . $i . '</span>' : '<a href="' . e(urlDashboard($url_params, ['hal' => $i])) . '">' . $i . '</a>';
                }
                if ($akhir < $total_hal) { if ($akhir < $total_hal - 1) echo '<span class="is-disabled">&hellip;</span>'; echo '<a href="' . e(urlDashboard($url_params, ['hal' => $total_hal])) . '">' . $total_hal . '</a>'; }
                ?>
                <?php if ($hal < $total_hal): ?><a href="<?= e(urlDashboard($url_params, ['hal' => $hal + 1])); ?>">Berikutnya &raquo;</a><?php else: ?><span class="is-disabled">Berikutnya &raquo;</span><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ---- Grafik ----
    if (typeof Chart === 'undefined') return;
    var warna = ['#0284c7', '#059669', '#d97706', '#7c3aed', '#dc2626', '#0891b2', '#65a30d', '#db2777'];
    var dKec = <?= json_encode($ch_kec, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
    var dKat = <?= json_encode($ch_kat, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
    var dTren = <?= json_encode($ch_tren, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;

    var opsiDasar = { responsive: true, maintainAspectRatio: false };
    if (dKec.data.length) {
        new Chart(document.getElementById('chKec'), {
            type: 'bar',
            data: { labels: dKec.labels, datasets: [{ label: 'Laporan', data: dKec.data, backgroundColor: '#0284c7', borderRadius: 4 }] },
            options: Object.assign({}, opsiDasar, { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } })
        });
    }
    if (dKat.data.length) {
        new Chart(document.getElementById('chKat'), {
            type: 'doughnut',
            data: { labels: dKat.labels, datasets: [{ data: dKat.data, backgroundColor: warna, borderWidth: 1 }] },
            options: Object.assign({}, opsiDasar, { plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } })
        });
    }
    new Chart(document.getElementById('chTren'), {
        type: 'line',
        data: { labels: dTren.labels, datasets: [{ label: 'Laporan masuk', data: dTren.data, borderColor: '#059669', backgroundColor: 'rgba(5,150,105,.12)', fill: true, tension: .3, pointRadius: 3 }] },
        options: Object.assign({}, opsiDasar, { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } })
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer_admin.php'; ?>
