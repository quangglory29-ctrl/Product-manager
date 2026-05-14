<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyncRolePermissionsRequest;
use App\Services\Authorization\RolePermissionService;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    public function __construct(
        private readonly RolePermissionService $service
    ) {
    }

    public function index(string $locale)
    {
        return response()->json([
            'message' => __('admin.roles_retrieved'),
            'data' => $this->service->getAll(),
        ]);
    }

    public function update(
        SyncRolePermissionsRequest $request,
        string $locale,
        Role $role
    ) {
        $role = $this->service->syncPermissions(
            $role,
            $request->validated()['permissions']
        );

        return response()->json([
            'message' => __('admin.role_updated'),
            'data' => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->values(),
            ],
        ]);
    }
}
