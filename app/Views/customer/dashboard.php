<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $u = auth_user(); ?>
<div class="tk-wrap" style="max-width:820px">
    <h1 class="visually-hidden">TIKETIN Saya</h1>
    <div class="tk-account-spacer"></div>
    <div class="tk-profile-card">
        <span class="tk-avatar lg"><?= esc(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <div class="min-w-0">
            <div class="fw-bold fs-5 text-truncate"><?= esc($u['name']) ?></div>
            <div class="small opacity-75 text-truncate"><?= esc($u['email']) ?></div>
            <div class="small opacity-75"><?= esc($u['phone'] ?: 'No. HP belum diisi') ?></div>
        </div>
        <a href="<?= site_url('profile') ?>" class="btn btn-sm tk-btn-ghost ms-auto">Ubah</a>
    </div>
    <div class="tk-stats">
        <div><b><?= count($tickets) ?></b><span>Tiket aktif</span></div>
        <div><b><?= (int) $pending ?></b><span>Menunggu bayar</span></div>
        <div><b><?= (int) $total ?></b><span>Total tiket</span></div>
    </div>

    <?php if ($tickets): ?>
        <div class="tk-section-head mt-4"><h2>Tiket terdekat</h2><a href="<?= site_url('customer/tickets') ?>">Lihat semua</a></div>
        <?php foreach (array_slice($tickets, 0, 3) as $t): ?>
            <a class="tk-ticket-mini" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">
                <span class="tk-poster"><img src="<?= poster_url($t['poster']) ?>" alt=""></span>
                <span class="min-w-0"><b class="d-block text-truncate"><?= esc($t['event_name']) ?></b><span class="small text-muted-tk d-block text-truncate"><?= esc($t['venue']) ?></span><span class="small"><?= tgl_indo($t['event_date'], true) ?> · <b><?= jam($t['start_time']) ?></b></span></span>
                <span class="seat"><span class="small text-muted-tk d-block">Kursi</span><span class="tk-seat-big fs-5"><?= esc($t['seat_label'] ?: '–') ?></span></span>
            </a>
        <?php endforeach ?>
    <?php endif ?>

    <div class="tk-menu-list mt-4">
        <a href="<?= site_url('customer/tickets') ?>"><i class="bi bi-ticket-perforated"></i>Tiket Saya<i class="bi bi-chevron-right"></i></a>
        <a href="<?= site_url('customer/bookings') ?>"><i class="bi bi-receipt"></i>Pesanan Saya<?= $pending ? ' <span class="badge text-bg-warning ms-1">' . (int) $pending . '</span>' : '' ?><i class="bi bi-chevron-right"></i></a>
        <a href="<?= site_url('promo') ?>"><i class="bi bi-gift"></i>Promo<i class="bi bi-chevron-right"></i></a>
        <a href="<?= site_url('profile') ?>"><i class="bi bi-person-gear"></i>Ubah profil &amp; password<i class="bi bi-chevron-right"></i></a>
        <a href="<?= site_url('cara-beli') ?>"><i class="bi bi-question-circle"></i>Bantuan &amp; cara beli<i class="bi bi-chevron-right"></i></a>
        <a href="<?= site_url('syarat-ketentuan') ?>"><i class="bi bi-file-text"></i>Syarat &amp; ketentuan<i class="bi bi-chevron-right"></i></a>
        <form action="<?= site_url('logout') ?>" method="post" data-confirm="Keluar dari akun?"><?= csrf_field() ?><button class="text-danger"><i class="bi bi-box-arrow-right"></i>Keluar</button></form>
    </div>
</div>
<?= $this->endSection() ?>
