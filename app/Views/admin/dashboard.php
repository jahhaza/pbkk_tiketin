<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?php $me = auth_user(); $isAdmin = auth_role() === 'admin'; $h = (int) date('G'); $salam = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 19 ? 'Selamat sore' : 'Selamat malam')); ?>
<div class="dash-hero mb-4">
    <div>
        <div class="small opacity-75"><?= tgl_indo(date('Y-m-d'), true) ?></div>
        <h2 class="fw-bold mb-1"><?= $salam ?>, <?= esc(strtok($me['name'] ?? '', ' ')) ?></h2>
        <p class="mb-3 opacity-75">Pantau penjualan tiket, jadwal, dan check-in di satu tempat.</p>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('admin/events/new') ?>" class="dash-hero-btn primary"><i class="bi bi-plus-lg"></i> Buat acara</a>
            <?php if ($isAdmin): ?><a href="<?= site_url('admin/venues') ?>" class="dash-hero-btn"><i class="bi bi-building"></i> Venue &amp; hall</a><a href="<?= site_url('admin/promotions/new') ?>" class="dash-hero-btn"><i class="bi bi-percent"></i> Buat promo</a><?php endif ?>
            <a href="<?= site_url('officer/scan') ?>" class="dash-hero-btn"><i class="bi bi-qr-code-scan"></i> Scan QR</a>
            <a href="<?= site_url('admin/reports') ?>" class="dash-hero-btn"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</a>
        </div>
    </div>
    <div class="dash-hero-art d-none d-md-flex"><i class="bi bi-ticket-perforated"></i></div>
</div>
<?php if ($stats['approval'] > 0): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center">
        <span><i class="bi bi-hourglass-split"></i> <?= $stats['approval'] ?> acara menunggu persetujuan publikasi.</span>
        <a href="<?= site_url('admin/events?status=pending') ?>" class="btn btn-sm btn-warning">Tinjau</a>
    </div>
<?php endif ?>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['Total Acara', $stats['events'], $stats['active_events'] . ' aktif', 'calendar-event', 'primary'],
        ['Tiket Terjual', number_format($stats['sold']), 'tersedia ' . number_format($stats['available']), 'ticket-perforated', 'success'],
        ['Transaksi Lunas', number_format($stats['trx']), $stats['pending_trx'] . ' menunggu bayar', 'receipt', 'warning'],
        ['Pendapatan', rupiah($stats['revenue']), 'dari transaksi Paid', 'cash-stack', 'info'],
    ] as [$label, $value, $sub, $icon, $color]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card p-3 h-100">
                <div class="d-flex justify-content-between">
                    <div><div class="text-muted small fw-semibold"><?= $label ?></div><div class="stat-value"><?= $value ?></div><div class="small text-muted"><?= $sub ?></div></div>
                    <span class="stat-icon grad-<?= $color ?>"><i class="bi bi-<?= $icon ?>"></i></span>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2"><h6 class="mb-0">Penjualan 14 hari terakhir</h6><span class="badge text-bg-light border">Pendapatan &amp; transaksi</span></div>
            <canvas id="salesChart" height="110"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card stat-card p-3 h-100">
            <h6>Rekap check-in</h6>
            <canvas id="checkinChart" height="180"></canvas>
            <div class="text-center small mt-2"><?= number_format($stats['checked_in']) ?> dari <?= number_format($stats['issued']) ?> e-ticket sudah check-in</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2"><h6 class="mb-0">Transaksi terbaru</h6><a href="<?= site_url('admin/bookings') ?>" class="btn btn-sm btn-light">Lihat semua <i class="bi bi-arrow-right"></i></a></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Kode</th><th>Pemesan</th><th>Acara</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr><td><a href="<?= site_url('admin/bookings/' . $r['booking_code']) ?>"><?= esc($r['booking_code']) ?></a></td><td><?= esc($r['customer_name']) ?></td><td class="small"><?= esc($r['event_name']) ?></td><td><?= rupiah($r['total_amount']) ?></td><td><?= status_badge($r['status']) ?></td></tr>
                    <?php endforeach ?>
                    <?php if (! $recent): ?><tr><td colspan="5" class="text-center text-muted">Belum ada transaksi.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card stat-card p-3 h-100">
            <h6 class="mb-3">Acara terlaris</h6>
            <?php foreach ($popular as $p): $pct = $p['quota'] > 0 ? round($p['sold'] / $p['quota'] * 100) : 0; ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small"><a href="<?= site_url('admin/events/' . $p['id']) ?>" class="fw-semibold text-reset"><?= esc($p['event_name']) ?></a><span><?= number_format($p['sold']) ?>/<?= number_format($p['quota']) ?></span></div>
                    <div class="progress mt-1" style="height:8px;border-radius:99px"><div class="progress-bar" style="width:<?= $pct ?>%;background:linear-gradient(90deg,#2F5BFF,#7C3AED);border-radius:99px"></div></div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.color = '#667085';
const chart = <?= json_encode($chart) ?>;
new Chart(document.getElementById('salesChart'), {
    data: {
        labels: chart.labels,
        datasets: [
            { type: 'bar', label: 'Pendapatan (Rp)', data: chart.revenue, backgroundColor: 'rgba(47,91,255,.85)', hoverBackgroundColor: '#7C3AED', borderRadius: 8, maxBarThickness: 28, yAxisID: 'y' },
            { type: 'line', label: 'Transaksi', data: chart.trx, borderColor: '#FFB020', backgroundColor: '#FFB020', tension: .35, pointRadius: 3, borderWidth: 3, yAxisID: 'y1' }
        ]
    },
    options: {
        responsive: true, interaction: { mode: 'index', intersect: false },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => 'Rp' + Number(v).toLocaleString('id-ID') } },
            y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } }
        }
    }
});
new Chart(document.getElementById('checkinChart'), {
    type: 'doughnut',
    data: { labels: ['Sudah check-in', 'Belum'], datasets: [{ data: [<?= $stats['checked_in'] ?>, <?= max(0, $stats['issued'] - $stats['checked_in']) ?>], backgroundColor: ['#2F5BFF', '#E4E7EC'], borderWidth: 0 }] },
    options: { plugins: { legend: { position: 'bottom' } }, cutout: '65%' }
});
</script>
<?= $this->endSection() ?>
