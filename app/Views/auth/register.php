<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $this->setVar('hideBottomNav', true); ?>
<div class="tk-authpage">
    <?= view('partials/auth_art', ['headline' => 'Gabung sekarang, <span>gratis selamanya.</span>', 'lead' => 'Satu akun untuk semua tiketmu: simpan e-ticket, pantau pesanan, dan dapatkan promo khusus pengguna baru.'], ['saveData' => false]) ?>
    <div class="tk-auth-form">
        <div class="tk-auth-box">
            <div class="tk-auth-top">
                <span class="pop-logo"><span>TIKET</span><b>IN</b></span>
                <div class="fw-bold fs-5">Buat akun TIKETIN</div>
                <div class="small opacity-75">Pakai kode <b>TIKETBARU</b> untuk diskon 20%</div>
            </div>
            <div class="tk-auth-card">
                <h1>Daftar</h1>
                <p class="sub">Sudah punya akun? <a href="<?= site_url('login') ?>" class="fw-semibold">Masuk</a></p>
                <form action="<?= site_url('auth/register') ?>" method="post">
                    <?= csrf_field() ?>
                    <label class="form-label" for="rgName">Nama lengkap</label>
                    <div class="tk-field mb-3"><i class="bi bi-person"></i><input id="rgName" name="name" value="<?= old('name') ?>" class="form-control" placeholder="Sesuai kartu identitas" autocomplete="name" required></div>
                    <label class="form-label" for="rgEmail">Email</label>
                    <div class="tk-field mb-3"><i class="bi bi-envelope"></i><input id="rgEmail" type="email" name="email" value="<?= old('email') ?>" class="form-control" placeholder="E-ticket dikirim ke sini" autocomplete="email" required></div>
                    <label class="form-label" for="rgPhone">No. HP</label>
                    <div class="tk-field mb-3"><i class="bi bi-phone"></i><input id="rgPhone" name="phone" value="<?= old('phone') ?>" class="form-control" placeholder="08xxxxxxxxxx" inputmode="tel" autocomplete="tel"></div>
                    <label class="form-label" for="rgPass">Password</label>
                    <div class="tk-field"><i class="bi bi-lock"></i><input id="rgPass" type="password" name="password" class="form-control" minlength="8" placeholder="Minimal 8 karakter" autocomplete="new-password" required data-pw-meter="#pwMeter"><button type="button" class="tk-eye" data-toggle-password="#rgPass" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button></div>
                    <div class="tk-pw-meter" id="pwMeter"><span></span></div>
                    <div class="small text-muted-tk mt-1 mb-3" id="pwMeterText">Gunakan huruf, angka & simbol.</div>
                    <label class="form-label" for="rgPass2">Ulangi password</label>
                    <div class="tk-field mb-4"><i class="bi bi-lock-fill"></i><input id="rgPass2" type="password" name="password_confirm" class="form-control" minlength="8" placeholder="Ketik ulang password" autocomplete="new-password" required></div>
                    <button class="btn btn-tk w-100">Buat akun <i class="bi bi-arrow-right ms-1"></i></button>
                    <p class="small text-muted-tk text-center mt-3 mb-0">Dengan mendaftar kamu menyetujui <a href="<?= site_url('syarat-ketentuan') ?>">syarat &amp; ketentuan</a>.</p>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
