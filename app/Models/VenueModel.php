<?php

namespace App\Models;

use CodeIgniter\Model;

class VenueModel extends Model
{
    protected $table          = 'venues';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'city_id', 'name', 'slug', 'brand', 'address', 'phone', 'map_url', 'facilities', 'description', 'photo', 'status',
    ];

    public function withCity()
    {
        return $this->select('venues.*, cities.name AS city_name, cities.slug AS city_slug')
            ->join('cities', 'cities.id = venues.city_id');
    }

    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        helper('url');
        $base = url_title($name, '-', true) ?: 'venue';
        $slug = $base;
        for ($i = 2; ; $i++) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
        }
    }
}
