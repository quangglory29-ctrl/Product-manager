<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignUserRoleRequest;
use App\Models\User;
use App\Services\Authorization\UserRoleService;

class UserRoleController extends Controller
{
    public function update(
        AssignUserRoleRequest $request,
        string $locale,
        User $user,
        UserRoleService $service
    ) {
        $user = $service->assignRole(
            $user,
            $request->validated()['role']
        );

        return response()->json([
            'message' => 'User role updated successfully.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values(),
            ],
        ]);
    }

}
