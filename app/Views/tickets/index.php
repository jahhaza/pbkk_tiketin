<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap" style="max-width:820px">
    <?= view('partials/page_head', ['title' => 'Tiket Saya', 'sub' => 'Tunjukkan QR ke petugas saat masuk venue', 'icon' => 'qr-code', 'action' => '<a class="tk-pagehead-btn" href="' . site_url('customer/bookings') . '"><i class="bi bi-receipt"></i> Pesanan</a>'], ['saveData' => false]) ?>
    <div class="tk-underline-tabs bg-white rounded-4 mb-3 px-2">
        <a href="<?= site_url('customer/tickets') ?>" class="<?= $filter !== 'past' ? 'active' : '' ?>">Aktif</a>
        <a href="<?= site_url('customer/tickets?filter=past') ?>" class="<?= $filter === 'past' ? 'active' : '' ?>">Selesai</a>
    </div>
    <?php foreach ($tickets as $t): ?>
        <a class="tk-ticket-mini" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">
            <span class="tk-poster"><img src="<?= poster_url($t['poster']) ?>" alt="" loading="lazy"></span>
            <span class="min-w-0">
                <b class="d-block text-truncate"><?= esc($t['event_name']) ?></b>
                <span class="small text-muted-tk d-block text-truncate"><?= esc($t['venue']) ?><?= $t['hall_name'] ? ' · ' . esc($t['hall_name']) : '' ?></span>
                <span class="small d-block"><i class="bi bi-calendar-event"></i> <?= tgl_indo($t['event_date'], true) ?> · <b><?= jam($t['start_time']) ?></b></span>
                <?= status_pill($t['status']) ?>
            </span>
            <span class="seat"><span class="small text-muted-tk d-block"><?= $t['seat_label'] ? 'Kursi' : 'Tiket' ?></span><span class="tk-seat-big fs-5"><?= esc($t['seat_label'] ?: $t['ticket_name']) ?></span></span>
        </a>
    <?php endforeach ?>
    <?php if (! $tickets): ?>
        <div class="tk-card tk-empty"><i class="bi bi-ticket-perforated"></i><?= $filter === 'past' ? 'Belum ada tiket yang selesai.' : 'Belum ada tiket aktif.' ?><div class="mt-3"><a href="<?= site_url('events') ?>" class="btn btn-tk btn-sm">Cari event</a></div></div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
