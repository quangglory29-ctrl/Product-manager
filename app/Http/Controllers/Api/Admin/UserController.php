<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(string $locale)
    {
        $users = User::query()
            ->with('role.permissions')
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

        if ($this->wouldRemoveLastAdmin($user, $validated['role'])) {
            return response()->json([
                'message' => __('admin.cannot_remove_last_admin'),
            ], 422);
        }

        $user->update([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'name' => $validated['first_name'] . ' ' . $validated['last_name'],
            'email' => $validated['email'],
        ]);

        $role = Role::query()->where('name', $validated['role'])->firstOrFail();
        $user->role()->associate($role);
        $user->save();

        return response()->json([
            'message' => __('admin.user_updated'),
            'data' => new UserResource($user->fresh()->loadMissing('role.permissions')),
        ]);
    }

    public function destroy(Request $request, string $locale, User $user)
    {
        if ($user->is($request->user())) {
            return response()->json([
                'message' => __('admin.cannot_delete_self'),
            ], 422);
        }

        if ($user->isAdmin() && $this->adminCount() <= 1) {
            return response()->json([
                'message' => __('admin.cannot_delete_last_admin'),
            ], 422);
        }

        $user->delete();

        return response()->json([
            'message' => __('admin.user_deleted'),
        ]);
    }

    private function wouldRemoveLastAdmin(User $user, string $nextRole): bool
    {
        return $user->isAdmin()
            && $nextRole !== 'Admin'
            && $this->adminCount() <= 1;
    }

    private function adminCount(): int
    {
        return User::query()
            ->where(function ($query) {
                $query->where('is_admin', true)
                    ->orWhereHas('role', fn ($roleQuery) => $roleQuery->where('name', 'Admin'));
            })
            ->count();
    }
}
