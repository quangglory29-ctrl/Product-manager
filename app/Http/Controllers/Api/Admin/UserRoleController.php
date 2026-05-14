<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignUserRoleRequest;
use App\Models\User;
use App\Services\Authorization\UserRoleService;

class UserRoleController extends Controller
{
    public function __construct(private UserRoleService $service)
    {
    }

    public function update(
        AssignUserRoleRequest $request,
        string $locale,
        User $user
    ) {
        $user = $this->service->assignRole(
            $user,
            $request->validated()['role']
        );

        return response()->json([
            'message' => __('admin.user_role_updated'),
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values(),
            ],
        ]);
    }

}
