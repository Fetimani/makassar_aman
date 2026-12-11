<?php
// index.php - Halaman Utama (Beranda) MAKASSAR AMAN (Jogja-Inspired Clean Cream Editorial + Makassar Cultural Identity)
$page_title = "MAKASSAR AMAN - Sistem Informasi Pemetaan & Pelaporan Infrastruktur Kota Makassar";
$active_page = "beranda";
$base_url = "./";

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$stat_total = 0;
$stat_menunggu = 0;
$stat_proses = 0;
$stat_selesai = 0;
$recent_reports = [];

try {
    $stmtSum = $pdo->query("SELECT status, COUNT(*) AS jml FROM laporan WHERE status IN ('Menunggu','Diproses','Selesai') GROUP BY status");
    while ($row = $stmtSum->fetch()) {
        $jml = (int)$row['jml'];
        $stat_total += $jml;
        if ($row['status'] === 'Menunggu') {
            $stat_menunggu = $jml;
        } elseif ($row['status'] === 'Diproses') {
            $stat_proses = $jml;
        } elseif ($row['status'] === 'Selesai') {
            $stat_selesai = $jml;
        }
    }

    $stmtRecent = $pdo->query("SELECT l.id_laporan, l.kode_laporan, l.id_kategori, l.deskripsi,
                                      l.alamat, l.kecamatan, l.status, l.tanggal_laporan, k.nama_kategori
                               FROM laporan l
                               JOIN kategori k ON l.id_kategori = k.id_kategori
                               WHERE l.status IN ('Menunggu','Diproses','Selesai')
                               ORDER BY l.tanggal_laporan DESC
                               LIMIT 3");
    $recent_reports = $stmtRecent->fetchAll();
} catch (PDOException $e) {
    error_log("Error in index.php query: " . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- ====================================================================
     1. Hero Section (Ilustrasi Menyatu Penuh Layar & Gelombang Mengalir Ala Budaya Jogja)
     ==================================================================== -->
<section class="hero unified-jogja-hero">
    <!-- Lapisan Gambar Ilustrasi Menyatu Penuh (Pasangan Adat + Pinisi + Gelombang Panjang) -->
    <div class="unified-hero-artwork-wrap">
        
        <img src="assets/images/hero-makassar-mulus-v7.png?v=1"
             alt="Ilustrasi Pasangan Adat Makassar, Perahu Pinisi, dan Gelombang Laut"
             class="unified-hero-artwork-img float-gentle">
    </div>

    <!-- Konten Teks & Tombol Interaktif di Sisi Kanan Atas Gelombang -->
    <div class="container unified-hero-overlay">
        <div class="unified-hero-spacer" aria-hidden="true"></div>
        <div class="editorial-hero-content reveal-up delay-1">
            <div class="editorial-pill-tag">
                <span class="tag-dot"></span>
                <span>Layanan Publik &bull; Kota Makassar</span>
            </div>

            <h1 class="editorial-hero-title">
                <span class="emerald-line">Tabe', Mari Jaga</span>
                <span class="maroon-line">Makassar Aman</span>
                <span class="emerald-line">&amp; Nyaman Bersama</span>
            </h1>

            <p class="editorial-hero-desc">
                Laporkan kerusakan jalan, lampu jalan padam, genangan air, dan saluran tersumbat. Bersama warga dan pemerintah merawat fasilitas umum <strong>Kota Daeng</strong>.
            </p>

            <div class="editorial-hero-actions">
                <a href="buat-laporan.php" class="btn-pill btn-pill-terracotta">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="16"></line>
                        <line x1="8" y1="12" x2="16" y2="12"></line>
                    </svg>
                    <span>Buat Laporan Sekarang</span>
                </a>
                <a href="peta.php" class="btn-pill btn-pill-outline">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                        <line x1="8" y1="2" x2="8" y2="18"></line>
                        <line x1="16" y1="6" x2="16" y2="22"></line>
                    </svg>
                    <span>Lihat Peta Laporan</span>
                </a>
            </div>

        </div>
    </div>
</section>

<!-- ====================================================================
     2. Ringkasan Statistik
     ==================================================================== -->
<section class="stats-section">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card total reveal-up tilt-3d">
                <div class="stat-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Total Laporan Masuk</span>
                    <span class="stat-number count-up" data-target="<?= (int)$stat_total; ?>"><?= (int)$stat_total; ?></span>
                </div>
            </div>

            <div class="stat-card menunggu reveal-up delay-1 tilt-3d">
                <div class="stat-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Laporan Menunggu</span>
                    <span class="stat-number count-up" data-target="<?= (int)$stat_menunggu; ?>"><?= (int)$stat_menunggu; ?></span>
                </div>
            </div>

            <div class="stat-card proses reveal-up delay-2 tilt-3d">
                <div class="stat-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <polyline points="1 20 1 14 7 14"></polyline>
                        <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                    </svg>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Sedang Diproses</span>
                    <span class="stat-number count-up" data-target="<?= (int)$stat_proses; ?>"><?= (int)$stat_proses; ?></span>
                </div>
            </div>

            <div class="stat-card selesai reveal-up delay-3 tilt-3d">
                <div class="stat-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Laporan Selesai</span>
                    <span class="stat-number count-up" data-target="<?= (int)$stat_selesai; ?>"><?= (int)$stat_selesai; ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ====================================================================
     4. Laporan Terbaru
     ==================================================================== -->
<section class="section" id="laporan-terbaru">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">Aktivitas Terkini</span>
            <h2 class="section-title">Laporan Infrastruktur Terbaru</h2>
            <p class="section-subtitle">
                Pantau pengaduan permasalahan fasilitas publik yang baru saja dikirimkan oleh warga Kota Makassar.
            </p>
        </div>

        <?php if (!empty($recent_reports)): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
                <?php foreach ($recent_reports as $rep): ?>
                    <?php
                    $rep_badge = 'badge-status-menunggu';
                    if ($rep['status'] === 'Diproses') $rep_badge = 'badge-status-proses';
                    elseif ($rep['status'] === 'Selesai') $rep_badge = 'badge-status-selesai';
                    ?>
                    <div class="recent-report-card">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; gap: 8px;">
                            <span class="recent-cat-pill">
                                <?= htmlspecialchars($rep['nama_kategori']); ?>
                            </span>
                            <span class="badge-status <?= $rep_badge; ?>" style="font-size: 11px;">
                                <?= htmlspecialchars($rep['status']); ?>
                            </span>
                        </div>
                        <div style="font-family: monospace; font-size: 13.5px; font-weight: 700; color: var(--emerald); margin-bottom: 6px;">
                            <?= htmlspecialchars($rep['kode_laporan']); ?>
                        </div>
                        <div style="font-size: 13.5px; font-weight: 600; color: var(--navy); margin-bottom: 8px;">
                            <?= htmlspecialchars($rep['alamat']); ?>, Kec. <?= htmlspecialchars($rep['kecamatan']); ?>
                        </div>
                        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.55; margin-bottom: 16px; flex-grow: 1;">
                            <?= htmlspecialchars(mb_strimwidth($rep['deskripsi'], 0, 110, '...')); ?>
                        </p>
                        <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border-color); font-size: 12px;">
                            <span style="color: var(--text-light);"><?= formatTanggalIndonesia($rep['tanggal_laporan']); ?></span>
                            <a href="cek-status.php?kode=<?= urlencode($rep['kode_laporan']); ?>" style="color: var(--terracotta); font-weight: 700;">
                                Cek Progres &rarr;
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="text-align: center; margin-top: 28px;">
                <a href="peta.php" class="btn-pill btn-pill-outline" style="padding: 10px 22px; font-size: 13.5px;">
                    Lihat Seluruh Laporan di Peta &rarr;
                </a>
            </div>
        <?php else: ?>
            <div class="empty-state-box">
                <div class="empty-state-icon">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                        <path d="M7 15h0M2 9.5h20"></path>
                    </svg>
                </div>
                <h3 class="empty-state-title">Belum Ada Laporan Masuk</h3>
                <p class="empty-state-text">
                    Saat ini belum ada pengaduan infrastruktur yang tercatat di dalam sistem. Jadilah warga pertama yang berpartisipasi melaporkan kendala di sekitar Anda!
                </p>
                <a href="buat-laporan.php" class="btn-pill btn-pill-terracotta">
                    <span>+ Mulai Buat Laporan Pertama</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ====================================================================
     6. Layanan Publik & Budaya (Maskot Dara Makassar Menyapa Tabe' + 6 Tile Interaktif)
     ==================================================================== -->
<section class="section layanan-budaya-section" id="kategori-panduan-layanan">
    <div class="container layanan-budaya-grid">
        <!-- Sisi Kiri: Maskot Dara Makassar Gesture Tabe' / Sopan -->
        <div class="layanan-mascot-wrap reveal-up">
            
            <img src="assets/images/dara-makassar-mulus-v7.png?v=1"
                 alt="Maskot Dara Makassar Menyapa Tabe dengan Baju Bodo"
                 class="layanan-mascot-img float-gentle">
        </div>

        <!-- Sisi Kanan: Judul Editorial + 6 Kotak Layanan dengan Tombol Panah / Penjelasan -->
        <div class="layanan-content-wrap reveal-up delay-1">
            <div class="layanan-heading-row">
                <svg class="layanan-pinisi-icon" width="44" height="36" viewBox="0 0 64 52" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M28 6L12 34h16V6zm4 5v23h15L32 11z" fill="#F4D58D" stroke="#1E292B" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M47 16l10 18H47V16z" fill="#FAF6EB" stroke="#1E292B" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M6 36h52l-7 9H13l-7-9z" fill="#8B5A2B" stroke="#1E292B" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M2 47c10-3 20 3 30 0s20 3 30 0" stroke="#0B5D51" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
                <h2 class="layanan-editorial-title">Kategori &amp; Panduan Layanan</h2>
            </div>

            <p class="layanan-editorial-subtitle">
                Klik salah satu kartu layanan di bawah ini untuk melihat penjelasan lengkapnya secara langsung.
            </p>

            <!-- Grid 3x2 Kotak Layanan Putih Interaktif (Expandable Drawer) -->
            <div class="layanan-tiles-grid" id="layananTilesGrid">
                <button type="button" class="layanan-tile-card tilt-3d" data-layanan="jalan" aria-expanded="false">
                    <div class="layanan-tile-icon tile-emerald">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 20L8 4h8l4 16"></path>
                            <line x1="12" y1="7" x2="12" y2="10"></line>
                            <line x1="12" y1="14" x2="12" y2="17"></line>
                            <path d="M16 14l3-2 2 3"></path>
                        </svg>
                    </div>
                    <span class="layanan-tile-label">Jalan Rusak <span class="arrow-chevron">&#9662;</span></span>
                </button>

                <button type="button" class="layanan-tile-card tilt-3d" data-layanan="lampu" aria-expanded="false">
                    <div class="layanan-tile-icon tile-gold">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21h6"></path>
                            <path d="M12 21V7a4 4 0 0 1 4-4h2"></path>
                            <path d="M15 6h5l-1 3h-3z"></path>
                            <path d="M16 11l-1 3m3-3l1 3" stroke="#D99B26"></path>
                        </svg>
                    </div>
                    <span class="layanan-tile-label">Lampu Jalan <span class="arrow-chevron">&#9662;</span></span>
                </button>

                <button type="button" class="layanan-tile-card tilt-3d" data-layanan="genangan" aria-expanded="false">
                    <div class="layanan-tile-icon tile-blue">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3.5l4.5 5a6.5 6.5 0 1 1-9 0l4.5-5z"></path>
                            <path d="M4 19c2.5-1.5 5.5 1.5 8 0s5.5 1.5 8 0"></path>
                        </svg>
                    </div>
                    <span class="layanan-tile-label">Genangan Air <span class="arrow-chevron">&#9662;</span></span>
                </button>

                <button type="button" class="layanan-tile-card tilt-3d" data-layanan="saluran" aria-expanded="false">
                    <div class="layanan-tile-icon tile-slate">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                            <circle cx="12" cy="11" r="4"></circle>
                            <path d="M9 15v4m3-4v5m3-5v4" stroke="#0284C7"></path>
                        </svg>
                    </div>
                    <span class="layanan-tile-label">Saluran Air <span class="arrow-chevron">&#9662;</span></span>
                </button>

                <button type="button" class="layanan-tile-card tilt-3d" data-layanan="kecamatan" aria-expanded="false">
                    <div class="layanan-tile-icon tile-terracotta">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                            <circle cx="15" cy="10" r="3" fill="#D6492C" stroke="#FFFFFF" stroke-width="1.5"></circle>
                        </svg>
                    </div>
                    <span class="layanan-tile-label">15 Kecamatan <span class="arrow-chevron">&#9662;</span></span>
                </button>

                <button type="button" class="layanan-tile-card tilt-3d" data-layanan="tiket" aria-expanded="false">
                    <div class="layanan-tile-icon tile-maroon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="3" width="14" height="18" rx="2"></rect>
                            <line x1="8" y1="8" x2="14" y2="8"></line>
                            <line x1="8" y1="12" x2="12" y2="12"></line>
                            <circle cx="17" cy="17" r="4" fill="#0B5D51" stroke="#FFFFFF" stroke-width="1.5"></circle>
                            <polyline points="15.5 17 16.6 18.1 18.8 15.8" stroke="#FFFFFF" stroke-width="1.6"></polyline>
                        </svg>
                    </div>
                    <span class="layanan-tile-label">Lacak Tiket <span class="arrow-chevron">&#9662;</span></span>
                </button>
            </div>

            <!-- Panel Penjelasan Muncul di Tempat Saat Tile / Panah Diklik -->
            <div class="layanan-detail-drawer" id="layananDetailDrawer" hidden>
                <div class="layanan-detail-head">
                    <div>
                        <span class="layanan-detail-tag" id="layananDetailTag">Fokus Layanan</span>
                        <h3 class="layanan-detail-title" id="layananDetailTitle">Jalan Rusak</h3>
                    </div>
                    <button type="button" class="layanan-detail-close" id="layananDetailClose" aria-label="Tutup penjelasan">&times;</button>
                </div>
                <p class="layanan-detail-text" id="layananDetailText"></p>
                <div class="layanan-detail-foot">
                    <a href="buat-laporan.php?kategori=1" class="layanan-detail-cta" id="layananDetailCta">
                        Laporkan Masalah Ini &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const layananData = {
        jalan: {
            tag: 'Kategori 1 • Fokus Pelayanan',
            title: 'Jalan Rusak',
            desc: 'Jalanan berlubang, aspal retak, amblas, atau bergelombang yang berpotensi membahayakan keselamatan pengguna jalan dan pengendara di wilayah Kota Makassar.',
            ctaText: 'Laporkan Masalah Ini →',
            ctaHref: 'buat-laporan.php?kategori=1'
        },
        lampu: {
            tag: 'Kategori 2 • Fokus Pelayanan',
            title: 'Lampu Jalan Mati',
            desc: 'Lampu Penerangan Jalan Umum (PJU) yang padam total, berkedip, rusak, atau kabel penerangan yang membahayakan mobilitas warga di malam hari.',
            ctaText: 'Laporkan Masalah Ini →',
            ctaHref: 'buat-laporan.php?kategori=2'
        },
        genangan: {
            tag: 'Kategori 3 • Fokus Pelayanan',
            title: 'Genangan Air',
            desc: 'Air meluap dan menggenangi ruas jalan atau pemukiman warga saat dan setelah hujan akibat kontur jalan atau daya serap air yang buruk.',
            ctaText: 'Laporkan Masalah Ini →',
            ctaHref: 'buat-laporan.php?kategori=3'
        },
        saluran: {
            tag: 'Kategori 4 • Fokus Pelayanan',
            title: 'Saluran Tersumbat',
            desc: 'Drainase, gorong-gorong, atau got yang tertutup tumpukan sampah, sedimentasi lumpur tebal, atau penyumbatan konstruksi fisik.',
            ctaText: 'Laporkan Masalah Ini →',
            ctaHref: 'buat-laporan.php?kategori=4'
        },
        kecamatan: {
            tag: 'Cakupan Wilayah • Kota Daeng',
            title: 'Cakupan 15 Kecamatan Makassar',
            desc: 'Mencakup seluruh 15 kecamatan (Tamalanrea, Biringkanaya, Manggala, Panakkukang, Rappocini, Makassar, Mamajang, Mariso, Tamalate, Ujung Pandang, Wajo, Bontoala, Tallo, Ujung Tanah, dan Kepulauan Sangkarrang) lengkap dengan pemetaan koordinat spasial.',
            ctaText: 'Buka Peta Sebaran 15 Kecamatan →',
            ctaHref: 'peta.php'
        },
        tiket: {
            tag: 'Transparansi Layanan • Tanpa Login',
            title: 'Lacak Progres Tiket Pengaduan',
            desc: 'Setiap pengaduan memperoleh kode tiket unik (format MKS-YYYYMMDD-XXXX) yang tersimpan otomatis di browser Anda untuk memantau status Menunggu, Diproses, hingga Selesai beserta catatan petugas.',
            ctaText: 'Buka Halaman Cek Status →',
            ctaHref: 'cek-status.php'
        }
    };

    const cards = document.querySelectorAll('.layanan-tile-card[data-layanan]');
    const drawer = document.getElementById('layananDetailDrawer');
    const tagEl = document.getElementById('layananDetailTag');
    const titleEl = document.getElementById('layananDetailTitle');
    const textEl = document.getElementById('layananDetailText');
    const ctaEl = document.getElementById('layananDetailCta');
    const closeBtn = document.getElementById('layananDetailClose');
    let activeKey = null;

    function closeDrawer() {
        drawer.hidden = true;
        activeKey = null;
        cards.forEach(c => {
            c.classList.remove('is-active');
            c.setAttribute('aria-expanded', 'false');
        });
    }

    cards.forEach(card => {
        card.addEventListener('click', function () {
            const key = this.getAttribute('data-layanan');
            if (activeKey === key && !drawer.hidden) {
                closeDrawer();
                return;
            }
            const info = layananData[key];
            if (!info) return;

            activeKey = key;
            cards.forEach(c => {
                const isThis = c === this;
                c.classList.toggle('is-active', isThis);
                c.setAttribute('aria-expanded', isThis ? 'true' : 'false');
            });

            tagEl.textContent = info.tag;
            titleEl.textContent = info.title;
            textEl.textContent = info.desc;
            ctaEl.textContent = info.ctaText;
            ctaEl.href = info.ctaHref;

            drawer.hidden = false;
            drawer.classList.remove('drawer-pop');
            void drawer.offsetWidth;
            drawer.classList.add('drawer-pop');
        });
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', closeDrawer);
    }
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
