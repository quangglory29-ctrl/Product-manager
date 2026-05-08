<?php
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('Password1'),
            'email_verified_at' => now(),
        ]);

        $response = $this->postJson('/login', [
            'email' => 'john@example.com',
            'password' => 'Password1',
        ]);

        $response->assertStatus(200);
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'john@example.com',
            'password' => Hash::make('Password1'),
            'email_verified_at' => now(),
        ]);

        $response = $this->postJson('/login', [
            'email' => 'john@example.com',
            'password' => 'WrongPass1',
        ]);

        $response->assertStatus(422);
        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $response = $this->postJson('/logout');

        $response->assertStatus(200);
        $this->assertGuest();
    }
}
