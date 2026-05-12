<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthForgotResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_send_forgot_password_link(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'john@example.com',
            'email_verified_at' => now(),
        ]);

        $response = $this->postJson('/api/V1/vi/auth/forgot-password', [
            'email' => 'john@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => __('auth.reset_link_sent'),
            ]);
    }

    public function test_forgot_password_validates_email_format(): void
    {
        $response = $this->postJson('/api/V1/vi/auth/forgot-password', [
            'email' => 'not-an-email',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_can_reset_password_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('OldPassword1'),
            'email_verified_at' => now(),
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->postJson('/api/V1/vi/auth/reset-password', [
            'token' => $token,
            'email' => 'john@example.com',
            'password' => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => __('auth.password_reset_success'),
            ]);

        $this->assertTrue(Hash::check('NewPassword1', $user->fresh()->password));
    }

    public function test_reset_password_fails_with_invalid_token(): void
    {
        User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('OldPassword1'),
            'email_verified_at' => now(),
        ]);

        $response = $this->postJson('/api/V1/vi/auth/reset-password', [
            'token' => 'invalid-token',
            'email' => 'john@example.com',
            'password' => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message']);
    }
}

