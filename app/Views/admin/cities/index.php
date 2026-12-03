<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <form class="card stat-card p-3" method="post" action="<?= site_url('admin/cities') ?>">
            <?= csrf_field() ?>
            <h6 class="fw-semibold">Tambah Kota</h6>
            <div class="mb-2"><label class="form-label small">Nama kota *</label><input name="name" class="form-control" value="<?= old('name') ?>" required></div>
            <div class="mb-2"><label class="form-label small">Wilayah / provinsi</label><input name="region" class="form-control" value="<?= old('region') ?>" placeholder="Jawa Barat"></div>
            <div class="mb-3"><label class="form-label small">Urutan tampil</label><input type="number" name="sort_order" class="form-control" value="<?= old('sort_order', 0) ?>"></div>
            <button class="btn btn-primary-tk">Simpan</button>
            <p class="small text-muted mt-3 mb-0">Kota aktif muncul di pemilih kota aplikasi. Pengguna hanya melihat jadwal di kota yang dipilih.</p>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card stat-card p-3">
            <?php foreach ($cities as $c): ?>
                <form id="city-<?= $c['id'] ?>" method="post" action="<?= site_url('admin/cities/' . $c['id'] . '/update') ?>"><?= csrf_field() ?></form>
            <?php endforeach ?>
            <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Kota</th><th>Wilayah</th><th style="width:90px">Urutan</th><th>Venue</th><th>Status</th><th></th></tr></thead>
                <?php foreach ($cities as $c): $f = 'city-' . $c['id']; ?>
                    <tr>
                        <td><input form="<?= $f ?>" name="name" class="form-control form-control-sm" value="<?= esc($c['name']) ?>" required></td>
                        <td><input form="<?= $f ?>" name="region" class="form-control form-control-sm" value="<?= esc($c['region']) ?>"></td>
                        <td><input form="<?= $f ?>" type="number" name="sort_order" class="form-control form-control-sm" value="<?= (int) $c['sort_order'] ?>"></td>
                        <td><a href="<?= site_url('admin/venues?city=' . $c['id']) ?>"><?= (int) $c['total_venues'] ?></a></td>
                        <td><?= status_badge($c['status']) ?></td>
                        <td class="text-nowrap">
                            <button form="<?= $f ?>" class="btn btn-sm btn-light" title="Simpan"><i class="bi bi-save"></i></button>
                            <form class="d-inline" method="post" action="<?= site_url('admin/cities/' . $c['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="Aktif/Nonaktif"><i class="bi bi-toggle-<?= $c['status'] === 'active' ? 'on' : 'off' ?>"></i></button></form>
                            <form class="d-inline" method="post" action="<?= site_url('admin/cities/' . $c['id'] . '/delete') ?>" data-confirm="Hapus kota?"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach ?>
            </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
