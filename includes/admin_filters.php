<?php
// includes/admin_filters.php - Filter & pembangun WHERE bersama (dashboard, ekspor, peta admin)

/** Validasi tanggal Y-m-d, kembalikan '' bila tidak valid */
function filterTanggal($v) {
    $v = trim((string)$v);
    if ($v === '') return '';
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : '';
}

/** Normalisasi parameter filter dari $_GET / $_POST */
function adminFilterDariRequest(array $src) {
    $f = [];
    $f['q']         = isset($src['q']) ? mb_substr(trim($src['q']), 0, 100) : '';
    $st             = isset($src['status']) ? trim($src['status']) : '';
    $f['status']    = in_array($st, statusSemua(), true) ? $st : '';
    $f['kategori']  = (isset($src['kategori']) && ctype_digit((string)$src['kategori'])) ? (int)$src['kategori'] : 0;
    $kec            = isset($src['kecamatan']) ? trim($src['kecamatan']) : '';
    $f['kecamatan'] = in_array($kec, kecamatanMakassar(), true) ? $kec : '';
    $f['dari']      = isset($src['dari']) ? filterTanggal($src['dari']) : '';
    $f['sampai']    = isset($src['sampai']) ? filterTanggal($src['sampai']) : '';
    $f['terlambat'] = (!empty($src['terlambat']) && $src['terlambat'] === '1') ? '1' : '';
    $u              = isset($src['urut']) ? trim($src['urut']) : '';
    $f['urut']      = in_array($u, ['terbaru', 'terlama'], true) ? $u : 'terbaru';
    return $f;
}

/** Hanya filter yang bernilai (untuk membangun URL) */
function adminFilterUntukUrl(array $f) {
    $out = [];
    foreach ($f as $k => $v) {
        if ($v === '' || $v === 0 || ($k === 'urut' && $v === 'terbaru')) continue;
        $out[$k] = $v;
    }
    return $out;
}

/**
 * Bangun klausa WHERE (selalu diawali " WHERE 1=1") dan parameter.
 * Alias tabel: l = laporan, k = kategori.
 */
function adminBangunWhere(array $f, array &$params) {
    $where = " WHERE 1=1";
    $params = [];

    if ($f['status'] !== '') { $where .= " AND l.status = :status"; $params[':status'] = $f['status']; }
    if ($f['kategori'] > 0)  { $where .= " AND l.id_kategori = :kat"; $params[':kat'] = $f['kategori']; }
    if ($f['kecamatan'] !== '') { $where .= " AND l.kecamatan = :kec"; $params[':kec'] = $f['kecamatan']; }
    if ($f['dari'] !== '')   { $where .= " AND l.tanggal_laporan >= :dari";   $params[':dari'] = $f['dari'] . ' 00:00:00'; }
    if ($f['sampai'] !== '') { $where .= " AND l.tanggal_laporan <= :sampai"; $params[':sampai'] = $f['sampai'] . ' 23:59:59'; }
    if ($f['q'] !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
        $where .= " AND (l.kode_laporan LIKE :s1 OR l.alamat LIKE :s2 OR l.kecamatan LIKE :s3 OR l.deskripsi LIKE :s4)";
        $params[':s1'] = $params[':s2'] = $params[':s3'] = $params[':s4'] = $like;
    }
    if ($f['terlambat'] === '1') {
        $m = (int)SLA_HARI_MENUNGGU;
        $p = (int)SLA_HARI_DIPROSES;
        $where .= " AND ((l.status = 'Menunggu' AND l.tanggal_laporan < DATE_SUB(NOW(), INTERVAL {$m} DAY))"
                . " OR (l.status = 'Diproses' AND l.tanggal_laporan < DATE_SUB(NOW(), INTERVAL {$p} DAY)))";
    }
    return $where;
}

/** Penanda umur laporan: ['label' => ..., 'kelas' => ...] atau null */
function penandaUmur($status, $umur_jam) {
    $umur_jam = (int)$umur_jam;
    if ($status === 'Menunggu' && $umur_jam > SLA_HARI_MENUNGGU * 24) {
        return ['label' => 'Terlambat verifikasi (' . intdiv($umur_jam, 24) . ' hari)', 'kelas' => 'aging-merah'];
    }
    if ($status === 'Diproses' && $umur_jam > SLA_HARI_DIPROSES * 24) {
        return ['label' => 'Penanganan lama (' . intdiv($umur_jam, 24) . ' hari)', 'kelas' => 'aging-kuning'];
    }
    return null;
}

/** Tautan Google Maps dari koordinat */
function urlGoogleMaps($lat, $lng) {
    return 'https://www.google.com/maps?q=' . rawurlencode((float)$lat . ',' . (float)$lng);
}

/** Opsi kategori (semua, termasuk nonaktif, untuk filter admin) */
function ambilKategoriAdmin(PDO $pdo) {
    try {
        return $pdo->query("SELECT id_kategori, nama_kategori, aktif FROM kategori ORDER BY id_kategori ASC")->fetchAll();
    } catch (PDOException $e) {
        error_log("ambilKategoriAdmin: " . $e->getMessage());
        return [];
    }
}
