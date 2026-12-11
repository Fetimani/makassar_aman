<?php
// admin/includes/header_admin.php - Header Layout Panel Administrator
if (!isset($page_title)) {
    $page_title = "Panel Administrator - MAKASSAR AMAN";
}
$admin_name = isset($_SESSION['admin_nama']) ? $_SESSION['admin_nama'] : 'Petugas Administrator';
$admin_user = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title); ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="../assets/images/favicon.svg">
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <?php if (!empty($enable_leaflet)): ?>
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <?php endif; ?>

    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="../assets/css/style-mulus-v8.css?v=1">
    <link rel="stylesheet" href="../assets/css/admin-extra.css?v=5">
</head>
<body style="background-color: var(--bg-page);">
<div class="site-wrapper">

    <!-- Bilah Atas Administrator -->
    <?php
        $admin_nav = isset($admin_nav) ? $admin_nav : '';
        $inisial = '';
        foreach (preg_split('/\s+/', trim((string)$admin_name)) as $kata) {
            if ($kata !== '' && mb_strlen($inisial) < 2) $inisial .= mb_strtoupper(mb_substr($kata, 0, 1));
        }
        if ($inisial === '') $inisial = 'A';
    ?>
    <header class="adm-bar no-print">
        <div class="container adm-bar-inner">
            <a href="index.php" class="adm-brand" aria-label="MAKASSAR AMAN - Dashboard">
                <span class="adm-brand-logo">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12 2L3 7V12C3 17.52 6.84 22.74 12 24C17.16 22.74 21 17.52 21 12V7L12 2Z" fill="currentColor"/>
                        <path d="M10 15.5L6.5 12L7.91 10.59L10 12.67L16.09 6.58L17.5 8L10 15.5Z" fill="#182C34"/>
                    </svg>
                </span>
                <span class="adm-brand-name">MAKASSAR<span>AMAN</span></span>
            </a>

            <nav class="adm-nav" aria-label="Navigasi admin">
                <a href="index.php" class="<?= $admin_nav === 'dashboard' ? 'is-active' : ''; ?>">Dashboard</a>
                <a href="peta.php" class="<?= $admin_nav === 'peta' ? 'is-active' : ''; ?>">Peta Laporan</a>
            </nav>

            <div class="adm-user">
                <a href="../index.php" class="adm-link" target="_blank" rel="noopener" title="Buka situs publik di tab baru">
                    <span class="adm-link-text">Situs Publik</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                </a>
                <span class="adm-sep" aria-hidden="true"></span>
                <div class="adm-profile" title="<?= htmlspecialchars($admin_name); ?> (<?= htmlspecialchars(labelRole(adminRole())); ?>)">
                    <span class="adm-avatar"><?= htmlspecialchars($inisial); ?></span>
                    <span class="adm-profile-text">
                        <span class="adm-profile-name"><?= htmlspecialchars($admin_name); ?></span>
                        <span class="adm-profile-role"><?= htmlspecialchars(labelRole(adminRole())); ?></span>
                    </span>
                </div>
                <a href="logout.php" class="adm-logout" onclick="return confirm('Apakah Anda yakin ingin keluar dari panel admin?');">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Keluar</span>
                </a>
            </div>
        </div>
    </header>
    <?php
    // Peringatan bila migrasi skema database belum selesai
    $skema_ok = true;
    try {
        $skema_ok = ((int)$pdo->query("SELECT COALESCE(MAX(versi),0) FROM schema_version")->fetchColumn() >= SKEMA_VERSI_TERBARU);
    } catch (Exception $e) { $skema_ok = false; }
    ?>
    <?php if (!$skema_ok): ?>
        <div class="container" style="padding-top: 20px; margin-bottom: -12px;">
            <div class="flash flash-danger"><strong>Migrasi database belum selesai.</strong> Beberapa fitur baru mungkin tidak berfungsi. Pastikan pengguna database memiliki izin ALTER/CREATE, atau jalankan berkas <code>database/migrasi_v14.sql</code> lewat phpMyAdmin. Rincian galat ada di error log hosting.</div>
        </div>
    <?php endif; ?>
    <?php $flash_global = getFlash(); ?>
    <?php if ($flash_global): ?>
        <div class="container" style="padding-top: 20px; margin-bottom: -12px;">
            <div class="flash flash-<?= htmlspecialchars($flash_global['tipe']); ?>"><?= $flash_global['pesan']; ?></div>
        </div>
    <?php endif; ?>

