<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="card stat-card p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="small text-muted">Promo aktif tampil di halaman Promo aplikasi. Promo berkode dapat dipakai pembeli di halaman pembayaran.</div>
        <a href="<?= site_url('admin/promotions/new') ?>" class="btn btn-sm btn-primary-tk"><i class="bi bi-plus-lg"></i> Tambah Promo</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th style="width:120px"></th><th>Promo</th><th>Kode</th><th>Diskon</th><th>Periode</th><th>Dipakai</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($promos as $p): $live = $p['status'] === 'active' && strtotime($p['start_at']) <= time() && strtotime($p['end_at']) >= time(); ?>
                <tr>
                    <td><img src="<?= promo_url($p['image']) ?>" class="rounded" style="width:110px;aspect-ratio:16/7;object-fit:cover" alt=""></td>
                    <td><div class="fw-semibold"><?= esc($p['title']) ?></div><div class="small text-muted"><?= esc($p['subtitle']) ?><?= $p['event_name'] ? ' · khusus ' . esc($p['event_name']) : '' ?></div></td>
                    <td><?= $p['promo_code'] ? '<code>' . esc($p['promo_code']) . '</code>' : '<span class="text-muted small">info saja</span>' ?></td>
                    <td class="small"><?= $p['discount_type'] === 'percent' ? (float) $p['discount_value'] . '%' . ($p['max_discount'] ? ' maks ' . rupiah($p['max_discount']) : '') : rupiah($p['discount_value']) ?><?= (float) $p['min_purchase'] > 0 ? '<br><span class="text-muted">min ' . rupiah($p['min_purchase']) . '</span>' : '' ?></td>
                    <td class="small"><?= date('d/m/y', strtotime($p['start_at'])) ?> – <?= date('d/m/y', strtotime($p['end_at'])) ?></td>
                    <td><?= (int) $p['used_count'] ?><?= $p['quota'] ? ' / ' . (int) $p['quota'] : '' ?></td>
                    <td><?= status_badge($p['status']) ?><?= $p['status'] === 'active' && ! $live ? '<div class="small text-muted">di luar periode</div>' : '' ?></td>
                    <td class="text-nowrap">
                        <a href="<?= site_url('admin/promotions/' . $p['id'] . '/edit') ?>" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                        <form class="d-inline" method="post" action="<?= site_url('admin/promotions/' . $p['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="Aktif/Nonaktif"><i class="bi bi-toggle-<?= $p['status'] === 'active' ? 'on' : 'off' ?>"></i></button></form>
                        <form class="d-inline" method="post" action="<?= site_url('admin/promotions/' . $p['id'] . '/delete') ?>" data-confirm="Hapus promo?"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (! $promos): ?><tr><td colspan="8" class="text-center text-muted">Belum ada promo.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
