<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$qs = static function (array $over) use ($tab, $filters, $allCity) {
    $p = array_filter(array_merge(['tab' => $tab, 'category' => $filters['category'], 'sort' => $filters['sort'], 'q' => $filters['q'], 'city' => $allCity ? 'all' : null], $over), static fn ($v) => $v !== null && $v !== '');

    return site_url('events') . ($p ? '?' . http_build_query($p) : '');
};
$labels = ['now' => 'Sedang dijual', 'presale' => 'Pre-sale', 'soon' => 'Segera hadir'];
?>
<div class="tk-wrap">
    <?= view('partials/page_head', [
        'title'  => 'Event',
        'sub'    => '<i class="bi bi-geo-alt-fill"></i> ' . ($city ? esc($city['name']) : 'Semua kota') . ' · teater, konser, film, festival & lainnya',
        'icon'   => 'ticket-perforated',
        'crumbs' => ['Event' => null],
        'action' => '<a class="tk-pagehead-btn" href="' . ($allCity ? site_url('events?tab=' . $tab) : $qs(['city' => 'all'])) . '"><i class="bi bi-' . ($allCity ? 'pin-map' : 'globe2') . '"></i> ' . ($allCity ? 'Kota saya' : 'Semua kota') . '</a>',
    ], ['saveData' => false]) ?>

    <div class="tk-tabs mb-3">
        <?php foreach ($labels as $k => $l): ?>
            <a href="<?= $qs(['tab' => $k]) ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= $l ?> <span class="opacity-75">(<?= $counts[$k] ?>)</span></a>
        <?php endforeach ?>
    </div>

    <form method="get" class="d-flex gap-2 align-items-center mb-2">
        <input type="hidden" name="tab" value="<?= esc($tab) ?>"><?php if ($allCity): ?><input type="hidden" name="city" value="all"><?php endif ?>
        <div class="tk-search flex-grow-1"><i class="bi bi-search"></i><input name="q" value="<?= esc($filters['q']) ?>" class="form-control py-2" placeholder="Cari judul, genre, pengisi acara"></div>
        <select name="sort" class="form-select w-auto rounded-pill" onchange="this.form.submit()" aria-label="Urutkan">
            <option value="">Tanggal terdekat</option>
            <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Terpopuler</option>
            <option value="price" <?= $filters['sort'] === 'price' ? 'selected' : '' ?>>Harga termurah</option>
            <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Judul A–Z</option>
        </select>
        <div class="btn-group d-none d-sm-flex" role="group" aria-label="Tampilan">
            <button type="button" class="btn btn-light" data-layout="grid" aria-label="Grid"><i class="bi bi-grid-3x3-gap"></i></button>
            <button type="button" class="btn btn-light" data-layout="list" aria-label="Daftar"><i class="bi bi-list-ul"></i></button>
        </div>
    </form>
    <div class="tk-chips mb-3">
        <a class="tk-chip <?= $filters['category'] === '' ? 'active' : '' ?>" href="<?= $qs(['category' => null]) ?>">Semua</a>
        <?php foreach ($categories as $c): ?>
            <a class="tk-chip <?= $filters['category'] === $c['slug'] ? 'active' : '' ?>" href="<?= $qs(['category' => $c['slug']]) ?>"><?php if ($ci = category_photo_url($c['slug'])): ?><img class="pop-chip-img" src="<?= $ci ?>" alt=""><?php endif ?><?= esc($c['category_name']) ?></a>
        <?php endforeach ?>
    </div>

    <?php if (! $events): ?>
        <div class="tk-card tk-empty"><i class="bi bi-calendar-x"></i>Tidak ada event <?= strtolower($labels[$tab]) ?><?= $city ? ' di ' . esc($city['name']) : '' ?>.
            <?php if (! $allCity): ?><div class="mt-2"><a href="<?= $qs(['city' => 'all']) ?>" class="btn btn-sm btn-outline-primary rounded-pill">Lihat semua kota</a></div><?php endif ?>
        </div>
    <?php else: ?>
        <div class="tk-grid" data-layout-target>
            <?php foreach ($events as $e): ?>
                <div class="tk-grid-item">
                    <div class="grid-view"><?= view('partials/poster_card', ['e' => $e, 'actions' => true], ['saveData' => false]) ?></div>
                    <a class="tk-list-item list-view" href="<?= site_url('events/' . $e['slug']) ?>">
                        <span class="tk-poster"><img src="<?= poster_url($e['poster']) ?>" alt="" loading="lazy"></span>
                        <span class="min-w-0">
                            <b class="d-block"><?= esc($e['event_name']) ?></b>
                            <span class="tk-meta"><?= age_badge($e['age_rating']) ?><span><?= esc($e['genre'] ?? $e['category_name']) ?></span></span>
                            <span class="tk-meta"><i class="bi bi-calendar-event"></i><?= tgl_indo($e['next_date'], true) ?> · <?= (int) $e['venue_count'] ?> venue</span>
                            <span class="tk-meta fw-semibold text-dark"><?= $e['bucket'] === 'soon' ? 'Jual mulai ' . tgl_indo($e['sale_start']) : 'Mulai ' . harga($e['min_price']) ?></span>
                        </span>
                    </a>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('styles') ?>
<style>
.tk-grid .list-view { display: none; }
.tk-list .grid-view { display: none; }
.tk-list .list-view { display: flex; }
</style>
<?= $this->endSection() ?>
