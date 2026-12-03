<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$u       = auth_user();
$takenIx = array_flip($taken);
$zones   = $map['zones'] ?? [];
$back    = site_url('events/' . $event['slug'] . '?city=' . $schedule['city_slug'] . '&date=' . $schedule['show_date']);
?>
<div class="tk-seat-page has-actionbar">
    <div class="tk-seat-head">
        <div class="tk-wrap d-flex align-items-center gap-3">
            <a href="<?= $back ?>" class="text-white fs-4" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
            <div class="min-w-0">
                <div class="title text-truncate"><?= esc($event['event_name']) ?></div>
                <div class="sub text-truncate"><?= esc($schedule['venue_name']) ?> · <?= esc($schedule['hall_type'] ?: '') ?> <?= esc($schedule['hall_name']) ?> · <?= tgl_indo($schedule['show_date'], true) ?></div>
            </div>
            <span class="ms-auto"><?= age_badge($event['age_rating']) ?></span>
        </div>
        <div class="tk-wrap mt-2">
            <div class="tk-times tk-seat-times">
                <?php foreach ($siblings as $s): $ok = \App\Services\CatalogService::isBookable($s); ?>
                    <a class="tk-time <?= (int) $s['id'] === (int) $schedule['id'] ? 'active' : '' ?> <?= $ok ? '' : 'disabled' ?>" href="<?= $ok ? site_url('customer/schedules/' . $s['id']) : '#' ?>"><?= jam($s['start_time']) ?></a>
                <?php endforeach ?>
            </div>
        </div>
    </div>

    <div class="tk-wrap pt-3">
        <div class="tk-zone-price mb-3">
            <?php foreach ($zones as $code => $z): $zp = $zonePrices[$code] ?? null; ?>
                <span class="z"><i style="background:<?= esc($z['color']) ?>"></i><?= esc($zp['name'] ?? $code) ?> · <b><?= $zp ? harga($zp['price']) : 'Tidak dijual' ?></b></span>
            <?php endforeach ?>
        </div>
        <div class="tk-legend">
            <span><i style="background:#94A3B8"></i>Tersedia</span>
            <span><i style="background:#fff;outline:2px solid #22C55E"></i>Pilihanmu</span>
            <span><i style="background:#334155"></i>Terisi</span>
        </div>
        <div class="tk-stage">PANGGUNG / LAYAR</div>
    </div>

    <div class="tk-seatmap-scroll">
        <div class="tk-seatmap" id="seatmap">
            <?php foreach ($map['rows'] ?? [] as $row):
                $gaps    = array_flip($row['gaps'] ?? []);
                $blocked = array_flip($row['blocked'] ?? []);
                $zone    = $row['zone'];
                $color   = $zones[$zone]['color'] ?? '#94A3B8';
                $onSale  = isset($zonePrices[$zone]); ?>
                <div class="tk-seat-row">
                    <span class="tk-row-label"><?= esc($row['label']) ?></span>
                    <?php for ($i = 1; $i <= (int) $row['seats']; $i++): $label = $row['label'] . $i; ?>
                        <?php if (isset($blocked[$i])): ?>
                            <span class="tk-seat blocked"></span>
                        <?php else: $isTaken = isset($takenIx[$label]) || ! $onSale; ?>
                            <button type="button" class="tk-seat <?= $isTaken ? 'taken' : '' ?>" style="--zone:<?= esc($color) ?>"
                                    data-seat="<?= esc($label) ?>" data-zone="<?= esc($zone) ?>" <?= $isTaken ? 'disabled aria-disabled="true"' : '' ?>
                                    aria-label="Kursi <?= esc($label) ?><?= $isTaken ? ' (terisi)' : '' ?>"><span><?= $i ?></span></button>
                        <?php endif ?>
                        <?php if (isset($gaps[$i])): ?><span class="tk-seat-gap"></span><?php endif ?>
                    <?php endfor ?>
                    <span class="tk-row-label"><?= esc($row['label']) ?></span>
                </div>
            <?php endforeach ?>
        </div>
    </div>
    <p class="text-center small text-secondary pb-4 mb-0">Geser denah untuk melihat semua kursi · maks. <?= (int) $maxSeats ?> kursi per transaksi</p>
</div>

