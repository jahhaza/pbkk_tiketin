<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$base   = site_url('events/' . $event['slug']);
$cityNd = $cityId !== null ? $tree[$cityId] : null;
$isCust = ! auth_user() || auth_role() === 'customer';
?>
<section class="tk-detail-hero">
    <div class="bg" style="background-image:url('<?= backdrop_url($event['poster']) ?>')"></div>
    <div class="tk-wrap">
        <div class="tk-breadcrumb mt-0 mb-3"><a class="text-white-50" href="<?= site_url('/') ?>">Beranda</a> <span class="text-white-50">/</span> <a class="text-white-50" href="<?= site_url('events') ?>">Event</a></div>
        <div class="d-flex gap-3 gap-md-4 align-items-end">
            <div class="poster" data-tilt-sm><img src="<?= poster_url($event['poster']) ?>" alt="Poster <?= esc($event['event_name']) ?>"></div>
            <div class="min-w-0 pb-1">
                <span class="badge rounded-pill bg-light text-dark"><?= esc($event['category_name']) ?></span>
                <h1><?= esc($event['event_name']) ?></h1>
                <div class="tk-meta">
                    <?= age_badge($event['age_rating']) ?>
                    <?php if ($event['duration_minutes']): ?><span><i class="bi bi-clock"></i> <?= durasi($event['duration_minutes']) ?></span><?php endif ?>
                    <?php if ($event['genre']): ?><span class="dot"><?= esc($event['genre']) ?></span><?php endif ?>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <?php if ($event['trailer_url']): ?><a href="#" class="btn tk-btn-ghost" data-trailer="<?= esc($event['trailer_url']) ?>"><i class="bi bi-play-circle"></i> Lihat trailer</a><?php endif ?>
                    <button type="button" class="btn tk-btn-ghost" data-copy="<?= esc($base) ?>"><i class="bi bi-share"></i> Bagikan</button>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="tk-wrap">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="tk-underline-tabs bg-white rounded-top-4 mt-3 px-2">
                <a href="<?= $base ?>?tab=jadwal<?= $cityNd ? '&city=' . $cityNd['city']['slug'] : '' ?>" class="<?= $tab === 'jadwal' ? 'active' : '' ?>">Jadwal</a>
                <a href="<?= $base ?>?tab=detail" class="<?= $tab === 'detail' ? 'active' : '' ?>">Detail</a>
            </div>

            <?php if ($tab === 'detail'): ?>
                <div class="tk-card rounded-top-0">
                    <h2 class="h6 fw-bold">Tentang event</h2>
                    <div class="text-body-secondary mb-3" style="white-space:pre-line"><?= esc($event['description']) ?></div>
                    <div class="tk-kv"><span>Kategori</span><b><?= esc($event['category_name']) ?></b></div>
                    <?php if ($event['genre']): ?><div class="tk-kv"><span>Genre</span><b><?= esc($event['genre']) ?></b></div><?php endif ?>
                    <?php if ($event['performers']): ?><div class="tk-kv"><span>Pengisi acara</span><b class="text-end"><?= esc($event['performers']) ?></b></div><?php endif ?>
                    <?php if ($event['duration_minutes']): ?><div class="tk-kv"><span>Durasi</span><b><?= durasi($event['duration_minutes']) ?></b></div><?php endif ?>
                    <?php if ($event['age_rating']): ?><div class="tk-kv"><span>Batas usia</span><b><?= $event['age_rating'] === 'SU' ? 'Semua umur' : esc($event['age_rating']) ?></b></div><?php endif ?>
                    <div class="tk-kv"><span>Penyelenggara</span><b><?= esc($event['organizer_name']) ?></b></div>
                    <div class="tk-divider"></div>
                    <div class="small text-muted-tk"><i class="bi bi-info-circle"></i> E-ticket berisi QR Code unik dan hanya berlaku untuk satu kali check-in. Tunjukkan QR di pintu masuk.</div>
                </div>
            <?php elseif ($tree): ?>
                <div class="tk-card rounded-top-0">
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                        <div class="small text-muted-tk">Tayang di <b class="text-dark"><?= count($tree) ?> kota</b></div>
                        <select class="form-select form-select-sm w-auto rounded-pill" aria-label="Pilih kota" onchange="location.href=this.value">
                            <?php foreach ($tree as $cid => $node): ?>
                                <option value="<?= $base ?>?city=<?= $node['city']['slug'] ?>" <?= $cid === $cityId ? 'selected' : '' ?>><?= esc($node['city']['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="tk-dates">
                        <?php foreach ($dates as $d): $h = hari_tanggal($d); ?>
                            <a class="tk-date <?= $d === $date ? 'active' : '' ?>" href="<?= $base ?>?city=<?= $cityNd['city']['slug'] ?>&date=<?= $d ?>">
                                <div class="d"><?= $h['hari'] ?></div><div class="n"><?= $h['tgl'] ?></div><div class="m"><?= $h['bln'] ?></div>
                            </a>
                        <?php endforeach ?>
                    </div>
                </div>

                <?php foreach ($cityNd['dates'][$date] ?? [] as $vnode): $v = $vnode['venue']; ?>
                    <div class="tk-venue-block mt-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="name"><span class="tk-brand-chip"><?= esc($v['brand'] ?: 'VENUE') ?></span><a class="text-reset text-decoration-none text-truncate" href="<?= site_url('venues/' . $v['slug']) ?>"><?= esc($v['name']) ?></a></div>
                                <div class="addr text-truncate"><i class="bi bi-geo-alt"></i> <?= esc($v['address']) ?></div>
                            </div>
                        </div>
                        <?php foreach ($vnode['halls'] as $hallKey => $sessions): [$type, $hall] = explode('|', $hallKey, 2); $s0 = $sessions[0]; ?>
                            <div class="tk-hall-row">
                                <div class="tk-hall-label">
                                    <span><b><?= esc($type) ?></b> <span class="text-muted-tk">· <?= esc($hall) ?><?= $s0['seating'] === 'reserved' ? ' · <i class="bi bi-grid-3x3"></i> pilih kursi' : ' · bebas duduk' ?></span></span>
                                    <span class="fw-semibold"><?= rupiah($s0['min_price']) ?><?= (float) $s0['max_price'] > (float) $s0['min_price'] ? ' – ' . rupiah($s0['max_price']) : '' ?></span>
                                </div>
                                <div class="tk-times">
                                    <?php foreach ($sessions as $s): $ok = \App\Services\CatalogService::isBookable($s); ?>
                                        <a class="tk-time <?= $ok ? '' : 'disabled' ?>" href="<?= $ok && $isCust ? site_url('customer/schedules/' . $s['id']) : '#' ?>" <?= $ok ? '' : 'aria-disabled="true"' ?>>
                                            <?= jam($s['start_time']) ?>
                                            <small><?= (int) $s['available_qty'] <= 0 ? 'Habis' : ((int) $s['on_sale_count'] === 0 ? 'Belum dijual' : ((int) $s['available_qty'] <= 20 ? 'Sisa ' . (int) $s['available_qty'] : 'Tersedia')) ?></small>
                                        </a>
                                    <?php endforeach ?>
                                </div>
                            </div>
                        <?php endforeach ?>
                    </div>
                <?php endforeach ?>
                <?php if (! $isCust): ?><div class="alert alert-warning small mt-3">Pemesanan hanya untuk akun customer.</div><?php endif ?>
            <?php elseif ($legacyTickets): ?>
                <form action="<?= site_url('customer/checkout/' . $event['slug']) ?>" method="get" class="tk-card rounded-top-0">
                    <div class="small text-muted-tk mb-2"><i class="bi bi-calendar-event"></i> <?= tgl_indo($event['event_date'], true) ?>, <?= jam($event['start_time']) ?> · <i class="bi bi-geo-alt"></i> <?= esc($event['venue']) ?></div>
                    <?php foreach ($legacyTickets as $t): $max = min((int) $t['max_per_order'], max(0, (int) $t['available'])); ?>
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <div><b><?= esc($t['ticket_name']) ?></b><div class="small text-muted-tk"><?= harga($t['price']) ?></div></div>
                            <?php if ($t['on_sale'] && $max > 0): ?>
                                <select name="qty[<?= $t['id'] ?>]" class="form-select form-select-sm" style="width:80px"><?php for ($i = 0; $i <= $max; $i++): ?><option><?= $i ?></option><?php endfor ?></select>
                            <?php else: ?><span class="badge text-bg-secondary">Tidak tersedia</span><?php endif ?>
                        </div>
                    <?php endforeach ?>
                    <button class="btn btn-tk w-100 mt-3">Pesan sekarang</button>
                </form>
            <?php else: ?>
                <div class="tk-card rounded-top-0 tk-empty"><i class="bi bi-calendar-x"></i>Belum ada jadwal yang tersedia.</div>
            <?php endif ?>
        </div>

        <div class="col-lg-4 d-none d-lg-block">
            <div class="tk-card tk-sticky-top mt-3">
                <div class="tk-card-title">Ringkasan</div>
                <div class="tk-kv"><span>Harga mulai</span><b><?= $event['min_price'] !== null ? harga($event['min_price']) : '-' ?></b></div>
                <div class="tk-kv"><span>Kota</span><b><?= count($tree) ?: 1 ?></b></div>
                <div class="tk-kv"><span>Sisa tiket</span><b><?= number_format(max(0, (int) $event['available_qty']), 0, ',', '.') ?></b></div>
                <div class="tk-divider"></div>
                <div class="small text-muted-tk"><i class="bi bi-shield-check text-success"></i> Pembayaran aman: Virtual Account, QRIS, e-wallet.<br><i class="bi bi-qr-code"></i> E-ticket QR langsung terbit setelah bayar.</div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
