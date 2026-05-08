<?php

namespace App\Services\Authorization;

use App\Models\User;

class UserRoleService
{
    public function assignRole(User $user, string $role): User
    {
        $user->syncRoles([$role]);

        return $user->load('roles');
    }
}
