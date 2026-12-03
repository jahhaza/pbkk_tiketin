<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    protected $table         = 'e_tickets';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_item_id', 'ticket_code', 'attendee_name', 'attendee_email', 'qr_token', 'status', 'issued_at', 'used_at', 'seat_label',
    ];

    /** E-ticket lengkap dengan info booking & event (untuk tampilan dan PDF). */
    public function withDetails()
    {
        return $this->select('e_tickets.*, booking_items.ticket_name, booking_items.unit_price, booking_items.booking_id,
                bookings.booking_code, bookings.user_id, bookings.status AS booking_status,
                events.id AS event_id, events.event_name, events.slug AS event_slug, events.age_rating,
                COALESCE(es.show_date, events.event_date) AS event_date, COALESCE(es.start_time, events.start_time) AS start_time,
                COALESCE(es.end_time, events.end_time) AS end_time, COALESCE(v.name, events.venue) AS venue,
                COALESCE(c.name, events.city) AS city, COALESCE(v.address, events.address) AS address,
                vh.name AS hall_name, bookings.schedule_id, events.poster, events.organizer_id', false)
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('event_schedules es', 'es.id = bookings.schedule_id', 'left')
            ->join('venues v', 'v.id = es.venue_id', 'left')
            ->join('cities c', 'c.id = v.city_id', 'left')
            ->join('venue_halls vh', 'vh.id = es.hall_id', 'left');
    }
}
