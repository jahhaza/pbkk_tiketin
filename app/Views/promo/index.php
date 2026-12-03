<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap">
    <?= view('partials/page_head', ['title' => 'Promo', 'sub' => 'Hemat lebih banyak — salin kodenya dan pakai saat bayar', 'icon' => 'gift', 'crumbs' => ['Promo' => null]], ['saveData' => false]) ?>
    <div class="row g-3">
        <?php foreach ($promos as $p): ?>
            <div class="col-md-6 col-lg-4">
                <a class="tk-promo-card h-100" href="<?= site_url('promo/' . $p['slug']) ?>">
                    <img src="<?= promo_url($p['image']) ?>" alt="<?= esc($p['title']) ?>" loading="lazy">
                    <div class="body">
                        <div class="fw-semibold"><?= esc($p['title']) ?></div>
                        <div class="small text-muted-tk mb-2"><?= esc($p['subtitle']) ?></div>
                        <div class="d-flex justify-content-between align-items-center">
                            <?php if ($p['promo_code']): ?><span class="tk-promo-code small"><?= esc($p['promo_code']) ?></span><?php endif ?>
                            <span class="small text-muted-tk">s.d. <?= tgl_indo($p['end_at']) ?></span>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach ?>
        <?php if (! $promos): ?><div class="col-12"><div class="tk-card tk-empty"><i class="bi bi-gift"></i>Belum ada promo yang berjalan.</div></div><?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
