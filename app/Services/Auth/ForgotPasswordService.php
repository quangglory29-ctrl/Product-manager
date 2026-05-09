<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Password;

class ForgotPasswordService
{
    public function sendResetLink(string $email): array
    {
        $debugResetUrl = null;

        $status = Password::broker()->sendResetLink(
            ['email' => $email],
            function (User $user, string $token) use (&$debugResetUrl) {
                $debugResetUrl = url('/reset-password/' . $token . '?email=' . urlencode($user->email));
            }
        );

        return [
            'status' => $status,
            'debug_reset_url' => $debugResetUrl,
        ];
    }
}
