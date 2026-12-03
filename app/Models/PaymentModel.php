<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_id', 'payment_reference', 'payment_method', 'payment_code', 'amount', 'payment_status',
        'proof_file', 'verified_by', 'paid_at', 'expired_at',
    ];

    public function withBooking()
    {
        return $this->select('payments.*, bookings.booking_code, bookings.status AS booking_status, bookings.user_id,
                bookings.customer_name, events.event_name, events.organizer_id, events.id AS event_id')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id');
    }
}
