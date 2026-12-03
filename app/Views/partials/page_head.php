<?php
/**
 * Header halaman (pita gradien lebar penuh).
 * @var string      $title
 * @var string|null $sub     teks kecil di bawah judul (boleh HTML aman)
 * @var string|null $icon    nama bootstrap-icon
 * @var array       $crumbs  [label => url|null]
 * @var string|null $action  HTML di sisi kanan
 */
$crumbs ??= [];
?>
<header class="tk-pagehead">
    <div class="tk-pagehead-inner">
        <?php if ($crumbs): ?>
            <nav class="tk-pagehead-crumbs" aria-label="breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="bi bi-house-door"></i></a>
                <?php foreach ($crumbs as $label => $url): ?>
                    <i class="bi bi-chevron-right"></i><?= $url ? '<a href="' . esc($url, 'attr') . '">' . esc($label) . '</a>' : '<span>' . esc($label) . '</span>' ?>
                <?php endforeach ?>
            </nav>
        <?php endif ?>
        <div class="d-flex align-items-center gap-3">
            <?php if (! empty($icon)): ?><span class="tk-pagehead-ic"><i class="bi bi-<?= esc($icon) ?>"></i></span><?php endif ?>
            <div class="min-w-0 flex-grow-1">
                <h1><?= esc($title) ?></h1>
                <?php if (! empty($sub)): ?><p><?= $sub ?></p><?php endif ?>
            </div>
            <?php if (! empty($action)): ?><div class="flex-shrink-0"><?= $action ?></div><?php endif ?>
        </div>
    </div>
</header>
