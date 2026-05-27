<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Password;

class ForgotPasswordService
{
    public function sendResetLink(string $email): array
    {
        $status = Password::broker()->sendResetLink(['email' => $email]);

        return [
            'status' => $status,
        ];
    }
}
