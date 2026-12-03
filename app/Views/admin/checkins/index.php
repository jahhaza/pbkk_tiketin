<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="card stat-card p-3 mb-4">
    <h6 class="fw-semibold">Rekap Kehadiran per Acara</h6>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Acara</th><th>Tanggal</th><th>E-Ticket</th><th>Hadir</th><th style="width:30%">Persentase</th></tr></thead>
            <?php foreach ($summary as $s): $pct = $s['issued'] ? round($s['attended'] / $s['issued'] * 100) : 0; ?>
                <tr>
                    <td class="fw-semibold"><?= esc($s['event_name']) ?></td><td><?= tgl_indo($s['event_date']) ?></td>
                    <td><?= number_format($s['issued']) ?></td><td><?= number_format($s['attended']) ?></td>
                    <td><div class="progress" style="height:18px"><div class="progress-bar" style="width:<?= $pct ?>%;background:#123B72"><?= $pct ?>%</div></div></td>
                </tr>
            <?php endforeach ?>
        </table>
    </div>
</div>
<div class="card stat-card p-3">
    <h6 class="fw-semibold">Riwayat Pemindaian</h6>
    <div class="table-responsive">
        <table class="table align-middle datatable">
            <thead><tr><th>Waktu</th><th>Kode Tiket</th><th>Peserta</th><th>Kategori</th><th>Acara</th><th>Petugas</th><th>Hasil</th><th>Catatan</th></tr></thead>
            <tbody>
            <?php foreach ($checkins as $c): ?>
                <tr>
                    <td data-order="<?= $c['checkin_time'] ?>" class="small"><?= date('d/m/Y H:i:s', strtotime($c['checkin_time'])) ?></td>
                    <td><?= esc($c['ticket_code']) ?></td><td><?= esc($c['attendee_name']) ?></td><td><?= esc($c['ticket_name']) ?></td>
                    <td class="small"><?= esc($c['event_name']) ?></td><td class="small"><?= esc($c['officer_name']) ?></td>
                    <td><?= status_badge($c['status']) ?></td><td class="small"><?= esc($c['note']) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
