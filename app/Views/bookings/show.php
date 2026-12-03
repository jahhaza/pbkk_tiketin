<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$st        = $booking['status'];
$isPending = $st === 'pending';
$active    = null;
foreach ($payments as $p) {
    if ($p['payment_status'] === 'pending') { $active = $p; break; }
}
$groups = [
    'Virtual Account' => ['va_bca' => ['BCA', '#0060AF'], 'va_bni' => ['BNI', '#F15A23'], 'va_mandiri' => ['MANDIRI', '#003D79']],
    'E-Wallet'        => ['gopay' => ['GoPay', '#00AED6'], 'ovo' => ['OVO', '#4C2A86'], 'dana' => ['DANA', '#118EEA']],
    'QRIS'            => ['qris' => ['QRIS', '#111827']],
    'Transfer Manual' => ['transfer' => ['BANK', '#475569']],
];
$seatLabels = array_column($seats, 'seat_label');
$backUrl    = site_url('customer/bookings');
?>
<?php if ($isPending): ?>
    <div class="tk-countdown-bar">
        <div class="tk-wrap d-flex justify-content-between align-items-center">
            <span><i class="bi bi-hourglass-split"></i> Selesaikan pembayaran dalam</span>
            <span class="countdown" data-countdown="<?= date('c', strtotime($booking['expired_at'])) ?>" data-reload="1">--:--</span>
        </div>
    </div>
<?php endif ?>

