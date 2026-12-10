/* TripSummit — interaksi front-end (tanpa dependensi selain Bootstrap; jQuery hanya untuk Magnific Popup). */
(function () {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* Header: bayangan saat halaman digulir */
    const header = $('.site-header');
    const toTop = $('.to-top');
    const onScroll = () => {
        const y = window.scrollY;
        header?.classList.toggle('is-scrolled', y > 8);
        toTop?.classList.toggle('is-visible', y > 600);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    toTop?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));

    /* Hero slider: crossfade otomatis + titik navigasi */
    $$('[data-hero]').forEach(hero => {
        const slides = $$('.hero-slide', hero);
        const texts = $$('[data-hero-text]', hero);
        const dots = $$('.hero-dots button', hero);
        if (slides.length < 2) return;
        let i = 0, timer = null;
        const go = n => {
            i = (n + slides.length) % slides.length;
            slides.forEach((s, k) => s.classList.toggle('is-active', k === i));
            texts.forEach((t, k) => { t.hidden = k !== i; });
            dots.forEach((d, k) => { d.classList.toggle('is-active', k === i); d.setAttribute('aria-current', k === i ? 'true' : 'false'); });
        };
        const start = () => { if (!reduceMotion) { stop(); timer = setInterval(() => go(i + 1), 6500); } };
        const stop = () => timer && clearInterval(timer);
        dots.forEach((d, k) => d.addEventListener('click', () => { go(k); start(); }));
        hero.addEventListener('mouseenter', stop);
        hero.addEventListener('mouseleave', start);
        document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
        start();
    });

    /* Carousel scroll-snap: tombol prev/next */
    $$('[data-carousel]').forEach(wrap => {
        const track = $('.carousel-track', wrap);
        if (!track) return;
        const step = () => (track.firstElementChild?.getBoundingClientRect().width || 300) + 24;
        $('[data-prev]', wrap)?.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));
        $('[data-next]', wrap)?.addEventListener('click', () => track.scrollBy({ left: step(), behavior: 'smooth' }));
    });

    /* Animasi muncul saat terlihat */
    const revealEls = $$('[data-reveal]');
    if ('IntersectionObserver' in window && !reduceMotion) {
        const io = new IntersectionObserver(entries => {
            entries.forEach(e => {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
        revealEls.forEach((el, idx) => {
            const d = el.dataset.revealDelay;
            if (d) el.style.transitionDelay = d + 'ms';
            io.observe(el);
        });
    } else {
        revealEls.forEach(el => el.classList.add('is-in'));
    }

    /* Tampilkan/sembunyikan password */
    $$('.toggle-password').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = btn.closest('.password-wrap, .input-group')?.querySelector('input');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            const icon = $('i', btn);
            icon?.classList.toggle('fa-eye', !show);
            icon?.classList.toggle('fa-eye-slash', show);
        });
    });

    /* Toast notifikasi */
    const dismiss = t => { t.classList.add('is-leaving'); setTimeout(() => t.remove(), 300); };
    $$('.ts-toast').forEach((t, k) => {
        $('.t-close', t)?.addEventListener('click', () => dismiss(t));
        setTimeout(() => dismiss(t), 6000 + k * 400);
    });

    /* Select / input yang langsung submit form */
    $$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form?.requestSubmit ? el.form.requestSubmit() : el.form?.submit()));

    /* Konfirmasi aksi berbahaya */
    document.addEventListener('click', e => {
        const el = e.target.closest('[data-confirm]');
        if (el && el.tagName !== 'FORM' && !window.confirm(el.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); }
    });
    $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!window.confirm(f.dataset.confirm)) e.preventDefault(); }));

    /* Upload: tampilkan nama file terpilih */
    $$('.upload-tile input[type=file]').forEach(inp => {
        inp.addEventListener('change', () => {
            const label = $('[data-file-label]', inp.closest('.upload-tile'));
            if (label && inp.files.length) label.textContent = inp.files[0].name;
        });
    });

    /* Scrollspy untuk sub-navigasi (halaman paket) */
    const spy = $('[data-scrollspy]');
    if (spy && 'IntersectionObserver' in window) {
        const links = $$('a[href^="#"]', spy);
        const map = new Map(links.map(a => [a.getAttribute('href').slice(1), a]));
        const sections = [...map.keys()].map(id => document.getElementById(id)).filter(Boolean);
        const setActive = id => {
            links.forEach(a => a.classList.toggle('active', a.getAttribute('href') === '#' + id));
            const a = map.get(id);
            if (a) a.parentElement.parentElement.scrollTo({ left: a.offsetLeft - 16, behavior: 'smooth' });
        };
        const io = new IntersectionObserver(entries => {
            const vis = entries.filter(e => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
            if (vis[0]) setActive(vis[0].target.id);
        }, { rootMargin: '-35% 0px -55% 0px' });
        sections.forEach(s => io.observe(s));
    }

    /* Filter galeri (pengganti mixitup) */
    $$('[data-filter-group]').forEach(group => {
        const target = document.getElementById(group.dataset.filterGroup);
        if (!target) return;
        $$('button[data-filter]', group).forEach(btn => btn.addEventListener('click', () => {
            $$('button', group).forEach(b => { b.classList.toggle('active', b === btn); b.setAttribute('aria-pressed', b === btn); });
            const f = btn.dataset.filter;
            $$('[data-group]', target).forEach(item => item.classList.toggle('is-hidden', f !== '*' && item.dataset.group !== f));
        }));
    });

    /* Tampilkan lebih banyak item tersembunyi */
    $$('[data-show-more]').forEach(btn => btn.addEventListener('click', () => {
        const box = document.getElementById(btn.dataset.showMore);
        const n = parseInt(btn.dataset.step || '5', 10);
        const hidden = $$('.is-hidden[data-more]', box).slice(0, n);
        hidden.forEach(el => el.classList.remove('is-hidden'));
        if (!$$('.is-hidden[data-more]', box).length) btn.remove();
    }));

    /* Lightbox (Magnific Popup bila tersedia) */
    if (window.jQuery && jQuery.fn.magnificPopup) {
        const groups = new Set($$('.magnific').map(a => a.closest('[data-gallery]') || document.body));
        groups.forEach(root => {
            jQuery(root).find('.magnific').filter(function () { return (this.closest('[data-gallery]') || document.body) === root; })
                .magnificPopup({ type: 'image', gallery: { enabled: true }, mainClass: 'mfp-fade', removalDelay: 160 });
        });
        jQuery('.video-popup').magnificPopup({ type: 'iframe', mainClass: 'mfp-fade', removalDelay: 160 });
    }

    /* Tutup offcanvas saat link dipilih (navigasi anchor) */
    $$('.offcanvas a[href^="#"]').forEach(a => a.addEventListener('click', () => {
        const oc = a.closest('.offcanvas');
        if (oc && window.bootstrap) bootstrap.Offcanvas.getOrCreateInstance(oc).hide();
    }));
})();
