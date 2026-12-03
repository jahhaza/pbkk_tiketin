<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap">
    <?= view('partials/page_head', ['title' => 'Venue', 'sub' => 'Gedung pertunjukan, arena & ruang acara di ' . esc($city['name'] ?? 'kotamu'), 'icon' => 'building', 'crumbs' => ['Venue' => null]], ['saveData' => false]) ?>
    <div class="tk-chips mb-3">
        <?php foreach ($cities as $c): ?>
            <a class="tk-chip <?= ($city['id'] ?? 0) === $c['id'] ? 'active' : '' ?>" href="<?= site_url('venues?city=' . $c['slug']) ?>"><?= esc($c['name']) ?></a>
        <?php endforeach ?>
    </div>
    <div class="tk-search mb-3"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Cari venue di <?= esc($city['name'] ?? '') ?>" data-filter-list="#venueList"></div>
    <div id="venueList" class="row g-2">
        <?php foreach ($venues as $v): $n = (int) ($counts[$v['id']] ?? 0); ?>
            <div class="col-md-6" data-filter-item="<?= esc(strtolower($v['name'] . ' ' . $v['address'] . ' ' . $v['brand'])) ?>">
                <a class="tk-venue-item mb-0 h-100" href="<?= site_url('venues/' . $v['slug']) ?>">
                    <?php if (! empty($v['photo'])): ?><span class="ic ic-photo"><img src="<?= base_url('uploads/venues/' . $v['photo']) ?>" alt="" loading="lazy"></span><?php else: ?><span class="ic"><i class="bi bi-building"></i></span><?php endif ?>
                    <span class="min-w-0">
                        <b class="d-block text-truncate"><?= esc($v['name']) ?></b>
                        <span class="small text-muted-tk d-block text-truncate"><?= esc($v['address']) ?></span>
                        <span class="small <?= $n ? 'text-primary' : 'text-muted-tk' ?>"><?= $n ? $n . ' event mendatang' : 'Belum ada jadwal' ?></span>
                    </span>
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>
        <?php endforeach ?>
        <?php if (! $venues): ?><div class="col-12"><div class="tk-card tk-empty"><i class="bi bi-building-slash"></i>Belum ada venue di kota ini.</div></div><?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
