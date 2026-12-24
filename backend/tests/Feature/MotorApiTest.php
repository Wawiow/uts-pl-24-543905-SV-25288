<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotorApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_motors(): void
    {
        $this->getJson('/api/motors')->assertUnauthorized();
    }

    public function test_regular_user_cannot_create_motor(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/motors', [
                'name' => 'Honda Vario 160',
                'brand' => 'Honda',
                'plate_number' => 'AD 1234 XYZ',
                'price_per_day' => 120000,
                'status' => 'available',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('motors', [
            'plate_number' => 'AD 1234 XYZ',
        ]);
    }

    public function test_admin_can_create_motor(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/motors', [
                'name' => 'Honda Vario 160',
                'brand' => 'Honda',
                'plate_number' => 'AD 1234 XYZ',
                'price_per_day' => 120000,
                'status' => 'available',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Honda Vario 160');

        $this->assertDatabaseHas('motors', [
            'plate_number' => 'AD 1234 XYZ',
        ]);
    }
}
