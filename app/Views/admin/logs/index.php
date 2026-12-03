<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table table-sm align-middle datatable">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Deskripsi</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr><td data-order="<?= $l['created_at'] ?>" class="small text-nowrap"><?= date('d/m/Y H:i:s', strtotime($l['created_at'])) ?></td><td><?= esc($l['user_name'] ?? 'Sistem') ?></td><td><code><?= esc($l['activity']) ?></code></td><td class="small"><?= esc($l['description']) ?></td><td class="small"><?= esc($l['ip_address']) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
