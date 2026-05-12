<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class LoginService
{
    public function login(array $credentials): User
    {
        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            abort(response()->json([
                'message' => __('auth.errors.invalid_credentials'),
            ], 422));
        }

        if (is_null($user->email_verified_at)) {
            abort(response()->json([
                'message' => __('auth.errors.email_not_verified'),
            ], 403));
        }

        return $user;
    }

    public function createToken(User $user): string
    {
        return $user->createToken('auth_token')->plainTextToken;
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}

