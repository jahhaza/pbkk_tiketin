<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap">
    <?= view('partials/page_head', ['title' => 'Cari', 'sub' => 'Temukan event, artis, genre atau venue', 'icon' => 'search', 'crumbs' => ['Pencarian' => null]], ['saveData' => false]) ?>
    <form action="<?= site_url('search') ?>" class="tk-search tk-search-lift" role="search"><i class="bi bi-search"></i><input name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cari event atau venue" autofocus></form>
    <?php if (mb_strlen($q) < 2): ?>
        <div class="tk-empty"><i class="bi bi-search"></i>Ketik minimal 2 huruf untuk mencari event atau venue.</div>
    <?php else: ?>
        <section class="tk-section">
            <div class="tk-section-head"><h2>Event <span class="text-muted-tk fw-normal fs-6">(<?= count($events) ?>)</span></h2></div>
            <?php if ($events): ?><div class="tk-grid"><?php foreach ($events as $e): ?><?= view('partials/poster_card', ['e' => $e], ['saveData' => false]) ?><?php endforeach ?></div>
            <?php else: ?><div class="tk-card tk-empty">Tidak ada event untuk "<?= esc($q) ?>".</div><?php endif ?>
        </section>
        <section class="tk-section">
            <div class="tk-section-head"><h2>Venue <span class="text-muted-tk fw-normal fs-6">(<?= count($venues) ?>)</span></h2></div>
            <?php foreach ($venues as $v): ?>
                <a class="tk-venue-item" href="<?= site_url('venues/' . $v['slug']) ?>"><span class="ic"><i class="bi bi-building"></i></span><span><b><?= esc($v['name']) ?></b><span class="small text-muted-tk d-block"><?= esc($v['city_name']) ?> · <?= esc($v['address']) ?></span></span><i class="bi bi-chevron-right"></i></a>
            <?php endforeach ?>
            <?php if (! $venues): ?><div class="tk-card tk-empty">Tidak ada venue untuk "<?= esc($q) ?>".</div><?php endif ?>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
