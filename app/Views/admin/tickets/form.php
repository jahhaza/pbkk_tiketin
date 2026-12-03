<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $t = $ticket ?? []; $isEdit = (bool) $ticket; $dt = static fn ($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : ''; ?>
<div class="row justify-content-center"><div class="col-lg-7">
<div class="card stat-card p-4">
    <?php $schedule ??= null; $zones ??= []; ?>
    <div class="small text-muted mb-3">Acara: <b><?= esc($event['event_name']) ?></b>
        <?php if ($schedule): ?>· Jadwal: <b><?= tgl_indo($schedule['show_date'], true) ?> <?= jam($schedule['start_time']) ?></b>, <?= esc($schedule['venue_name']) ?><?= $schedule['hall_name'] ? ' · ' . esc($schedule['hall_name']) : '' ?>
        <?php else: ?>(<?= tgl_indo($event['event_date']) ?>)<?php endif ?></div>
    <form method="post" action="<?= $isEdit ? site_url('admin/tickets/' . $t['id'] . '/update') : site_url('admin/events/' . $event['id'] . '/tickets') ?>">
        <?= csrf_field() ?>
        <?php if ($schedule): ?><input type="hidden" name="schedule_id" value="<?= $schedule['id'] ?>"><?php endif ?>
        <div class="row g-3">
            <?php if ($zones): ?>
                <div class="col-12"><label class="form-label">Zona kursi *</label>
                    <select name="zone" class="form-select" required><?php $z = old('zone', $t['zone'] ?? ''); ?>
                        <?php foreach ($zones as $code => $n): ?><option value="<?= esc($code) ?>" <?= $z === $code ? 'selected' : '' ?>><?= esc($code) ?> (<?= $n ?> kursi)</option><?php endforeach ?>
                    </select>
                    <div class="form-text">Kursi zona ini dijual dengan kategori termurah yang sedang berlaku.</div></div>
            <?php endif ?>
            <div class="col-md-7"><label class="form-label">Nama kategori *</label><input name="ticket_name" class="form-control" placeholder="Early Bird / Regular / VIP" value="<?= old('ticket_name', $t['ticket_name'] ?? '') ?>" required></div>
            <div class="col-md-5"><label class="form-label">Harga (Rp) *</label><input type="number" min="0" step="1000" name="price" class="form-control" value="<?= old('price', isset($t['price']) ? (int) $t['price'] : '') ?>" required></div>
            <div class="col-12"><label class="form-label">Keterangan</label><input name="description" class="form-control" value="<?= old('description', $t['description'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label">Kuota *</label><input type="number" min="1" name="quota" class="form-control" value="<?= old('quota', $t['quota'] ?? '') ?>" required>
                <?php if ($isEdit): ?><div class="form-text">Terjual <?= $t['sold_qty'] ?>, direservasi <?= $t['reserved_qty'] ?></div><?php endif ?></div>
            <div class="col-md-4"><label class="form-label">Maks. per pesanan *</label><input type="number" min="1" max="20" name="max_per_order" class="form-control" value="<?= old('max_per_order', $t['max_per_order'] ?? 5) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Status</label>
                <select name="status" class="form-select"><?php $s = old('status', $t['status'] ?? 'active'); ?>
                    <option value="active" <?= $s === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $s === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                </select></div>
            <div class="col-md-6"><label class="form-label">Mulai dijual *</label><input type="datetime-local" name="sale_start" class="form-control" value="<?= old('sale_start', $dt($t['sale_start'] ?? date('Y-m-d H:i'))) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Berakhir dijual *</label><input type="datetime-local" name="sale_end" class="form-control" value="<?= old('sale_end', $dt($t['sale_end'] ?? $event['event_date'] . ' ' . $event['start_time'])) ?>" required></div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button class="btn btn-primary-tk"><i class="bi bi-save"></i> Simpan</button>
            <a href="<?= site_url('admin/events/' . $event['id'] . ($schedule ? '?schedule=' . $schedule['id'] . '#tickets' : '')) ?>" class="btn btn-light">Batal</a>
        </div>
    </form>
</div>
</div></div>
<?= $this->endSection() ?>
