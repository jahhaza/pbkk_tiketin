<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table         = 'roles';
    protected $allowedFields = ['role_name', 'description'];
    protected $useTimestamps = true;

    public function idByName(string $name): ?int
    {
        $row = $this->where('role_name', $name)->first();

        return $row ? (int) $row['id'] : null;
    }
}
