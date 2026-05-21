<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Authorization\AdminUserGuardService;
use App\Services\Authorization\UserRoleService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private readonly AdminUserGuardService $guard,
        private readonly UserRoleService $userRoleService,
    ) {
    }

    public function index(string $locale)
    {
        $users = User::query()
            ->with('role.permissions')
            ->where(function ($query) {
                $query->where('is_admin', false)
                    ->orWhereNotNull('role_id');
            })
            ->latest('id')
            ->paginate(10);

        return response()->json([
            'data' => collect($users->items())
                ->map(fn(User $user) => (new UserResource($user))->resolve())
                ->values(),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function update(UpdateUserRequest $request, string $locale, User $user)
    {
        $validated = $request->validated();
        $violation = $this->guard->validateUpdate(
            $request->user(),
            $user,
            $validated['role']
        );

        if ($violation) {
            return response()->json([
                'message' => __($violation['message_key']),
            ], $violation['status']);
        }

        $user->update([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'name' => $validated['first_name'] . ' ' . $validated['last_name'],
            'email' => $validated['email'],
        ]);

        $this->userRoleService->assignRole($user, $validated['role']);

        return response()->json([
            'message' => __('admin.user_updated'),
            'data' => new UserResource($user->fresh()->loadMissing('role.permissions')),
        ]);
    }

    public function destroy(Request $request, string $locale, User $user)
    {
        $violation = $this->guard->validateDelete($request->user(), $user);

        if ($violation) {
            return response()->json([
                'message' => __($violation['message_key']),
            ], $violation['status']);
        }

        $user->delete();

        return response()->json([
            'message' => __('admin.user_deleted'),
        ]);
    }
}
