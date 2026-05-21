<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignUserRoleRequest;
use App\Models\User;
use App\Services\Authorization\AdminUserGuardService;
use App\Services\Authorization\UserRoleService;

class UserRoleController extends Controller
{
    public function __construct(
        private readonly UserRoleService $service,
        private readonly AdminUserGuardService $guard,
    )
    {
    }

    public function update(
        AssignUserRoleRequest $request,
        string $locale,
        User $user
    ) {
        $this->authorize('update', $user);

        $validated = $request->validated();
        $nextRole = $validated['role'];
        $violation = $this->guard->validateUpdate($request->user(), $user, $nextRole);

        if ($violation) {
            return response()->json([
                'message' => __($violation['message_key']),
            ], $violation['status']);
        }

        $user = $this->service->assignRole(
            $user,
            $nextRole
        );

        return response()->json([
            'message' => __('admin.user_role_updated'),
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->is_admin && is_null($user->role_id) ? 'Super Admin' : $user->role?->name,
            ],
        ]);
    }
}
