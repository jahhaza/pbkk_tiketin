<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card stat-card p-3 mb-3">
            <div class="d-flex justify-content-between"><h5 class="fw-bold"><?= esc($booking['booking_code']) ?></h5><?= status_badge($booking['status']) ?></div>
            <div class="small text-muted mb-2"><?= esc($booking['event_name']) ?> · <?= tgl_indo($booking['event_date']) ?></div>
            <div class="small mb-3"><b>Pemesan:</b> <?= esc($booking['customer_name']) ?> · <?= esc($booking['customer_email']) ?> · <?= esc($booking['customer_phone']) ?> (akun: <?= esc($booking['user_name']) ?>)</div>
            <table class="table table-sm">
                <thead><tr><th>Tiket</th><th>Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                <?php foreach ($items as $it): ?><tr><td><?= esc($it['ticket_name']) ?></td><td><?= $it['quantity'] ?></td><td class="text-end"><?= rupiah($it['unit_price']) ?></td><td class="text-end"><?= rupiah($it['subtotal']) ?></td></tr><?php endforeach ?>
                <tr><td colspan="3" class="text-end">Biaya admin</td><td class="text-end"><?= rupiah($booking['admin_fee']) ?></td></tr>
                <tr class="fw-bold"><td colspan="3" class="text-end">Total</td><td class="text-end"><?= rupiah($booking['total_amount']) ?></td></tr>
            </table>
            <div class="small text-muted">Dibuat <?= date('d/m/Y H:i', strtotime($booking['booking_date'])) ?> · Batas bayar <?= date('d/m/Y H:i', strtotime($booking['expired_at'])) ?><?= $booking['paid_at'] ? ' · Dibayar ' . date('d/m/Y H:i', strtotime($booking['paid_at'])) : '' ?></div>
            <?php if ($booking['status'] === 'pending'): ?>
                <form method="post" action="<?= site_url('admin/bookings/' . $booking['booking_code'] . '/cancel') ?>" class="mt-2" data-confirm="Batalkan booking & lepas stok?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Batalkan Booking</button></form>
            <?php endif ?>
        </div>
        <div class="card stat-card p-3">
            <h6 class="fw-semibold">E-Ticket</h6>
            <table class="table table-sm mb-0">
                <thead><tr><th>Kode</th><th>Peserta</th><th>Kategori</th><th>Status</th><th>Check-in</th></tr></thead>
                <?php foreach ($tickets as $t): ?><tr><td><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?></td><td><?= esc($t['ticket_name']) ?></td><td><?= status_badge($t['status']) ?></td><td class="small"><?= $t['used_at'] ? date('d/m H:i', strtotime($t['used_at'])) : '-' ?></td></tr><?php endforeach ?>
                <?php if (! $tickets): ?><tr><td colspan="5" class="text-muted">Belum diterbitkan.</td></tr><?php endif ?>
            </table>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card stat-card p-3">
            <h6 class="fw-semibold">Percobaan Pembayaran</h6>
            <?php foreach ($payments as $p): ?>
                <div class="border-bottom py-2 small">
                    <div class="d-flex justify-content-between"><b><?= esc($methods[$p['payment_method']] ?? $p['payment_method']) ?></b><?= status_badge($p['payment_status']) ?></div>
                    <div class="text-muted"><?= esc($p['payment_reference']) ?> · <?= rupiah($p['amount']) ?></div>
                    <?php if ($p['payment_status'] === 'pending'): ?>
                        <div class="d-flex gap-1 mt-1">
                            <form method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/verify') ?>" data-confirm="Verifikasi pembayaran ini sebagai LUNAS?"><?= csrf_field() ?><button class="btn btn-sm btn-success">Verifikasi Manual</button></form>
                            <form method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/reject') ?>" data-confirm="Tolak pembayaran?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Tolak</button></form>
                        </div>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
            <?php if (! $payments): ?><div class="small text-muted">Belum ada pembayaran.</div><?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
