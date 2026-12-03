<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $this->setVar('hideBottomNav', true); ?>
<div class="tk-authpage">
    <?= view('partials/auth_art', ['headline' => 'Satu langkah lagi, <span>password baru.</span>', 'lead' => 'Buat password yang kuat dan belum pernah kamu pakai di tempat lain.'], ['saveData' => false]) ?>
    <div class="tk-auth-form">
        <div class="tk-auth-box">
            <div class="tk-auth-top">
                <span class="pop-logo"><span>TIKET</span><b>IN</b></span>
                <div class="fw-bold fs-5">Buat password baru</div>
                <div class="small opacity-75">Minimal 8 karakter</div>
            </div>
            <div class="tk-auth-card">
                <h1>Password baru</h1>
                <p class="sub">Setelah disimpan, silakan masuk dengan password baru.</p>
                <form action="<?= site_url('auth/reset-password') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= esc($token) ?>">
                    <label class="form-label" for="rsPass">Password baru</label>
                    <div class="tk-field"><i class="bi bi-lock"></i><input id="rsPass" type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password" data-pw-meter="#pwMeter"><button type="button" class="tk-eye" data-toggle-password="#rsPass" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button></div>
                    <div class="tk-pw-meter" id="pwMeter"><span></span></div>
                    <div class="small text-muted-tk mt-1 mb-3" id="pwMeterText">Gunakan huruf, angka & simbol.</div>
                    <label class="form-label" for="rsPass2">Ulangi password</label>
                    <div class="tk-field mb-4"><i class="bi bi-lock-fill"></i><input id="rsPass2" type="password" name="password_confirm" class="form-control" minlength="8" required autocomplete="new-password"></div>
                    <button class="btn btn-tk w-100">Simpan password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
