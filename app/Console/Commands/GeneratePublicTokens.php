<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Str;

#[Signature('app:generate-public-tokens')]
#[Description('Command description')]
class GeneratePublicTokens extends Command
{
    /**
     * Execute the console command.
     */

    protected $signature = 'users:generate-public-tokens';
    protected $description = 'Generate public_token for existing users who do not have one';
    public function handle()
    {
        $users = User::whereNull('public_token')->get();

        if ($users->isEmpty()) {
            $this->info('All users already have public tokens. No action taken.');

            return;
        }

        foreach ($users as $user) {
            $user->public_token = Str::uuid()->toString();
            $user->save();
        }

        $this->info('Successfully generated public tokens for ' . $users->count() . ' users.');
    }
}
