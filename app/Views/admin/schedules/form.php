<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $days = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min']; $oldW = array_map('intval', (array) old('weekdays')); ?>
<form method="post" id="schedForm" action="<?= site_url('admin/events/' . $event['id'] . '/schedules') ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card stat-card p-3 mb-3">
                <div class="small text-muted mb-2">Acara: <b><?= esc($event['event_name']) ?></b><?= $event['duration_minutes'] ? ' · durasi ' . durasi($event['duration_minutes']) : '' ?></div>
                <h6 class="fw-semibold">1. Lokasi</h6>
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label small">Venue *</label>
                        <select name="venue_id" id="venueSel" class="form-select" required>
                            <option value="">Pilih venue…</option>
                            <?php foreach ($venues as $v): ?><option value="<?= $v['id'] ?>" <?= (string) old('venue_id') === (string) $v['id'] ? 'selected' : '' ?>><?= esc($v['city'] . ' — ' . $v['name']) ?></option><?php endforeach ?>
                        </select>
                        <div class="form-text">Venue belum ada? <a href="<?= site_url('admin/venues/new') ?>">Tambah venue</a><?= auth_role() !== 'admin' ? ' (minta Super Admin)' : '' ?>.</div>
                    </div>
                    <div class="col-md-6"><label class="form-label small">Hall / studio</label>
                        <select name="hall_id" id="hallSel" class="form-select"><option value="">—</option></select></div>
                    <div class="col-12">
                        <label class="form-label small d-block">Tipe tempat duduk</label>
                        <?php $seat = old('seating', 'reserved'); ?>
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" name="seating" id="seatR" value="reserved" <?= $seat === 'reserved' ? 'checked' : '' ?>><label class="btn btn-outline-primary btn-sm" for="seatR"><i class="bi bi-grid-3x3-gap"></i> Pilih kursi (bernomor)</label>
                            <input type="radio" class="btn-check" name="seating" id="seatF" value="free" <?= $seat === 'free' ? 'checked' : '' ?>><label class="btn btn-outline-primary btn-sm" for="seatF"><i class="bi bi-people"></i> Bebas / festival</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card stat-card p-3 mb-3">
                <h6 class="fw-semibold">2. Tanggal &amp; jam</h6>
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label small">Dari tanggal *</label><input type="date" name="date_from" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= old('date_from', date('Y-m-d', strtotime('+1 day'))) ?>" required></div>
                    <div class="col-md-6"><label class="form-label small">Sampai tanggal</label><input type="date" name="date_to" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= old('date_to') ?>"><div class="form-text">Kosongkan untuk satu hari.</div></div>
                    <div class="col-12"><label class="form-label small d-block">Hanya pada hari <span class="text-muted">(opsional)</span></label>
                        <?php foreach ($days as $n => $d): ?>
                            <input type="checkbox" class="btn-check" name="weekdays[]" value="<?= $n ?>" id="wd<?= $n ?>" <?= in_array($n, $oldW, true) ? 'checked' : '' ?>><label class="btn btn-outline-secondary btn-sm mb-1" for="wd<?= $n ?>"><?= $d ?></label>
                        <?php endforeach ?>
                    </div>
                    <div class="col-md-8"><label class="form-label small">Jam mulai *</label><input name="times" class="form-control" value="<?= old('times', '19:30') ?>" placeholder="13:00, 16:00, 19:30" required><div class="form-text">Pisahkan dengan koma untuk beberapa sesi per hari.</div></div>
                    <div class="col-md-4"><label class="form-label small">Durasi (menit)</label><input type="number" min="0" name="duration" class="form-control" value="<?= old('duration', $event['duration_minutes']) ?>"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card stat-card p-3 mb-3">
                <h6 class="fw-semibold">3. Harga tiket</h6>
                <div id="zonePrices">
                    <div class="small text-muted" id="zoneEmpty">Pilih hall untuk melihat zona kursi.</div>
                </div>
                <div id="freeTickets" class="d-none">
                    <div class="small text-muted mb-2">Kategori tiket tanpa nomor kursi:</div>
                    <?php $oldT = (array) old('tickets') ?: [['name' => 'Reguler', 'price' => '', 'quota' => '']]; for ($i = 0; $i < 3; $i++): $t = $oldT[$i] ?? []; ?>
                        <div class="row g-1 mb-1">
                            <div class="col-5"><input name="tickets[<?= $i ?>][name]" class="form-control form-control-sm" placeholder="Nama (Presale/VIP)" value="<?= esc($t['name'] ?? '') ?>"></div>
                            <div class="col-4"><input type="number" min="0" step="1000" name="tickets[<?= $i ?>][price]" class="form-control form-control-sm" placeholder="Harga" value="<?= esc($t['price'] ?? '') ?>"></div>
                            <div class="col-3"><input type="number" min="1" name="tickets[<?= $i ?>][quota]" class="form-control form-control-sm" placeholder="Kuota" value="<?= esc($t['quota'] ?? '') ?>"></div>
                        </div>
                    <?php endfor ?>
                </div>
                <hr>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small">Mulai dijual *</label><input type="datetime-local" name="sale_start" class="form-control form-control-sm" value="<?= old('sale_start', date('Y-m-d\TH:i')) ?>" required></div>
                    <div class="col-6"><label class="form-label small">Tutup penjualan</label>
                        <select name="sale_end_offset" class="form-select form-select-sm">
                            <?php foreach ([0 => 'Saat mulai', 15 => '15 menit sebelum', 60 => '1 jam sebelum', 1440 => '1 hari sebelum'] as $k => $l): ?><option value="<?= $k ?>" <?= (string) old('sale_end_offset', '0') === (string) $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
                        </select></div>
                    <div class="col-6"><label class="form-label small">Maks. tiket / transaksi</label><input type="number" min="1" max="10" name="max_per_order" class="form-control form-control-sm" value="<?= old('max_per_order', 6) ?>" required></div>
                </div>
            </div>
            <div class="alert alert-light border small" id="summary">—</div>
            <button class="btn btn-primary-tk w-100"><i class="bi bi-calendar-plus"></i> Buat jadwal</button>
            <a href="<?= site_url('admin/events/' . $event['id']) ?>" class="btn btn-light w-100 mt-2">Batal</a>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const venues = <?= json_encode($venues, JSON_HEX_TAG) ?>;
    const oldHall = <?= json_encode((string) old('hall_id')) ?>;
    const oldPrice = <?= json_encode(old('zone_price') ?? new stdClass(), JSON_HEX_TAG) ?>;
    const oldName = <?= json_encode(old('zone_name') ?? new stdClass(), JSON_HEX_TAG) ?>;
    const vSel = document.getElementById('venueSel'), hSel = document.getElementById('hallSel');
    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const hall = () => { const v = venues.find(x => String(x.id) === vSel.value); return v ? v.halls.find(h => String(h.id) === hSel.value) : null; };
    const seating = () => document.querySelector('input[name=seating]:checked').value;

    function fillHalls() {
        const v = venues.find(x => String(x.id) === vSel.value);
        hSel.innerHTML = '<option value="">—</option>' + (v ? v.halls.map(h => `<option value="${h.id}">${esc(h.name)} (${h.capacity} kursi)</option>`).join('') : '');
        if (v && v.halls.length) hSel.value = v.halls.some(h => String(h.id) === oldHall) ? oldHall : v.halls[0].id;
        renderPrices();
    }
    function renderPrices() {
        const free = seating() === 'free', h = hall();
        document.getElementById('freeTickets').classList.toggle('d-none', !free);
        const box = document.getElementById('zonePrices');
        if (free) { box.innerHTML = ''; summary(); return; }
        if (!h || !h.zones.length) { box.innerHTML = '<div class="small text-danger">Pilih hall yang memiliki denah kursi.</div>'; summary(); return; }
        box.innerHTML = '<div class="small text-muted mb-2">Harga per zona (kosongkan jika zona tidak dijual):</div>' + h.zones.map(z => `
            <div class="row g-1 mb-1 align-items-center">
                <div class="col-3 small"><span class="d-inline-block rounded me-1" style="width:10px;height:10px;background:${z.color}"></span><b>${esc(z.code)}</b><div class="text-muted">${z.seats} kursi</div></div>
                <div class="col-5"><input name="zone_name[${esc(z.code)}]" class="form-control form-control-sm" placeholder="Nama tiket" value="${esc(oldName[z.code] ?? (z.code === 'REG' ? 'Reguler' : z.code))}"></div>
                <div class="col-4"><input type="number" min="0" step="1000" name="zone_price[${esc(z.code)}]" class="form-control form-control-sm" placeholder="Harga" value="${esc(oldPrice[z.code] ?? '')}"></div>
            </div>`).join('');
        summary();
    }
    function summary() {
        const f = document.getElementById('schedForm');
        const from = f.date_from.value, to = f.date_to.value || from;
        const wd = [...f.querySelectorAll('input[name="weekdays[]"]:checked')].map(i => +i.value);
        let n = 0;
        if (from) for (let d = new Date(from + 'T00:00'); d <= new Date(to + 'T00:00'); d.setDate(d.getDate() + 1)) { const k = d.getDay() || 7; if (!wd.length || wd.includes(k)) n++; }
        const times = (f.times.value.match(/\b([01]?\d|2[0-3])[:.][0-5]\d\b/g) || []).length;
        document.getElementById('summary').innerHTML = `Akan dibuat <b>${n * times}</b> jadwal (${n} hari × ${times} sesi)` + (n * times > 300 ? ' <span class="text-danger">— melebihi batas 300</span>' : '') + '.';
    }
    vSel.addEventListener('change', fillHalls);
    hSel.addEventListener('change', renderPrices);
    document.querySelectorAll('input[name=seating]').forEach(r => r.addEventListener('change', renderPrices));
    document.getElementById('schedForm').addEventListener('input', e => { if (!e.target.name.startsWith('zone_') && !e.target.name.startsWith('tickets')) summary(); });
    fillHalls();
})();
</script>
<?= $this->endSection() ?>
