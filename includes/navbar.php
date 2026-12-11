<?php
// includes/navbar.php - Navigasi Publik MAKASSAR AMAN (Clean Cream Heritage Style)
if (!isset($active_page)) {
    $active_page = 'beranda';
}
if (!isset($base_url)) {
    $base_url = "./";
}
?>
<!-- Pita Sapaan Budaya Makassar Halus -->
<div class="heritage-topbar">
    <div class="container heritage-topbar-inner">
        <div class="heritage-greeting">
            <span class="lontara-script" aria-hidden="true">ᨈᨅᨙ</span>
            <span><strong>Tabe'</strong> &bull; Selamat Datang di Portal Aspirasi Infrastruktur Kota Daeng</span>
        </div>
        <div class="heritage-motto">
            <span><em>Sipakatau &bull; Sipakainge' &bull; Sipakalebbi</em></span>
        </div>
    </div>
</div>

<header class="navbar" id="mainNavbar">
    <div class="container nav-container">
        <!-- Logo Tameng Pinisi & Judul -->
        <a href="<?= $base_url; ?>index.php" class="nav-brand">
            <div class="brand-shield-logo">
                <svg width="38" height="38" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="navShieldGrad" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#8B1E24"/>
                            <stop offset="100%" stop-color="#5C1116"/>
                        </linearGradient>
                    </defs>
                    <path d="M32 4L8 16v16c0 15.2 10.2 29.4 24 32 13.8-2.6 24-16.8 24-32V16L32 4z" fill="url(#navShieldGrad)" stroke="#D99B26" stroke-width="3.5"/>
                    <path d="M31 15L19 36h12V15zm3 4v17h11L34 19z" fill="#FAF6EB"/>
                    <path d="M16 39h32l-4 6H20l-4-6z" fill="#D99B26"/>
                </svg>
            </div>
            <div class="brand-text">
                <span class="brand-title">MAKASSAR <span>AMAN</span></span>
                <span class="brand-subtitle">Layanan Pengaduan Infrastruktur</span>
            </div>
        </a>

        <!-- Tombol Hamburger Mobile -->
        <button class="nav-toggle" id="navToggle" aria-label="Buka navigasi menu" aria-expanded="false">
            <span class="hamburger-bar"></span>
            <span class="hamburger-bar"></span>
            <span class="hamburger-bar"></span>
        </button>

        <!-- Menu Navigasi Utama -->
        <nav class="nav-menu" id="navMenu">
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="<?= $base_url; ?>index.php" class="nav-link <?= ($active_page === 'beranda') ? 'active' : ''; ?>">Beranda</a>
                </li>
                <li class="nav-item">
                    <a href="<?= $base_url; ?>peta.php" class="nav-link <?= ($active_page === 'peta') ? 'active' : ''; ?>">Peta Laporan</a>
                </li>
                <li class="nav-item">
                    <a href="<?= $base_url; ?>buat-laporan.php" class="nav-link <?= ($active_page === 'lapor' || $active_page === 'buat-laporan') ? 'active' : ''; ?>">Buat Laporan</a>
                </li>
                <li class="nav-item">
                    <a href="<?= $base_url; ?>cek-status.php" class="nav-link <?= ($active_page === 'status' || $active_page === 'cek-status') ? 'active' : ''; ?>">Cek Status</a>
                </li>
                <li class="nav-item">
                    <a href="<?= $base_url; ?>statistik.php" class="nav-link <?= ($active_page === 'statistik') ? 'active' : ''; ?>">Statistik</a>
                </li>
            </ul>

            <!-- Tombol Aksi Login Admin -->
            <div class="nav-cta">
                <a href="<?= $base_url; ?>admin/login.php" class="btn btn-outline-admin">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span>Login Admin</span>
                </a>
            </div>
        </nav>
    </div>
</header>
