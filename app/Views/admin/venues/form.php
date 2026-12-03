<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php
use App\Controllers\Admin\VenueController;
use App\Services\SeatMapService;

$v      = $venue ?? [];
$isEdit = (bool) $venue;
$val    = static fn (string $k, $d = '') => old($k, $v[$k] ?? $d);
?>
<form method="post" action="<?= $isEdit ? site_url('admin/venues/' . $v['id'] . '/update') : site_url('admin/venues') ?>" class="card stat-card p-3 mb-3">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nama venue *</label><input name="name" class="form-control" value="<?= esc($val('name')) ?>" required maxlength="120"></div>
        <div class="col-md-3"><label class="form-label">Kota *</label>
            <select name="city_id" class="form-select" required>
                <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= (string) $val('city_id') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option><?php endforeach ?>
            </select></div>
        <div class="col-md-3"><label class="form-label">Label / jaringan</label><input name="brand" class="form-control" value="<?= esc($val('brand')) ?>" placeholder="TEATER, GOR, HALL"></div>
        <div class="col-md-8"><label class="form-label">Alamat *</label><input name="address" class="form-control" value="<?= esc($val('address')) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Telepon</label><input name="phone" class="form-control" value="<?= esc($val('phone')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Link Google Maps</label><input type="url" name="map_url" class="form-control" value="<?= esc($val('map_url')) ?>" placeholder="https://maps.google.com/…"></div>
        <div class="col-md-6"><label class="form-label">Fasilitas <span class="small text-muted">(pisahkan dengan koma)</span></label><input name="facilities" class="form-control" value="<?= esc($val('facilities')) ?>" placeholder="Parkir, Musala, Kafe, Akses kursi roda"></div>
        <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="3" class="form-control"><?= esc($val('description')) ?></textarea></div>
        <div class="col-md-3"><label class="form-label">Status</label>
            <select name="status" class="form-select"><?php $st = $val('status', 'active'); ?>
                <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select></div>
    </div>
    <div class="mt-3 d-flex gap-2">
        <button class="btn btn-primary-tk"><i class="bi bi-save"></i> Simpan venue</button>
        <a href="<?= site_url('admin/venues') ?>" class="btn btn-light">Kembali</a>
    </div>
</form>
<?php if ($isEdit): ?>
    <form method="post" action="<?= site_url('admin/venues/' . $v['id'] . '/delete') ?>" data-confirm="Hapus venue ini?" class="mb-4"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus venue</button></form>

    <h5 class="fw-bold mb-2" id="halls">Hall / Studio &amp; Denah Kursi</h5>
    <div class="alert alert-light border small">
        <b>Format denah</b> – satu baris per kelompok baris kursi: <code>BARIS | ZONA | JUMLAH KURSI | LORONG SETELAH KURSI | KURSI DIBLOKIR</code><br>
        Contoh: <code>A-C | VIP | 12 | 6</code> → baris A, B, C zona VIP, 12 kursi, lorong setelah kursi 6.
        <code>D-J | REG | 16 | 4,12 | 1,16</code> → kursi 1 &amp; 16 tidak dijual. Baris diawali <code>#</code> diabaikan.
        Setiap zona otomatis menjadi kategori harga saat membuat jadwal.
    </div>

    <?php
    $hallForms   = $halls;
    $hallForms[] = null; // form kosong untuk hall baru
    foreach ($hallForms as $h):
        $map   = $h ? SeatMapService::decode($h['seat_map']) : null;
        $fid   = $h ? 'hall-' . $h['id'] : 'hall-new';
        $spec  = $h ? SeatMapService::toSpec($map) : old('seat_spec', SeatMapService::toSpec(null));
    ?>
        <div class="card stat-card p-3 mb-3" id="<?= $fid ?>">
            <form method="post" action="<?= $h ? site_url('admin/halls/' . $h['id'] . '/update') : site_url('admin/venues/' . $v['id'] . '/halls') ?>" class="hall-form">
                <?= csrf_field() ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-semibold mb-0"><?= $h ? esc($h['hall_type'] . ' · ' . $h['name']) . ' <span class="badge text-bg-light border">' . (int) $h['capacity'] . ' kursi</span>' : '<i class="bi bi-plus-circle"></i> Hall baru' ?></h6>
                    <?php if ($h): ?><?= status_badge($h['status']) ?><?php endif ?>
                </div>
                <div class="row g-3">
                    <div class="col-lg-5">
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Nama hall *</label><input name="hall_name" class="form-control form-control-sm" value="<?= esc($h['name'] ?? '') ?>" placeholder="Hall 1" required></div>
                            <div class="col-6"><label class="form-label small">Tipe</label>
                                <select name="hall_type" class="form-select form-select-sm">
                                    <?php foreach (VenueController::HALL_TYPES as $t): ?><option <?= ($h['hall_type'] ?? 'REGULER') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach ?>
                                </select></div>
                        </div>
                        <label class="form-label small">Denah kursi *</label>
                        <textarea name="seat_spec" rows="7" class="form-control form-control-sm font-monospace seat-spec" required><?= esc($spec) ?></textarea>
                        <div class="zone-colors d-flex flex-wrap gap-2 mt-2">
                            <?php foreach ($map['zones'] ?? [] as $code => $z): ?>
                                <label class="small d-flex align-items-center gap-1"><input type="color" name="zone_color[<?= esc($code) ?>]" value="<?= esc($z['color']) ?>" class="form-control form-control-color form-control-sm p-0" style="width:28px;height:24px"><?= esc($code) ?></label>
                            <?php endforeach ?>
                        </div>
                        <div class="d-flex gap-2 align-items-center mt-2">
                            <select name="hall_status" class="form-select form-select-sm w-auto">
                                <option value="active">Aktif</option><option value="inactive" <?= ($h['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                            <button class="btn btn-sm btn-primary-tk"><i class="bi bi-save"></i> <?= $h ? 'Simpan hall' : 'Tambah hall' ?></button>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="small text-muted mb-1">Pratinjau <span class="preview-info"></span></div>
                        <div class="seat-preview-wrap"><div class="seat-preview"></div></div>
                        <div class="small text-danger preview-error mt-1"></div>
                    </div>
                </div>
            </form>
            <?php if ($h): ?>
                <form method="post" action="<?= site_url('admin/halls/' . $h['id'] . '/delete') ?>" data-confirm="Hapus hall <?= esc($h['name']) ?>?" class="mt-2"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger p-0">Hapus hall</button></form>
            <?php endif ?>
        </div>
    <?php endforeach ?>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const url = '<?= site_url('admin/halls/preview') ?>';
    const csrfName = document.querySelector('meta[name="csrf-name"]').content;
    let csrf = document.querySelector('meta[name="csrf-hash"]').content;
    function draw(form) {
        const box = form.querySelector('.seat-preview'), info = form.querySelector('.preview-info'), err = form.querySelector('.preview-error');
        const body = new URLSearchParams({ spec: form.querySelector('.seat-spec').value, [csrfName]: csrf });
        fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(r => r.json()).then(d => {
            if (d.csrf) { csrf = d.csrf; document.querySelectorAll('input[name="' + csrfName + '"]').forEach(i => i.value = csrf); }
            if (!d.ok) { err.textContent = d.error; return; }
            err.textContent = '';
            const colors = {};
            form.querySelectorAll('input[type=color]').forEach(c => { const m = c.name.match(/\[(.+)\]/); if (m) colors[m[1]] = c.value; });
            info.textContent = '· ' + d.capacity + ' kursi · ' + Object.entries(d.zones).map(([z, n]) => z + ' ' + n).join(', ');
            box.innerHTML = '<div class="text-center small text-secondary mb-1" style="letter-spacing:.2em">PANGGUNG / LAYAR</div>' + d.map.rows.map(r => {
                const gaps = new Set(r.gaps), blocked = new Set(r.blocked), color = colors[r.zone] || d.map.zones[r.zone].color;
                let h = '<div class="r"><b>' + r.label + '</b>';
                for (let i = 1; i <= r.seats; i++) {
                    h += '<span class="s" title="' + r.label + i + ' · ' + r.zone + '" style="background:' + (blocked.has(i) ? 'transparent;outline:1px dashed #475569' : color) + '"></span>';
                    if (gaps.has(i)) h += '<span class="g"></span>';
                }
                return h + '<b>' + r.label + '</b></div>';
            }).join('');
        });
    }
    document.querySelectorAll('.hall-form').forEach(f => {
        let t; f.querySelector('.seat-spec').addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => draw(f), 400); });
        f.querySelectorAll('input[type=color]').forEach(c => c.addEventListener('input', () => draw(f)));
        draw(f);
    });
})();
</script>
<?= $this->endSection() ?>
