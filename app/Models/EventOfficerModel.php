<?php

namespace App\Models;

use CodeIgniter\Model;

class EventOfficerModel extends Model
{
    protected $table         = 'event_officers';
    protected $allowedFields = ['event_id', 'officer_id', 'assigned_at'];

    public function officersForEvent(int $eventId): array
    {
        return $this->select('event_officers.*, users.name, users.email')
            ->join('users', 'users.id = event_officers.officer_id')
            ->where('event_officers.event_id', $eventId)->findAll();
    }

    /** ID event yang ditugaskan kepada officer. */
    public function eventIdsForOfficer(int $officerId): array
    {
        return array_map('intval', array_column(
            $this->select('event_id')->where('officer_id', $officerId)->findAll(),
            'event_id'
        ));
    }
}
