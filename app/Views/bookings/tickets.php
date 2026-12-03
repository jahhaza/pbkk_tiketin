<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$u    = auth_user();
$back = site_url('events/' . $event['slug'] . '?city=' . $schedule['city_slug'] . '&date=' . $schedule['show_date']);
$old  = (array) old('qty');
?>
<form method="post" action="<?= site_url('customer/schedules/' . $schedule['id']) ?>" id="qtyForm" class="has-actionbar">
    <?= csrf_field() ?>
    <div class="tk-wrap" style="max-width:760px">
        <div class="d-flex align-items-center gap-3 mt-3">
            <a href="<?= $back ?>" class="fs-4 text-dark" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
            <h1 class="h5 fw-bold mb-0">Pilih tiket</h1>
        </div>

        <div class="tk-card mt-3 tk-order-head">
            <span class="tk-poster"><img src="<?= poster_url($event['poster']) ?>" alt=""></span>
            <div class="small min-w-0">
                <div class="fw-bold fs-6"><?= esc($event['event_name']) ?></div>
                <div class="tk-meta mb-1"><?= age_badge($event['age_rating']) ?><span><?= esc($event['genre']) ?></span></div>
                <div><i class="bi bi-geo-alt"></i> <?= esc($schedule['venue_name']) ?>, <?= esc($schedule['city_name']) ?></div>
                <div class="text-muted-tk"><i class="bi bi-calendar-event"></i> <?= tgl_indo($schedule['show_date'], true) ?> · <?= jam($schedule['start_time']) ?><?= $schedule['end_time'] ? '–' . jam($schedule['end_time']) : '' ?> WIB</div>
            </div>
        </div>

        <?php if (count($siblings) > 1): ?>
            <div class="tk-card">
                <div class="small fw-semibold mb-2">Sesi lain di hari yang sama</div>
                <div class="tk-times">
                    <?php foreach ($siblings as $s): $ok = \App\Services\CatalogService::isBookable($s); ?>
                        <a class="tk-time <?= (int) $s['id'] === (int) $schedule['id'] ? 'active' : '' ?> <?= $ok ? '' : 'disabled' ?>" href="<?= $ok ? site_url('customer/schedules/' . $s['id']) : '#' ?>"><?= jam($s['start_time']) ?></a>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endif ?>

        <div class="tk-card">
            <div class="tk-card-title">Kategori tiket</div>
            <?php foreach ($tickets as $t): $max = min((int) $t['max_per_order'], max(0, (int) $t['available'])); $ok = $t['on_sale'] && $max > 0; ?>
                <div class="d-flex justify-content-between align-items-center py-3 border-top">
                    <div class="min-w-0 pe-2">
                        <div class="fw-semibold"><?= esc($t['ticket_name']) ?></div>
                        <div class="fw-bold text-primary"><?= harga($t['price']) ?></div>
                        <div class="small text-muted-tk">
                            <?= $t['description'] ? esc($t['description']) . ' · ' : '' ?>
                            <?= ! $t['on_sale'] ? (strtotime($t['sale_start']) > time() ? 'Dijual mulai ' . tgl_indo($t['sale_start']) . ' ' . date('H:i', strtotime($t['sale_start'])) : 'Penjualan ditutup') : ((int) $t['available'] <= 0 ? 'Habis' : 'Maks. ' . (int) $t['max_per_order'] . '/pesanan' . ((int) $t['available'] <= 50 ? ' · sisa ' . (int) $t['available'] : '')) ?>
                        </div>
                    </div>
                    <?php if ($ok): ?>
                        <div class="tk-stepper">
                            <button type="button" data-step="-1" aria-label="Kurangi">−</button>
                            <input type="number" name="qty[<?= $t['id'] ?>]" value="<?= min((int) ($old[$t['id']] ?? 0), $max) ?>" min="0" max="<?= $max ?>" readonly class="qty"
                                   data-price="<?= (float) $t['price'] ?>" data-name="<?= esc($t['ticket_name']) ?>" data-id="<?= $t['id'] ?>" aria-label="Jumlah <?= esc($t['ticket_name']) ?>">
                            <button type="button" data-step="1" aria-label="Tambah">+</button>
                        </div>
                    <?php else: ?>
                        <span class="badge text-bg-light border"><?= (int) $t['available'] <= 0 ? 'Habis' : 'Tidak dijual' ?></span>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>

        <div class="tk-card">
            <div class="tk-card-title">Data pemesan</div>
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label small">Nama lengkap</label><input name="customer_name" class="form-control" value="<?= old('customer_name', $u['name']) ?>" required></div>
                <div class="col-md-4"><label class="form-label small">Email</label><input type="email" name="customer_email" class="form-control" value="<?= old('customer_email', $u['email']) ?>" required></div>
                <div class="col-md-4"><label class="form-label small">No. HP</label><input name="customer_phone" class="form-control" value="<?= old('customer_phone', $u['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx" required></div>
            </div>
            <a class="small d-inline-block mt-3 text-decoration-none" data-bs-toggle="collapse" href="#attWrap" role="button"><i class="bi bi-people"></i> Isi nama peserta per tiket (opsional)</a>
            <div class="collapse" id="attWrap"><div id="attendeeFields" class="mt-2"></div></div>
        </div>
        <div class="form-check small my-3">
            <input class="form-check-input" type="checkbox" name="agree" value="1" id="agree" required>
            <label class="form-check-label" for="agree">Saya setuju dengan <a href="<?= site_url('syarat-ketentuan') ?>" target="_blank">syarat &amp; ketentuan</a>. Tiket ditahan <?= (int) config('Tiketin')->bookingTimeoutMinutes ?> menit untuk pembayaran.</label>
        </div>
    </div>

    <div class="tk-actionbar">
        <div class="tk-wrap d-flex align-items-center gap-3" style="max-width:760px">
            <div class="min-w-0"><div class="lbl" id="qtyLabel">Belum ada tiket</div><div class="val" id="qtyTotal">Rp0</div></div>
            <button class="btn btn-tk ms-auto" id="btnNext" disabled>Lanjut bayar</button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const fee = <?= (float) $adminFee ?>;
    const fmt = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const oldAtt = <?= json_encode(old('attendees') ?? new stdClass(), JSON_HEX_TAG) ?>;
    const box = document.getElementById('attendeeFields');
    const esc = s => String(s || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    function render() {
        box.querySelectorAll('input').forEach(inp => {
            const m = inp.name.match(/attendees\[(\d+)\]\[(\d+)\]\[(\w+)\]/);
            if (m) { oldAtt[m[1]] = oldAtt[m[1]] || {}; oldAtt[m[1]][m[2]] = oldAtt[m[1]][m[2]] || {}; oldAtt[m[1]][m[2]][m[3]] = inp.value; }
        });
        let sub = 0, count = 0, html = '';
        document.querySelectorAll('input.qty').forEach(inp => {
            const q = parseInt(inp.value, 10) || 0, id = inp.dataset.id;
            sub += q * parseFloat(inp.dataset.price); count += q;
            for (let i = 0; i < q; i++) {
                const o = (oldAtt[id] && oldAtt[id][i]) || {};
                html += `<div class="row g-2 mb-2"><div class="col-12 small fw-semibold">${esc(inp.dataset.name)} #${i + 1}</div>
                    <div class="col-md-6"><input class="form-control form-control-sm" name="attendees[${id}][${i}][name]" placeholder="Nama peserta" value="${esc(o.name)}"></div>
                    <div class="col-md-6"><input type="email" class="form-control form-control-sm" name="attendees[${id}][${i}][email]" placeholder="Email peserta" value="${esc(o.email)}"></div></div>`;
            }
        });
        box.innerHTML = html || '<div class="small text-muted-tk">Pilih tiket terlebih dahulu.</div>';
        document.getElementById('qtyLabel').textContent = count ? count + ' tiket · termasuk biaya layanan' : 'Belum ada tiket';
        document.getElementById('qtyTotal').textContent = fmt(count ? sub + fee : 0);
        document.getElementById('btnNext').disabled = count === 0;
    }
    document.addEventListener('change', e => { if (e.target.matches('input.qty')) render(); });
    render();
})();
</script>
<?= $this->endSection() ?>
