<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-3">
    <h3 class="fw-bold text-primary-tk mb-3">Checkout</h3>
    <form action="<?= site_url('customer/bookings') ?>" method="post" id="checkoutForm">
        <?= csrf_field() ?>
        <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card card-soft p-3 mb-3 d-flex flex-row gap-3 align-items-center">
                    <img src="<?= poster_url($event['poster']) ?>" width="120" class="rounded-3" style="aspect-ratio:16/9;object-fit:cover" alt="">
                    <div>
                        <div class="fw-semibold"><?= esc($event['event_name']) ?></div>
                        <div class="small text-muted"><i class="bi bi-calendar-event"></i> <?= tgl_indo($event['event_date'], true) ?>, <?= jam($event['start_time']) ?> · <i class="bi bi-geo-alt"></i> <?= esc($event['venue']) ?></div>
                    </div>
                </div>

                <div class="card card-soft p-3 mb-3">
                    <h6 class="fw-semibold"><span class="step-num me-2" style="width:28px;height:28px;font-size:.85rem">1</span>Pilih Tiket</h6>
                    <?php foreach ($tickets as $t): $max = min((int) $t['max_per_order'], max(0, (int) $t['available'])); $sel = min($selected[$t['id']] ?? (int) (old('qty')[$t['id']] ?? 0), $max); ?>
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <div>
                                <div class="fw-semibold"><?= esc($t['ticket_name']) ?></div>
                                <div class="small text-muted"><?= harga($t['price']) ?> · sisa <?= max(0, (int) $t['available']) ?></div>
                            </div>
                            <?php if ($t['on_sale'] && $max > 0): ?>
                                <select name="qty[<?= $t['id'] ?>]" class="form-select qty" style="width:90px" data-price="<?= (float) $t['price'] ?>" data-name="<?= esc($t['ticket_name']) ?>" data-id="<?= $t['id'] ?>">
                                    <?php for ($i = 0; $i <= $max; $i++): ?><option value="<?= $i ?>" <?= $i === $sel ? 'selected' : '' ?>><?= $i ?></option><?php endfor ?>
                                </select>
                            <?php else: ?>
                                <span class="badge text-bg-secondary"><?= $max <= 0 ? 'Habis' : 'Tidak dijual' ?></span>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                </div>

                <div class="card card-soft p-3 mb-3">
                    <h6 class="fw-semibold"><span class="step-num me-2" style="width:28px;height:28px;font-size:.85rem">2</span>Data Pemesan</h6>
                    <div class="row g-2">
                        <div class="col-md-4"><label class="form-label small">Nama lengkap</label><input name="customer_name" class="form-control" value="<?= old('customer_name', auth_user()['name']) ?>" required></div>
                        <div class="col-md-4"><label class="form-label small">Email</label><input type="email" name="customer_email" class="form-control" value="<?= old('customer_email', auth_user()['email']) ?>" required></div>
                        <div class="col-md-4"><label class="form-label small">No. HP</label><input name="customer_phone" class="form-control" value="<?= old('customer_phone', auth_user()['phone'] ?? '') ?>" required></div>
                    </div>
                </div>

                <div class="card card-soft p-3 mb-3">
                    <h6 class="fw-semibold"><span class="step-num me-2" style="width:28px;height:28px;font-size:.85rem">3</span>Data Peserta</h6>
                    <p class="small text-muted mb-2">Satu tiket berlaku untuk satu peserta. Kosongkan untuk memakai data pemesan.</p>
                    <div id="attendeeFields"></div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-soft p-3 sticky-top" style="top:90px">
                    <h6 class="fw-semibold">Ringkasan Pembayaran</h6>
                    <div id="summaryLines" class="small"></div>
                    <hr>
                    <div class="d-flex justify-content-between small"><span>Subtotal</span><span id="subtotal">Rp0</span></div>
                    <div class="d-flex justify-content-between small"><span>Biaya admin</span><span><?= rupiah($adminFee) ?></span></div>
                    <div class="d-flex justify-content-between small"><span>Diskon</span><span>Rp0</span></div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span id="total" class="text-primary-tk">Rp0</span></div>
                    <div class="form-check small my-3">
                        <input class="form-check-input" type="checkbox" name="agree" value="1" id="agree" required>
                        <label class="form-check-label" for="agree">Saya menyetujui syarat & ketentuan. Pembayaran harus diselesaikan dalam <?= config('Tiketin')->bookingTimeoutMinutes ?> menit.</label>
                    </div>
                    <button class="btn btn-primary-tk w-100 py-2" id="btnSubmit" disabled>Lanjut ke Pembayaran</button>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const fee = <?= (float) $adminFee ?>;
    const fmt = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const oldAtt = <?= json_encode(old('attendees') ?? new stdClass()) ?>;
    const box = document.getElementById('attendeeFields');
    function render() {
        let sub = 0, lines = '', fields = '', count = 0;
        document.querySelectorAll('select.qty').forEach(sel => {
            const q = parseInt(sel.value, 10), p = parseFloat(sel.dataset.price), id = sel.dataset.id;
            if (q > 0) {
                sub += q * p; count += q;
                lines += `<div class="d-flex justify-content-between"><span>${sel.dataset.name} × ${q}</span><span>${fmt(q * p)}</span></div>`;
                for (let i = 0; i < q; i++) {
                    const o = (oldAtt[id] && oldAtt[id][i]) || {};
                    fields += `<div class="row g-2 mb-2"><div class="col-12 small fw-semibold">${sel.dataset.name} #${i + 1}</div>
                        <div class="col-md-6"><input class="form-control form-control-sm" name="attendees[${id}][${i}][name]" placeholder="Nama peserta" value="${(o.name || '').replace(/"/g, '&quot;')}"></div>
                        <div class="col-md-6"><input type="email" class="form-control form-control-sm" name="attendees[${id}][${i}][email]" placeholder="Email peserta (opsional)" value="${(o.email || '').replace(/"/g, '&quot;')}"></div></div>`;
                }
            }
        });
        // simpan input yang sudah diketik sebelum render ulang
        box.querySelectorAll('input').forEach(inp => {
            const m = inp.name.match(/attendees\[(\d+)\]\[(\d+)\]\[(\w+)\]/);
            if (m) { oldAtt[m[1]] = oldAtt[m[1]] || {}; oldAtt[m[1]][m[2]] = oldAtt[m[1]][m[2]] || {}; oldAtt[m[1]][m[2]][m[3]] = inp.value; }
        });
        document.getElementById('summaryLines').innerHTML = lines || '<span class="text-muted">Belum ada tiket dipilih</span>';
        box.innerHTML = fields || '<span class="small text-muted">Pilih tiket terlebih dahulu.</span>';
        document.getElementById('subtotal').textContent = fmt(sub);
        document.getElementById('total').textContent = fmt(count ? sub + fee : 0);
        document.getElementById('btnSubmit').disabled = count === 0;
    }
    document.querySelectorAll('select.qty').forEach(s => s.addEventListener('change', render));
    render();
})();
</script>
<?= $this->endSection() ?>
