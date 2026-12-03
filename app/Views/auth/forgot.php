<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $this->setVar('hideBottomNav', true); ?>
<div class="tk-authpage">
    <?= view('partials/auth_art', ['headline' => 'Lupa password? <span>Tenang saja.</span>', 'lead' => 'Kami kirim tautan aman ke email kamu untuk membuat password baru. Tiket & pesananmu tetap tersimpan.'], ['saveData' => false]) ?>
    <div class="tk-auth-form">
        <div class="tk-auth-box">
            <div class="tk-auth-top">
                <span class="pop-logo"><span>TIKET</span><b>IN</b></span>
                <div class="fw-bold fs-5">Atur ulang password</div>
                <div class="small opacity-75">Tautan dikirim ke email terdaftar</div>
            </div>
            <div class="tk-auth-card">
                <h1>Lupa password</h1>
                <p class="sub">Masukkan email akunmu. Kami akan mengirim tautan untuk membuat password baru.</p>
                <form action="<?= site_url('auth/forgot-password') ?>" method="post">
                    <?= csrf_field() ?>
                    <label class="form-label" for="fgEmail">Email</label>
                    <div class="tk-field mb-4"><i class="bi bi-envelope"></i><input id="fgEmail" type="email" name="email" value="<?= old('email') ?>" class="form-control" placeholder="nama@email.com" required autofocus></div>
                    <button class="btn btn-tk w-100"><i class="bi bi-send me-1"></i> Kirim tautan reset</button>
                </form>
                <a href="<?= site_url('login') ?>" class="d-block text-center small fw-semibold text-decoration-none mt-3"><i class="bi bi-arrow-left"></i> Kembali ke halaman masuk</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
