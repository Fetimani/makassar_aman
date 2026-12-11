<?php
// admin/peta.php - Peta ringkasan seluruh laporan untuk petugas
$page_title = "Peta Laporan - MAKASSAR AMAN Admin";
$admin_nav  = 'peta';
$enable_leaflet = true;

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_filters.php';

requireAdminLogin();

$f = adminFilterDariRequest($_GET);
$mode = isset($_GET['status']) ? trim($_GET['status']) : 'aktif';
if (!in_array($mode, array_merge(['aktif', 'semua'], statusSemua()), true)) $mode = 'aktif';
// Peta tidak memakai filter tanggal/teks/terlambat
$f['q'] = ''; $f['dari'] = ''; $f['sampai'] = ''; $f['terlambat'] = '';
$f['status'] = in_array($mode, statusSemua(), true) ? $mode : '';

$params = [];
$where = adminBangunWhere($f, $params);
if ($mode === 'aktif') $where .= " AND l.status IN ('Menunggu','Diproses')";
$where .= " AND l.latitude IS NOT NULL AND l.longitude IS NOT NULL";

$MAKS = 2000;
$titik = [];
$total = 0;
try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM laporan l" . $where);
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $st = $pdo->prepare("SELECT l.id_laporan, l.kode_laporan, l.alamat, l.kecamatan, l.latitude, l.longitude, l.status, l.tanggal_laporan, k.nama_kategori
        FROM laporan l JOIN kategori k ON l.id_kategori = k.id_kategori"
        . $where . " ORDER BY l.tanggal_laporan DESC LIMIT " . (int)$MAKS);
    $st->execute($params);
    foreach ($st->fetchAll() as $r) {
        $titik[] = [
            'id' => (int)$r['id_laporan'], 'kode' => $r['kode_laporan'], 'lat' => (float)$r['latitude'], 'lng' => (float)$r['longitude'],
            'status' => $r['status'], 'kelas' => getStatusClass($r['status']), 'kategori' => $r['nama_kategori'],
            'alamat' => $r['alamat'], 'kecamatan' => $r['kecamatan'],
            'tanggal' => formatTanggalIndonesia($r['tanggal_laporan']),
        ];
    }
} catch (PDOException $e) {
    error_log("Peta admin: " . $e->getMessage());
}

$kategori_list = ambilKategoriAdmin($pdo);

require_once __DIR__ . '/includes/header_admin.php';
?>
<div class="container" style="padding-top: 32px; padding-bottom: 48px;">
    <h1 style="font-size: 24px; font-weight: 800; color: var(--navy); margin-bottom: 4px;">Peta Laporan</h1>
    <p style="font-size: 13.5px; color: var(--text-muted); margin: 0 0 18px;">Sebaran seluruh laporan untuk keperluan perencanaan penanganan. Klik penanda untuk membuka detail.</p>

    <div class="admin-toolbar-card no-print">
        <form action="peta.php" method="GET" class="admin-filter-form">
            <div class="admin-filter-grid">
                <div>
                    <label class="mini" for="ms">Tampilkan</label>
                    <select id="ms" name="status" class="form-control" style="height: 40px; font-size: 13.5px;">
                        <option value="aktif" <?= $mode === 'aktif' ? 'selected' : ''; ?>>Aktif (Menunggu &amp; Diproses)</option>
                        <option value="semua" <?= $mode === 'semua' ? 'selected' : ''; ?>>Semua status</option>
                        <?php foreach (statusSemua() as $s): ?>
                            <option value="<?= e($s); ?>" <?= $mode === $s ? 'selected' : ''; ?>>Hanya <?= e($s); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mini" for="mk">Kategori</label>
                    <select id="mk" name="kategori" class="form-control" style="height: 40px; font-size: 13.5px;">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($kategori_list as $kat): ?>
                            <option value="<?= (int)$kat['id_kategori']; ?>" <?= $f['kategori'] === (int)$kat['id_kategori'] ? 'selected' : ''; ?>><?= e($kat['nama_kategori']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mini" for="mkec">Kecamatan</label>
                    <select id="mkec" name="kecamatan" class="form-control" style="height: 40px; font-size: 13.5px;">
                        <option value="">Semua Kecamatan</option>
                        <?php foreach (kecamatanMakassar() as $kec): ?>
                            <option value="<?= e($kec); ?>" <?= $f['kecamatan'] === $kec ? 'selected' : ''; ?>><?= e($kec); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="admin-filter-actions">
                <button type="submit" class="btn btn-primary btn-sm" style="height: 40px; padding: 0 18px;">Terapkan</button>
                <a href="peta.php" class="btn btn-outline-admin btn-sm" style="height: 40px; display: inline-flex; align-items: center;">Reset</a>
                <span style="font-size:12.5px;color:var(--text-muted);"><?= count($titik); ?> titik ditampilkan<?= $total > $MAKS ? ' (dari ' . $total . ', dibatasi ' . $MAKS . ' terbaru)' : ''; ?></span>
            </div>
        </form>
    </div>

    <div id="adminMap"></div>
    <div class="map-legend">
        <span><i style="background: var(--status-menunggu);"></i>Menunggu</span>
        <span><i style="background: var(--status-proses);"></i>Diproses</span>
        <span><i style="background: var(--status-selesai);"></i>Selesai</span>
        <span><i style="background: var(--status-ditolak);"></i>Ditolak</span>
        <span><i style="background: var(--status-duplikat);"></i>Duplikat</span>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof L === 'undefined') return;
    var data = <?= json_encode($titik, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    var map = L.map('adminMap', { center: [-5.1477, 119.4327], zoom: 12 });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);

    function baris(teks, tebal) {
        var d = document.createElement('div');
        if (tebal) { var b = document.createElement('b'); b.textContent = teks; d.appendChild(b); } else { d.textContent = teks; }
        return d;
    }
    var batas = [];
    data.forEach(function (t) {
        var ikon = L.divIcon({
            className: 'custom-pin-container',
            html: '<div class="custom-pin ' + t.kelas + '"><div class="custom-pin-inner">&#8226;</div></div>',
            iconSize: [32, 32], iconAnchor: [16, 32]
        });
        var pop = document.createElement('div');
        pop.appendChild(baris(t.kategori, true));
        pop.appendChild(baris(t.kode + ' \u2022 ' + t.status));
        pop.appendChild(baris('Kec. ' + t.kecamatan + ' \u2014 ' + t.alamat));
        pop.appendChild(baris(t.tanggal));
        var a = document.createElement('a');
        a.href = 'detail-laporan.php?id=' + encodeURIComponent(t.id);
        a.textContent = 'Buka detail \u2192';
        a.style.fontWeight = '700';
        pop.appendChild(a);
        L.marker([t.lat, t.lng], { icon: ikon }).addTo(map).bindPopup(pop);
        batas.push([t.lat, t.lng]);
    });
    if (batas.length) map.fitBounds(batas, { padding: [30, 30], maxZoom: 15 });
});
</script>
<?php require_once __DIR__ . '/includes/footer_admin.php'; ?>
