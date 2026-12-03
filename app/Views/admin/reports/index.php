<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<form class="card stat-card p-3 mb-3" method="get">
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small">Jenis laporan</label>
            <select name="type" class="form-select"><?php foreach ($types as $k => $v): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
        <div class="col-md-3"><label class="form-label small">Acara</label>
            <select name="event_id" class="form-select"><option value="">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= (string) $filters['event_id'] === (string) $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="from" value="<?= esc($filters['from']) ?>" class="form-control"></div>
        <div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="to" value="<?= esc($filters['to']) ?>" class="form-control"></div>
        <div class="col-md-2 d-grid"><button class="btn btn-primary-tk"><i class="bi bi-funnel"></i> Tampilkan</button></div>
    </div>
</form>
<?php $qs = http_build_query(['type' => $type] + $filters); ?>
<div class="card stat-card p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h6 class="fw-semibold mb-0">Laporan <?= esc($report['title']) ?></h6>
        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/reports/export?format=pdf&' . $qs) ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
            <a href="<?= site_url('admin/reports/export?format=excel&' . $qs) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Excel</a>
        </div>
    </div>
    <div class="row g-2 mb-3">
        <?php foreach ($report['summary'] as $label => $value): ?>
            <div class="col-sm-4 col-lg-3"><div class="bg-light rounded-3 p-2"><div class="small text-muted"><?= esc($label) ?></div><div class="fw-bold"><?= esc($value) ?></div></div></div>
        <?php endforeach ?>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle datatable">
            <thead><tr><?php foreach ($report['columns'] as $c): ?><th><?= esc($c) ?></th><?php endforeach ?></tr></thead>
            <tbody>
            <?php foreach ($report['rows'] as $row): ?>
                <tr><?php foreach (array_values($row) as $i => $v): ?><td <?= in_array($i, $report['money'], true) ? 'data-order="' . (float) $v . '"' : '' ?>><?= in_array($i, $report['money'], true) ? rupiah($v) : esc((string) $v) ?></td><?php endforeach ?></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
