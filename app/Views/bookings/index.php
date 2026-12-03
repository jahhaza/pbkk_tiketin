<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap" style="max-width:820px">
    <?= view('partials/page_head', ['title' => 'Pesanan Saya', 'sub' => 'Lanjutkan pembayaran atau lihat riwayat transaksi', 'icon' => 'receipt', 'action' => '<a class="tk-pagehead-btn" href="' . site_url('customer/tickets') . '"><i class="bi bi-qr-code"></i> Tiket</a>'], ['saveData' => false]) ?>
    <div class="tk-underline-tabs bg-white rounded-4 mb-3 px-2">
        <a href="<?= site_url('customer/bookings') ?>" class="<?= $tab === 'active' ? 'active' : '' ?>">Berlangsung</a>
        <a href="<?= site_url('customer/bookings?tab=history') ?>" class="<?= $tab === 'history' ? 'active' : '' ?>">Riwayat</a>
    </div>
    <?php foreach ($bookings as $b): ?>
        <a class="tk-ticket-mini" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">
            <span class="tk-poster"><img src="<?= poster_url($b['poster']) ?>" alt="" loading="lazy"></span>
            <span class="min-w-0 flex-grow-1">
                <span class="d-flex justify-content-between gap-2"><b class="text-truncate"><?= esc($b['event_name']) ?></b><?= status_pill($b['status']) ?></span>
                <span class="small text-muted-tk d-block text-truncate"><i class="bi bi-geo-alt"></i> <?= esc($b['venue']) ?><?= $b['hall_name'] ? ' · ' . esc($b['hall_name']) : '' ?></span>
                <span class="small text-muted-tk d-block"><i class="bi bi-calendar-event"></i> <?= tgl_indo($b['event_date'], true) ?> · <?= jam($b['start_time']) ?></span>
                <span class="d-flex justify-content-between small mt-1"><span class="text-muted-tk"><?= esc($b['booking_code']) ?></span><b><?= rupiah($b['total_amount']) ?></b></span>
                <?php if ($b['status'] === 'pending'): ?><span class="small text-danger fw-semibold"><i class="bi bi-hourglass-split"></i> Bayar dalam <span class="countdown" data-countdown="<?= date('c', strtotime($b['expired_at'])) ?>">--:--</span></span><?php endif ?>
            </span>
        </a>
    <?php endforeach ?>
    <?php if (! $bookings): ?>
        <div class="tk-card tk-empty"><i class="bi bi-receipt"></i><?= $tab === 'active' ? 'Belum ada pesanan yang berlangsung.' : 'Belum ada riwayat pesanan.' ?><div class="mt-3"><a href="<?= site_url('events') ?>" class="btn btn-tk btn-sm">Cari event</a></div></div>
    <?php endif ?>
    <div class="mt-3"><?= $pager->links() ?></div>
</div>
<?= $this->endSection() ?>
