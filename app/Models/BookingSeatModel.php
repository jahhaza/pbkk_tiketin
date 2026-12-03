<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingSeatModel extends Model
{
    protected $table         = 'booking_seats';
    protected $useTimestamps = true;
    protected $allowedFields = ['booking_id', 'schedule_id', 'ticket_category_id', 'seat_label', 'status'];

    /** @return list<string> label kursi yang sudah terisi (reserved/sold) pada jadwal. */
    public function takenLabels(int $scheduleId): array
    {
        return array_column($this->select('seat_label')->where('schedule_id', $scheduleId)->findAll(), 'seat_label');
    }

    public function forBooking(int $bookingId): array
    {
        return $this->where('booking_id', $bookingId)->orderBy('seat_label')->findAll();
    }
}
