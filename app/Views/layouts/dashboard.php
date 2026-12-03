<?php
$role = auth_role();
$s1   = service('uri')->setSilent()->getSegment(1);
$s2   = service('uri')->setSilent()->getSegment(2);
$menu = [];
if (in_array($role, ['admin', 'organizer'], true)) {
    $menu = [
        ['Utama', null, null],
        ['Dashboard', 'admin/dashboard', 'speedometer2'],
        ['Kelola', null, null],
        ['Acara', 'admin/events', 'calendar-event'],
    ];
    if ($role === 'admin') {
        $menu[] = ['Kategori Acara', 'admin/categories', 'tags'];
        $menu[] = ['Venue & Hall', 'admin/venues', 'building'];
        $menu[] = ['Kota', 'admin/cities', 'geo-alt'];
        $menu[] = ['Promo & Voucher', 'admin/promotions', 'percent'];
        $menu[] = ['Pengguna', 'admin/users', 'people'];
    }
    array_push(
        $menu,
        ['Transaksi', null, null],
        ['Pemesanan', 'admin/bookings', 'receipt'],
        ['Pembayaran', 'admin/payments', 'credit-card'],
        ['E-Ticket', 'admin/etickets', 'ticket-perforated'],
        ['Validasi', null, null],
        ['Scan QR', 'officer/scan', 'qr-code-scan'],
        ['Rekap Check-in', 'admin/checkins', 'person-check'],
        ['Laporan', null, null],
        ['Laporan', 'admin/reports', 'file-earmark-bar-graph'],
    );
    if ($role === 'admin') {
        $menu[] = ['Log Aktivitas', 'admin/logs', 'journal-text'];
    }
} elseif ($role === 'officer') {
    $menu = [
        ['Petugas', null, null],
        ['Scan QR', 'officer/scan', 'qr-code-scan'],
        ['Riwayat Check-in', 'officer/history', 'clock-history'],
    ];
}
$current = trim($s1 . '/' . $s2, '/');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-name" content="<?= csrf_token() ?>">
    <meta name="csrf-hash" content="<?= csrf_hash() ?>">
    <title><?= esc($title ?? 'Dashboard') ?> | TIKETIN</title>
    <link rel="icon" href="<?= base_url('assets/img/logo.svg') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/admin-ui.css') ?>?v=3" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body class="bg-app dashboard">
<div class="d-flex">
    <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1">
        <div class="sidebar-brand">
            <a href="<?= site_url('/') ?>" class="brand text-white"><span class="pop-logo"><span>TIKET</span><b>IN</b></span></a>
            <button class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu"></button>
        </div>
        <?php $me = auth_user(); $roleLabel = ['admin' => 'Super Admin', 'organizer' => 'Penyelenggara', 'officer' => 'Petugas'][$role] ?? $role; ?>
        <div class="sidebar-user">
            <span class="av"><?= esc(mb_strtoupper(mb_substr($me['name'] ?? '?', 0, 1))) ?></span>
            <div class="min-w-0"><div class="name text-truncate"><?= esc($me['name'] ?? '') ?></div><span class="role"><?= esc($roleLabel) ?></span></div>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($menu as [$label, $url, $icon]): ?>
                <?php if ($url === null): ?>
                    <div class="sidebar-heading"><?= esc($label) ?></div>
                <?php else: ?>
                    <a href="<?= site_url($url) ?>" class="<?= str_starts_with($current, $url) ? 'active' : '' ?>"><i class="bi bi-<?= $icon ?>"></i><span><?= esc($label) ?></span></a>
                <?php endif ?>
            <?php endforeach ?>
        </nav>
        <div class="sidebar-foot">
            <a href="<?= site_url('/') ?>" target="_blank"><i class="bi bi-phone"></i> Buka aplikasi pembeli</a>
        </div>
    </aside>

    <div class="flex-grow-1 min-vw-0 main-area">
        <header class="topbar d-flex align-items-center justify-content-between px-3 px-lg-4">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-icon d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Buka menu"><i class="bi bi-list"></i></button>
                <div class="min-w-0">
                    <div class="topbar-crumb d-none d-sm-block"><?= esc($roleLabel) ?> <i class="bi bi-chevron-right"></i> <?= esc($title ?? '') ?></div>
                    <h1 class="topbar-title text-truncate"><?= esc($title ?? '') ?></h1>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="topbar-date d-none d-md-inline-flex"><i class="bi bi-calendar3"></i> <?= tgl_indo(date('Y-m-d'), true) ?></span>
                <div class="dropdown">
                    <a class="topbar-user" href="#" data-bs-toggle="dropdown" aria-label="Menu akun"><span class="av"><?= esc(mb_strtoupper(mb_substr($me['name'] ?? '?', 0, 1))) ?></span><span class="d-none d-md-inline"><?= esc($me['name'] ?? '') ?></span><i class="bi bi-chevron-down small"></i></a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-2">
                        <li><a class="dropdown-item rounded-3" href="<?= site_url('/') ?>"><i class="bi bi-house me-2"></i>Lihat Situs</a></li>
                        <li><a class="dropdown-item rounded-3" href="<?= site_url('profile') ?>"><i class="bi bi-person me-2"></i>Profil & Pengaturan</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button class="dropdown-item rounded-3 text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button></form></li>
                    </ul>
                </div>
            </div>
        </header>
        <div class="main-content p-3 p-lg-4">
            <?= view('partials/flash') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
