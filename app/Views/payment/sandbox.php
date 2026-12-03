<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $m = $payment['payment_method']; ?>
<div class="container py-4">
    <div class="row justify-content-center"><div class="col-md-7 col-lg-5">
        <div class="card card-soft overflow-hidden">
            <div class="p-3 text-white" style="background:#0f172a">
                <div class="small text-white-50">SANDBOX PAYMENT GATEWAY · mode pengembangan</div>
                <div class="fw-semibold"><?= esc($methods[$m] ?? $m) ?></div>
            </div>
            <div class="p-4">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Merchant</span><b>TIKETIN</b></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Order</span><b><?= esc($booking['booking_code']) ?></b></div>
                <div class="d-flex justify-content-between mb-3"><span class="text-muted">Referensi</span><span class="small"><?= esc($payment['payment_reference']) ?></span></div>
                <div class="text-center bg-light rounded-3 p-3 mb-3">
                    <div class="small text-muted">Total tagihan</div>
                    <div class="fs-2 fw-bold text-primary-tk"><?= rupiah($payment['amount']) ?></div>
                    <?php if ($payment['payment_status'] === 'pending'): ?>
                        <div class="small">Bayar sebelum <span class="countdown" data-countdown="<?= date('c', strtotime($payment['expired_at'] ?? $booking['expired_at'])) ?>">--:--</span></div>
                    <?php endif ?>
                </div>
                <?php if (str_starts_with($m, 'va_')): ?>
                    <div class="small text-muted">Nomor Virtual Account</div>
                    <div class="fs-4 fw-bold font-monospace mb-3"><?= esc(trim(chunk_split($payment['payment_code'], 4, ' '))) ?></div>
                <?php elseif ($m === 'qris'): ?>
                    <div class="text-center mb-3">
                        <?php $qr = (new \App\Services\QRCodeService())->dataUri($payment['payment_code'], 5); ?>
                        <?php if ($qr): ?><img src="<?= $qr ?>" width="200" alt="QRIS"><?php else: ?><code><?= esc($payment['payment_code']) ?></code><?php endif ?>
                        <div class="small text-muted">Pindai dengan aplikasi pembayaran yang mendukung QRIS</div>
                    </div>
                <?php else: ?>
                    <div class="small text-muted">Kode pembayaran e-wallet</div>
                    <div class="fs-5 fw-bold font-monospace mb-3"><?= esc($payment['payment_code']) ?></div>
                <?php endif ?>

                <?php if ($payment['payment_status'] === 'pending'): ?>
                    <div class="alert alert-info small">Ini simulator. Tombol di bawah mengirim <b>webhook ber-signature</b> ke sistem (jalur yang sama dengan payment gateway sungguhan).</div>
                    <form method="post" action="<?= site_url('payment/sandbox/' . $payment['payment_reference'] . '/complete') ?>" class="d-grid gap-2">
                        <?= csrf_field() ?>
                        <button name="status" value="paid" class="btn btn-success py-2"><i class="bi bi-check-circle"></i> Simulasikan Pembayaran Berhasil</button>
                        <button name="status" value="failed" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Simulasikan Gagal</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-secondary">Status pembayaran: <?= status_badge($payment['payment_status']) ?></div>
                <?php endif ?>
                <a href="<?= site_url('customer/bookings/' . $booking['booking_code']) ?>" class="btn btn-link w-100 mt-2">Kembali ke pesanan</a>
            </div>
        </div>
    </div></div>
</div>
<?= $this->endSection() ?>
