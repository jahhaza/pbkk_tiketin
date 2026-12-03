<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $this->setVar('hideBottomNav', true); ?>
<div class="tk-authpage">
    <?= view('partials/auth_art', [], ['saveData' => false]) ?>
    <div class="tk-auth-form">
        <div class="tk-auth-box">
            <div class="tk-auth-top">
                <span class="pop-logo"><span>TIKET</span><b>IN</b></span>
                <div class="fw-bold fs-5">Selamat datang kembali!</div>
                <div class="small opacity-75">Masuk untuk pesan tiket & pilih kursi</div>
            </div>
            <div class="tk-auth-card">
                <h1>Masuk</h1>
                <p class="sub">Belum punya akun? <a href="<?= site_url('register') ?>" class="fw-semibold">Daftar gratis</a></p>
                <form action="<?= site_url('auth/login') ?>" method="post" id="loginForm">
                    <?= csrf_field() ?>
                    <label class="form-label" for="lgEmail">Email</label>
                    <div class="tk-field mb-3"><i class="bi bi-envelope"></i><input id="lgEmail" type="email" name="email" value="<?= old('email') ?>" class="form-control" placeholder="nama@email.com" autocomplete="email" required autofocus></div>
                    <div class="d-flex justify-content-between"><label class="form-label" for="lgPass">Password</label><a href="<?= site_url('forgot-password') ?>" class="small fw-semibold text-decoration-none">Lupa password?</a></div>
                    <div class="tk-field mb-4"><i class="bi bi-lock"></i><input id="lgPass" type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" autocomplete="current-password" required><button type="button" class="tk-eye" data-toggle-password="#lgPass" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button></div>
                    <button class="btn btn-tk w-100">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
                </form>
                <?php if (ENVIRONMENT === 'development'): ?>
                    <div class="tk-or">Akun demo · klik untuk mengisi</div>
                    <div class="tk-demo">
                        <?php foreach ([['customer', 'Pembeli', 'person'], ['admin', 'Super Admin', 'shield-lock'], ['organizer', 'Penyelenggara', 'megaphone'], ['officer', 'Petugas scan', 'qr-code-scan']] as [$who, $label, $ic]): ?>
                            <button type="button" data-fill-demo="<?= $who ?>@tiketin.test"><b><i class="bi bi-<?= $ic ?>"></i> <?= $label ?></b><span class="text-muted-tk"><?= $who ?>@tiketin.test</span></button>
                        <?php endforeach ?>
                    </div>
                    <div class="small text-muted-tk text-center mt-2">Password demo: <code>password123</code></div>
                <?php endif ?>
            </div>
            <p class="text-center small text-muted-tk mt-3"><i class="bi bi-shield-check"></i> Data kamu aman & terenkripsi</p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
