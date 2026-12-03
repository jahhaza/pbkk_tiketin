<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap" style="max-width:820px">
    <div class="tk-breadcrumb"><a href="<?= site_url('promo') ?>">Promo</a> / <?= esc($promo['title']) ?></div>
    <img src="<?= promo_url($promo['image']) ?>" class="w-100 rounded-4 shadow-sm mt-3" style="aspect-ratio:16/7;object-fit:cover" alt="<?= esc($promo['title']) ?>">
    <div class="tk-card mt-3">
        <h1 class="h4 fw-bold"><?= esc($promo['title']) ?></h1>
        <div class="text-muted-tk mb-3"><?= esc($promo['subtitle']) ?></div>
        <div class="tk-kv"><span>Periode</span><b><?= tgl_indo($promo['start_at']) ?> – <?= tgl_indo($promo['end_at']) ?></b></div>
        <div class="tk-kv"><span>Potongan</span><b><?= $promo['discount_type'] === 'percent' ? (float) $promo['discount_value'] . '%' . ($promo['max_discount'] ? ' (maks ' . rupiah($promo['max_discount']) . ')' : '') : rupiah($promo['discount_value']) ?></b></div>
        <?php if ((float) $promo['min_purchase'] > 0): ?><div class="tk-kv"><span>Minimal transaksi</span><b><?= rupiah($promo['min_purchase']) ?></b></div><?php endif ?>
        <?php if ($event): ?><div class="tk-kv"><span>Khusus event</span><a href="<?= site_url('events/' . $event['slug']) ?>" class="fw-semibold"><?= esc($event['event_name']) ?></a></div><?php endif ?>
        <?php if ($promo['promo_code']): ?>
            <div class="tk-divider"></div>
            <div class="small text-muted-tk mb-1">Kode promo</div>
            <div class="tk-copy-field"><span><?= esc($promo['promo_code']) ?></span><button class="btn btn-sm btn-outline-primary rounded-pill" data-copy="<?= esc($promo['promo_code']) ?>"><i class="bi bi-copy"></i> Salin</button></div>
        <?php endif ?>
    </div>
    <div class="tk-card">
        <div class="tk-card-title">Cara pakai</div>
        <div class="small" style="white-space:pre-line"><?= esc($promo['description']) ?></div>
        <div class="tk-card-title mt-3">Syarat &amp; ketentuan</div>
        <ul class="small ps-3 mb-0"><?php foreach (array_filter(preg_split('/\R/', (string) $promo['terms'])) as $t): ?><li><?= esc($t) ?></li><?php endforeach ?></ul>
    </div>
    <a href="<?= $event ? site_url('events/' . $event['slug']) : site_url('events') ?>" class="btn btn-tk w-100 mt-3">Pakai sekarang</a>
</div>
<?= $this->endSection() ?>
