<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<?= view('partials/profile_body', ['account' => $account, 'activities' => $activities]) ?>
<?= $this->endSection() ?>
