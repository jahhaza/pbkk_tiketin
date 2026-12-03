<?php
$s1      = service('uri')->setSilent()->getSegment(1);
$s2      = service('uri')->setSilent()->getSegment(2);
$u       = auth_user();
$city    = current_city();
$cities  = (new \App\Models\CityModel())->active();
$regions = [];
foreach ($cities as $c) {
    $regions[$c['region'] ?: 'Lainnya'][] = $c;
}
$tab = match (true) {
    $s1 === '' || $s1 === null                                   => 'home',
    $s1 === 'customer' && $s2 === 'bookings'                     => 'orders',
    $s1 === 'promo'                                              => 'promo',
    $s1 === 'customer' || $s1 === 'profile'                      => 'me',
    default                                                      => '',
};
$hideBottom = $hideBottomNav ?? false;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#17120E">
    <meta name="csrf-name" content="<?= csrf_token() ?>">
    <meta name="csrf-hash" content="<?= csrf_hash() ?>">
    <title><?= esc($title ?? 'TIKETIN') ?> | TIKETIN</title>
    <meta name="description" content="TIKETIN – pesan tiket konser, teater, stand up comedy, pemutaran film, seminar, dan event lainnya. Pilih kursi, bayar, dan dapatkan e-ticket QR.">
    <link rel="icon" href="<?= base_url('assets/img/logo.svg') ?>">
    <link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/mtix.css') ?>?v=5" rel="stylesheet">
    <link href="<?= base_url('assets/css/tk-ui.css') ?>?v=4" rel="stylesheet">
    <link href="<?= base_url('assets/css/karcis.css') ?>?v=6" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body class="tk-app <?= $hideBottom ? 'no-bottomnav' : '' ?>">

