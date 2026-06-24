<?php

namespace App\Services\Auth;

use App\Mail\ConfirmEmailMail;
use App\Models\EmailVerificationToken;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class RegistrationService
{
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'name' => $data['first_name'] . ' ' . $data['last_name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'public_token' => Str::uuid()->toString(),
            ]);

            $role = Role::query()->where('name', 'User')->first();
            if ($role) {
                $user->role()->associate($role);
                $user->save();
            }

            $token = Str::random(64);

            EmailVerificationToken::create([
                'user_id' => $user->id,
                'token' => $token,
                'expires_at' => now()->addHours(24),
            ]);

            $locale = app()->getLocale();
            $verificationUrl = url("/api/{$locale}/auth/confirm-email?token={$token}&email={$user->email}");
            Mail::to($user->email)->send(new ConfirmEmailMail($user, $verificationUrl));

            return $user;
        });
    }
}
