<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap" style="max-width:980px">
    <?= view('partials/page_head', ['title' => 'Kredit foto', 'sub' => 'Foto poster, banner & venue pada data contoh berasal dari Wikimedia Commons dengan lisensi bebas', 'icon' => 'camera', 'crumbs' => ['Kredit foto' => null]], ['saveData' => false]) ?>
    <div class="tk-card small mb-3">
        Foto-foto di bawah ini dipakai sebagai latar poster acara, banner promo, dan foto venue. Judul acara ditambahkan di atas foto.
        Foto berlisensi CC BY / CC BY-SA wajib mencantumkan nama fotografer &amp; lisensi; turunan dari foto CC BY-SA dibagikan dengan lisensi yang sama.
        Acara pada data contoh bersifat fiktif dan tidak berhubungan dengan orang/acara yang tampak di foto.
    </div>
    <div class="row g-2">
        <?php foreach ($credits as $key => $c): ?>
            <div class="col-md-6">
                <div class="tk-card d-flex gap-3 align-items-center h-100 p-2">
                    <img src="<?= base_url('uploads/photos/' . $key . '.jpg') ?>" alt="" loading="lazy" style="width:96px;height:72px;object-fit:cover;border-radius:10px;flex-shrink:0">
                    <div class="min-w-0 small">
                        <a class="fw-semibold d-block text-truncate" href="<?= esc($c['source'], 'attr') ?>" target="_blank" rel="noopener"><?= esc(preg_replace('/^File:/', '', $c['file'])) ?></a>
                        <div class="text-muted-tk text-truncate"><?= esc($c['author'] ?: 'Tidak diketahui') ?></div>
                        <?php if (! empty($c['license_url'])): ?><a class="badge text-bg-light" href="<?= esc($c['license_url'], 'attr') ?>" target="_blank" rel="noopener"><?= esc($c['license']) ?></a><?php else: ?><span class="badge text-bg-light"><?= esc($c['license']) ?></span><?php endif ?>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>
