<?php

namespace App\Services;

use Throwable;

/**
 * Pembuatan gambar QR Code (FR-047).
 * Isi QR = qr_token acak (bukan nomor urut), diverifikasi di server (PRD 11.4).
 * Menggunakan library chillerlan/php-qrcode v5 (output PNG base64 data URI,
 * dapat ditampilkan di browser maupun di PDF Dompdf).
 */
class QRCodeService
{
    public function dataUri(string $content, int $scale = 6): ?string
    {
        if (! class_exists(\chillerlan\QRCode\QRCode::class)) {
            log_message('warning', 'Library chillerlan/php-qrcode belum terpasang (composer install).');

            return null;
        }

        try {
            $options = new \chillerlan\QRCode\QROptions([
                'outputInterface' => \chillerlan\QRCode\Output\QRGdImagePNG::class,
                'eccLevel'        => \chillerlan\QRCode\Common\EccLevel::M,
                'scale'           => $scale,
                'quietzoneSize'   => 2,
                'outputBase64'    => true,
            ]);

            return (new \chillerlan\QRCode\QRCode($options))->render($content);
        } catch (Throwable $e) {
            log_message('error', 'QR Code gagal dibuat: ' . $e->getMessage());

            return null;
        }
    }
}
