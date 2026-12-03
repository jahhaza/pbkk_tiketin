<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="card stat-card p-3">
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
        <form class="d-flex gap-2" method="get">
            <select name="city" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua kota</option>
                <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= $cityId === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option><?php endforeach ?>
            </select>
            <input name="q" value="<?= esc($q) ?>" class="form-control form-control-sm" placeholder="Cari venue…">
            <button class="btn btn-sm btn-light"><i class="bi bi-search"></i></button>
        </form>
        <a href="<?= site_url('admin/venues/new') ?>" class="btn btn-sm btn-primary-tk"><i class="bi bi-plus-lg"></i> Tambah Venue</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Venue</th><th>Kota</th><th>Hall</th><th>Jadwal mendatang</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($venues as $v): ?>
                <tr>
                    <td><div class="fw-semibold"><?= esc($v['name']) ?></div><div class="small text-muted"><?= esc($v['brand'] ? $v['brand'] . ' · ' : '') ?><?= esc($v['address']) ?></div></td>
                    <td><?= esc($v['city_name']) ?></td>
                    <td><?= (int) $v['total_halls'] ?></td>
                    <td><?= (int) $v['upcoming'] ?></td>
                    <td><?= status_badge($v['status']) ?></td>
                    <td class="text-nowrap">
                        <a href="<?= site_url('admin/venues/' . $v['id'] . '/edit') ?>" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i> Kelola</a>
                        <a href="<?= site_url('venues/' . $v['slug']) ?>" target="_blank" class="btn btn-sm btn-light" title="Lihat publik"><i class="bi bi-box-arrow-up-right"></i></a>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (! $venues): ?><tr><td colspan="6" class="text-center text-muted">Belum ada venue.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
