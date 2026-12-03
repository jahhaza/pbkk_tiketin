<?php

namespace App\Models;

use CodeIgniter\Model;

class CityModel extends Model
{
    protected $table         = 'cities';
    protected $useTimestamps = true;
    protected $allowedFields = ['name', 'slug', 'region', 'sort_order', 'status'];

    public function active(): array
    {
        return $this->where('status', 'active')->orderBy('sort_order')->orderBy('name')->findAll();
    }
}
