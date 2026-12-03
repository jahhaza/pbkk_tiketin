<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table align-middle datatable">
            <thead><tr><th>Waktu</th><th>Acara</th><th>Kode Tiket</th><th>Peserta</th><th>Kategori</th><th>Petugas</th><th>Hasil</th><th>Catatan</th></tr></thead>
            <tbody>
            <?php foreach ($checkins as $c): ?>
                <tr>
                    <td data-order="<?= $c['checkin_time'] ?>" class="small"><?= date('d/m/Y H:i:s', strtotime($c['checkin_time'])) ?></td>
                    <td class="small"><?= esc($c['event_name']) ?></td><td><?= esc($c['ticket_code']) ?></td><td><?= esc($c['attendee_name']) ?></td>
                    <td><?= esc($c['ticket_name']) ?></td><td class="small"><?= esc($c['officer_name']) ?></td><td><?= status_badge($c['status']) ?></td><td class="small"><?= esc($c['note']) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
