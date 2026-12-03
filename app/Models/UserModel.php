<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'role_id', 'name', 'email', 'password', 'phone', 'status',
        'reset_token', 'reset_expires', 'last_login_at',
    ];

    /** Data user beserta nama role. */
    public function withRole()
    {
        return $this->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id');
    }

    public function findByEmail(string $email): ?array
    {
        return $this->withRole()->where('users.email', strtolower(trim($email)))->first();
    }

    public function byRole(string $role): array
    {
        return $this->withRole()->where('roles.role_name', $role)
            ->where('users.status', 'active')->orderBy('users.name')->findAll();
    }
}
