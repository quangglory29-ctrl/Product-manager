<?php

namespace Tests\Feature;

use App\Mail\ConfirmEmailMail;
use App\Models\EmailVerificationToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthRegistrationTest extends TestCase
{
    use RefreshDatabase;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_user_can_register_and_receive_confirmation_email(): void
    {
        Mail::fake();

        $payload = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
        ];

        $response = $this->postJson('/api/V1/vi/auth/register', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'email'],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        $this->assertDatabaseCount('email_verification_tokens', 1);

        Mail::assertQueued(ConfirmEmailMail::class);
    }

    public function test_register_validates_password_strength_and_confirmation(): void
    {
        $payload = [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'jane@example.com',
            'password' => 'weak',
            'password_confirmation' => 'different',
        ];

        $response = $this->postJson('/api/V1/vi/auth/register', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_user_can_confirm_email_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $token = EmailVerificationToken::create([
            'user_id' => $user->id,
            'token' => 'valid-token-123',
            'expires_at' => now()->addHours(24),
            'used_at' => null,
        ]);

        $response = $this->getJson('/api/V1/vi/auth/confirm-email?token='.$token->token);

        $response->assertStatus(200)
            ->assertJson([
                'message' => __('auth.email_confirmed'),
            ]);

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull($token->fresh()->used_at);
    }

    public function test_confirm_email_fails_with_invalid_token(): void
    {
        $response = $this->getJson('/api/V1/vi/auth/confirm-email?token=not-exist-token');

        $response->assertStatus(422)
            ->assertJson([
                'message' => __('auth.errors.token_not_found'),
            ]);
    }

    public function test_confirm_email_fails_with_expired_token(): void
    {
        Carbon::setTestNow(now());

        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $token = EmailVerificationToken::create([
            'user_id' => $user->id,
            'token' => 'expired-token-123',
            'expires_at' => now()->subSecond(),
            'used_at' => null,
        ]);

        $response = $this->getJson('/api/V1/vi/auth/confirm-email?token='.$token->token);

        $response->assertStatus(422)
            ->assertJson([
                'message' => __('auth.errors.token_expired'),
            ]);

        Carbon::setTestNow();
    }
}

