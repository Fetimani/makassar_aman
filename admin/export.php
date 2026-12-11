<?php
// admin/export.php - Ekspor laporan ke CSV (mengikuti filter dashboard)
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_filters.php';

requireAdminLogin();
requireIzin('ekspor');

$f = adminFilterDariRequest($_GET);
$params = [];
$where = adminBangunWhere($f, $params);
$arah = ($f['urut'] === 'terlama') ? 'ASC' : 'DESC';

/** Netralkan sel yang diawali karakter rumus agar aman dibuka di Excel/Sheets */
function csvAman($v) {
    $v = (string)$v;
    $v = str_replace(["\r\n", "\r", "\n"], ' ', $v);
    if ($v !== '' && strpos("=+-@\t", $v[0]) !== false) {
        $v = "'" . $v;
    }
    return $v;
}

try {
    $sql = "SELECT l.kode_laporan, l.tanggal_laporan, k.nama_kategori, l.kecamatan, l.alamat, l.latitude, l.longitude,
                   l.deskripsi, l.status, TIMESTAMPDIFF(DAY, l.tanggal_laporan, NOW()) AS umur_hari,
                   x.kode_laporan AS kode_induk
            FROM laporan l
            JOIN kategori k ON l.id_kategori = k.id_kategori
            LEFT JOIN laporan x ON l.duplikat_dari = x.id_laporan"
         . $where . " ORDER BY l.tanggal_laporan {$arah}, l.id_laporan {$arah} LIMIT " . (int)EKSPOR_MAKS_BARIS;
    $st = $pdo->prepare($sql);
    $st->execute($params);
} catch (PDOException $e) {
    error_log("Ekspor gagal: " . $e->getMessage());
    setFlash('danger', 'Ekspor gagal karena gangguan sistem.');
    header("Location: index.php");
    exit;
}

$nama_file = 'laporan-makassar-aman-' . date('Ymd-His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nama_file . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar

$kolom = ['Kode Tiket', 'Tanggal Masuk', 'Kategori', 'Kecamatan', 'Alamat', 'Latitude', 'Longitude', 'Deskripsi', 'Status', 'Umur (hari)', 'Duplikat Dari', 'Tautan Peta'];
fputcsv($out, $kolom, ';', '"', '\\');
$n = 0;
while ($r = $st->fetch()) {
    fputcsv($out, [
        csvAman($r['kode_laporan']),
        $r['tanggal_laporan'],
        csvAman($r['nama_kategori']),
        csvAman($r['kecamatan']),
        csvAman($r['alamat']),
        $r['latitude'],
        $r['longitude'],
        csvAman($r['deskripsi']),
        $r['status'],
        (int)$r['umur_hari'],
        csvAman($r['kode_induk']),
        urlGoogleMaps($r['latitude'], $r['longitude']),
    ], ';', '"', '\\');
    $n++;
}
fclose($out);

logAktivitas($pdo, 'ekspor_csv', "Ekspor $n baris. Filter: " . (json_encode(adminFilterUntukUrl($f), JSON_UNESCAPED_UNICODE) ?: '{}'));
exit;
