// TIKETIN – interaksi tampilan aplikasi
(function () {
    'use strict';

    // Toast kecil
    window.tkToast = function (msg) {
        let el = document.querySelector('.tk-toast');
        if (!el) { el = document.createElement('div'); el.className = 'tk-toast'; document.body.appendChild(el); }
        el.textContent = msg; el.classList.add('show');
        clearTimeout(el._t); el._t = setTimeout(() => el.classList.remove('show'), 1800);
    };

    // Salin teks: <button data-copy="ABC">
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-copy]');
        if (!btn) return;
        e.preventDefault();
        const text = btn.getAttribute('data-copy');
        const done = () => window.tkToast('Disalin: ' + text);
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done, done);
        } else {
            const ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); } catch (err) { /* abaikan */ }
            ta.remove(); done();
        }
    });

    // Filter daftar: <input data-filter-list="#id"> dengan item [data-filter-item]
    document.querySelectorAll('[data-filter-list]').forEach(function (input) {
        const root = document.querySelector(input.getAttribute('data-filter-list'));
        if (!root) return;
        input.addEventListener('input', function () {
            const q = input.value.trim().toLowerCase();
            root.querySelectorAll('[data-filter-item]').forEach(function (it) {
                it.style.display = !q || it.getAttribute('data-filter-item').includes(q) ? '' : 'none';
            });
            root.querySelectorAll('[data-filter-group]').forEach(function (g) {
                const any = Array.from(g.querySelectorAll('[data-filter-item]')).some(i => i.style.display !== 'none');
                g.style.display = any ? '' : 'none';
            });
        });
    });

    // Banner carousel: titik indikator + geser otomatis
    document.querySelectorAll('[data-carousel]').forEach(function (track) {
        const dots = document.querySelector(track.getAttribute('data-carousel'));
        const items = Array.from(track.children);
        if (!items.length) return;
        if (dots) { dots.innerHTML = items.map(() => '<span></span>').join(''); }
        const update = function () {
            const center = track.scrollLeft + track.clientWidth / 2;
            let idx = 0, best = Infinity;
            items.forEach(function (it, i) { const c = it.offsetLeft + it.clientWidth / 2; const d = Math.abs(c - center); if (d < best) { best = d; idx = i; } });
            if (dots) Array.from(dots.children).forEach((d, i) => d.classList.toggle('on', i === idx));
            track._idx = idx;
        };
        track.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
        update();
        let timer = setInterval(function () {
            if (document.hidden) return;
            const next = items[((track._idx || 0) + 1) % items.length];
            track.scrollTo({ left: next.offsetLeft - (track.clientWidth - next.clientWidth) / 2, behavior: 'smooth' });
        }, 5000);
        track.addEventListener('pointerdown', function () { clearInterval(timer); }, { once: true });
    });

    // Tampilan grid / list (diingat per perangkat)
    const layoutBtns = document.querySelectorAll('[data-layout]');
    if (layoutBtns.length) {
        const target = document.querySelector('[data-layout-target]');
        const apply = function (mode) {
            if (!target) return;
            target.classList.toggle('tk-grid', mode === 'grid');
            target.classList.toggle('tk-list', mode === 'list');
            layoutBtns.forEach(b => b.classList.toggle('active', b.dataset.layout === mode));
            try { localStorage.setItem('tk_layout', mode); } catch (e) { /* abaikan */ }
        };
        let saved = 'grid';
        try { saved = localStorage.getItem('tk_layout') || 'grid'; } catch (e) { /* abaikan */ }
        apply(saved);
        layoutBtns.forEach(b => b.addEventListener('click', () => apply(b.dataset.layout)));
    }

    // Stepper jumlah tiket: <div class="tk-stepper"><button data-step="-1">…<input>…<button data-step="1">
    document.querySelectorAll('.tk-stepper').forEach(function (st) {
        const input = st.querySelector('input');
        const max = parseInt(input.getAttribute('max') || '0', 10);
        const sync = function () {
            const v = parseInt(input.value || '0', 10);
            st.querySelector('[data-step="-1"]').disabled = v <= 0;
            st.querySelector('[data-step="1"]').disabled = v >= max;
        };
        st.addEventListener('click', function (e) {
            const b = e.target.closest('[data-step]');
            if (!b) return;
            const v = Math.min(max, Math.max(0, parseInt(input.value || '0', 10) + parseInt(b.dataset.step, 10)));
            input.value = v; sync(); input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        sync();
    });

    // Trailer YouTube di modal
    document.addEventListener('click', function (e) {
        const a = e.target.closest('[data-trailer]');
        if (!a) return;
        const m = (a.getAttribute('data-trailer') || '').match(/(?:v=|youtu\.be\/|embed\/)([\w-]{11})/);
        if (!m) return;
        e.preventDefault();
        let modal = document.getElementById('trailerModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.className = 'modal fade'; modal.id = 'trailerModal'; modal.tabIndex = -1;
            modal.innerHTML = '<div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content bg-black border-0"><div class="ratio ratio-16x9"><iframe allow="autoplay; encrypted-media" allowfullscreen title="Trailer"></iframe></div></div></div>';
            document.body.appendChild(modal);
            modal.addEventListener('hidden.bs.modal', () => { modal.querySelector('iframe').src = ''; });
        }
        modal.querySelector('iframe').src = 'https://www.youtube-nocookie.com/embed/' + m[1] + '?autoplay=1&rel=0';
        bootstrap.Modal.getOrCreateInstance(modal).show();
    });
})();

// ---- Form akun: tampilkan password, isi akun demo, kekuatan password ----
(function () {
    document.addEventListener('click', function (e) {
        const eye = e.target.closest('[data-toggle-password]');
        if (eye) {
            const inp = document.querySelector(eye.dataset.togglePassword);
            if (!inp) return;
            const show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            eye.innerHTML = '<i class="bi bi-eye' + (show ? '-slash' : '') + '"></i>';
            eye.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            inp.focus();
        }
        const demo = e.target.closest('[data-fill-demo]');
        if (demo) {
            const f = demo.closest('.tk-auth-card').querySelector('form');
            f.email.value = demo.dataset.fillDemo;
            f.password.value = 'password123';
            demo.classList.add('active');
            f.querySelector('button.btn-tk').focus();
        }
    });
    document.querySelectorAll('[data-pw-meter]').forEach(function (inp) {
        const bar = document.querySelector(inp.dataset.pwMeter + ' span');
        const txt = document.getElementById(inp.dataset.pwMeter.slice(1) + 'Text');
        const levels = [['#E4E7EC', 'Gunakan huruf, angka & simbol.'], ['#F04438', 'Lemah'], ['#F79009', 'Cukup'], ['#2F5BFF', 'Kuat'], ['#12B76A', 'Sangat kuat']];
        inp.addEventListener('input', function () {
            const v = inp.value;
            let s = 0;
            if (v.length >= 8) s++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
            if (/\d/.test(v)) s++;
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
            if (!v) s = 0; else s = Math.max(1, s);
            bar.style.width = (s * 25) + '%';
            bar.style.background = levels[s][0];
            if (txt) txt.textContent = levels[s][1];
        });
    });
})();
