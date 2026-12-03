<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $t = $ticket; ?>
<div class="tk-wrap" style="max-width:520px">
    <div class="d-flex align-items-center gap-3 mt-3 mb-3">
        <a href="<?= site_url('customer/tickets') ?>" class="fs-4 text-dark" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h5 fw-bold mb-0">E-ticket</h1>
        <span class="ms-auto"><?= status_pill($t['status']) ?></span>
    </div>
    <div class="tk-ticket">
        <div class="tk-ticket-top">
            <span class="tk-poster"><img src="<?= poster_url($t['poster']) ?>" alt=""></span>
            <div class="min-w-0">
                <div class="small opacity-75">TIKETIN · <?= esc($t['ticket_name']) ?></div>
                <div class="fw-bold fs-6"><?= esc($t['event_name']) ?></div>
                <div class="small opacity-75"><?= esc($t['venue']) ?>, <?= esc($t['city']) ?></div>
            </div>
        </div>
        <div class="tk-ticket-grid">
            <div><div class="l">Tanggal</div><div class="v"><?= tgl_indo($t['event_date']) ?></div></div>
            <div><div class="l">Jam</div><div class="v"><?= jam($t['start_time']) ?> WIB</div></div>
            <div><div class="l"><?= $t['hall_name'] ? 'Hall' : 'Masuk' ?></div><div class="v"><?= esc($t['hall_name'] ?: 'Umum') ?></div></div>
            <div><div class="l">Kursi</div><div class="tk-seat-big"><?= esc($t['seat_label'] ?: '–') ?></div></div>
            <div class="col-span-2" style="grid-column:span 2"><div class="l">Nama</div><div class="v text-truncate"><?= esc($t['attendee_name']) ?></div></div>
        </div>
        <div class="tk-ticket-cut"></div>
        <div class="tk-ticket-qr pt-3">
            <?php if ($t['status'] === 'valid'): ?>
                <?php if ($t['qr']): ?><img src="<?= $t['qr'] ?>" alt="QR Code tiket"><?php else: ?><code class="small"><?= esc($t['qr_token']) ?></code><?php endif ?>
                <div class="small text-muted-tk mt-2">Tunjukkan QR ini ke petugas. Naikkan kecerahan layar.</div>
            <?php elseif ($t['status'] === 'used'): ?>
                <div class="tk-status-hero ok py-3"><div class="ic"><i class="bi bi-check2-all"></i></div><b>Tiket sudah digunakan</b><div class="small text-muted-tk"><?= $t['used_at'] ? date('d/m/Y H:i', strtotime($t['used_at'])) : '' ?></div></div>
            <?php else: ?>
                <div class="tk-status-hero bad py-3"><div class="ic"><i class="bi bi-x-lg"></i></div><b>Tiket tidak berlaku</b></div>
            <?php endif ?>
            <div class="fw-bold mt-2 font-monospace"><?= esc($t['ticket_code']) ?></div>
            <div class="small text-muted-tk">Booking <?= esc($t['booking_code']) ?></div>
        </div>
    </div>
    <div class="d-grid gap-2 mt-3">
        <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-tk"><i class="bi bi-download"></i> Unduh PDF</a>
        <a href="<?= site_url('customer/bookings/' . $t['booking_code']) ?>" class="btn btn-light rounded-3">Lihat pesanan</a>
    </div>
    <div class="tk-card mt-3 small text-muted-tk"><i class="bi bi-shield-lock"></i> QR bersifat rahasia dan hanya berlaku untuk satu kali check-in. Jangan bagikan tangkapan layar tiket kepada orang lain.</div>
</div>
<?= $this->endSection() ?>
