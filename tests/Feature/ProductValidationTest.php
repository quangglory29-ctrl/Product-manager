<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

class ProductValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_is_required(): void
    {
        $response = $this->asApiUser($this->admin)->postJson('/api/V1/vi/products', [
            'price' => 100000,
            'color' => 'Red',
            'currency' => 'VND',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_price_is_required(): void
    {
        $response = $this->asApiUser($this->admin)->postJson('/api/V1/vi/products', [
            'name' => 'Sản phẩm test',
            'color' => 'Red',
            'currency' => 'VND',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_price_must_be_at_least_zero(): void
    {
        $response = $this->asApiUser($this->admin)->postJson('/api/V1/vi/products', [
            'name' => 'Sản phẩm test',
            'price' => -10,
            'color' => 'Red',
            'currency' => 'VND',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_color_is_required(): void
    {
        $response = $this->asApiUser($this->admin)->postJson('/api/V1/vi/products', [
            'name' => 'Sản phẩm test',
            'price' => 100000,
            'currency' => 'VND',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['color']);
    }

    public function test_currency_must_be_valid(): void
    {
        $response = $this->asApiUser($this->admin)->postJson('/api/V1/vi/products', [
            'name' => 'Sản phẩm test',
            'price' => 100000,
            'color' => 'Red',
            'currency' => 'ABC',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['currency']);
    }

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->admin->assignRole('Admin');
    }

}


