// TIKETIN · "Karcis" — gerak & interaksi beranda
(function () {
    'use strict';
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));

    /* ---------- Hero: slideshow + bar progres ---------- */
    const hero = document.querySelector('[data-hero]');
    if (hero) {
        const slides = $$('[data-slide]', hero);
        const bgs = $$('.kc-hero-bg', hero);
        const tickets = $$('[data-ticket]', hero);
        const bars = $$('[data-goto]', hero);
        const DUR = 6500;
        let cur = 0, timer = null, left = DUR, started = 0;
        hero.style.setProperty('--kc-dur', DUR + 'ms');

        const show = function (n) {
            n = (n + slides.length) % slides.length;
            [slides, bgs, tickets, bars].forEach(list => list.forEach((el, i) => el.classList.toggle('is-on', i === n)));
            bars.forEach((b, i) => b.classList.toggle('is-done', i < n));
            slides.forEach((s, i) => s.setAttribute('aria-hidden', i === n ? 'false' : 'true'));
            tickets.forEach((t, i) => t.tabIndex = i === n ? 0 : -1);
            // ulang animasi bar
            const bar = bars[n] && bars[n].querySelector('span');
            if (bar) { bar.style.display = 'none'; void bar.offsetWidth; bar.style.display = ''; }
            cur = n; left = DUR; schedule();
        };
        const schedule = function () {
            clearTimeout(timer);
            if (reduce || slides.length < 2 || hero.classList.contains('is-paused')) return;
            started = Date.now();
            timer = setTimeout(() => show(cur + 1), left);
        };
        const pause = function () { if (hero.classList.contains('is-paused')) return; hero.classList.add('is-paused'); clearTimeout(timer); left = Math.max(400, left - (Date.now() - started)); };
        const resume = function () { if (!hero.classList.contains('is-paused')) return; hero.classList.remove('is-paused'); schedule(); };

        bars.forEach(b => b.addEventListener('click', () => show(+b.dataset.goto)));
        const prev = hero.querySelector('[data-prev]'), next = hero.querySelector('[data-next]');
        if (prev) prev.addEventListener('click', () => show(cur - 1));
        if (next) next.addEventListener('click', () => show(cur + 1));
        hero.addEventListener('mouseenter', pause);
        hero.addEventListener('mouseleave', resume);
        document.addEventListener('visibilitychange', () => document.hidden ? pause() : resume());

        // geser (swipe) di HP
        let sx = null;
        hero.addEventListener('touchstart', e => { sx = e.touches[0].clientX; }, { passive: true });
        hero.addEventListener('touchend', e => {
            if (sx === null) return;
            const dx = e.changedTouches[0].clientX - sx;
            if (Math.abs(dx) > 50) show(cur + (dx < 0 ? 1 : -1));
            sx = null;
        });
        document.addEventListener('keydown', e => {
            if (!hero.matches(':hover')) return;
            if (e.key === 'ArrowRight') show(cur + 1);
            if (e.key === 'ArrowLeft') show(cur - 1);
        });
        show(0);
    }

    /* ---------- Tiket 3D: miring mengikuti kursor ---------- */
    const stage = document.querySelector('[data-tilt]');
    if (stage && !reduce) {
        const area = stage.closest('[data-hero]') || stage;
        let raf = 0, tx = 0, ty = 0, x = 0, y = 0;
        const loop = function () {
            x += (tx - x) * 0.09; y += (ty - y) * 0.09;
            $$('[data-ticket]', stage).forEach(t => {
                t.style.setProperty('--ry', (x * 18).toFixed(2) + 'deg');
                t.style.setProperty('--rx', (-y * 14).toFixed(2) + 'deg');
                t.style.setProperty('--sx', (50 - x * 60).toFixed(1) + '%');
            });
            raf = Math.abs(tx - x) + Math.abs(ty - y) > 0.001 ? requestAnimationFrame(loop) : 0;
        };
        const kick = () => { if (!raf) raf = requestAnimationFrame(loop); };
        area.addEventListener('pointermove', e => {
            const r = stage.getBoundingClientRect();
            tx = Math.max(-1, Math.min(1, (e.clientX - (r.left + r.width / 2)) / (r.width / 1.2)));
            ty = Math.max(-1, Math.min(1, (e.clientY - (r.top + r.height / 2)) / (r.height / 1.2)));
            kick();
        });
        area.addEventListener('pointerleave', () => { tx = 0; ty = 0; kick(); });
    }

    /* ---------- Poster kecil ikut miring ---------- */
    if (!reduce && window.matchMedia('(hover: hover)').matches) {
        $$('[data-tilt-sm]').forEach(el => {
            el.addEventListener('pointermove', e => {
                const r = el.getBoundingClientRect();
                el.style.setProperty('--ry', (((e.clientX - r.left) / r.width - .5) * 14).toFixed(1) + 'deg');
                el.style.setProperty('--rx', (-((e.clientY - r.top) / r.height - .5) * 12).toFixed(1) + 'deg');
            });
            el.addEventListener('pointerleave', () => { el.style.setProperty('--ry', '0deg'); el.style.setProperty('--rx', '0deg'); });
        });
    }

    /* ---------- Muncul saat discroll ---------- */
    const rv = $$('[data-reveal]');
    if ('IntersectionObserver' in window && !reduce) {
        const io = new IntersectionObserver(entries => entries.forEach(en => {
            if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
        }), { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
        rv.forEach(el => io.observe(el));
    } else {
        rv.forEach(el => el.classList.add('is-in'));
    }

    /* ---------- Rail: seret dengan mouse + tombol panah ---------- */
    $$('[data-drag]').forEach(rail => {
        let down = false, startX = 0, startL = 0, moved = 0, v = 0, lastX = 0, lastT = 0;
        rail.addEventListener('pointerdown', e => {
            if (e.pointerType !== 'mouse') return;
            down = true; moved = 0; startX = lastX = e.clientX; startL = rail.scrollLeft; lastT = performance.now();
        });
        window.addEventListener('pointermove', e => {
            if (!down) return;
            const dx = e.clientX - startX;
            moved = Math.max(moved, Math.abs(dx));
            if (moved > 6) rail.classList.add('is-dragging');
            rail.scrollLeft = startL - dx;
            const now = performance.now();
            v = (e.clientX - lastX) / Math.max(1, now - lastT); lastX = e.clientX; lastT = now;
        });
        window.addEventListener('pointerup', () => {
            if (!down) return;
            down = false;
            // luncuran (momentum)
            let speed = -v * 16;
            const glide = () => { if (Math.abs(speed) < .5) return; rail.scrollLeft += speed; speed *= .92; requestAnimationFrame(glide); };
            if (!reduce) requestAnimationFrame(glide);
            setTimeout(() => rail.classList.remove('is-dragging'), 30);
        });
        rail.addEventListener('click', e => { if (moved > 6) { e.preventDefault(); e.stopPropagation(); } }, true);
    });
    $$('[data-rail-prev],[data-rail-next]').forEach(btn => {
        const rail = document.querySelector(btn.dataset.railPrev || btn.dataset.railNext);
        if (!rail) return;
        btn.addEventListener('click', () => rail.scrollBy({ left: (btn.dataset.railPrev ? -1 : 1) * rail.clientWidth * .8, behavior: 'smooth' }));
    });

    /* ---------- Hitung mundur pembukaan penjualan ---------- */
    const counters = $$('[data-until]');
    if (counters.length) {
        const pad = n => String(n).padStart(2, '0');
        const tick = () => counters.forEach(el => {
            let s = Math.max(0, Math.floor((new Date(el.dataset.until) - Date.now()) / 1000));
            const d = Math.floor(s / 86400); s %= 86400;
            const h = Math.floor(s / 3600); s %= 3600;
            el.textContent = (d ? d + 'h ' : '') + pad(h) + ' : ' + pad(Math.floor(s / 60)) + ' : ' + pad(s % 60);
        });
        tick(); setInterval(tick, 1000);
    }

    /* ---------- Kupon: tanda "Tersalin" ---------- */
    document.addEventListener('click', e => {
        const b = e.target.closest('.kc-coupon-code');
        if (!b) return;
        const label = b.querySelector('span');
        b.classList.add('is-copied');
        if (label) { label.dataset.orig = label.dataset.orig || label.innerHTML; label.innerHTML = '<i class="bi bi-check2"></i> Tersalin'; }
        clearTimeout(b._t);
        b._t = setTimeout(() => { b.classList.remove('is-copied'); if (label) label.innerHTML = label.dataset.orig; }, 1800);
    });
})();
