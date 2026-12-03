<?php

namespace App\Filters;

class ManagerFilter extends RoleFilter
{
    protected array $roles = ['admin', 'organizer'];
}
