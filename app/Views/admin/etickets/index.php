<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="btn-group btn-group-sm mb-3">
    <?php foreach (['' => 'Semua', 'valid' => 'Valid', 'used' => 'Used', 'cancelled' => 'Cancelled'] as $k => $v): ?>
        <a href="?status=<?= $k ?>" class="btn <?= $status === $k ? 'btn-primary-tk' : 'btn-light' ?>"><?= $v ?></a>
    <?php endforeach ?>
</div>
<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table align-middle datatable">
            <thead><tr><th>Kode Tiket</th><th>Peserta</th><th>Kategori</th><th>Acara</th><th>Booking</th><th>Diterbitkan</th><th>Status</th><th>Check-in</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($t['ticket_code']) ?></td>
                    <td><?= esc($t['attendee_name']) ?><div class="small text-muted"><?= esc($t['attendee_email']) ?></div></td>
                    <td><?= esc($t['ticket_name']) ?></td>
                    <td class="small"><?= esc($t['event_name']) ?></td>
                    <td><a href="<?= site_url('admin/bookings/' . $t['booking_code']) ?>"><?= esc($t['booking_code']) ?></a></td>
                    <td class="small"><?= date('d/m/Y H:i', strtotime($t['issued_at'])) ?></td>
                    <td><?= status_badge($t['status']) ?></td>
                    <td class="small"><?= $t['used_at'] ? date('d/m H:i', strtotime($t['used_at'])) : '-' ?></td>
                    <td><form method="post" action="<?= site_url('admin/etickets/' . $t['id'] . '/resend') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="Kirim ulang email"><i class="bi bi-envelope"></i></button></form></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
