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
        $validated = $request->validated();
        $nextRole = $validated['role'];

        $isSelf = $user->id === $request->user()->id;

        // Rule 1: Super admin cannot edit other super admins
        if ($user->is_admin && $request->user()->is_admin && !$isSelf) {
            return response()->json([
                'message' => __('admin.cannot_modify_other_super_admin'),
            ], 403);
        }

        // Rule 2: Standard admin cannot edit ANY other admin (super or standard)
        if ($user->isAdmin() && !$request->user()->is_admin && !$isSelf) {
            return response()->json([
                'message' => __('admin.cannot_modify_other_admin'),
            ], 403);
        }

        // Rule 3: Super admins cannot demote themselves
        if ($user->is_admin && $isSelf && $nextRole !== 'Admin') {
            return response()->json([
                'message' => __('admin.cannot_demote_self_super_admin'),
            ], 403);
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
                'role' => $user->is_admin ? 'Super Admin' : $user->role?->name,
            ],
        ]);
    }

}
