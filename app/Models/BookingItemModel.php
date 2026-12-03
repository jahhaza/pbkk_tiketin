<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingItemModel extends Model
{
    protected $table         = 'booking_items';
    protected $useTimestamps = true;
    protected $allowedFields = ['booking_id', 'ticket_category_id', 'ticket_name', 'quantity', 'unit_price', 'subtotal', 'attendees'];

    public function forBooking(int $bookingId): array
    {
        return $this->where('booking_id', $bookingId)->findAll();
    }
}