<form method="post" action="<?= site_url('customer/schedules/' . $schedule['id']) ?>" id="seatForm">
    <?= csrf_field() ?>
    <input type="hidden" name="seats" id="seatsInput" value="">
    <div class="tk-actionbar">
        <div class="tk-wrap d-flex align-items-center gap-3">
            <div class="min-w-0">
                <div class="lbl">Kursi dipilih</div>
                <div class="seats" id="seatLabels">–</div>
            </div>
            <div class="ms-auto text-end">
                <div class="lbl">Total harga</div>
                <div class="val" id="seatTotal">Rp0</div>
            </div>
            <button type="button" class="btn btn-tk" id="btnNext" disabled data-bs-toggle="modal" data-bs-target="#confirmSheet">Lanjut</button>
        </div>
    </div>

    <div class="modal fade" id="confirmSheet" tabindex="-1" aria-labelledby="confirmLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable tk-sheet">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0"><h5 class="modal-title fw-bold" id="confirmLabel">Konfirmasi pesanan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">
                    <div class="tk-order-head mb-3">
                        <span class="tk-poster"><img src="<?= poster_url($event['poster']) ?>" alt=""></span>
                        <div class="small">
                            <div class="fw-bold fs-6"><?= esc($event['event_name']) ?></div>
                            <div><?= esc($schedule['venue_name']) ?> · <?= esc($schedule['hall_name']) ?></div>
                            <div class="text-muted-tk"><?= tgl_indo($schedule['show_date'], true) ?>, <?= jam($schedule['start_time']) ?> WIB</div>
                        </div>
                    </div>
                    <div id="confirmLines" class="small"></div>
                    <div class="tk-kv small"><span>Biaya layanan</span><span><?= rupiah($adminFee) ?></span></div>
                    <div class="tk-kv fw-bold"><span class="text-dark">Total</span><span id="confirmTotal">Rp0</span></div>
                    <div class="tk-divider"></div>
                    <div class="small fw-semibold mb-2">Data pemesan <span class="text-muted-tk fw-normal">(e-ticket dikirim ke email ini)</span></div>
                    <input name="customer_name" class="form-control form-control-sm mb-2" value="<?= old('customer_name', $u['name']) ?>" placeholder="Nama lengkap" required>
                    <input type="email" name="customer_email" class="form-control form-control-sm mb-2" value="<?= old('customer_email', $u['email']) ?>" placeholder="Email" required>
                    <input name="customer_phone" class="form-control form-control-sm mb-3" value="<?= old('customer_phone', $u['phone'] ?? '') ?>" placeholder="No. HP (08xxxxxxxxxx)" required>
                    <div class="form-check small">
                        <input class="form-check-input" type="checkbox" name="agree" value="1" id="agree" required>
                        <label class="form-check-label" for="agree">Saya setuju dengan <a href="<?= site_url('syarat-ketentuan') ?>" target="_blank">syarat &amp; ketentuan</a>. Kursi ditahan <?= (int) config('Tiketin')->bookingTimeoutMinutes ?> menit untuk pembayaran dan pesanan yang sudah dibayar tidak dapat diubah.</label>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0"><button class="btn btn-tk w-100">Pesan &amp; lanjut bayar</button></div>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const prices = <?= json_encode(array_map(static fn ($z) => ['name' => $z['name'], 'price' => $z['price']], $zonePrices), JSON_HEX_TAG) ?>;
    const fee = <?= (float) $adminFee ?>, max = <?= (int) $maxSeats ?>;
    const fmt = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const picked = new Map();
    const preset = <?= json_encode(array_values(array_filter(explode(',', (string) old('seats')))), JSON_HEX_TAG) ?>;

    function render() {
        const labels = Array.from(picked.keys()).sort((a, b) => a.localeCompare(b, 'en', { numeric: true }));
        let total = 0; const byZone = {};
        labels.forEach(l => { const z = picked.get(l); total += prices[z].price; (byZone[z] = byZone[z] || []).push(l); });
        document.getElementById('seatLabels').textContent = labels.length ? labels.join(', ') : '–';
        document.getElementById('seatTotal').textContent = fmt(total);
        document.getElementById('seatsInput').value = labels.join(',');
        document.getElementById('btnNext').disabled = labels.length === 0;
        document.getElementById('confirmLines').innerHTML = Object.keys(byZone).map(z =>
            `<div class="tk-kv"><span>${prices[z].name} × ${byZone[z].length}<br><span class="text-primary fw-semibold">${byZone[z].join(', ')}</span></span><span>${fmt(prices[z].price * byZone[z].length)}</span></div>`).join('');
        document.getElementById('confirmTotal').textContent = fmt(labels.length ? total + fee : 0);
    }

    document.getElementById('seatmap').addEventListener('click', function (e) {
        const b = e.target.closest('.tk-seat[data-seat]');
        if (!b || b.disabled) return;
        const l = b.dataset.seat;
        if (picked.has(l)) { picked.delete(l); b.classList.remove('selected'); }
        else {
            if (picked.size >= max) { window.tkToast('Maksimal ' + max + ' kursi per transaksi'); return; }
            if (!prices[b.dataset.zone]) return;
            picked.set(l, b.dataset.zone); b.classList.add('selected');
        }
        b.setAttribute('aria-pressed', picked.has(l));
        render();
    });
    preset.forEach(l => { const b = document.querySelector('.tk-seat[data-seat="' + l + '"]'); if (b && !b.disabled) { picked.set(l, b.dataset.zone); b.classList.add('selected'); } });

    // Posisikan denah di tengah saat dibuka (untuk layar kecil)
    const sc = document.querySelector('.tk-seatmap-scroll');
    sc.scrollLeft = (sc.scrollWidth - sc.clientWidth) / 2;
    <?php if (session('error') || session('errors')): ?>bootstrap.Modal.getOrCreateInstance(document.getElementById('confirmSheet'));<?php endif ?>
    render();
})();
</script>
<?= $this->endSection() ?>
