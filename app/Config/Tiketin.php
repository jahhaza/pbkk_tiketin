<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi khusus aplikasi TIKETIN.
 * Nilai dapat ditimpa lewat .env, misalnya: tiketin.adminFee = 5000
 */
class Tiketin extends BaseConfig
{
    /** Biaya admin per booking (Rupiah). */
    public int $adminFee = 5000;

    /** Batas waktu pembayaran booking (menit). PRD: awal 15 menit, dapat dikonfigurasi. */
    public int $bookingTimeoutMinutes = 15;

    /** Jika true, event dari Organizer harus disetujui Admin sebelum tampil. */
    public bool $requireEventApproval = true;

    /**
     * Driver payment gateway:
     *  - 'sandbox'  : simulator bawaan untuk pengembangan/UAT (tanpa uang sungguhan)
     *  - 'midtrans' : Midtrans Snap (isi midtransServerKey; set Payment Notification URL
     *                 di dashboard Midtrans ke https://domain-anda/webhooks/midtrans)
     */
    public string $paymentGateway = 'sandbox';

    public string $midtransServerKey = '';
    public string $midtransClientKey = '';
    public bool $midtransProduction  = false;

    /** Secret HMAC-SHA256 untuk memverifikasi signature webhook pembayaran. */
    public string $webhookSecret = 'change-me';

    /** Kirim e-ticket via email setelah pembayaran terverifikasi. */
    public bool $sendTicketEmail = false;

    /** Metode pembayaran yang tersedia. */
    public array $paymentMethods = [
        'va_bca'   => 'Virtual Account BCA',
        'va_bni'   => 'Virtual Account BNI',
        'va_mandiri' => 'Virtual Account Mandiri',
        'qris'     => 'QRIS',
        'gopay'    => 'GoPay (e-wallet)',
        'ovo'      => 'OVO (e-wallet)',
        'dana'     => 'DANA (e-wallet)',
        'transfer' => 'Transfer Bank (konfirmasi manual)',
    ];

    /** Ukuran maksimal poster (KB) dan tipe MIME yang diizinkan. */
    public int $posterMaxKb = 2048;
    public array $posterMimes = ['image/jpeg', 'image/png', 'image/webp'];
}
