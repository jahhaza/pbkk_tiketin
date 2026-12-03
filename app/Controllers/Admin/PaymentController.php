<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Data pembayaran + verifikasi manual (konfirmasi transfer). */
class PaymentController extends BaseController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $model  = (new PaymentModel())->withBooking();
        $this->scopeEvents($model);
        if ($status !== '') {
            $model->where('payments.payment_status', $status);
        }

        $logs = null;
        if ($this->isAdmin()) {
            $logs = (new PaymentLogModel())->orderBy('id', 'DESC')->findAll(20);
        }

        return view('admin/payments/index', [
            'title'    => 'Data Pembayaran',
            'payments' => $model->orderBy('payments.id', 'DESC')->findAll(1000),
            'status'   => $status,
            'methods'  => config('Tiketin')->paymentMethods,
            'logs'     => $logs,
        ]);
    }

    public function verify(int $id)
    {
        $this->findPayment($id);
        $result = (new PaymentService())->markPaid($id, auth_id());

        return in_array($result, ['paid', 'paid_reclaimed'], true)
            ? redirect()->back()->with('success', 'Pembayaran diverifikasi. Booking Paid dan e-ticket diterbitkan.')
            : redirect()->back()->with('error', 'Verifikasi tidak dapat diproses: ' . $result);
    }

    public function reject(int $id)
    {
        $payment = $this->findPayment($id);
        if ((new PaymentService())->reject($id)) {
            log_activity('payment.reject', "Pembayaran {$payment['payment_reference']} ditolak");

            return redirect()->back()->with('success', 'Pembayaran ditandai gagal.');
        }

        return redirect()->back()->with('error', 'Hanya pembayaran pending yang dapat ditolak.');
    }

    private function findPayment(int $id): array
    {
        $payment = (new PaymentModel())->withBooking()->where('payments.id', $id)->first();
        if (! $payment || ! $this->canAccessEvent((int) $payment['event_id'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $payment;
    }
}
