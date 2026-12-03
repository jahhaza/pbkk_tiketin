<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table         = 'bookings';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_code', 'user_id', 'event_id', 'booking_date', 'customer_name', 'customer_email',
        'customer_phone', 'subtotal', 'admin_fee', 'discount', 'total_amount', 'status', 'expired_at', 'paid_at',
        'schedule_id', 'promotion_id', 'promo_code',
    ];

    public function withEvent()
    {
        return $this->select('bookings.*, events.event_name, events.slug AS event_slug,
                COALESCE(es.show_date, events.event_date) AS event_date, COALESCE(es.start_time, events.start_time) AS start_time,
                COALESCE(v.name, events.venue) AS venue, COALESCE(c.name, events.city) AS city, vh.name AS hall_name,
                events.poster, events.organizer_id, events.age_rating, events.duration_minutes, users.name AS user_name', false)
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id')
            ->join('event_schedules es', 'es.id = bookings.schedule_id', 'left')
            ->join('venues v', 'v.id = es.venue_id', 'left')
            ->join('cities c', 'c.id = v.city_id', 'left')
            ->join('venue_halls vh', 'vh.id = es.hall_id', 'left');
    }

    public function findByCode(string $code): ?array
    {
        return $this->withEvent()->where('bookings.booking_code', $code)->first();
    }
}
