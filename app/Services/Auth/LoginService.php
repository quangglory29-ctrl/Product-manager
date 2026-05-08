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
                'message' => 'Email or password is invalid.',
            ], 422));
        }

        /** @var User $user */
        $user = Auth::user();

        // Nếu muốn bắt buộc verify email mới cho login:
        if (is_null($user->email_verified_at)) {
            Auth::logout();

            abort(response()->json([
                'message' => 'Please verify your email before logging in.',
            ], 403));
        }

        return $user;
    }

    public function logout(): void
    {
        Auth::logout();
    }
}
