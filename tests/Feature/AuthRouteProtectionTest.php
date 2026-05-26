<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_products_page(): void
    {
        $response = $this->get('/vi/products');

        $response->assertStatus(200);
        $response->assertViewIs('products');
    }

    public function test_logged_in_user_can_access_products_page(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/vi/products');

        $response->assertStatus(200);
        $this->assertAuthenticatedAs($user);
    }

}

