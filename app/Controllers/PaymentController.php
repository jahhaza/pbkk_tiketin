<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

/** FR-036 s.d. FR-043: pembayaran, simulator gateway, webhook. */
class PaymentController extends BaseController
{
    public function store()
    {
        $booking = (new BookingModel())->findByCode((string) $this->request->getPost('booking_code'));
        if (! $booking || (int) $booking['user_id'] !== auth_id()) {
            throw PageNotFoundException::forPageNotFound();
        }
        $booking = (new BookingService())->expireIfOverdue($booking);

        try {
            $payment = (new PaymentService())->create($booking, (string) $this->request->getPost('payment_method'));
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        if ($payment['payment_method'] === 'transfer') {
            return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))
                ->with('success', 'Silakan transfer sesuai nominal. Admin akan memverifikasi pembayaran Anda.');
        }

        // Midtrans: arahkan ke halaman pembayaran Snap. Sandbox: halaman simulasi gateway.
        if (str_starts_with((string) $payment['payment_code'], 'https://')) {
            return redirect()->to($payment['payment_code']);
        }

        return redirect()->to(site_url('payment/sandbox/' . $payment['payment_reference']));
    }

    /** Halaman tiruan payment gateway (VA / QRIS / e-wallet). */
    public function sandbox(string $reference)
    {
        [$payment, $booking] = $this->ownedPayment($reference);

        return view('payment/sandbox', [
            'title'   => 'Sandbox Payment Gateway',
            'payment' => $payment,
            'booking' => $booking,
            'methods' => config('Tiketin')->paymentMethods,
        ]);
    }

    public function sandboxComplete(string $reference)
    {
        [$payment, $booking] = $this->ownedPayment($reference);
        $status              = $this->request->getPost('status') === 'failed' ? 'failed' : 'paid';
        $result              = (new PaymentService())->simulate($payment, $status);

        $url = site_url('customer/bookings/' . $booking['booking_code']);

        return match ($result['result']) {
            'paid', 'paid_reclaimed', 'duplicate' => redirect()->to($url)->with('success', 'Pembayaran berhasil! E-ticket Anda sudah terbit.'),
            'failed'                              => redirect()->to($url)->with('error', 'Pembayaran gagal. Silakan coba metode lain.'),
            default                               => redirect()->to($url)->with('error', 'Pembayaran tidak dapat diproses (' . $result['result'] . ').'),
        };
    }

    /** POST /webhooks/payment - tanpa sesi, diverifikasi dengan signature HMAC. */
    public function webhook()
    {
        $raw    = (string) $this->request->getBody();
        $sig    = $this->request->getHeaderLine('X-Signature');
        $result = (new PaymentService())->handleNotification($raw, $sig);

        return $this->response->setStatusCode($result['http'])->setJSON(['result' => $result['result']]);
    }

    /** POST /webhooks/midtrans – HTTP Notification dari Midtrans (signature SHA512). */
    public function midtrans()
    {
        $result = (new PaymentService())->handleMidtrans((string) $this->request->getBody());

        return $this->response->setStatusCode($result['http'])->setJSON(['result' => $result['result']]);
    }

    private function ownedPayment(string $reference): array
    {
        $payment = (new PaymentModel())->where('payment_reference', $reference)->first();
        $booking = $payment ? (new BookingModel())->withEvent()->where('bookings.id', $payment['booking_id'])->first() : null;
        if (! $payment || ! $booking || ((int) $booking['user_id'] !== auth_id() && ! $this->isAdmin())) {
            throw PageNotFoundException::forPageNotFound('Pembayaran tidak ditemukan.');
        }

        return [$payment, $booking];
    }
}
