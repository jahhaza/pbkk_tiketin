<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap" style="max-width:880px">
    <?= view('partials/page_head', ['title' => 'Cara beli tiket', 'sub' => '7 langkah mudah dari pilih kota sampai masuk venue', 'icon' => 'lightbulb', 'crumbs' => ['Cara beli' => null]], ['saveData' => false]) ?>
    <div class="tk-card">
        <?php foreach ([
            ['geo-alt', 'Pilih kota', 'Tekan nama kota di kanan atas untuk melihat event dan venue di kotamu.'],
            ['ticket-perforated', 'Pilih event', 'Cari di Beranda, menu Event, atau menu Venue. Buka detail event untuk melihat jadwal.'],
            ['calendar-week', 'Pilih tanggal, venue & jam', 'Pada tab Jadwal pilih tanggal, lalu ketuk jam di venue yang kamu inginkan.'],
            ['grid-3x3', 'Pilih kursi', 'Untuk event berkursi, pilih kursi langsung di denah (maks. 10 kursi). Event bebas duduk cukup pilih jumlah tiket.'],
            ['gift', 'Ringkasan & promo', 'Periksa pesanan, masukkan kode promo bila ada. Kursi ditahan selama 15 menit.'],
            ['credit-card', 'Bayar', 'Pilih Virtual Account, QRIS, e-wallet, atau transfer bank, lalu selesaikan pembayaran sebelum waktu habis.'],
            ['qr-code', 'Tunjukkan e-ticket', 'E-ticket QR terbit otomatis di menu TIKETIN Saya → Tiket Saya. Tunjukkan QR ke petugas saat masuk.'],
        ] as $i => [$icon, $h, $p]): ?>
            <div class="d-flex gap-3 py-2 <?= $i ? 'border-top' : '' ?>">
                <span class="tk-avatar flex-shrink-0" style="width:40px;height:40px"><i class="bi bi-<?= $icon ?>"></i></span>
                <div><div class="fw-semibold"><?= $i + 1 ?>. <?= $h ?></div><div class="small text-muted-tk"><?= $p ?></div></div>
            </div>
        <?php endforeach ?>
    </div>

    <h2 class="h5 fw-bold mt-4" id="faq">Pertanyaan umum</h2>
    <div class="accordion" id="faqAcc">
        <?php foreach ([
            ['Berapa lama kursi saya ditahan?', 'Kursi dan tiket ditahan selama 15 menit sejak pesanan dibuat. Jika pembayaran tidak selesai, pesanan otomatis kedaluwarsa dan kursi dilepas untuk pembeli lain.'],
            ['Apakah bisa membatalkan pesanan?', 'Pesanan yang belum dibayar dapat dibatalkan dari halaman Pesanan Saya. Pesanan yang sudah lunas mengikuti kebijakan penyelenggara.'],
            ['Bagaimana memakai kode promo?', 'Masukkan kode di halaman ringkasan pesanan sebelum memilih metode pembayaran. Satu pesanan hanya dapat memakai satu kode promo.'],
            ['Apakah e-ticket perlu dicetak?', 'Tidak perlu. Cukup tunjukkan QR Code dari ponsel. E-ticket juga bisa diunduh sebagai PDF.'],
            ['QR saya ditolak "sudah digunakan"?', 'Setiap QR hanya berlaku untuk satu kali check-in. Jangan bagikan tangkapan layar QR kepada orang lain.'],
            ['Pembayaran sudah berhasil tetapi tiket belum muncul?', 'Biasanya tiket terbit dalam hitungan detik. Muat ulang halaman pesanan. Jika setelah 15 menit belum terbit, hubungi kami dengan menyertakan kode booking.'],
        ] as $i => [$qn, $an]): ?>
            <div class="accordion-item border-0 mb-2 rounded-4 overflow-hidden shadow-sm">
                <h3 class="accordion-header"><button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>"><?= $qn ?></button></h3>
                <div id="faq<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#faqAcc"><div class="accordion-body small text-muted-tk"><?= $an ?></div></div>
            </div>
        <?php endforeach ?>
    </div>
    <a href="<?= site_url('events') ?>" class="btn btn-tk w-100 mt-3">Cari event sekarang</a>
</div>
<?= $this->endSection() ?>
