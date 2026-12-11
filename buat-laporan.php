<?php
// buat-laporan.php - Formulir Pelaporan Permasalahan Infrastruktur Kota Makassar
$page_title = "Buat Laporan - MAKASSAR AMAN";
$active_page = "buat-laporan";
$enable_leaflet = true;
$base_url = "./";

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$csrf_token = generateCsrfToken();

// Penanda waktu tampil formulir (deteksi bot yang mengirim terlalu cepat)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['form_dibuka'] = time();
}

// Daftar 15 Kecamatan Resmi di Kota Makassar
$kecamatan_makassar = [
    'Biringkanaya',
    'Bontoala',
    'Kepulauan Sangkarrang',
    'Makassar',
    'Mamajang',
    'Manggala',
    'Mariso',
    'Panakkukang',
    'Rappocini',
    'Tallo',
    'Tamalanrea',
    'Tamalate',
    'Ujung Pandang',
    'Ujung Tanah',
    'Wajo'
];

// 1. Ambil daftar kategori dari database menggunakan PDO
$kategori_list = [];
try {
    $stmtKat = $pdo->query("SELECT id_kategori, nama_kategori, deskripsi FROM kategori WHERE aktif = 1 ORDER BY id_kategori ASC");
    $kategori_list = $stmtKat->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching kategori in buat-laporan: " . $e->getMessage());
    $kategori_list = [];
    try {
        // Cadangan bila migrasi skema belum berjalan (kolom "aktif" belum ada)
        $kategori_list = $pdo->query("SELECT id_kategori, nama_kategori, deskripsi FROM kategori ORDER BY id_kategori ASC")->fetchAll();
    } catch (PDOException $e2) {
        error_log("Fallback kategori gagal: " . $e2->getMessage());
    }
}

$errors = [];
$success = false;
$created_report = null;

