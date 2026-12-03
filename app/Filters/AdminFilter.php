<?php

namespace App\Filters;

class AdminFilter extends RoleFilter
{
    protected array $roles = ['admin'];
}
