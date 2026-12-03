<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="btn-group btn-group-sm mb-3">
    <?php foreach (['' => 'Semua', 'pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'expired' => 'Expired', 'refunded' => 'Refunded'] as $k => $v): ?>
        <a href="?status=<?= $k ?>" class="btn <?= $status === $k ? 'btn-primary-tk' : 'btn-light' ?>"><?= $v ?></a>
    <?php endforeach ?>
</div>
<div class="card stat-card p-3 mb-4">
    <div class="table-responsive">
        <table class="table align-middle datatable">
            <thead><tr><th>Referensi</th><th>Dibuat</th><th>Booking</th><th>Acara</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Dibayar</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td class="small fw-semibold"><?= esc($p['payment_reference']) ?></td>
                    <td data-order="<?= $p['created_at'] ?>" class="small"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                    <td><a href="<?= site_url('admin/bookings/' . $p['booking_code']) ?>"><?= esc($p['booking_code']) ?></a><div class="small text-muted"><?= esc($p['customer_name']) ?></div></td>
                    <td class="small"><?= esc($p['event_name']) ?></td>
                    <td class="small"><?= esc($methods[$p['payment_method']] ?? $p['payment_method']) ?></td>
                    <td data-order="<?= $p['amount'] ?>"><?= rupiah($p['amount']) ?></td>
                    <td><?= status_badge($p['payment_status']) ?></td>
                    <td class="small"><?= $p['paid_at'] ? date('d/m H:i', strtotime($p['paid_at'])) : '-' ?></td>
                    <td class="text-nowrap">
                        <?php if ($p['payment_status'] === 'pending'): ?>
                            <form class="d-inline" method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/verify') ?>" data-confirm="Verifikasi sebagai LUNAS?"><?= csrf_field() ?><button class="btn btn-sm btn-success" title="Verifikasi"><i class="bi bi-check2"></i></button></form>
                            <form class="d-inline" method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/reject') ?>" data-confirm="Tolak pembayaran?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" title="Tolak"><i class="bi bi-x"></i></button></form>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?php if ($logs !== null): ?>
<div class="card stat-card p-3">
    <h6 class="fw-semibold">Log Callback Payment Gateway (20 terakhir)</h6>
    <div class="table-responsive">
        <table class="table table-sm small">
            <thead><tr><th>Waktu</th><th>Gateway Event ID</th><th>Signature</th><th>Hasil</th><th>Payload</th></tr></thead>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td><?= esc($l['created_at']) ?></td><td><?= esc($l['gateway_event_id']) ?></td>
                    <td><?= $l['signature_valid'] ? '<span class="badge text-bg-success">valid</span>' : '<span class="badge text-bg-danger">invalid</span>' ?></td>
                    <td><?= esc($l['result']) ?></td><td><code class="small"><?= esc(character_limiter($l['payload'], 90)) ?></code></td>
                </tr>
            <?php endforeach ?>
        </table>
    </div>
</div>
<?php endif ?>
<?= $this->endSection() ?>
