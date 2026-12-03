<?php /** @var array $e */ ?>
<div class="card event-card h-100">
    <a href="<?= site_url('events/' . $e['slug']) ?>" class="position-relative d-block">
        <img src="<?= poster_url($e['poster']) ?>" class="card-img-top" alt="<?= esc($e['event_name']) ?>" loading="lazy">
        <span class="badge badge-cat position-absolute top-0 start-0 m-2"><?= esc($e['category_name']) ?></span>
        <?php if (! empty($e['is_featured'])): ?>
            <span class="badge bg-accent position-absolute top-0 end-0 m-2"><i class="bi bi-fire"></i> Populer</span>
        <?php endif ?>
    </a>
    <div class="card-body d-flex flex-column">
        <h6 class="card-title fw-semibold mb-2"><a class="stretched-link text-reset text-decoration-none" href="<?= site_url('events/' . $e['slug']) ?>"><?= esc($e['event_name']) ?></a></h6>
        <div class="small text-muted mb-1"><i class="bi bi-calendar-event me-1"></i><?= tgl_indo($e['event_date'], true) ?>, <?= jam($e['start_time']) ?></div>
        <div class="small text-muted mb-3"><i class="bi bi-geo-alt me-1"></i><?= esc($e['venue']) ?><?= $e['city'] ? ', ' . esc($e['city']) : '' ?></div>
        <div class="mt-auto d-flex justify-content-between align-items-end">
            <div>
                <div class="small text-muted">Mulai</div>
                <div class="fw-bold text-primary-tk"><?= $e['min_price'] !== null ? harga($e['min_price']) : '-' ?></div>
            </div>
            <?php if ((int) $e['available_qty'] <= 0): ?>
                <span class="badge text-bg-secondary">Habis</span>
            <?php else: ?>
                <span class="btn btn-sm btn-primary-tk">Beli Tiket</span>
            <?php endif ?>
        </div>
    </div>
</div>
