<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $isCust = ! auth_user() || auth_role() === 'customer'; ?>
<section class="tk-venue-head<?= $venue['photo'] ? ' has-photo' : '' ?>"<?php if ($venue['photo']): ?> style="--venue-photo:url('<?= base_url('uploads/venues/' . rawurlencode($venue['photo'])) ?>')"<?php endif ?>>
    <div class="tk-wrap">
        <div class="tk-breadcrumb mt-0 mb-2"><a class="text-white-50" href="<?= site_url('venues?city=' . $venue['city_slug']) ?>">Venue <?= esc($venue['city_name']) ?></a></div>
        <span class="tk-brand-chip"><?= esc($venue['brand'] ?: 'VENUE') ?></span>
        <h1 class="h4 fw-bold mt-2 mb-1"><?= esc($venue['name']) ?></h1>
        <div class="small text-white-50 mb-2"><i class="bi bi-geo-alt"></i> <?= esc($venue['address']) ?>, <?= esc($venue['city_name']) ?></div>
        <div class="mb-3"><?php foreach (array_filter(array_map('trim', explode(',', (string) $venue['facilities']))) as $f): ?><span class="tk-fac"><?= esc($f) ?></span><?php endforeach ?></div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if ($venue['map_url']): ?><a class="btn tk-btn-ghost" href="<?= esc($venue['map_url']) ?>" target="_blank" rel="noopener"><i class="bi bi-map"></i> Petunjuk arah</a><?php endif ?>
            <?php if ($venue['phone']): ?><a class="btn tk-btn-ghost" href="tel:<?= esc(preg_replace('/[^0-9+]/', '', $venue['phone'])) ?>"><i class="bi bi-telephone"></i> <?= esc($venue['phone']) ?></a><?php endif ?>
        </div>
    </div>
</section>
<div class="tk-wrap">
    <?php if ($dates): ?>
        <div class="tk-card mt-3">
            <div class="tk-dates mb-0">
                <?php foreach ($dates as $d): $h = hari_tanggal($d); ?>
                    <a class="tk-date <?= $d === $date ? 'active' : '' ?>" href="<?= site_url('venues/' . $venue['slug'] . '?date=' . $d) ?>"><div class="d"><?= $h['hari'] ?></div><div class="n"><?= $h['tgl'] ?></div><div class="m"><?= $h['bln'] ?></div></a>
                <?php endforeach ?>
            </div>
        </div>
        <?php foreach ($events as $node): $e = $node['event']; ?>
            <div class="tk-venue-block mt-3">
                <div class="d-flex gap-3">
                    <a href="<?= site_url('events/' . $e['event_slug']) ?>" class="tk-poster" style="width:72px;flex-shrink:0"><img src="<?= poster_url($e['poster']) ?>" alt=""></a>
                    <div class="min-w-0 flex-grow-1">
                        <a class="fw-bold text-reset text-decoration-none" href="<?= site_url('events/' . $e['event_slug']) ?>"><?= esc($e['event_name']) ?></a>
                        <div class="tk-meta"><?= age_badge($e['age_rating']) ?><?php if ($e['duration_minutes']): ?><span><?= durasi($e['duration_minutes']) ?></span><?php endif ?><span class="dot"><?= esc($e['genre']) ?></span></div>
                        <?php foreach ($node['halls'] as $hallKey => $sessions): [$type, $hall] = explode('|', $hallKey, 2); ?>
                            <div class="tk-hall-row">
                                <div class="tk-hall-label"><span><b><?= esc($type) ?></b> <span class="text-muted-tk">· <?= esc($hall) ?></span></span><span class="fw-semibold"><?= rupiah($sessions[0]['min_price']) ?></span></div>
                                <div class="tk-times">
                                    <?php foreach ($sessions as $s): $ok = \App\Services\CatalogService::isBookable($s); ?>
                                        <a class="tk-time <?= $ok ? '' : 'disabled' ?>" href="<?= $ok && $isCust ? site_url('customer/schedules/' . $s['id']) : '#' ?>"><?= jam($s['start_time']) ?><small><?= (int) $s['available_qty'] <= 0 ? 'Habis' : ((int) $s['on_sale_count'] === 0 ? 'Belum dijual' : 'Tersedia') ?></small></a>
                                    <?php endforeach ?>
                                </div>
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    <?php else: ?>
        <div class="tk-card tk-empty mt-3"><i class="bi bi-calendar-x"></i>Belum ada jadwal event di venue ini.</div>
    <?php endif ?>
    <?php if ($venue['description']): ?><div class="tk-card mt-3 small text-muted-tk"><?= esc($venue['description']) ?></div><?php endif ?>
</div>
<?= $this->endSection() ?>
