<?php
// includes/footer.php - Footer Layout Utama MAKASSAR AMAN
if (!isset($base_url)) {
    $base_url = "./";
}
?>
    <!-- Ornamen Gelombang Laut Makassar -->
    <div class="wave-footer-ornament" aria-hidden="true">
        <svg viewBox="0 0 1440 70" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,38 C240,8 480,68 720,38 C960,8 1200,68 1440,38 L1440,70 L0,70 Z" fill="#182C34"/>
            <path d="M0,44 C240,14 480,72 720,44 C960,14 1200,72 1440,44" fill="none" stroke="#D99B26" stroke-width="3"/>
        </svg>
    </div>

    <!-- Footer Aplikasi -->
    <footer class="footer">
        <div class="container">
            <div class="footer-top">
                <!-- Kolom 1: Identitas & Deskripsi -->
                <div class="footer-col footer-col-about">
                    <div class="footer-brand">
                        <svg width="36" height="36" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M32 4L8 16v16c0 15.2 10.2 29.4 24 32 13.8-2.6 24-16.8 24-32V16L32 4z" fill="#8B1E24" stroke="#D99B26" stroke-width="3.5"/>
                            <path d="M31 15L19 36h12V15zm3 4v17h11L34 19z" fill="#FAF6EB"/>
                            <path d="M16 39h32l-4 6H20l-4-6z" fill="#D99B26"/>
                        </svg>
                        <div>
                            <span class="footer-brand-title">MAKASSAR <span>AMAN</span></span>
                            <span class="lontara-footer" aria-hidden="true">ᨆᨀᨔᨑ ᨕᨆ</span>
                        </div>
                    </div>
                    <p class="footer-desc">
                        Sistem Informasi Pemetaan dan Pelaporan Permasalahan Infrastruktur Berbasis Web di Kota Makassar. Wadah aspirasi warga lokal maupun perantau untuk mewujudkan Kota Daeng yang aman, nyaman, dan terawat.
                    </p>
                    <div class="footer-badge">
                        <span>Portal Pelayanan Publik &bull; Kota Makassar, Sulawesi Selatan</span>
                    </div>
                </div>

                <!-- Kolom 2: Navigasi Cepat -->
                <div class="footer-col">
                    <h4 class="footer-heading">Navigasi Halaman</h4>
                    <ul class="footer-nav-list">
                        <li><a href="<?= $base_url; ?>index.php">Beranda Utama</a></li>
                        <li><a href="<?= $base_url; ?>peta.php">Peta Sebaran Laporan</a></li>
                        <li><a href="<?= $base_url; ?>buat-laporan.php">Buat Laporan Baru</a></li>
                        <li><a href="<?= $base_url; ?>cek-status.php">Cek Status Pengaduan</a></li>
                        <li><a href="<?= $base_url; ?>statistik.php">Statistik Infrastruktur</a></li>
                    </ul>
                </div>

                <!-- Kolom 3: Kategori Layanan -->
                <div class="footer-col">
                    <h4 class="footer-heading">Kategori Pengaduan</h4>
                    <ul class="footer-nav-list">
                        <li><a href="<?= $base_url; ?>buat-laporan.php?kategori=1">Jalan Rusak &amp; Berlubang</a></li>
                        <li><a href="<?= $base_url; ?>buat-laporan.php?kategori=2">Lampu Jalan Mati (PJU)</a></li>
                        <li><a href="<?= $base_url; ?>buat-laporan.php?kategori=3">Genangan Air &amp; Banjir</a></li>
                        <li><a href="<?= $base_url; ?>buat-laporan.php?kategori=4">Saluran Drainase Tersumbat</a></li>
                    </ul>
                </div>

                <!-- Kolom 4: Akses Khusus -->
                <div class="footer-col">
                    <h4 class="footer-heading">Akses Petugas</h4>
                    <p class="footer-meta-text">Khusus administrator dan dinas terkait pengelola laporan infrastruktur.</p>
                    <a href="<?= $base_url; ?>admin/login.php" class="btn btn-sm btn-footer-admin">
                        Masuk Panel Admin &rarr;
                    </a>
                </div>
            </div>

            <!-- Footer Bottom / Hak Cipta -->
            <div class="footer-bottom">
                <p>&copy; <?= date('Y'); ?> <strong>MAKASSAR AMAN</strong> &bull; <em>Sipakatau, Sipakainge', Sipakalebbi</em> untuk Kota Makassar.</p>
                <p class="footer-tech">Prototipe E-Government &bull; PHP Native &amp; MySQL</p>
            </div>
        </div>
    </footer>
</div><!-- /.site-wrapper -->

<?php if (!empty($enable_leaflet)): ?>
<!-- Leaflet JavaScript -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<?php endif; ?>

<?php if (!empty($enable_chartjs)): ?>
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<?php endif; ?>

<!-- Main JavaScript -->
<script src="<?= $base_url; ?>assets/js/script.js"></script>
</body>
</html>
