<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\BookingService;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;

class BookingController extends BaseController
{
    public function index()
    {
        (new BookingService())->expireOverdue();
        $status = (string) $this->request->getGet('status');
        $model  = (new BookingModel())->withEvent();
        $this->scopeEvents($model);
        if ($status !== '') {
            $model->where('bookings.status', $status);
        }

        return view('admin/bookings/index', [
            'title'    => 'Data Pemesanan',
            'bookings' => $model->orderBy('bookings.id', 'DESC')->findAll(1000),
            'status'   => $status,
        ]);
    }

    public function show(string $code)
    {
        $booking = $this->findBooking($code);

        return view('admin/bookings/show', [
            'title'    => 'Booking ' . $code,
            'booking'  => $booking,
            'items'    => (new BookingItemModel())->forBooking((int) $booking['id']),
            'payments' => (new PaymentModel())->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll(),
            'tickets'  => (new TicketService())->ticketsForBooking((int) $booking['id']),
            'methods'  => config('Tiketin')->paymentMethods,
        ]);
    }

    public function cancel(string $code)
    {
        $booking = $this->findBooking($code);
        if ((new BookingService())->release((int) $booking['id'], 'cancelled')) {
            log_activity('booking.cancel_admin', "Booking {$code} dibatalkan oleh pengelola");

            return redirect()->back()->with('success', 'Booking dibatalkan, stok dikembalikan.');
        }

        return redirect()->back()->with('error', 'Hanya booking pending yang dapat dibatalkan.');
    }

    private function findBooking(string $code): array
    {
        $booking = (new BookingModel())->findByCode($code);
        if (! $booking || ! $this->canAccessEvent((int) $booking['event_id'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $booking;
    }
}
