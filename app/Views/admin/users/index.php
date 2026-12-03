<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between mb-3">
    <div class="btn-group btn-group-sm">
        <a href="?role=" class="btn <?= $role === '' ? 'btn-primary-tk' : 'btn-light' ?>">Semua</a>
        <?php foreach ($roles as $r): ?><a href="?role=<?= $r['role_name'] ?>" class="btn <?= $role === $r['role_name'] ? 'btn-primary-tk' : 'btn-light' ?>"><?= ucfirst($r['role_name']) ?></a><?php endforeach ?>
    </div>
    <a href="<?= site_url('admin/users/new') ?>" class="btn btn-primary-tk"><i class="bi bi-person-plus"></i> Tambah Pengguna</a>
</div>
<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table align-middle datatable">
            <thead><tr><th>Nama</th><th>Email</th><th>No. HP</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($u['name']) ?></td><td><?= esc($u['email']) ?></td><td><?= esc($u['phone']) ?></td>
                    <td><span class="badge text-bg-light border"><?= esc($u['role_name']) ?></span></td>
                    <td><?= status_badge($u['status']) ?></td>
                    <td class="small"><?= $u['last_login_at'] ? date('d/m/Y H:i', strtotime($u['last_login_at'])) : '-' ?></td>
                    <td class="text-nowrap">
                        <a href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                        <?php if ((int) $u['id'] !== auth_id()): ?>
                            <form class="d-inline" method="post" action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="Aktif/Nonaktif"><i class="bi bi-<?= $u['status'] === 'active' ? 'person-slash' : 'person-check' ?>"></i></button></form>
                            <form class="d-inline" method="post" action="<?= site_url('admin/users/' . $u['id'] . '/delete') ?>" data-confirm="Hapus pengguna ini?"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