<div class="tk-wrap <?= $isPending && ! $active ? 'has-actionbar' : '' ?>" style="max-width:980px">
    <div class="d-flex align-items-center gap-3 mt-3">
        <a href="<?= $backUrl ?>" class="fs-4 text-dark" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h5 fw-bold mb-0"><?= $isPending ? 'Ringkasan pesanan' : 'Detail pesanan' ?></h1>
        <span class="ms-auto"><?= status_pill($st) ?></span>
    </div>

    <?php if ($st === 'paid'): ?>
        <div class="tk-status-hero ok"><div class="ic"><i class="bi bi-check-lg"></i></div><h2 class="h5 fw-bold mb-1">Pembayaran berhasil</h2><div class="small text-muted-tk">E-ticket sudah terbit. Tunjukkan QR di pintu masuk.</div></div>
    <?php elseif (in_array($st, ['expired', 'cancelled'], true)): ?>
        <div class="tk-status-hero bad"><div class="ic"><i class="bi bi-x-lg"></i></div><h2 class="h5 fw-bold mb-1">Pesanan <?= $st === 'expired' ? 'kedaluwarsa' : 'dibatalkan' ?></h2><div class="small text-muted-tk">Kursi/tiket sudah dilepas. Silakan pesan ulang.</div>
            <a href="<?= site_url('events/' . $booking['event_slug']) ?>" class="btn btn-tk btn-sm mt-3">Pesan lagi</a></div>
    <?php endif ?>

    <div class="row g-3 mt-1">
        <div class="col-lg-7">
            <div class="tk-card">
                <div class="tk-order-head">
                    <a href="<?= site_url('events/' . $booking['event_slug']) ?>" class="tk-poster"><img src="<?= poster_url($booking['poster']) ?>" alt=""></a>
                    <div class="min-w-0 small">
                        <div class="fw-bold fs-6"><?= esc($booking['event_name']) ?></div>
                        <div class="tk-meta mb-1"><?= age_badge($booking['age_rating']) ?><?php if ($booking['duration_minutes']): ?><span><?= durasi($booking['duration_minutes']) ?></span><?php endif ?></div>
                        <div><i class="bi bi-geo-alt"></i> <?= esc($booking['venue']) ?><?= $booking['hall_name'] ? ' · ' . esc($booking['hall_name']) : '' ?></div>
                        <div class="text-muted-tk"><i class="bi bi-calendar-event"></i> <?= tgl_indo($booking['event_date'], true) ?> · <?= jam($booking['start_time']) ?> WIB</div>
                    </div>
                </div>
                <?php if ($seatLabels): ?>
                    <div class="tk-divider"></div>
                    <div class="small text-muted-tk mb-1">Kursi (<?= count($seatLabels) ?>)</div>
                    <div><?php foreach ($seatLabels as $l): ?><span class="tk-seat-chip"><?= esc($l) ?></span><?php endforeach ?></div>
                <?php endif ?>
                <div class="tk-divider"></div>
                <div class="tk-kv"><span>Kode booking</span><b class="d-flex align-items-center gap-2"><?= esc($booking['booking_code']) ?> <button class="btn btn-link p-0 small" data-copy="<?= esc($booking['booking_code']) ?>" aria-label="Salin kode booking"><i class="bi bi-copy"></i></button></b></div>
                <div class="tk-kv"><span>Pemesan</span><span class="text-end"><?= esc($booking['customer_name']) ?><br><span class="text-muted-tk"><?= esc($booking['customer_email']) ?></span></span></div>
            </div>

            <?php if ($tickets): ?>
                <div class="tk-section-head mt-4"><h2>E-ticket (<?= count($tickets) ?>)</h2><a href="<?= site_url('customer/tickets') ?>">Tiket Saya</a></div>
                <?php foreach ($tickets as $t): ?>
                    <a class="tk-ticket-mini" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">
                        <span class="tk-avatar" style="width:44px;height:44px;border-radius:12px"><i class="bi bi-qr-code"></i></span>
                        <span class="min-w-0"><b class="d-block"><?= esc($t['ticket_name']) ?></b><span class="small text-muted-tk"><?= esc($t['ticket_code']) ?> · <?= esc($t['attendee_name']) ?></span><br><?= status_pill($t['status']) ?></span>
                        <span class="seat"><span class="small text-muted-tk d-block">Kursi</span><span class="tk-seat-big fs-5"><?= esc($t['seat_label'] ?: '–') ?></span></span>
                    </a>
                <?php endforeach ?>
            <?php endif ?>
        </div>

        <div class="col-lg-5">
            <?php if ($isPending): ?>
                <div class="tk-card">
                    <div class="tk-card-title">Promo</div>
                    <?php if ($booking['promo_code']): ?>
                        <div class="tk-promo-box applied">
                            <i class="bi bi-patch-check-fill text-success fs-4"></i>
                            <div class="small"><b><?= esc($booking['promo_code']) ?></b><br>Hemat <?= rupiah($booking['discount']) ?></div>
                            <form method="post" action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/promo/remove') ?>" class="ms-auto"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger">Hapus</button></form>
                        </div>
                    <?php else: ?>
                        <form method="post" action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/promo') ?>" class="d-flex gap-2">
                            <?= csrf_field() ?>
                            <input name="promo_code" class="form-control text-uppercase" placeholder="Masukkan kode promo" required maxlength="30" aria-label="Kode promo">
                            <button class="btn btn-outline-primary rounded-3">Pakai</button>
                        </form>
                        <?php if ($promos): ?>
                            <div class="small text-muted-tk mt-3 mb-1">Promo yang bisa dipakai</div>
                            <?php foreach ($promos as $pr): ?>
                                <form method="post" action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/promo') ?>" class="tk-promo-box mb-2">
                                    <?= csrf_field() ?><input type="hidden" name="promo_code" value="<?= esc($pr['promo_code']) ?>">
                                    <i class="bi bi-ticket-perforated text-primary fs-5"></i>
                                    <div class="small min-w-0"><b><?= esc($pr['title']) ?></b><br><span class="text-muted-tk"><?= esc($pr['promo_code']) ?></span></div>
                                    <button class="btn btn-sm btn-tk ms-auto py-1">Pakai</button>
                                </form>
                            <?php endforeach ?>
                        <?php endif ?>
                    <?php endif ?>
                </div>
            <?php endif ?>

            <div class="tk-card">
                <div class="tk-card-title">Rincian harga</div>
                <?php foreach ($items as $it): ?>
                    <div class="tk-kv"><span><?= esc($it['ticket_name']) ?> × <?= (int) $it['quantity'] ?></span><span><?= rupiah($it['subtotal']) ?></span></div>
                <?php endforeach ?>
                <div class="tk-kv"><span>Biaya layanan</span><span><?= rupiah($booking['admin_fee']) ?></span></div>
                <?php if ((float) $booking['discount'] > 0): ?><div class="tk-kv text-success"><span class="text-success">Promo <?= esc($booking['promo_code']) ?></span><span>−<?= rupiah($booking['discount']) ?></span></div><?php endif ?>
                <div class="tk-divider"></div>
                <div class="tk-kv fs-6"><b class="text-dark">Total bayar</b><b class="text-primary"><?= rupiah($booking['total_amount']) ?></b></div>
                <?php if ($st === 'paid'): ?>
                    <a href="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/receipt') ?>" target="_blank" class="btn btn-outline-primary w-100 mt-3 rounded-3"><i class="bi bi-receipt"></i> Bukti transaksi (PDF)</a>
                <?php endif ?>
            </div>

            <?php if ($isPending && $active): $m = $active['payment_method']; ?>
                <div class="tk-card">
                    <div class="tk-card-title d-flex justify-content-between"><span>Menunggu pembayaran</span><span class="small text-muted-tk fw-normal"><?= esc($methods[$m] ?? $m) ?></span></div>
                    <?php if (str_starts_with((string) $active['payment_code'], 'https://')): ?>
                        <p class="small text-muted-tk">Lanjutkan pembayaran di halaman payment gateway.</p>
                        <a href="<?= esc($active['payment_code']) ?>" class="btn btn-tk w-100">Lanjutkan pembayaran</a>
                    <?php elseif ($m === 'transfer'): ?>
                        <div class="small text-muted-tk mb-1">Transfer tepat sejumlah</div>
                        <div class="tk-copy-field mb-2"><span><?= rupiah($active['amount']) ?></span><button class="btn btn-sm btn-outline-primary rounded-pill" data-copy="<?= (int) $active['amount'] ?>">Salin</button></div>
                        <div class="small text-muted-tk mb-1">Ke rekening</div>
                        <div class="tk-copy-field mb-2 fs-6"><span><?= esc($active['payment_code']) ?></span></div>
                        <div class="small text-muted-tk">Pembayaran diverifikasi admin. E-ticket terbit setelah verifikasi.</div>
                    <?php else: ?>
                        <?php if (str_starts_with($m, 'va_')): ?>
                            <div class="small text-muted-tk mb-1">Nomor Virtual Account</div>
                            <div class="tk-copy-field mb-2"><span><?= esc(trim(chunk_split((string) $active['payment_code'], 4, ' '))) ?></span><button class="btn btn-sm btn-outline-primary rounded-pill" data-copy="<?= esc($active['payment_code']) ?>">Salin</button></div>
                        <?php endif ?>
                        <a href="<?= site_url('payment/sandbox/' . $active['payment_reference']) ?>" class="btn btn-tk w-100 mt-1">Lanjutkan pembayaran</a>
                    <?php endif ?>
                    <a href="<?= current_url() ?>" class="btn btn-light w-100 mt-2 rounded-3"><i class="bi bi-arrow-clockwise"></i> Cek status pembayaran</a>
                    <button class="btn btn-link w-100 btn-sm mt-1" type="button" data-bs-toggle="collapse" data-bs-target="#payMethods">Ganti metode pembayaran</button>
                </div>
            <?php endif ?>

            <?php if ($isPending): ?>
                <form action="<?= site_url('customer/payments') ?>" method="post" id="<?= $active ? 'payMethods' : 'payForm' ?>" class="tk-card <?= $active ? 'collapse' : '' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_code" value="<?= esc($booking['booking_code']) ?>">
                    <div class="tk-card-title mb-0">Metode pembayaran</div>
                    <?php foreach ($groups as $g => $opts): ?>
                        <?php $opts = array_intersect_key($opts, $methods); if (! $opts) { continue; } ?>
                        <div class="tk-pay-group"><?= $g ?></div>
                        <?php foreach ($opts as $key => [$logo, $color]): ?>
                            <label class="tk-pay-option">
                                <span class="logo" style="background:<?= $color ?>"><?= $logo ?></span>
                                <span class="small fw-semibold"><?= esc($methods[$key]) ?></span>
                                <input class="form-check-input" type="radio" name="payment_method" value="<?= $key ?>" required <?= $key === ($active['payment_method'] ?? 'va_bca') ? 'checked' : '' ?>>
                            </label>
                        <?php endforeach ?>
                    <?php endforeach ?>
                    <?php if ($active): ?><button class="btn btn-tk w-100 mt-2">Bayar <?= rupiah($booking['total_amount']) ?></button><?php endif ?>
                </form>
                <form action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" method="post" data-confirm="Batalkan pesanan ini? Kursi/tiket akan dilepas.">
                    <?= csrf_field() ?><button class="btn btn-link text-danger w-100 btn-sm">Batalkan pesanan</button>
                </form>
            <?php endif ?>

            <?php if ($payments && ! $isPending): ?>
                <div class="tk-card small">
                    <div class="tk-card-title">Riwayat pembayaran</div>
                    <?php foreach ($payments as $p): ?>
                        <div class="d-flex justify-content-between border-top py-2"><span><?= esc($methods[$p['payment_method']] ?? $p['payment_method']) ?><br><span class="text-muted-tk"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></span></span><span><?= status_pill($p['payment_status']) ?></span></div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>

<?php if ($isPending && ! $active): ?>
    <div class="tk-actionbar">
        <div class="tk-wrap d-flex align-items-center gap-3" style="max-width:980px">
            <div><div class="lbl">Total bayar</div><div class="val"><?= rupiah($booking['total_amount']) ?></div></div>
            <button class="btn btn-tk ms-auto px-4" form="payForm">Bayar sekarang</button>
        </div>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
