<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php if (! $events): ?>
    <div class="alert alert-warning">Anda belum ditugaskan pada acara yang sedang/akan berlangsung. Hubungi admin atau organizer.</div>
<?php else: ?>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card stat-card p-3 mb-3">
            <label class="form-label small fw-semibold">Acara yang divalidasi</label>
            <select id="eventSelect" class="form-select" onchange="location.href='?event_id='+this.value">
                <?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= (int) $e['id'] === $eventId ? 'selected' : '' ?>><?= esc($e['event_name']) ?> — <?= tgl_indo($e['event_date']) ?></option><?php endforeach ?>
            </select>
        </div>
        <div class="card stat-card p-3">
            <div id="reader"></div>
            <div class="d-flex gap-2 mt-2">
                <button id="btnStart" class="btn btn-primary-tk flex-fill"><i class="bi bi-camera"></i> Mulai Kamera</button>
                <button id="btnStop" class="btn btn-light flex-fill" disabled><i class="bi bi-stop-circle"></i> Berhenti</button>
            </div>
            <form id="manualForm" class="input-group mt-3">
                <input id="manualToken" class="form-control" placeholder="Atau tempel token QR secara manual">
                <button class="btn btn-outline-primary-tk">Validasi</button>
            </form>
            <div class="small text-muted mt-2">Kamera memerlukan HTTPS (atau localhost) dan izin akses kamera di browser.</div>
        </div>
    </div>
    <div class="col-lg-6">
        <div id="result" class="scan-result mb-3">
            <div class="d-flex gap-3 align-items-center">
                <div class="icon" id="resIcon"></div>
                <div>
                    <div class="fs-5 fw-bold" id="resTitle"></div>
                    <div id="resMsg"></div>
                </div>
            </div>
            <div id="resTicket" class="mt-3 small"></div>
        </div>
        <div class="card stat-card p-3">
            <h6 class="fw-semibold">Riwayat Check-in Terbaru</h6>
            <ul class="list-unstyled small mb-0" id="recentList">
                <?php foreach ($recent as $r): ?>
                    <li class="border-bottom py-1"><?= status_badge($r['status']) ?> <b><?= esc($r['attendee_name']) ?></b> · <?= esc($r['ticket_code']) ?> · <span class="text-muted"><?= date('H:i:s', strtotime($r['checkin_time'])) ?></span></li>
                <?php endforeach ?>
            </ul>
        </div>
    </div>
</div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
    const eventId = <?= (int) $eventId ?>;
    if (!eventId) return;
    const url = '<?= site_url('officer/validate') ?>';
    const meta = { name: document.querySelector('meta[name=csrf-name]'), hash: document.querySelector('meta[name=csrf-hash]') };
    let busy = false, lastToken = '', lastAt = 0, scanner = null;

    function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }

    function beep(ok) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const o = ctx.createOscillator(); o.frequency.value = ok ? 880 : 220; o.connect(ctx.destination);
            o.start(); setTimeout(() => { o.stop(); ctx.close(); }, ok ? 150 : 450);
        } catch (e) {}
        if (navigator.vibrate) navigator.vibrate(ok ? 100 : [100, 80, 100]);
    }

    async function validate(token) {
        token = (token || '').trim();
        const now = Date.now();
        if (!token || busy || (token === lastToken && now - lastAt < 3000)) return;
        busy = true; lastToken = token; lastAt = now;
        const body = new URLSearchParams({ event_id: eventId, qr_token: token });
        body.append(meta.name.content, meta.hash.content);
        try {
            const res = await fetch(url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body });
            const data = await res.json();
            if (data.csrf) { meta.name.content = data.csrf.name; meta.hash.content = data.csrf.hash; }
            show(data);
        } catch (e) {
            show({ ok: false, message: 'Gagal terhubung ke server. Periksa koneksi internet lalu coba lagi.' });
        } finally { busy = false; }
    }

    function show(d) {
        const box = document.getElementById('result');
        box.className = 'scan-result mb-3 ' + (d.ok ? 'ok' : 'bad');
        document.getElementById('resIcon').innerHTML = d.ok ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-octagon-fill text-danger"></i>';
        document.getElementById('resTitle').textContent = d.ok ? 'CHECK-IN BERHASIL' : 'TIKET DITOLAK';
        document.getElementById('resMsg').textContent = d.message;
        const t = d.ticket;
        document.getElementById('resTicket').innerHTML = t ? `<div><b>${esc(t.attendee_name)}</b> · ${esc(t.ticket_name)}${t.seat_label ? ' · <span class="badge text-bg-primary fs-6">Kursi ' + esc(t.seat_label) + '</span>' : ''}</div>${t.session ? `<div>${esc(t.session)}${t.hall_name ? ' · ' + esc(t.hall_name) : ''}</div>` : ''}
            <div>Tiket: ${esc(t.ticket_code)} · Booking: ${esc(t.booking_code)}</div><div>${esc(t.event_name)}</div>` : '';
        if (t) {
            const li = document.createElement('li'); li.className = 'border-bottom py-1';
            li.innerHTML = `<span class="badge text-bg-${d.ok ? 'success' : 'danger'}">${d.ok ? 'Berhasil' : 'Ditolak'}</span> <b>${esc(t.attendee_name)}</b> · ${esc(t.ticket_code)} · <span class="text-muted">${new Date().toLocaleTimeString('id-ID')}</span>`;
            document.getElementById('recentList').prepend(li);
        }
        beep(d.ok);
    }

    document.getElementById('manualForm').addEventListener('submit', e => { e.preventDefault(); validate(document.getElementById('manualToken').value); });

    const btnStart = document.getElementById('btnStart'), btnStop = document.getElementById('btnStop');
    btnStart.addEventListener('click', async () => {
        if (!window.Html5Qrcode) { alert('Library pemindai gagal dimuat.'); return; }
        scanner = scanner || new Html5Qrcode('reader');
        try {
            await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 250, height: 250 } }, txt => validate(txt));
            btnStart.disabled = true; btnStop.disabled = false;
        } catch (e) { alert('Kamera tidak dapat diakses: ' + e); }
    });
    btnStop.addEventListener('click', async () => { if (scanner) { await scanner.stop(); } btnStart.disabled = false; btnStop.disabled = true; });
})();
</script>
<?= $this->endSection() ?>
