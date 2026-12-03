<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="tk-wrap" style="max-width:880px">
    <?= view('partials/page_head', ['title' => 'Syarat & ketentuan', 'sub' => 'Aturan pemesanan, pembayaran & penggunaan e-ticket', 'icon' => 'shield-check', 'crumbs' => ['Syarat & ketentuan' => null]], ['saveData' => false]) ?>
    <div class="tk-card small">
        <ol class="ps-3 mb-0">
            <li class="mb-2">Pemesanan tiket hanya dapat dilakukan oleh pengguna terdaftar dengan data yang benar.</li>
            <li class="mb-2">Kursi dan tiket ditahan selama <?= (int) config('Tiketin')->bookingTimeoutMinutes ?> menit. Pesanan yang tidak dibayar dalam batas waktu otomatis dibatalkan.</li>
            <li class="mb-2">Total pembayaran = (harga tiket × jumlah) + biaya layanan <?= rupiah(config('Tiketin')->adminFee) ?> − diskon promo.</li>
            <li class="mb-2">Satu e-ticket berlaku untuk satu orang dan satu kali check-in. Tiket yang sudah dipindai tidak dapat digunakan kembali.</li>
            <li class="mb-2">Jangan membagikan QR Code e-ticket. TIKETIN tidak bertanggung jawab atas penyalahgunaan QR oleh pihak lain.</li>
            <li class="mb-2">Perubahan jadwal atau pembatalan acara menjadi tanggung jawab penyelenggara; pengembalian dana diproses sesuai kebijakan penyelenggara.</li>
            <li class="mb-2">Batas usia yang tertera (SU, 13+, 17+, 21+) wajib dipatuhi. Petugas berhak meminta kartu identitas.</li>
            <li>Kode promo tidak dapat diuangkan dan tunduk pada syarat masing-masing promo.</li>
        </ol>
    </div>
</div>
<?= $this->endSection() ?>
