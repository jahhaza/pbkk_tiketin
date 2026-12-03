<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <form class="card stat-card p-3" method="post" action="<?= site_url('admin/categories') ?>">
            <?= csrf_field() ?>
            <h6 class="fw-semibold">Tambah Kategori</h6>
            <div class="mb-2"><label class="form-label small">Nama kategori</label><input name="category_name" class="form-control" required></div>
            <div class="mb-2"><label class="form-label small">Ikon <a href="https://icons.getbootstrap.com" target="_blank" class="small">(Bootstrap Icons)</a></label><input name="icon" class="form-control" placeholder="music-note-beamed"></div>
            <div class="mb-3"><label class="form-label small">Deskripsi</label><input name="description" class="form-control"></div>
            <button class="btn btn-primary-tk">Simpan</button>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card stat-card p-3">
            <?php foreach ($categories as $c): ?>
                <form id="cat-<?= $c['id'] ?>" method="post" action="<?= site_url('admin/categories/' . $c['id'] . '/update') ?>"><?= csrf_field() ?></form>
            <?php endforeach ?>
            <table class="table align-middle">
                <thead><tr><th>Ikon</th><th>Kategori</th><th>Deskripsi</th><th>Acara</th><th></th></tr></thead>
                <?php foreach ($categories as $c): $f = 'cat-' . $c['id']; ?>
                    <tr>
                        <td><i class="bi bi-<?= esc($c['icon']) ?> fs-5"></i><input form="<?= $f ?>" name="icon" class="form-control form-control-sm mt-1" value="<?= esc($c['icon']) ?>" style="width:130px"></td>
                        <td><input form="<?= $f ?>" name="category_name" class="form-control form-control-sm" value="<?= esc($c['category_name']) ?>" required></td>
                        <td><input form="<?= $f ?>" name="description" class="form-control form-control-sm" value="<?= esc($c['description']) ?>"></td>
                        <td><?= (int) $c['total_events'] ?></td>
                        <td class="text-nowrap">
                            <button form="<?= $f ?>" class="btn btn-sm btn-light" title="Simpan"><i class="bi bi-save"></i></button>
                            <form class="d-inline" method="post" action="<?= site_url('admin/categories/' . $c['id'] . '/delete') ?>" data-confirm="Hapus kategori?"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach ?>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
