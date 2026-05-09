<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class LoginService
{
    public function login(array $credentials): User
    {
        $attempt = Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ]);

        if (! $attempt) {
            abort(response()->json([
                'message' => __('auth.errors.invalid_credentials'),
            ], 422));
        }

        /** @var User $user */
        $user = Auth::user();

        // Nếu muốn bắt buộc verify email mới cho login:
        if (is_null($user->email_verified_at)) {
            Auth::logout();

            abort(response()->json([
                'message' => __('auth.errors.email_not_verified'),
            ], 403));
        }

        return $user;
    }

    public function logout(): void
    {
        Auth::logout();
    }
}
