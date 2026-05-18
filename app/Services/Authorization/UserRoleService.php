<?php

namespace App\Services\Authorization;

use App\Models\Role;
use App\Models\User;

class UserRoleService
{
    public function assignRole(User $user, string $role): User
    {
        $roleModel = Role::query()->where('name', $role)->firstOrFail();
        $user->role()->associate($roleModel);
        $user->save();

        return $user->load('role');
    }
}
