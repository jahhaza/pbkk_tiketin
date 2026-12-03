<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div class="btn-group btn-group-sm">
        <?php foreach (['' => 'Semua', 'draft' => 'Draft', 'pending' => 'Menunggu', 'published' => 'Published', 'archived' => 'Arsip'] as $k => $v): ?>
            <a href="?status=<?= $k ?>" class="btn <?= $status === $k ? 'btn-primary-tk' : 'btn-light' ?>"><?= $v ?></a>
        <?php endforeach ?>
    </div>
    <a href="<?= site_url('admin/events/new') ?>" class="btn btn-primary-tk"><i class="bi bi-plus-lg"></i> Tambah Acara</a>
</div>
<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table align-middle datatable">
            <thead><tr><th>Acara</th><th>Kategori</th><th>Tanggal</th><th>Lokasi</th><?php if (auth_role() === 'admin'): ?><th>Organizer</th><?php endif ?><th>Terjual</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($events as $e): ?>
                <tr>
                    <td style="min-width:260px"><div class="d-flex gap-3 align-items-center"><img src="<?= poster_url($e['poster']) ?>" width="44" class="rounded-3 shadow-sm" style="aspect-ratio:2/3;object-fit:cover" alt=""><div><a href="<?= site_url('admin/events/' . $e['id']) ?>" class="fw-bold text-decoration-none text-dark"><?= esc($e['event_name']) ?></a><?php if (! empty($e['genre'])): ?><div class="small text-muted"><?= esc($e['genre']) ?></div><?php endif ?></div></div></td>
                    <td><?= esc($e['category_name']) ?></td>
                    <td class="text-nowrap" data-order="<?= $e['event_date'] ?>"><?= tgl_indo($e['event_date']) ?></td>
                    <td class="small" style="min-width:140px"><?= esc($e['venue']) ?><?php if (! empty($e['city'])): ?><div class="text-muted"><?= esc($e['city']) ?></div><?php endif ?></td>
                    <?php if (auth_role() === 'admin'): ?><td class="small"><?= esc($e['organizer_name']) ?></td><?php endif ?>
                    <td><?= number_format((int) $e['sold_qty']) ?></td>
                    <td><?= status_badge($e['status']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= site_url('admin/events/' . $e['id']) ?>" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                        <a href="<?= site_url('admin/events/' . $e['id'] . '/edit') ?>" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
