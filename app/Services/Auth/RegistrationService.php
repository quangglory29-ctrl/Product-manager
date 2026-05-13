<?php

namespace App\Services\Auth;

use App\Mail\ConfirmEmailMail;
use App\Models\EmailVerificationToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class RegistrationService
{
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'name' => $data['first_name'] . ' ' . $data['last_name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            // Gán role mặc định là User
            $user->assignRole('User');

            $token = Str::random(64);

            EmailVerificationToken::create([
                'user_id' => $user->id,
                'token' => $token,
                'expires_at' => now()->addHours(24),
            ]);

            $verificationUrl = url('/api/V1/vi/auth/confirm-email?token=' . $token . '&email=' . $user->email);
            Mail::to($user->email)->send(new ConfirmEmailMail($user, $verificationUrl));

            return [
                'user' => $user,
                'verification_url' => $verificationUrl,
            ];
        });
    }
}
