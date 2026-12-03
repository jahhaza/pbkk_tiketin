<div class="row g-4">
    <div class="col-lg-6">
        <form action="<?= site_url('profile/update') ?>" method="post" class="tk-card mb-3">
            <?= csrf_field() ?>
            <h6 class="fw-semibold">Data Akun</h6>
            <div class="mb-2"><label class="form-label small">Nama</label><input name="name" class="form-control" value="<?= old('name', $account['name']) ?>" required></div>
            <div class="mb-2"><label class="form-label small">Email</label><input class="form-control" value="<?= esc($account['email']) ?>" disabled></div>
            <div class="mb-3"><label class="form-label small">No. HP</label><input name="phone" class="form-control" value="<?= old('phone', $account['phone']) ?>"></div>
            <button class="btn btn-tk">Simpan</button>
        </form>
        <form action="<?= site_url('profile/password') ?>" method="post" class="tk-card">
            <?= csrf_field() ?>
            <h6 class="fw-semibold">Ubah Password</h6>
            <div class="mb-2"><label class="form-label small">Password lama</label><input type="password" name="current_password" class="form-control" required></div>
            <div class="row g-2 mb-3">
                <div class="col"><label class="form-label small">Password baru</label><input type="password" name="password" class="form-control" minlength="8" required></div>
                <div class="col"><label class="form-label small">Ulangi</label><input type="password" name="password_confirm" class="form-control" minlength="8" required></div>
            </div>
            <button class="btn btn-outline-primary rounded-3">Ubah Password</button>
        </form>
    </div>
    <div class="col-lg-6">
        <div class="tk-card">
            <h6 class="fw-semibold">Riwayat Aktivitas</h6>
            <ul class="list-unstyled small mb-0">
                <?php foreach ($activities as $a): ?>
                    <li class="border-bottom py-2"><b><?= esc($a['activity']) ?></b> <span class="text-muted">· <?= date('d/m/Y H:i', strtotime($a['created_at'])) ?></span><br><?= esc($a['description']) ?></li>
                <?php endforeach ?>
                <?php if (! $activities): ?><li class="text-muted">Belum ada aktivitas.</li><?php endif ?>
            </ul>
        </div>
    </div>
</div>
