<?php

namespace App\Services\Auth;

use App\Models\EmailVerificationToken;
use Exception;
use Illuminate\Support\Facades\DB;

class EmailVerificationService
{
    public function verify(?string $token): bool
    {
        if (! $token) {
            throw new Exception('Token is required.');
        }

        $record = EmailVerificationToken::where('token', $token)->first();

        if (! $record) {
            throw new Exception('Token does not exist.');
        }

        if ($record->used_at) {
            throw new Exception('Token has already been used.');
        }

        if ($record->expires_at->isPast()) {
            throw new Exception('Token has expired.');
        }

        DB::transaction(function () use ($record) {
            $record->user->forceFill([
                'email_verified_at' => now(),
            ])->save();

            $record->update([
                'used_at' => now(),
            ]);
        });

        return true;
    }
}