<header class="tk-header">
    <div class="tk-wrap d-flex align-items-center gap-2">
        <a class="tk-logo" href="<?= site_url('/') ?>" aria-label="TIKETIN beranda">
            <span class="pop-logo"><span>TIKET</span><b>IN</b></span>
        </a>
        <nav class="tk-topnav d-none d-lg-flex ms-3">
            <a href="<?= site_url('/') ?>" class="<?= $tab === 'home' ? 'active' : '' ?>">Beranda</a>
            <a href="<?= site_url('events') ?>" class="<?= $s1 === 'events' ? 'active' : '' ?>">Event</a>
            <a href="<?= site_url('venues') ?>" class="<?= $s1 === 'venues' ? 'active' : '' ?>">Venue</a>
            <a href="<?= site_url('promo') ?>" class="<?= $s1 === 'promo' ? 'active' : '' ?>">Promo</a>
            <?php if ($u && $u['role'] === 'customer'): ?>
                <a href="<?= site_url('customer/bookings') ?>" class="<?= $tab === 'orders' ? 'active' : '' ?>">Pesanan Saya</a>
                <a href="<?= site_url('customer/tickets') ?>" class="<?= $s2 === 'tickets' ? 'active' : '' ?>">Tiket Saya</a>
            <?php endif ?>
        </nav>
        <div class="ms-auto d-flex align-items-center gap-2">
            <a href="<?= site_url('search') ?>" class="tk-icon-btn d-lg-none" aria-label="Cari"><i class="bi bi-search"></i></a>
            <button type="button" class="tk-city-btn" data-bs-toggle="modal" data-bs-target="#citySheet">
                <i class="bi bi-geo-alt-fill"></i><span><?= esc(strtoupper($city['name'] ?? 'Pilih kota')) ?></span><i class="bi bi-chevron-down small"></i>
            </button>
            <?php if ($u): ?>
                <div class="dropdown d-none d-lg-block">
                    <a class="tk-avatar-btn" href="#" data-bs-toggle="dropdown" aria-label="Akun">
                        <span class="tk-avatar"><?= esc(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                        <li class="px-3 py-2 small"><b><?= esc($u['name']) ?></b><br><span class="text-muted"><?= esc($u['email']) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($u['role'] === 'customer'): ?>
                            <li><a class="dropdown-item" href="<?= site_url('customer/dashboard') ?>"><i class="bi bi-person-badge me-2"></i>TIKETIN Saya</a></li>
                            <li><a class="dropdown-item" href="<?= site_url('customer/tickets') ?>"><i class="bi bi-ticket-perforated me-2"></i>Tiket Saya</a></li>
                            <li><a class="dropdown-item" href="<?= site_url('customer/bookings') ?>"><i class="bi bi-receipt me-2"></i>Pesanan Saya</a></li>
                        <?php else: ?>
                            <li><a class="dropdown-item" href="<?= dashboard_url() ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                        <?php endif ?>
                        <li><a class="dropdown-item" href="<?= site_url('profile') ?>"><i class="bi bi-gear me-2"></i>Pengaturan akun</a></li>
                        <li><form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button></form></li>
                    </ul>
                </div>
                <?php if ($u['role'] !== 'customer'): ?>
                    <a href="<?= dashboard_url() ?>" class="btn btn-sm btn-primary-tk rounded-pill d-lg-none" aria-label="Dashboard"><i class="bi bi-speedometer2"></i></a>
                <?php endif ?>
            <?php else: ?>
                <a href="<?= site_url('login') ?>" class="btn btn-sm btn-primary-tk rounded-pill px-3 d-none d-lg-inline-block">Masuk</a>
            <?php endif ?>
        </div>
    </div>
</header>

<main class="tk-main">
    <?php if (session('success') || session('error') || session('errors')): ?>
        <div class="tk-wrap pt-3"><?= view('partials/flash') ?></div>
    <?php endif ?>
    <?= $this->renderSection('content') ?>
</main>

<footer class="tk-footer">
    <div class="tk-wrap">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="tk-logo mb-2"><span class="pop-logo"><span>TIKET</span><b>IN</b></span></div>
                <p class="small mb-2">Pesan tiket konser, teater, stand up comedy, pemutaran film, seminar, dan berbagai event lain. Pilih kursi favoritmu, bayar, dan langsung dapat e-ticket QR.</p>
                <div class="d-flex gap-2 small"><span class="tk-pay-chip">VA</span><span class="tk-pay-chip">QRIS</span><span class="tk-pay-chip">GoPay</span><span class="tk-pay-chip">OVO</span><span class="tk-pay-chip">DANA</span></div>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Jelajahi</h6>
                <a href="<?= site_url('events') ?>">Event</a><a href="<?= site_url('venues') ?>">Venue</a><a href="<?= site_url('promo') ?>">Promo</a>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Bantuan</h6>
                <a href="<?= site_url('cara-beli') ?>">Cara beli tiket</a><a href="<?= site_url('cara-beli#faq') ?>">FAQ</a><a href="<?= site_url('syarat-ketentuan') ?>">Syarat &amp; ketentuan</a><a href="<?= site_url('kredit-foto') ?>">Kredit foto</a>
            </div>
            <div class="col-lg-3">
                <h6>Untuk Penyelenggara</h6>
                <p class="small mb-1">Jual tiket event kamu di TIKETIN: denah kursi, laporan penjualan, dan scan QR saat check-in.</p>
                <a href="<?= site_url('login') ?>">Masuk portal penyelenggara &rarr;</a>
            </div>
        </div>
        <div class="tk-copy">&copy; <?= date('Y') ?> TIKETIN – Online Ticket Booking &amp; Management System</div>
    </div>
</footer>

<?php if (! $hideBottom): ?>
<nav class="tk-bottomnav d-lg-none" aria-label="Navigasi utama">
    <a href="<?= site_url('/') ?>" class="<?= $tab === 'home' ? 'active' : '' ?>"><i class="bi bi-house<?= $tab === 'home' ? '-fill' : '' ?>"></i><span>Beranda</span></a>
    <a href="<?= site_url('customer/bookings') ?>" class="<?= $tab === 'orders' ? 'active' : '' ?>"><i class="bi bi-receipt<?= $tab === 'orders' ? '-cutoff' : '' ?>"></i><span>Pesanan Saya</span></a>
    <a href="<?= site_url('promo') ?>" class="<?= $tab === 'promo' ? 'active' : '' ?>"><i class="bi bi-percent"></i><span>Promo</span></a>
    <a href="<?= site_url($u && $u['role'] !== 'customer' ? 'dashboard' : 'customer/dashboard') ?>" class="<?= $tab === 'me' ? 'active' : '' ?>"><i class="bi bi-person-circle"></i><span>TIKETIN Saya</span></a>
</nav>
<?php endif ?>

<!-- Pilih kota -->
<div class="modal fade" id="citySheet" tabindex="-1" aria-labelledby="citySheetLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down tk-sheet">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="citySheetLabel">Pilih kota</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="tk-search mb-3"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Cari kota" data-filter-list="#cityList"></div>
                <div id="cityList">
                    <?php foreach ($regions as $region => $list): ?>
                        <div class="tk-city-group" data-filter-group>
                            <div class="tk-city-region"><?= esc($region) ?></div>
                            <?php foreach ($list as $c): ?>
                                <a class="tk-city-item <?= ($city['id'] ?? 0) === $c['id'] ? 'active' : '' ?>" data-filter-item="<?= esc(strtolower($c['name'] . ' ' . $region)) ?>"
                                   href="<?= site_url('city/' . $c['slug']) ?>?back=<?= rawurlencode(current_url() . (service('request')->getUri()->getQuery() ? '?' . service('request')->getUri()->getQuery() : '')) ?>">
                                    <span><?= esc($c['name']) ?></span><?php if (($city['id'] ?? 0) === $c['id']): ?><i class="bi bi-check-circle-fill"></i><?php endif ?>
                                </a>
                            <?php endforeach ?>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<script src="<?= base_url('assets/js/mtix.js') ?>?v=3"></script>
<script src="<?= base_url('assets/js/karcis.js') ?>?v=1"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
