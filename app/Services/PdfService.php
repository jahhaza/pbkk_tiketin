<?php

namespace App\Services;

use RuntimeException;

/**
 * Pembuatan PDF dengan Dompdf (e-ticket FR-049, bukti transaksi FR-044, laporan).
 */
class PdfService
{
    public function render(string $html, string $paper = 'A4', string $orientation = 'portrait'): string
    {
        if (! class_exists(\Dompdf\Dompdf::class)) {
            throw new RuntimeException('Library dompdf/dompdf belum terpasang. Jalankan composer install.');
        }
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');
        $options->setChroot(FCPATH);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return $dompdf->output();
    }

    /** PDF berisi satu halaman per e-ticket. */
    public function ticketsPdf(array $tickets): string
    {
        $qr = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr'] = $qr->dataUri($t['qr_token'], 5);
        }

        return $this->render(view('tickets/pdf', ['tickets' => $tickets]));
    }
}
