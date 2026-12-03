<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $e = $event ?? []; $isEdit = (bool) $event; ?>
<form action="<?= $isEdit ? site_url('admin/events/' . $e['id'] . '/update') : site_url('admin/events') ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card stat-card p-3">
                <div class="mb-3"><label class="form-label">Nama acara *</label><input name="event_name" class="form-control" value="<?= old('event_name', $e['event_name'] ?? '') ?>" required maxlength="150"></div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6"><label class="form-label">Kategori *</label>
                        <select name="category_id" class="form-select" required>
                            <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (string) old('category_id', $e['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?>
                        </select>
                    </div>
                    <?php if (auth_role() === 'admin'): ?>
                    <div class="col-md-6"><label class="form-label">Organizer</label>
                        <select name="organizer_id" class="form-select">
                            <option value="">— Saya (Admin) —</option>
                            <?php foreach ($organizers as $o): ?><option value="<?= $o['id'] ?>" <?= (string) old('organizer_id', $e['organizer_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option><?php endforeach ?>
                        </select>
                    </div>
                    <?php endif ?>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-3"><label class="form-label">Durasi (menit)</label><input type="number" min="0" max="1440" name="duration_minutes" class="form-control" value="<?= old('duration_minutes', $e['duration_minutes'] ?? '') ?>"></div>
                    <div class="col-md-3"><label class="form-label">Batas usia</label>
                        <select name="age_rating" class="form-select"><?php $ar = old('age_rating', $e['age_rating'] ?? ''); ?>
                            <option value="">—</option>
                            <?php foreach (['SU' => 'SU (semua umur)', '13+' => '13+', '17+' => '17+', '21+' => '21+'] as $k => $l): ?><option value="<?= $k ?>" <?= $ar === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Genre / tag</label><input name="genre" class="form-control" value="<?= old('genre', $e['genre'] ?? '') ?>" placeholder="Musikal, Drama"></div>
                    <div class="col-md-6"><label class="form-label">Pengisi acara / pemeran</label><input name="performers" class="form-control" value="<?= old('performers', $e['performers'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">Link trailer (YouTube)</label><input type="url" name="trailer_url" class="form-control" value="<?= old('trailer_url', $e['trailer_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=…"></div>
                </div>
                <div class="mb-3"><label class="form-label">Deskripsi</label><textarea name="description" rows="6" class="form-control"><?= old('description', $e['description'] ?? '') ?></textarea></div>
                <div class="small text-muted mb-1"><i class="bi bi-info-circle"></i> Tanggal &amp; tempat utama. Bila acara memiliki jadwal (venue/hall/jam), data ini otomatis disamakan dengan jadwal terdekat.</div>
                <div class="row g-2 mb-3">
                    <div class="col-md-4"><label class="form-label">Tanggal *</label><input type="date" name="event_date" class="form-control" value="<?= old('event_date', $e['event_date'] ?? '') ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Jam mulai *</label><input type="time" name="start_time" class="form-control" value="<?= old('start_time', isset($e['start_time']) ? substr($e['start_time'], 0, 5) : '') ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Jam selesai</label><input type="time" name="end_time" class="form-control" value="<?= old('end_time', isset($e['end_time']) ? substr((string) $e['end_time'], 0, 5) : '') ?>"></div>
                </div>
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label">Nama tempat *</label><input name="venue" class="form-control" value="<?= old('venue', $e['venue'] ?? '') ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Kota</label><input name="city" class="form-control" value="<?= old('city', $e['city'] ?? '') ?>"></div>
                    <div class="col-12"><label class="form-label">Alamat</label><input name="address" class="form-control" value="<?= old('address', $e['address'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card stat-card p-3 mb-3">
                <label class="form-label">Poster</label>
                <img src="<?= poster_url($e['poster'] ?? null) ?>" class="img-fluid rounded mb-2" id="posterPreview" alt="">
                <input type="file" name="poster" class="form-control" accept="image/jpeg,image/png,image/webp" onchange="if(this.files[0])document.getElementById('posterPreview').src=URL.createObjectURL(this.files[0])">
                <div class="form-text">JPG/PNG/WEBP, maks <?= config('Tiketin')->posterMaxKb / 1024 ?> MB. Rasio 16:9 disarankan.</div>
            </div>
            <div class="card stat-card p-3">
                <label class="form-label">Status publikasi</label>
                <?php $st = old('status', $e['status'] ?? 'draft'); ?>
                <select name="status" class="form-select mb-2">
                    <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="published" <?= in_array($st, ['published', 'pending'], true) ? 'selected' : '' ?>><?= auth_role() === 'admin' || ! config('Tiketin')->requireEventApproval ? 'Published' : 'Ajukan publikasi (menunggu admin)' ?></option>
                    <?php if ($isEdit): ?><option value="archived" <?= $st === 'archived' ? 'selected' : '' ?>>Arsip</option><?php endif ?>
                </select>
                <?php if (auth_role() === 'admin'): ?>
                    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="feat" <?= old('is_featured', $e['is_featured'] ?? 0) ? 'checked' : '' ?>><label for="feat" class="form-check-label">Tampilkan sebagai event unggulan</label></div>
                <?php endif ?>
                <button class="btn btn-primary-tk w-100"><i class="bi bi-save"></i> Simpan</button>
                <a href="<?= site_url('admin/events') ?>" class="btn btn-light w-100 mt-2">Batal</a>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
