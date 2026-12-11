(() => {
    'use strict';

    const header = document.querySelector('.site-header');
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.getElementById('navigasi');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* Header: latar solid setelah halaman digulir */
    const syncHeader = () => {
        if (!header) return;
        header.classList.toggle('is-scrolled', window.scrollY > 28);
    };
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });

    /* Menu seluler */
    const closeMenu = () => {
        if (!header || !toggle) return;
        header.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('nav-open');
    };

    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = header.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(open));
            document.body.classList.toggle('nav-open', open);
        });
        nav.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeMenu();
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth > 960) closeMenu();
        });
    }

    /* Animasi masuk saat bagian terlihat */
    const revealItems = document.querySelectorAll('.reveal');
    if (revealItems.length) {
        if (reducedMotion || !('IntersectionObserver' in window)) {
            revealItems.forEach((item) => item.classList.add('is-visible'));
        } else {
            const revealObserver = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                });
            }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
            revealItems.forEach((item) => revealObserver.observe(item));
        }
    }

    /* Penanda bagian aktif pada navigasi */
    const navLinks = nav ? [...nav.querySelectorAll('a[href^="#"]')] : [];
    const sections = navLinks
        .map((link) => document.querySelector(link.getAttribute('href')))
        .filter(Boolean);

    if (sections.length) {
        const markActive = () => {
            const marker = window.scrollY + window.innerHeight * 0.28;
            let active = null;
            sections.forEach((section) => {
                if (section.offsetTop <= marker) active = section.id;
            });
            navLinks.forEach((link) => {
                const isActive = active && link.getAttribute('href') === `#${active}`;
                if (isActive) link.setAttribute('aria-current', 'true');
                else link.removeAttribute('aria-current');
            });
        };
        markActive();
        window.addEventListener('scroll', markActive, { passive: true });
    }

    /* Lightbox galeri */
    const dialog = document.getElementById('lightbox');
    const dialogImage = document.getElementById('lightbox-gambar');
    const dialogCaption = document.getElementById('lightbox-keterangan');
    const closeButton = dialog ? dialog.querySelector('.lightbox__close') : null;
    const galleryItems = document.querySelectorAll('.gallery figure');
    let lastTrigger = null;

    const openLightbox = (figure) => {
        if (!dialog || !dialogImage) return;
        const full = figure.dataset.full;
        const caption = figure.dataset.caption || '';
        if (!full) return;
        lastTrigger = figure;
        dialogImage.src = full;
        dialogImage.alt = caption;
        if (dialogCaption) dialogCaption.textContent = caption;
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', '');
        document.body.classList.add('nav-open');
    };

    const closeLightbox = () => {
        if (!dialog) return;
        if (typeof dialog.close === 'function') dialog.close();
        else dialog.removeAttribute('open');
        document.body.classList.remove('nav-open');
        if (lastTrigger) lastTrigger.focus();
    };

    galleryItems.forEach((figure) => {
        figure.addEventListener('click', () => openLightbox(figure));
        figure.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openLightbox(figure);
            }
        });
    });

    if (dialog) {
        if (closeButton) closeButton.addEventListener('click', closeLightbox);
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) closeLightbox();
        });
        dialog.addEventListener('close', () => {
            document.body.classList.remove('nav-open');
            if (lastTrigger) lastTrigger.focus();
        });
    }

    /* Tahun berjalan */
    const year = document.getElementById('tahun');
    if (year) year.textContent = String(new Date().getFullYear());
})();
