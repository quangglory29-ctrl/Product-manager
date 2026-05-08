<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyncRolePermissionsRequest;
use App\Services\Authorization\RolePermissionService;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    public function index(string $locale, RolePermissionService $service)
    {
        return response()->json([
            'message' => 'Roles and permissions retrieved successfully.',
            'data' => $service->getAll(),
        ]);
    }

    public function update(
        SyncRolePermissionsRequest $request,
        string $locale,
        Role $role,
        RolePermissionService $service
    ) {
        $role = $service->syncPermissions(
            $role,
            $request->validated()['permissions']
        );

        return response()->json([
            'message' => 'Role permissions updated successfully.',
            'data' => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->values(),
            ],
        ]);
    }
}
