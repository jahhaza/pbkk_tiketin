<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $u = $account ?? []; $isEdit = (bool) $account; ?>
<div class="row justify-content-center"><div class="col-lg-6">
<form class="card stat-card p-4" method="post" action="<?= $isEdit ? site_url('admin/users/' . $u['id'] . '/update') : site_url('admin/users') ?>">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Nama *</label><input name="name" class="form-control" value="<?= old('name', $u['name'] ?? '') ?>" required></div>
    <div class="mb-3"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" value="<?= old('email', $u['email'] ?? '') ?>" required></div>
    <div class="mb-3"><label class="form-label">No. HP</label><input name="phone" class="form-control" value="<?= old('phone', $u['phone'] ?? '') ?>"></div>
    <div class="row g-2 mb-3">
        <div class="col"><label class="form-label">Role *</label>
            <select name="role_id" class="form-select" <?= $isEdit && (int) $u['id'] === auth_id() ? 'disabled' : '' ?>>
                <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= (string) old('role_id', $u['role_id'] ?? '') === (string) $r['id'] ? 'selected' : '' ?>><?= ucfirst($r['role_name']) ?> – <?= esc($r['description']) ?></option><?php endforeach ?>
            </select>
            <?php if ($isEdit && (int) $u['id'] === auth_id()): ?><input type="hidden" name="role_id" value="<?= $u['role_id'] ?>"><?php endif ?>
        </div>
        <div class="col"><label class="form-label">Status *</label>
            <?php $s = old('status', $u['status'] ?? 'active'); ?>
            <select name="status" class="form-select"><option value="active" <?= $s === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $s === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select>
        </div>
    </div>
    <div class="mb-3"><label class="form-label">Password <?= $isEdit ? '(kosongkan jika tidak diubah)' : '*' ?></label><input type="password" name="password" class="form-control" minlength="8" <?= $isEdit ? '' : 'required' ?>></div>
    <div class="d-flex gap-2"><button class="btn btn-primary-tk">Simpan</button><a href="<?= site_url('admin/users') ?>" class="btn btn-light">Batal</a></div>
</form>
</div></div>
<?= $this->endSection() ?>
