/**
 * ====================================================================
 * MAKASSAR AMAN - Client-Side JavaScript
 * Pure Vanilla JavaScript (No Frameworks)
 * ====================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile Menu Toggle
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = navMenu.classList.toggle('active');
            navToggle.classList.toggle('active');
            navToggle.setAttribute('aria-expanded', isOpen);
        });

        document.addEventListener('click', function (e) {
            if (!navMenu.contains(e.target) && !navToggle.contains(e.target)) {
                navMenu.classList.remove('active');
                navToggle.classList.remove('active');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && navMenu.classList.contains('active')) {
                navMenu.classList.remove('active');
                navToggle.classList.remove('active');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // 2. Efek 3D Parallax Halus pada Hero Section
    const heroSection = document.querySelector('.unified-jogja-hero');
    const heroArtwork = document.querySelector('.unified-hero-artwork-img');
    const heroContent = document.querySelector('.unified-hero-overlay .editorial-hero-content');

    if (heroSection && heroArtwork && window.innerWidth > 960) {
        heroSection.addEventListener('mousemove', function (e) {
            const rect = heroSection.getBoundingClientRect();
            const relX = (e.clientX - rect.left) / rect.width - 0.5;
            const relY = (e.clientY - rect.top) / rect.height - 0.5;
            heroArtwork.style.transform = `perspective(1200px) rotateY(${relX * 2.4}deg) rotateX(${-relY * 1.8}deg) translate3d(${relX * -10}px, ${relY * -6}px, 0)`;
            if (heroContent) {
                heroContent.style.transform = `translate3d(${relX * 8}px, ${relY * 5}px, 18px)`;
            }
        });
        heroSection.addEventListener('mouseleave', function () {
            heroArtwork.style.transform = '';
            if (heroContent) heroContent.style.transform = '';
        });
    }

    // 3. Efek 3D Interactive Micro-Tilt pada Kartu (Statistik, Layanan, Tiket)
    const tiltCards = document.querySelectorAll('.tilt-3d');
    tiltCards.forEach(function (card) {
        card.addEventListener('mousemove', function (e) {
            if (window.innerWidth <= 768) return;
            const rect = card.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width - 0.5;
            const y = (e.clientY - rect.top) / rect.height - 0.5;
            card.style.transform = `perspective(900px) rotateY(${x * 7}deg) rotateX(${-y * 7}deg) translateY(-4px)`;
        });
        card.addEventListener('mouseleave', function () {
            card.style.transform = '';
        });
    });

    // 4. Animated Counter Angka Statistik
    const counters = document.querySelectorAll('.count-up[data-target]');
    counters.forEach(function (el) {
        const target = parseInt(el.getAttribute('data-target'), 10) || 0;
        if (target === 0) {
            el.textContent = '0';
            return;
        }
        const duration = 950;
        const startTime = performance.now();
        function step(now) {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(eased * target).toLocaleString('id-ID');
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    });
});
