<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="btn-group btn-group-sm mb-3">
    <?php foreach (['' => 'Semua', 'pending' => 'Pending', 'paid' => 'Paid', 'expired' => 'Expired', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'] as $k => $v): ?>
        <a href="?status=<?= $k ?>" class="btn <?= $status === $k ? 'btn-primary-tk' : 'btn-light' ?>"><?= $v ?></a>
    <?php endforeach ?>
</div>
<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table align-middle datatable">
            <thead><tr><th>Kode</th><th>Tanggal</th><th>Pemesan</th><th>Acara</th><th>Total</th><th>Batas Bayar</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($b['booking_code']) ?></td>
                    <td data-order="<?= $b['booking_date'] ?>" class="small"><?= date('d/m/Y H:i', strtotime($b['booking_date'])) ?></td>
                    <td><?= esc($b['customer_name']) ?><div class="small text-muted"><?= esc($b['customer_email']) ?></div></td>
                    <td class="small"><?= esc($b['event_name']) ?></td>
                    <td data-order="<?= $b['total_amount'] ?>"><?= rupiah($b['total_amount']) ?></td>
                    <td class="small"><?= date('d/m H:i', strtotime($b['expired_at'])) ?></td>
                    <td><?= status_badge($b['status']) ?></td>
                    <td><a href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>" class="btn btn-sm btn-light"><i class="bi bi-eye"></i></a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
