<?php

namespace App\Models;

use CodeIgniter\Model;

class VenueHallModel extends Model
{
    protected $table          = 'venue_halls';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['venue_id', 'name', 'hall_type', 'seat_map', 'capacity', 'status'];

    public function forVenue(int $venueId): array
    {
        return $this->where('venue_id', $venueId)->orderBy('name')->findAll();
    }
}
