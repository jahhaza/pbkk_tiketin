<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap" style="max-width:820px">
    <div class="d-flex align-items-center gap-3 mt-3 mb-3">
        <a href="<?= site_url('customer/dashboard') ?>" class="fs-4 text-dark" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
        <h1 class="h5 fw-bold mb-0">Ubah profil</h1>
    </div>
    <?= view('partials/profile_body') ?>
</div>
<?= $this->endSection() ?>
