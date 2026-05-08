<?php

namespace App\Services\Authorization;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionService
{
    public function getAll(): array
    {
        return [
            'roles' => Role::query()
                ->with('permissions')
                ->get()
                ->map(function (Role $role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'permissions' => $role->permissions->pluck('name')->values(),
                    ];
                }),
            'permissions' => Permission::query()
                ->pluck('name')
                ->values(),
        ];
    }

    public function syncPermissions(Role $role, array $permissions): Role
    {
        $role->syncPermissions($permissions);

        return $role->load('permissions');
    }
}
