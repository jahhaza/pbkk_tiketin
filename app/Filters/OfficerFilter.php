<?php

namespace App\Filters;

class OfficerFilter extends RoleFilter
{
    protected array $roles = ['admin', 'organizer', 'officer'];
}
