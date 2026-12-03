<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$u      = auth_user();
$cityNm = $city['name'] ?? 'Indonesia';
$slides = $banners ?: array_slice($groups['now'], 0, 4);
$bulan  = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$short  = static function (?string $d) use ($bulan): string {
    if (! $d) {
        return '-';
    }
    $t = strtotime($d);

    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)];
};
?>

<?php if ($slides): ?>
<!-- ============ HERO: slideshow + tiket 3D ============ -->
<section class="kc-hero" data-hero>
    <div class="kc-hero-bgs" aria-hidden="true">
        <?php foreach ($slides as $i => $b): ?>
            <div class="kc-hero-bg <?= $i === 0 ? 'is-on' : '' ?>" style="background-image:url('<?= backdrop_url($b['poster']) ?>')"></div>
        <?php endforeach ?>
    </div>
    <div class="kc-hero-grain" aria-hidden="true"></div>

    <div class="tk-wrap kc-hero-inner">
        <div class="kc-hero-copy">
            <?php foreach ($slides as $i => $b): ?>
                <article class="kc-slide <?= $i === 0 ? 'is-on' : '' ?>" data-slide aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
                    <div class="kc-kicker">
                        <span class="kc-dot"></span><?= ($b['bucket'] ?? 'now') === 'presale' ? 'Pre-sale dibuka' : 'Sedang dijual' ?>
                        <span class="kc-sep">/</span><span class="kc-mono"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?>—<?= str_pad((string) count($slides), 2, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    <h1 class="kc-hero-title"><?= esc($b['event_name']) ?></h1>
                    <p class="kc-hero-meta">
                        <?= esc($b['genre'] ?? $b['category_name']) ?>
                        <?php if (! empty($b['duration_minutes'])): ?><span>·</span><?= durasi($b['duration_minutes']) ?><?php endif ?>
                        <span>·</span><?= (int) $b['venue_count'] ?> venue
                    </p>
                    <div class="kc-hero-cta">
                        <a class="kc-btn kc-btn-red" href="<?= site_url('events/' . $b['slug']) ?>">Beli tiket <i class="bi bi-arrow-right"></i></a>
                        <span class="kc-from">mulai <b class="kc-mono"><?= $b['min_price'] !== null ? harga($b['min_price']) : '-' ?></b></span>
                    </div>
                </article>
            <?php endforeach ?>
        </div>

        <!-- Model tiket 3D: miring mengikuti kursor / kemiringan HP -->
        <div class="kc-stage d-none d-md-block" data-tilt>
            <?php foreach ($slides as $i => $b): ?>
                <a class="kc-ticket <?= $i === 0 ? 'is-on' : '' ?>" href="<?= site_url('events/' . $b['slug']) ?>" data-ticket tabindex="<?= $i === 0 ? '0' : '-1' ?>" aria-label="<?= esc($b['event_name']) ?>">
                    <span class="kc-ticket-poster"><img src="<?= poster_url($b['poster']) ?>" alt=""></span>
                    <span class="kc-ticket-stub">
                        <span class="kc-stub-row"><small>TANGGAL</small><b class="kc-mono"><?= $short($b['next_date'] ?? $b['event_date']) ?></b></span>
                        <span class="kc-stub-row"><small>KURSI</small><b class="kc-mono">PILIH</b></span>
                        <span class="kc-stub-row"><small>HARGA</small><b class="kc-mono"><?= $b['min_price'] !== null ? number_format((float) $b['min_price'] / 1000, 0, ',', '.') . 'K' : '-' ?></b></span>
                        <span class="kc-barcode" aria-hidden="true"></span>
                    </span>
                    <span class="kc-shine" aria-hidden="true"></span>
                </a>
            <?php endforeach ?>
        </div>
    </div>

    <div class="tk-wrap kc-hero-foot">
        <div class="kc-progress" role="tablist" aria-label="Pilih sorotan">
            <?php foreach ($slides as $i => $b): ?>
                <button type="button" class="<?= $i === 0 ? 'is-on' : '' ?>" data-goto="<?= $i ?>" role="tab" aria-label="<?= esc($b['event_name']) ?>"><span></span><em><?= esc(mb_strimwidth($b['event_name'], 0, 26, '…')) ?></em></button>
            <?php endforeach ?>
        </div>
        <div class="kc-arrows">
            <button type="button" data-prev aria-label="Sebelumnya"><i class="bi bi-arrow-left"></i></button>
            <button type="button" data-next aria-label="Berikutnya"><i class="bi bi-arrow-right"></i></button>
        </div>
    </div>
</section>
<?php endif ?>

<!-- ============ Ticker berjalan ============ -->
<div class="kc-ticker" aria-hidden="true">
    <div class="kc-ticker-track">
        <?php for ($r = 0; $r < 2; $r++): ?>
            <?php foreach ($promos as $p): ?><span>Kode <b><?= esc($p['promo_code']) ?></b> — <?= esc($p['title']) ?></span><i>✶</i><?php endforeach ?>
            <?php foreach (array_slice($groups['now'], 0, 5) as $e): ?><span><?= esc($e['event_name']) ?></span><i>✶</i><?php endforeach ?>
        <?php endfor ?>
    </div>
</div>

<div class="tk-wrap">
    <!-- ============ Cari + status akun ============ -->
    <section class="kc-searchbar" data-reveal>
        <form action="<?= site_url('search') ?>" method="get" role="search" class="kc-search">
            <i class="bi bi-search"></i>
            <input name="q" placeholder="Cari konser, teater, seminar, venue…" aria-label="Cari event atau venue">
            <button type="button" class="kc-city" data-bs-toggle="modal" data-bs-target="#citySheet"><i class="bi bi-geo-alt"></i> <?= esc($cityNm) ?></button>
            <button class="kc-btn kc-btn-ink" type="submit">Cari</button>
        </form>
        <div class="kc-quick">
            <a href="<?= site_url('events?tab=now') ?>">Sedang dijual</a>
            <a href="<?= site_url('events?tab=presale') ?>">Pre-sale</a>
            <a href="<?= site_url('events?tab=soon') ?>">Segera</a>
            <a href="<?= site_url('venues') ?>">Venue</a>
            <a href="<?= site_url('promo') ?>">Promo</a>
        </div>
        <?php if (! $u): ?>
            <div class="kc-note"><span>Belum punya akun? Daftar gratis untuk pilih kursi &amp; simpan e-ticket.</span><a href="<?= site_url('login') ?>">Masuk / daftar <i class="bi bi-arrow-right-short"></i></a></div>
        <?php elseif ($pending): ?>
            <a class="kc-note is-warn" href="<?= site_url('customer/bookings/' . $pending['booking_code']) ?>"><span><b>Pembayaran belum selesai</b> — <?= esc($pending['event_name']) ?>. Sisa waktu <b class="kc-mono countdown" data-countdown="<?= date('c', strtotime($pending['expired_at'])) ?>">--:--</b></span><span class="kc-link">Bayar sekarang <i class="bi bi-arrow-right-short"></i></span></a>
        <?php else: ?>
            <div class="kc-note"><span>Halo, <b><?= esc(explode(' ', $u['name'])[0]) ?></b>. Ada <?= count($groups['now']) ?> acara yang bisa kamu tonton di <?= esc($cityNm) ?>.</span>
                <?php if ($u['role'] === 'customer'): ?><a href="<?= site_url('customer/tickets') ?>">Tiket saya <i class="bi bi-arrow-right-short"></i></a><?php else: ?><a href="<?= dashboard_url() ?>">Dashboard <i class="bi bi-arrow-right-short"></i></a><?php endif ?>
            </div>
        <?php endif ?>
    </section>

    <?php if ($cityEmpty): ?>
        <div class="kc-note mt-3"><span>Belum ada acara di <b><?= esc($cityNm) ?></b>. Kami tampilkan acara dari semua kota.</span></div>
    <?php endif ?>

    <!-- ============ Sedang dijual (chart bernomor) ============ -->
    <section class="kc-section" data-reveal>
        <header class="kc-head">
            <div><span class="kc-eyebrow">Minggu ini</span><h2>Sedang dijual<?= ! $cityEmpty && $city ? ' di ' . esc($city['name']) : '' ?></h2></div>
            <div class="kc-head-actions"><button type="button" class="kc-round" data-rail-prev="#railNow" aria-label="Geser kiri"><i class="bi bi-arrow-left"></i></button><button type="button" class="kc-round" data-rail-next="#railNow" aria-label="Geser kanan"><i class="bi bi-arrow-right"></i></button><a class="kc-more" href="<?= site_url('events?tab=now') ?>">Semua</a></div>
        </header>
        <?php if ($groups['now']): ?>
            <div class="kc-rail" id="railNow" data-drag>
                <?php foreach (array_slice($groups['now'], 0, 10) as $i => $e): ?>
                    <a class="kc-chart" href="<?= site_url('events/' . $e['slug']) ?>" style="--i:<?= $i ?>">
                        <span class="kc-num"><?= $i + 1 ?></span>
                        <span class="kc-chart-poster" data-tilt-sm><img src="<?= poster_url($e['poster']) ?>" alt="Poster <?= esc($e['event_name']) ?>" loading="lazy" draggable="false"></span>
                        <span class="kc-chart-body">
                            <b><?= esc($e['event_name']) ?></b>
                            <small><?= $short($e['next_date'] ?? $e['event_date']) ?> · <?= esc(explode(' · ', (string) ($e['genre'] ?? ''))[0] ?: $e['category_name']) ?></small>
                            <span class="kc-price kc-mono"><?= $e['min_price'] !== null ? harga($e['min_price']) : '' ?></span>
                        </span>
                    </a>
                <?php endforeach ?>
            </div>
        <?php else: ?><div class="kc-empty">Belum ada acara yang sedang dijual.</div><?php endif ?>
    </section>

    <!-- ============ Kategori ============ -->
    <section class="kc-section" data-reveal>
        <header class="kc-head"><div><span class="kc-eyebrow">Mau nonton apa?</span><h2>Kategori</h2></div></header>
        <div class="kc-cats">
            <?php foreach ($categories as $ci => $c): $img = category_photo_url($c['slug']); ?>
                <a class="pop-cat c<?= $ci % 6 ?>" href="<?= site_url('events?category=' . $c['slug']) ?>">
                    <?php if ($img): ?><img src="<?= $img ?>" alt="" loading="lazy"><?php endif ?>
                    <span><?= esc($c['category_name']) ?></span>
                </a>
            <?php endforeach ?>
        </div>
    </section>

    <?php if ($groups['presale'] || $groups['soon']): ?>
    <!-- ============ Pre-sale & segera (hitung mundur) ============ -->
    <section class="kc-section" data-reveal>
        <header class="kc-head"><div><span class="kc-eyebrow">Jangan sampai kehabisan</span><h2>Pre-sale &amp; segera dibuka</h2></div><a class="kc-more" href="<?= site_url('events?tab=presale') ?>">Semua</a></header>
        <div class="kc-soon">
            <?php foreach (array_merge($groups['presale'], $groups['soon']) as $e): $isSoon = ($e['bucket'] ?? '') === 'soon'; ?>
                <a class="kc-soon-card" href="<?= site_url('events/' . $e['slug']) ?>">
                    <img src="<?= backdrop_url($e['poster']) ?>" alt="" loading="lazy">
                    <span class="kc-soon-body">
                        <span class="kc-tag <?= $isSoon ? '' : 'is-red' ?>"><?= $isSoon ? 'Segera dibuka' : 'Pre-sale' ?></span>
                        <b><?= esc($e['event_name']) ?></b>
                        <?php if ($isSoon && ! empty($e['sale_start'])): ?>
                            <span class="kc-count kc-mono" data-until="<?= date('c', strtotime($e['sale_start'])) ?>">-- : -- : --</span>
                            <small>menuju penjualan tiket · <?= $short($e['sale_start']) ?></small>
                        <?php else: ?>
                            <small><?= $short($e['next_date'] ?? $e['event_date']) ?> · mulai <span class="kc-mono"><?= $e['min_price'] !== null ? harga($e['min_price']) : '-' ?></span></small>
                        <?php endif ?>
                    </span>
                </a>
            <?php endforeach ?>
        </div>
    </section>
    <?php endif ?>

    <?php if ($promos): ?>
    <!-- ============ Kupon promo ============ -->
    <section class="kc-section" data-reveal>
        <header class="kc-head"><div><span class="kc-eyebrow">Salin, tempel, hemat</span><h2>Kupon promo</h2></div><a class="kc-more" href="<?= site_url('promo') ?>">Semua</a></header>
        <div class="kc-coupons">
            <?php foreach ($promos as $p): ?>
                <div class="kc-coupon">
                    <a class="kc-coupon-main" href="<?= site_url('promo/' . $p['slug']) ?>">
                        <b><?= esc($p['title']) ?></b>
                        <small><?= esc($p['subtitle']) ?></small>
                        <small class="kc-mono kc-until">s.d. <?= tgl_indo($p['end_at']) ?></small>
                    </a>
                    <button type="button" class="kc-coupon-code" data-copy="<?= esc($p['promo_code']) ?>" aria-label="Salin kode <?= esc($p['promo_code']) ?>">
                        <small>KODE</small><b class="kc-mono"><?= esc($p['promo_code']) ?></b><span><i class="bi bi-copy"></i> Salin</span>
                    </button>
                </div>
            <?php endforeach ?>
        </div>
    </section>
    <?php endif ?>

    <?php if ($venues): ?>
    <!-- ============ Venue ============ -->
    <section class="kc-section" data-reveal>
        <header class="kc-head"><div><span class="kc-eyebrow">Tempatnya</span><h2>Venue di <?= esc($city['name']) ?></h2></div><a class="kc-more" href="<?= site_url('venues') ?>">Semua</a></header>
        <div class="kc-venues kc-rail" data-drag>
            <?php foreach ($venues as $v): ?>
                <a class="kc-venue" href="<?= site_url('venues/' . $v['slug']) ?>">
                    <span class="kc-venue-img"><?php if (! empty($v['photo'])): ?><img src="<?= base_url('uploads/venues/' . $v['photo']) ?>" alt="" loading="lazy" draggable="false"><?php else: ?><i class="bi bi-building"></i><?php endif ?></span>
                    <b><?= esc($v['name']) ?></b>
                    <small><?= esc($v['address']) ?></small>
                </a>
            <?php endforeach ?>
        </div>
    </section>
    <?php endif ?>

    <!-- ============ Cara kerja (singkat) ============ -->
    <section class="kc-section kc-steps" data-reveal>
        <div><span class="kc-num-s">01</span><b>Pilih acara &amp; jadwal</b><small>Lihat jadwal per venue, per hari.</small></div>
        <div><span class="kc-num-s">02</span><b>Tentukan kursimu</b><small>Denah kursi langsung, tanpa rebutan.</small></div>
        <div><span class="kc-num-s">03</span><b>Bayar, tunjukkan QR</b><small>E-ticket dikirim ke akunmu.</small></div>
    </section>
</div>
<?= $this->endSection() ?>
