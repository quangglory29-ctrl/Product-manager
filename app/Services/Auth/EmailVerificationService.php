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
            throw new Exception(__('auth.errors.token_required'));
        }

        $record = EmailVerificationToken::where('token', $token)->first();

        if (! $record) {
            throw new Exception(__('auth.errors.token_not_found'));
        }

        if ($record->used_at) {
            throw new Exception(__('auth.errors.token_used'));
        }

        if ($record->expires_at->isPast()) {
            throw new Exception(__('auth.errors.token_expired'));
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
