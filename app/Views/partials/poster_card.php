<?php
/** @var array $e  event (dari CatalogService) | $rank int|null | $actions bool */
$rank    = $rank ?? null;
$bucket  = $e['bucket'] ?? 'now';
$soldOut = $bucket === 'now' && (int) ($e['on_sale_count'] ?? 1) === 0;
$url     = site_url('events/' . $e['slug']);
?>
<div class="tk-poster-card <?= $rank ? 'ranked' : '' ?>">
    <?php if ($rank): ?><span class="tk-rank"><?= $rank ?></span><?php endif ?>
    <a href="<?= $url ?>" class="tk-poster d-block" aria-label="<?= esc($e['event_name']) ?>">
        <img src="<?= poster_url($e['poster']) ?>" alt="Poster <?= esc($e['event_name']) ?>" loading="lazy">
        <?php if ($bucket === 'presale'): ?><span class="flag presale">PRE-SALE</span>
        <?php elseif ($bucket === 'soon'): ?><span class="flag soon">SEGERA</span>
        <?php elseif (! empty($e['is_featured'])): ?><span class="flag"><i class="bi bi-fire"></i> HITS</span><?php endif ?>
        <?php if ($soldOut): ?><span class="soldout">HABIS</span><?php endif ?>
    </a>
    <a href="<?= $url ?>" class="text-reset text-decoration-none"><div class="tk-poster-title"><?= esc($e['event_name']) ?></div></a>
    <div class="tk-meta">
        <?= age_badge($e['age_rating'] ?? null) ?>
        <?php if (! empty($e['duration_minutes'])): ?><span><i class="bi bi-clock"></i> <?= durasi($e['duration_minutes']) ?></span><?php endif ?>
    </div>
    <?php if ($bucket === 'soon'): ?>
        <div class="tk-meta"><span class="text-primary fw-semibold">Jual: <?= tgl_indo($e['sale_start']) ?></span></div>
    <?php else: ?>
        <div class="tk-meta"><span><?= tgl_indo($e['next_date'] ?? $e['event_date']) ?></span><?php if ($e['min_price'] !== null): ?><span class="dot fw-semibold text-dark"><?= harga($e['min_price']) ?></span><?php endif ?></div>
    <?php endif ?>
    <?php if ($actions ?? false): ?>
        <div class="tk-card-actions">
            <?php if (! empty($e['trailer_url'])): ?><a href="#" class="btn btn-outline-secondary" data-trailer="<?= esc($e['trailer_url']) ?>"><i class="bi bi-play-fill"></i> Trailer</a><?php endif ?>
            <a href="<?= $url ?>" class="btn btn-tk py-1"><?= $bucket === 'soon' ? 'Detail' : 'Beli tiket' ?></a>
        </div>
    <?php endif ?>
</div>
