<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php
$p      = $promo ?? [];
$isEdit = (bool) $promo;
$val    = static fn (string $k, $d = '') => old($k, $p[$k] ?? $d);
$dt     = static fn ($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
?>
<form method="post" enctype="multipart/form-data" action="<?= $isEdit ? site_url('admin/promotions/' . $p['id'] . '/update') : site_url('admin/promotions') ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card stat-card p-3">
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label">Judul promo *</label><input name="title" class="form-control" value="<?= esc($val('title')) ?>" required maxlength="150"></div>
                    <div class="col-md-4"><label class="form-label">Kode voucher</label><input name="promo_code" class="form-control text-uppercase" value="<?= esc($val('promo_code')) ?>" placeholder="HEMAT20" maxlength="30"><div class="form-text">Kosongkan untuk promo informasi.</div></div>
                    <div class="col-12"><label class="form-label">Subjudul</label><input name="subtitle" class="form-control" value="<?= esc($val('subtitle')) ?>" maxlength="200"></div>
                    <div class="col-md-4"><label class="form-label">Jenis diskon *</label>
                        <select name="discount_type" class="form-select"><?php $t = $val('discount_type', 'percent'); ?>
                            <option value="percent" <?= $t === 'percent' ? 'selected' : '' ?>>Persen (%)</option>
                            <option value="fixed" <?= $t === 'fixed' ? 'selected' : '' ?>>Potongan (Rp)</option>
                        </select></div>
                    <div class="col-md-4"><label class="form-label">Nilai diskon *</label><input type="number" step="any" min="0" name="discount_value" class="form-control" value="<?= esc($val('discount_value') !== '' ? (float) $val('discount_value') : '') ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Maks. potongan (Rp)</label><input type="number" min="0" step="1000" name="max_discount" class="form-control" value="<?= esc($val('max_discount') !== '' && $val('max_discount') !== null ? (int) $val('max_discount') : '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Min. transaksi (Rp)</label><input type="number" min="0" step="1000" name="min_purchase" class="form-control" value="<?= (int) $val('min_purchase', 0) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Kuota total</label><input type="number" min="0" name="quota" class="form-control" value="<?= esc((string) $val('quota')) ?>" placeholder="tanpa batas"></div>
                    <div class="col-md-4"><label class="form-label">Batas per pengguna</label><input type="number" min="0" name="per_user_limit" class="form-control" value="<?= esc((string) $val('per_user_limit', 1)) ?>"><div class="form-text">0 = tanpa batas</div></div>
                    <div class="col-md-6"><label class="form-label">Mulai *</label><input type="datetime-local" name="start_at" class="form-control" value="<?= old('start_at', $dt($p['start_at'] ?? date('Y-m-d H:i'))) ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Berakhir *</label><input type="datetime-local" name="end_at" class="form-control" value="<?= old('end_at', $dt($p['end_at'] ?? date('Y-m-d 23:59', strtotime('+30 days')))) ?>" required></div>
                    <div class="col-12"><label class="form-label">Khusus acara</label>
                        <select name="event_id" class="form-select"><option value="">Semua acara</option>
                            <?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= (string) $val('event_id') === (string) $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?>
                        </select></div>
                    <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="3" class="form-control"><?= esc($val('description')) ?></textarea></div>
                    <div class="col-12"><label class="form-label">Syarat &amp; ketentuan <span class="small text-muted">(satu poin per baris)</span></label><textarea name="terms" rows="4" class="form-control"><?= esc($val('terms')) ?></textarea></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card stat-card p-3 mb-3">
                <label class="form-label">Banner</label>
                <img src="<?= promo_url($p['image'] ?? null) ?>" class="img-fluid rounded mb-2" id="imgPrev" alt="">
                <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp" onchange="if(this.files[0])document.getElementById('imgPrev').src=URL.createObjectURL(this.files[0])">
                <div class="form-text">Rasio 16:7, maks 2 MB. Tanpa unggahan, banner dibuat otomatis.</div>
                <?php if ($isEdit): ?><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="regen_banner" value="1" id="regen"><label class="form-check-label small" for="regen">Buat ulang banner otomatis</label></div><?php endif ?>
            </div>
            <div class="card stat-card p-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select mb-3"><?php $s = $val('status', 'active'); ?>
                    <option value="active" <?= $s === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="inactive" <?= $s === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
                <?php if ($isEdit): ?><div class="small text-muted mb-2">Sudah dipakai <?= (int) $p['used_count'] ?> kali.</div><?php endif ?>
                <button class="btn btn-primary-tk w-100"><i class="bi bi-save"></i> Simpan</button>
                <a href="<?= site_url('admin/promotions') ?>" class="btn btn-light w-100 mt-2">Batal</a>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
