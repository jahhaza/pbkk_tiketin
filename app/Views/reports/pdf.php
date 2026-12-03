<!doctype html>
<html><head><meta charset="utf-8"><style>
body{font-family:Helvetica,Arial,sans-serif;font-size:10px;color:#0f172a}
h1{font-size:16px;margin:0;color:#123B72}.muted{color:#64748b}
table{width:100%;border-collapse:collapse;margin-top:10px}
th{background:#123B72;color:#fff;padding:5px;text-align:left;font-size:9px}
td{padding:4px 5px;border-bottom:1px solid #e2e8f0}
tr:nth-child(even) td{background:#F8FAFC}.r{text-align:right}
.sum td{border:0;padding:2px 5px}
</style></head><body>
<h1>TIKETIN – Laporan <?= esc($report['title']) ?></h1>
<div class="muted">Periode: <?= $filters['from'] ?: 'awal' ?> s.d. <?= $filters['to'] ?: 'sekarang' ?> · Dicetak <?= date('d/m/Y H:i') ?></div>
<table>
    <tr><th>No</th><?php foreach ($report['columns'] as $c): ?><th><?= esc($c) ?></th><?php endforeach ?></tr>
    <?php foreach ($report['rows'] as $n => $row): ?>
        <tr><td><?= $n + 1 ?></td><?php foreach (array_values($row) as $i => $v): ?><td class="<?= in_array($i, $report['money'], true) ? 'r' : '' ?>"><?= in_array($i, $report['money'], true) ? rupiah($v) : esc((string) $v) ?></td><?php endforeach ?></tr>
    <?php endforeach ?>
    <?php if (! $report['rows']): ?><tr><td colspan="<?= count($report['columns']) + 1 ?>" class="muted">Tidak ada data.</td></tr><?php endif ?>
</table>
<table class="sum" style="width:40%;margin-top:14px">
    <?php foreach ($report['summary'] as $k => $v): ?><tr><td><b><?= esc($k) ?></b></td><td><?= esc($v) ?></td></tr><?php endforeach ?>
</table>
</body></html>