$id_kategori = isset($_POST['id_kategori']) ? trim($_POST['id_kategori']) : (isset($_GET['kategori']) ? trim($_GET['kategori']) : '');
$deskripsi   = isset($_POST['deskripsi']) ? trim($_POST['deskripsi']) : '';
$alamat      = isset($_POST['alamat']) ? trim($_POST['alamat']) : '';
$kecamatan   = isset($_POST['kecamatan']) ? trim($_POST['kecamatan']) : '';
$latitude    = isset($_POST['latitude']) ? trim($_POST['latitude']) : '';
$longitude   = isset($_POST['longitude']) ? trim($_POST['longitude']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCsrfToken($post_token)) {
        $errors[] = "Sesi keamanan tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman.";
    }

    // Perlindungan spam: honeypot, kecepatan pengisian, dan batas laporan per IP
    $ip_pengirim = clientIp();
    if (!empty($_POST['website'])) {
        rateLimitCatat($pdo, 'lapor_bot', $ip_pengirim);
        $errors[] = "Pengiriman ditolak oleh sistem keamanan. Silakan muat ulang halaman dan coba lagi.";
    } elseif (empty($_SESSION['form_dibuka']) || (time() - (int)$_SESSION['form_dibuka']) < LAPOR_MIN_DETIK) {
        $errors[] = "Formulir terkirim terlalu cepat. Mohon periksa isian Anda lalu kirim kembali.";
    } elseif (rateLimitHitung($pdo, 'lapor', $ip_pengirim, 60) >= LAPOR_MAKS_PER_JAM) {
        $errors[] = "Batas pengiriman laporan dari perangkat/jaringan Anda tercapai (maksimal " . LAPOR_MAKS_PER_JAM . " laporan per jam). Silakan coba lagi nanti.";
    }

    $valid_kategori = false;
    $selected_kategori_name = '';
    foreach ($kategori_list as $kat) {
        if ((string)$kat['id_kategori'] === (string)$id_kategori) {
            $valid_kategori = true;
            $selected_kategori_name = $kat['nama_kategori'];
            break;
        }
    }
    if (!$valid_kategori) {
        $errors[] = "Silakan pilih salah satu kategori permasalahan yang tersedia.";
    }

    if (empty($deskripsi)) {
        $errors[] = "Deskripsi permasalahan wajib diisi.";
    } elseif (mb_strlen($deskripsi) < 10) {
        $errors[] = "Deskripsi terlalu singkat. Jelaskan kondisi permasalahan minimal 10 karakter.";
    } elseif (mb_strlen($deskripsi) > 2000) {
        $errors[] = "Deskripsi maksimal 2.000 karakter.";
    }

    if (empty($alamat)) {
        $errors[] = "Alamat atau patokan lokasi wajib diisi.";
    } elseif (mb_strlen($alamat) < 5) {
        $errors[] = "Alamat terlalu singkat. Berikan nama jalan atau patokan yang jelas.";
    }

    if (empty($kecamatan) || !in_array($kecamatan, $kecamatan_makassar, true)) {
        $errors[] = "Silakan pilih kecamatan di Kota Makassar yang sesuai.";
    }

    $lat_val = filter_var($latitude, FILTER_VALIDATE_FLOAT);
    $lng_val = filter_var($longitude, FILTER_VALIDATE_FLOAT);

    if ($lat_val === false || $lng_val === false || ($lat_val == 0 && $lng_val == 0)) {
        $errors[] = "Titik lokasi pada peta wajib ditentukan. Klik peta untuk menandai lokasi.";
    } else {
        if ($lat_val < -5.40 || $lat_val > -4.95 || $lng_val < 119.20 || $lng_val > 119.70) {
            $errors[] = "Titik koordinat berada di luar wilayah Kota Makassar. Pastikan penanda berada di area Makassar.";
        }
    }

    $saved_filename = null;
    $upload_dir = __DIR__ . '/assets/uploads/laporan/';

    if (empty($errors) && isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file_error = $_FILES['foto']['error'];
        $file_size  = $_FILES['foto']['size'];
        $file_tmp   = $_FILES['foto']['tmp_name'];

        if ($file_error !== UPLOAD_ERR_OK) {
            $errors[] = "Gagal mengunggah foto. Silakan coba pilih file kembali.";
        } elseif ($file_size > 5 * 1024 * 1024) {
            $errors[] = "Ukuran file foto melebihi batas maksimal (5 MB).";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime_type = $finfo->file($file_tmp);
            $allowed_mimes = [
                'image/jpeg' => 'jpg',
                'image/pjpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!array_key_exists($mime_type, $allowed_mimes)) {
                $errors[] = "Format file tidak didukung. Harap gunakan foto dengan format JPG, JPEG, PNG, atau WEBP.";
            } else {
                $extension = $allowed_mimes[$mime_type];
                $random_suffix = bin2hex(random_bytes(6));
                $saved_filename = 'lap_' . date('Ymd_His') . '_' . $random_suffix . '.' . $extension;

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $target_path = $upload_dir . $saved_filename;
                if (!move_uploaded_file($file_tmp, $target_path)) {
                    $errors[] = "Gagal memindahkan file foto ke direktori penyimpanan.";
                    $saved_filename = null;
                }
            }
        }
    }

    if (empty($errors)) {
        $kode_laporan = generateKodeLaporan();
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE kode_laporan = ?");
        $stmtCheck->execute([$kode_laporan]);
        while ($stmtCheck->fetchColumn() > 0) {
            $kode_laporan = generateKodeLaporan();
            $stmtCheck->execute([$kode_laporan]);
        }

        $pdo->beginTransaction();
        try {
            $sqlLaporan = "INSERT INTO laporan (kode_laporan, id_kategori, deskripsi, foto, alamat, kecamatan, latitude, longitude, status, tanggal_laporan)
                           VALUES (:kode, :id_kat, :deskripsi, :foto, :alamat, :kecamatan, :lat, :lng, 'Menunggu', NOW())";
            $stmtInsert = $pdo->prepare($sqlLaporan);
            $stmtInsert->execute([
                ':kode'      => $kode_laporan,
                ':id_kat'    => (int)$id_kategori,
                ':deskripsi' => $deskripsi,
                ':foto'      => $saved_filename,
                ':alamat'    => $alamat,
                ':kecamatan' => $kecamatan,
                ':lat'       => $lat_val,
                ':lng'       => $lng_val
            ]);

            $id_laporan_baru = (int)$pdo->lastInsertId();

            $sqlRiwayat = "INSERT INTO riwayat_status (id_laporan, id_admin, status, tanggapan, tanggal_perubahan)
                           VALUES (:id_laporan, NULL, 'Menunggu', :tanggapan, NOW())";
            $stmtRiwayat = $pdo->prepare($sqlRiwayat);
            $stmtRiwayat->execute([
                ':id_laporan' => $id_laporan_baru,
                ':tanggapan'  => 'Laporan baru diajukan oleh masyarakat dan sedang menunggu verifikasi petugas.'
            ]);

            $pdo->commit();
            $success = true;
            rateLimitCatat($pdo, 'lapor', $ip_pengirim);
            unset($_SESSION['form_dibuka']);

            $created_report = [
                'kode'      => $kode_laporan,
                'kategori'  => $selected_kategori_name,
                'alamat'    => $alamat,
                'kecamatan' => $kecamatan,
                'status'    => 'Menunggu',
                'tanggal'   => formatTanggalIndonesia(date('Y-m-d H:i:s'))
            ];

            $id_kategori = '';
            $deskripsi   = '';
            $alamat      = '';
            $kecamatan   = '';
            $latitude    = '';
            $longitude   = '';
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Error saving report transaction: " . $e->getMessage());
            $errors[] = "Terjadi gangguan sistem saat menyimpan data laporan. Silakan coba kembali dalam beberapa saat.";

            if ($saved_filename && file_exists($upload_dir . $saved_filename)) {
                @unlink($upload_dir . $saved_filename);
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Header Halaman Formulir Buat Laporan -->
<section class="form-page-header">
    <div class="container">
        <div class="form-page-title">
            <span class="section-tag">ᨈᨅᨙ &bull; Layanan Warga</span>
            <h1>Formulir Pengaduan Infrastruktur</h1>
            <p>Sampaikan kondisi jalan rusak, lampu penerangan padam, genangan air, atau drainase tersumbat di sekitar Anda untuk ditindaklanjuti di Kota Makassar.</p>
        </div>
    </div>
</section>

<div class="container">
    <div class="report-form-container">

        <?php if ($success && $created_report): ?>
            <!-- Tampilan Notifikasi Berhasil -->
            <div class="success-card heritage-ticket-card">
                <div class="success-icon-badge">&#10003;</div>
                <h2 class="success-title">Tarima Kasih! Laporan Berhasil Terkirim</h2>
                <p class="success-desc">
                    Pengaduan Anda untuk wilayah <strong>Kec. <?= htmlspecialchars($created_report['kecamatan']); ?></strong> telah tercatat dengan status <strong>Menunggu Verifikasi</strong>. Kode tiket juga tersimpan otomatis di browser perangkat ini.
                </p>

                <!-- Kartu Tiket 3D Interaktif + QR Code Lacak Cepat -->
                <div class="ticket-box heritage-ticket-box tilt-3d" style="max-width: 500px;">
                    <div class="ticket-label">ᨀᨚᨉᨙ ᨈᨗᨀᨙ &bull; Kartu Tiket Digital Makassar Aman</div>
                    <div style="display: flex; align-items: center; justify-content: center; gap: 18px; flex-wrap: wrap; margin: 12px 0;">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&color=0B5D51&bgcolor=FFFFFF&data=<?= urlencode('https://makassar-aman.infinityfreeapp.com/cek-status.php?kode=' . $created_report['kode']); ?>"
                             alt="QR Code Tiket <?= htmlspecialchars($created_report['kode']); ?>"
                             style="width: 96px; height: 96px; border-radius: 10px; border: 2px solid #A7D7C5; padding: 4px; background: #fff;">
                        <div style="text-align: left;">
                            <div class="ticket-code" id="ticketCode" style="font-size: 22px;"><?= htmlspecialchars($created_report['kode']); ?></div>
                            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                                Kategori: <strong><?= htmlspecialchars($created_report['kategori']); ?></strong><br>
                                <?= htmlspecialchars($created_report['tanggal']); ?>
                            </div>
                            <div style="display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap;">
                                <button type="button" class="btn-copy" id="btnCopyCode" onclick="copyTicketCode()">Salin Kode</button>
                                <button type="button" class="btn-copy" id="btnCopyLink" onclick="copyTicketLink('<?= htmlspecialchars($created_report['kode'], ENT_QUOTES); ?>')">Salin Link Lacak</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="success-actions">
                    <a href="cek-status.php?kode=<?= urlencode($created_report['kode']); ?>" class="btn-pill btn-pill-terracotta">
                        <span>Cek Status Laporan Ini</span>
                    </a>
                    <a href="peta.php" class="btn-pill btn-pill-outline">
                        <span>Lihat di Peta Laporan</span>
                    </a>
                    <a href="buat-laporan.php" class="btn btn-outline-admin">
                        + Buat Laporan Lain
                    </a>
                </div>
            </div>

            <script>
            (function() {
                try {
                    const ticketData = {
                        kode: <?= json_encode($created_report['kode']); ?>,
                        kategori: <?= json_encode($created_report['kategori']); ?>,
                        kecamatan: <?= json_encode($created_report['kecamatan']); ?>,
                        tanggal: <?= json_encode($created_report['tanggal']); ?>
                    };
                    let saved = JSON.parse(localStorage.getItem('makassar_aman_tickets') || '[]');
                    saved = saved.filter(item => item.kode !== ticketData.kode);
                    saved.unshift(ticketData);
                    localStorage.setItem('makassar_aman_tickets', JSON.stringify(saved.slice(0, 10)));
                } catch (e) {}
            })();
            </script>

        <?php else: ?>

            <?php if (!empty($errors)): ?>
                <div class="form-alert form-alert-danger">
                    <div style="font-weight: bold; font-size: 18px; line-height: 1;">&times;</div>
                    <div>
                        <strong>Pengajuan laporan belum dapat diproses:</strong>
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= htmlspecialchars($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="report-card">
                <form action="buat-laporan.php" method="POST" enctype="multipart/form-data" id="reportForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                    <div style="position:absolute;left:-9999px;top:-9999px;height:0;overflow:hidden;" aria-hidden="true">
                        <label>Situs web (jangan diisi) <input type="text" name="website" tabindex="-1" autocomplete="off" value=""></label>
                    </div>

                    <!-- 1. Kategori & Informasi Permasalahan -->
                    <div class="form-section-title">
                        <span class="form-section-badge">1</span>
                        <span>Pilih Kategori &amp; Detail Permasalahan</span>
                    </div>

                    <!-- 4 Kartu Pilihan Kategori Interaktif (1-Klik) -->
                    <div class="form-group">
                        <label class="form-label">
                            Kategori Permasalahan (4 Fokus Layanan) <span class="req">*</span>
                        </label>
                        <div class="category-picker-grid">
                            <?php
                            $cat_icons = [
                                1 => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="18" rx="2"></rect><line x1="8" y1="8" x2="8" y2="8.01"></line><line x1="16" y1="8" x2="16" y2="8.01"></line><line x1="12" y1="12" x2="12" y2="12.01"></line><line x1="8" y1="16" x2="8" y2="16.01"></line><line x1="16" y1="16" x2="16" y2="16.01"></line></svg>',
                                2 => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="9" y1="18" x2="15" y2="18"></line><line x1="10" y1="22" x2="14" y2="22"></line><path d="M15.09 14c.18-.98.65-1.74 1.41-2.5A4.65 4.65 0 0 0 18 8 6 6 0 0 0 6 8c0 1 .23 2.23 1.5 3.5A4.61 4.61 0 0 1 8.91 14"></path></svg>',
                                3 => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"></path></svg>',
                                4 => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line></svg>'
                            ];
                            $cat_subs = [
                                1 => 'Berlubang, retak, atau aspal amblas',
                                2 => 'Lampu PJU padam atau berkedip',
                                3 => 'Air meluap di badan jalan',
                                4 => 'Got/drainase mampet sampah & lumpur'
                            ];
                            foreach ($kategori_list as $kat):
                                $kid = (int)$kat['id_kategori'];
                                $checked = ((string)$id_kategori === (string)$kid) ? 'checked' : '';
                                $icon_html = isset($cat_icons[$kid]) ? $cat_icons[$kid] : $cat_icons[1];
                                $sub_text = isset($cat_subs[$kid]) ? $cat_subs[$kid] : '';
                            ?>
                            <label class="cat-radio-card">
                                <input type="radio" name="id_kategori" value="<?= $kid; ?>" <?= $checked; ?> required>
                                <div class="cat-radio-inner">
                                    <div class="cat-radio-icon"><?= $icon_html; ?></div>
                                    <div class="cat-radio-text">
                                        <strong><?= htmlspecialchars($kat['nama_kategori']); ?></strong>
                                        <span><?= htmlspecialchars($sub_text); ?></span>
                                    </div>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Deskripsi Masalah -->
                    <div class="form-group">
                        <label for="deskripsi" class="form-label">
                            Deskripsi Permasalahan <span class="req">*</span>
                        </label>
                        <textarea name="deskripsi" id="deskripsi" class="form-control" placeholder="Jelaskan secara rinci kondisi kerusakan, tingkat keparahan, atau dampak terhadap pengguna jalan..." required><?= htmlspecialchars($deskripsi); ?></textarea>
                        <span class="form-hint">Contoh: Terdapat lubang jalan berdiameter &plusmn;50 cm sedalam 15 cm di dekat pertigaan jalan yang membahayakan pengendara motor saat malam hari.</span>
                    </div>

                    <!-- Unggah Foto Bukti -->
                    <div class="form-group">
                        <label class="form-label">
                            Foto Bukti Permasalahan (Opsional)
                        </label>
                        <div class="file-upload-box" id="dropZone">
                            <input type="file" name="foto" id="fotoInput" class="upload-hidden-input" accept="image/jpeg,image/png,image/webp">
                            <div class="upload-icon">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                            </div>
                            <div class="upload-text-main" id="uploadTextMain">Pilih atau Seret Foto ke Sini</div>
                            <div class="upload-text-sub">Format yang didukung: JPG, JPEG, PNG, WEBP &bull; Maksimal 5 MB</div>
                        </div>
                        <div class="image-preview-wrapper" id="previewWrapper">
                            <img id="imagePreview" src="" alt="Pratinjau Foto">
                            <span id="fileNameBadge" style="display: block; font-size: 11.5px; color: var(--text-muted); margin-top: 4px;"></span>
                        </div>
                    </div>

                    <!-- 2. Lokasi Geografis & Titik Peta -->
                    <div class="form-section-title" style="margin-top: 36px;">
                        <span class="form-section-badge">2</span>
                        <span>Lokasi Permasalahan di Kota Makassar</span>
                    </div>

                    <div class="form-row">
                        <!-- Pilihan Kecamatan + Panduan Wilayah untuk Anak Rantau -->
                        <div class="form-group">
                            <label for="kecamatan" class="form-label">
                                Kecamatan <span class="req">*</span>
                            </label>
                            <select name="kecamatan" id="kecamatan" class="form-control" required>
                                <option value="">-- Pilih 1 dari 15 Kecamatan --</option>
                                <?php foreach ($kecamatan_makassar as $kec): ?>
                                    <option value="<?= htmlspecialchars($kec); ?>" <?= ($kecamatan === $kec) ? 'selected' : ''; ?>>
                                        Kec. <?= htmlspecialchars($kec); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="kecamatanInfoBox" class="kecamatan-info-box" style="display: none;"></div>
                        </div>

                        <!-- Input Alamat / Patokan -->
                        <div class="form-group">
                            <label for="alamat" class="form-label">
                                Alamat / Nama Jalan / Patokan <span class="req">*</span>
                            </label>
                            <input type="text" name="alamat" id="alamat" class="form-control" placeholder="Contoh: Jl. Perintis Kemerdekaan Km. 10 (Depan Pintu 1 Unhas)" value="<?= htmlspecialchars($alamat); ?>" required>
                            <span class="form-hint">Sebutkan nama jalan, lorong, atau bangunan terkenal di dekat titik lokasi.</span>
                        </div>
                    </div>

                    <!-- Pemilih Titik Koordinat Peta Interaktif -->
                    <div class="form-group">
                        <label class="form-label">
                            Tandai Titik Lokasi pada Peta <span class="req">*</span>
                        </label>
                        <span class="form-hint" style="margin-bottom: 8px;">
                            Klik pada peta atau geser penanda merah untuk menentukan titik lokasi kerusakan secara akurat.
                        </span>

                        <div class="picker-map-wrapper">
                            <div class="picker-search-bar">
                                <input type="text" id="mapAddressSearch" class="picker-search-input" placeholder="Cari nama jalan di Makassar (contoh: Jl. Pettarani, Pantai Losari, Unhas)...">
                                <button type="button" class="btn btn-sm btn-primary" id="btnSearchAddress">Cari di Peta</button>
                            </div>
                            <div id="pickerMap"></div>
                            <div class="picker-toolbar">
                                <div class="coords-display">
                                    <span>Lat: <strong id="latDisplay"><?= !empty($latitude) ? htmlspecialchars($latitude) : '-5.147665'; ?></strong></span>
                                    <span>Lng: <strong id="lngDisplay"><?= !empty($longitude) ? htmlspecialchars($longitude) : '119.432732'; ?></strong></span>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnCurrentLocation">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polygon points="12 8 8 12 12 16 16 12 12 8"></polygon>
                                    </svg>
                                    <span>Gunakan Lokasi Saya</span>
                                </button>
                            </div>
                        </div>

                        <input type="hidden" name="latitude" id="latitude" value="<?= htmlspecialchars($latitude); ?>">
                        <input type="hidden" name="longitude" id="longitude" value="<?= htmlspecialchars($longitude); ?>">
                    </div>

                    <!-- Tombol Submit Kirim Laporan -->
                    <div style="margin-top: 36px; display: flex; align-items: center; justify-content: flex-end; gap: 14px; border-top: 1px solid var(--border-color); padding-top: 24px;">
                        <a href="index.php" class="btn btn-outline-admin">Batal</a>
                        <button type="submit" class="btn-pill btn-pill-terracotta" id="btnSubmitReport" style="padding: 13px 28px;">
                            <span>Kirim Laporan Pengaduan &rarr;</span>
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- Skrip JavaScript Pemilih Peta, Panduan Kecamatan Anak Rantau & Interaktivitas Form -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const infoKecamatan = {
        'Biringkanaya': { lat: -5.1095, lng: 119.5122, info: 'Zona Utara-Timur: Kawasan Sudiang, Daya, Bandara Sultan Hasanuddin, dan perumahan padat.' },
        'Bontoala': { lat: -5.1287, lng: 119.4235, info: 'Zona Tengah-Utara: Kawasan Masjid Raya Makassar, Pasar Terong, dan Jl. Veteran Utara.' },
        'Kepulauan Sangkarrang': { lat: -5.0485, lng: 119.3275, info: 'Zona Kepulauan: Gugusan pulau seperti Pulau Barrang Lompo, Barrang Caddi, dan Kodingareng.' },
        'Makassar': { lat: -5.1424, lng: 119.4265, info: 'Zona Pusat Kota: Kawasan Jl. Veteran Selatan, Sungai Saddang, dan pusat perdagangan.' },
        'Mamajang': { lat: -5.1585, lng: 119.4182, info: 'Zona Tengah-Selatan: Kawasan Jl. Ratulangi, Labuang Baji, dan permukiman tengah kota.' },
        'Manggala': { lat: -5.1665, lng: 119.4882, info: 'Zona Timur: Kawasan Antang, Bukit Baruga, dan perumahan berkembang.' },
        'Mariso': { lat: -5.1620, lng: 119.4068, info: 'Zona Pesisir Barat: Kawasan pesisir selatan Losari, Metro Tanjung Bunga bagian utara, dan Rajawali.' },
        'Panakkukang': { lat: -5.1468, lng: 119.4525, info: 'Zona Bisnis Modern: Kawasan Jl. A.P. Pettarani, Boulevard, Mall Panakkukang, dan perkantoran.' },
        'Rappocini': { lat: -5.1662, lng: 119.4395, info: 'Zona Pendidikan & Jasa: Kawasan Kampus UNM Gunung Sari, Jl. Sultan Alauddin, dan Hertasning.' },
        'Tallo': { lat: -5.1142, lng: 119.4338, info: 'Zona Pesisir Utara: Kawasan sejarah Kerajaan Tallo, Tol Reformasi, dan Jl. Teuku Umar.' },
        'Tamalanrea': { lat: -5.1345, lng: 119.4885, info: 'Zona Kampus & Kos Mahasiswa: Sekitar Kampus Unhas, Jl. Perintis Kemerdekaan, dan BTP.' },
        'Tamalate': { lat: -5.1845, lng: 119.4195, info: 'Zona Selatan & Pesisir: Kawasan Tanjung Bunga, Barombong, dan Jl. Dg. Tata.' },
        'Ujung Pandang': { lat: -5.1388, lng: 119.4095, info: 'Zona Ikon Wisata & Sejarah: Anjungan Pantai Losari, Benteng Fort Rotterdam, dan Balai Kota.' },
        'Ujung Tanah': { lat: -5.1112, lng: 119.4165, info: 'Zona Pelabuhan: Sekitar Pelabuhan Soekarno-Hatta dan kawasan pesisir utara.' },
        'Wajo': { lat: -5.1255, lng: 119.4135, info: 'Zona Kota Lama & Niaga: Kawasan Pecinan, Jl. Sulawesi, Jl. Nusantara, dan Pasar Butung.' }
    };

    const kecSelect = document.getElementById('kecamatan');
    const kecInfoBox = document.getElementById('kecamatanInfoBox');

    const DEFAULT_LAT = <?= !empty($latitude) ? (float)$latitude : -5.147665; ?>;
    const DEFAULT_LNG = <?= !empty($longitude) ? (float)$longitude : 119.432732; ?>;
    const hasInitialCoords = <?= !empty($latitude) && !empty($longitude) ? 'true' : 'false'; ?>;

    let pickerMap = null;
    let marker = null;

    function updateCoordinates(lat, lng) {
        const formattedLat = parseFloat(lat).toFixed(8);
        const formattedLng = parseFloat(lng).toFixed(8);

        document.getElementById('latitude').value = formattedLat;
        document.getElementById('longitude').value = formattedLng;
        document.getElementById('latDisplay').textContent = formattedLat;
        document.getElementById('lngDisplay').textContent = formattedLng;
    }

    const pinIcon = L.divIcon({
        className: 'custom-pin-container',
        html: `<div class="custom-pin" style="background: #D6492C;">
                   <div class="custom-pin-inner">&#8226;</div>
               </div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 32]
    });

    function setMarkerLocation(lat, lng) {
        if (!pickerMap) return;
        if (!marker) {
            marker = L.marker([lat, lng], {
                icon: pinIcon,
                draggable: true
            }).addTo(pickerMap);

            marker.on('dragend', function (event) {
                const position = event.target.getLatLng();
                updateCoordinates(position.lat, position.lng);
            });
        } else {
            marker.setLatLng([lat, lng]);
        }
        updateCoordinates(lat, lng);
        // Auto-pilih kecamatan terdekat jika belum dipilih user
        if (kecSelect && !kecSelect.value) {
            let nearest = null;
            let minDist = Infinity;
            Object.keys(infoKecamatan).forEach(function (kName) {
                const d = Math.hypot(lat - infoKecamatan[kName].lat, lng - infoKecamatan[kName].lng);
                if (d < minDist) {
                    minDist = d;
                    nearest = kName;
                }
            });
            if (nearest && minDist < 0.06) {
                kecSelect.value = nearest;
                updateKecamatanGuide(false);
            }
        }
    }

    const pickerMapEl = document.getElementById('pickerMap');
    if (pickerMapEl) {
        pickerMap = L.map('pickerMap', {
            center: [DEFAULT_LAT, DEFAULT_LNG],
            zoom: hasInitialCoords ? 15 : 13,
            scrollWheelZoom: true
        });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors &bull; MAKASSAR AMAN'
        }).addTo(pickerMap);

        if (hasInitialCoords) {
            setMarkerLocation(DEFAULT_LAT, DEFAULT_LNG);
        }

        pickerMap.on('click', function (e) {
            setMarkerLocation(e.latlng.lat, e.latlng.lng);
        });

        const btnCurrentLoc = document.getElementById('btnCurrentLocation');
        if (btnCurrentLoc && navigator.geolocation) {
            btnCurrentLoc.addEventListener('click', function () {
                btnCurrentLoc.disabled = true;
                btnCurrentLoc.innerHTML = `<span>Mendeteksi Lokasi...</span>`;

                navigator.geolocation.getCurrentPosition(
                    function (pos) {
                        const curLat = pos.coords.latitude;
                        const curLng = pos.coords.longitude;

                        pickerMap.setView([curLat, curLng], 16);
                        setMarkerLocation(curLat, curLng);

                        btnCurrentLoc.disabled = false;
                        btnCurrentLoc.innerHTML = `<span>Lokasi Ditemukan</span>`;
                        setTimeout(() => {
                            btnCurrentLoc.innerHTML = `<span>Gunakan Lokasi Saya</span>`;
                        }, 2500);
                    },
                    function () {
                        btnCurrentLoc.disabled = false;
                        btnCurrentLoc.innerHTML = `<span>Gunakan Lokasi Saya</span>`;
                        alert('Tidak dapat mendeteksi lokasi otomatis. Silakan klik langsung pada peta untuk menandai titik.');
                    },
                    { enableHighAccuracy: true, timeout: 8000 }
                );
            });
        }

        // Pencarian alamat via OpenStreetMap Nominatim khusus Makassar
        const searchInput = document.getElementById('mapAddressSearch');
        const btnSearchAddr = document.getElementById('btnSearchAddress');
        function doAddressSearch() {
            const q = searchInput ? searchInput.value.trim() : '';
            if (!q) return;
            btnSearchAddr.disabled = true;
            btnSearchAddr.textContent = 'Mencari...';
            fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(q + ', Makassar, Sulawesi Selatan'))
                .then(res => res.json())
                .then(data => {
                    btnSearchAddr.disabled = false;
                    btnSearchAddr.textContent = 'Cari di Peta';
                    if (data && data.length > 0) {
                        const lat = parseFloat(data[0].lat);
                        const lon = parseFloat(data[0].lon);
                        pickerMap.setView([lat, lon], 16);
                        setMarkerLocation(lat, lon);
                        const alamatField = document.getElementById('alamat');
                        if (alamatField && !alamatField.value.trim()) {
                            alamatField.value = q;
                        }
                    } else {
                        alert('Lokasi tidak ditemukan. Coba ketik nama jalan utama di Kota Makassar.');
                    }
                })
                .catch(() => {
                    btnSearchAddr.disabled = false;
                    btnSearchAddr.textContent = 'Cari di Peta';
                    alert('Gagal menghubungi layanan pencarian peta. Silakan klik titik langsung pada peta.');
                });
        }
        if (btnSearchAddr) btnSearchAddr.addEventListener('click', doAddressSearch);
        if (searchInput) {
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    doAddressSearch();
                }
            });
        }
    }

    function updateKecamatanGuide(moveMap) {
        if (!kecSelect || !kecInfoBox) return;
        const val = kecSelect.value;
        if (val && infoKecamatan[val]) {
            kecInfoBox.style.display = 'block';
            kecInfoBox.innerHTML = `<strong>Info Wilayah Kec. ${val}:</strong> ${infoKecamatan[val].info}`;
            if (moveMap && pickerMap && !marker) {
                pickerMap.setView([infoKecamatan[val].lat, infoKecamatan[val].lng], 14);
            }
        } else {
            kecInfoBox.style.display = 'none';
        }
    }

    if (kecSelect) {
        updateKecamatanGuide(false);
        kecSelect.addEventListener('change', function () {
            updateKecamatanGuide(true);
        });
    }

    const fotoInput = document.getElementById('fotoInput');
    const imagePreview = document.getElementById('imagePreview');
    const previewWrapper = document.getElementById('previewWrapper');
    const uploadTextMain = document.getElementById('uploadTextMain');
    const fileNameBadge = document.getElementById('fileNameBadge');

    if (fotoInput) {
        fotoInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    alert('Ukuran file foto melebihi 5 MB. Silakan pilih foto dengan ukuran lebih kecil.');
                    this.value = '';
                    previewWrapper.style.display = 'none';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (e) {
                    imagePreview.src = e.target.result;
                    previewWrapper.style.display = 'block';
                    uploadTextMain.textContent = 'Ganti Foto Terpilih';
                    fileNameBadge.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
                };
                reader.readAsDataURL(file);
            } else {
                previewWrapper.style.display = 'none';
                uploadTextMain.textContent = 'Pilih atau Seret Foto ke Sini';
            }
        });
    }

    const reportForm = document.getElementById('reportForm');
    if (reportForm) {
        reportForm.addEventListener('submit', function (e) {
            const latVal = document.getElementById('latitude').value;
            const lngVal = document.getElementById('longitude').value;

            if (!latVal || !lngVal) {
                e.preventDefault();
                alert('Harap tentukan titik lokasi permasalahan dengan mengklik pada peta!');
                document.getElementById('pickerMap').scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }

            const btnSubmit = document.getElementById('btnSubmitReport');
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = `<span>Mengirim Laporan...</span>`;
        });
    }
});

function copyTicketLink(kode) {
    const link = window.location.origin + window.location.pathname.replace('buat-laporan.php', 'cek-status.php?kode=' + encodeURIComponent(kode));
    const btn = document.getElementById('btnCopyLink');
    navigator.clipboard.writeText(link).then(function () {
        if (btn) {
            btn.textContent = 'Link Tersalin!';
            btn.style.background = '#0B5D51';
            btn.style.color = '#ffffff';
            setTimeout(() => {
                btn.textContent = 'Salin Link Lacak';
                btn.style.background = '#ffffff';
                btn.style.color = '#0B5D51';
            }, 2000);
        }
    }).catch(function () {
        prompt('Salin tautan lacak berikut:', link);
    });
}

function copyTicketCode() {
    const codeEl = document.getElementById('ticketCode');
    const btnCopy = document.getElementById('btnCopyCode');
    if (codeEl) {
        const text = codeEl.textContent.trim();
        navigator.clipboard.writeText(text).then(function () {
            btnCopy.textContent = 'Tersalin!';
            btnCopy.style.background = '#0B5D51';
            btnCopy.style.color = '#ffffff';
            setTimeout(function () {
                btnCopy.textContent = 'Salin Kode';
                btnCopy.style.background = '#ffffff';
                btnCopy.style.color = '#0B5D51';
            }, 2000);
        }).catch(function () {
            prompt('Salin kode laporan berikut:', text);
        });
    }
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
