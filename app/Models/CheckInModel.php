<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckInModel extends Model
{
    protected $table         = 'check_ins';
    protected $useTimestamps = true;
    protected $allowedFields = ['e_ticket_id', 'event_id', 'officer_id', 'checkin_time', 'status', 'note'];

    public function withDetails()
    {
        return $this->select('check_ins.*, e_tickets.ticket_code, e_tickets.attendee_name, booking_items.ticket_name,
                events.event_name, users.name AS officer_name')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('events', 'events.id = check_ins.event_id')
            ->join('users', 'users.id = check_ins.officer_id');
    }
}
