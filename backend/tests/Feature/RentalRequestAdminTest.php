<?php

namespace Tests\Feature;

use App\Models\Motor;
use App\Models\RentalRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalRequestAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_all_rental_requests(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $motor = Motor::create([
            'name' => 'Honda Vario 160',
            'brand' => 'Honda',
            'plate_number' => 'AD 1234 XYZ',
            'price_per_day' => 120000,
            'status' => 'available',
        ]);

        RentalRequest::create([
            'user_id' => $user->id,
            'motor_id' => $motor->id,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/rental-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_regular_user_cannot_view_admin_rental_requests(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/rental-requests')
            ->assertForbidden();
    }

    public function test_admin_can_approve_rental_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $motor = Motor::create([
            'name' => 'Honda Vario 160',
            'brand' => 'Honda',
            'plate_number' => 'AD 1234 XYZ',
            'price_per_day' => 120000,
            'status' => 'available',
        ]);

        $rentalRequest = RentalRequest::create([
            'user_id' => $user->id,
            'motor_id' => $motor->id,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/rental-requests/{$rentalRequest->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->assertDatabaseHas('motors', [
            'id' => $motor->id,
            'status' => 'rented',
        ]);
    }

    public function test_admin_can_reject_rental_request_without_changing_motor_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $motor = Motor::create([
            'name' => 'Honda Vario 160',
            'brand' => 'Honda',
            'plate_number' => 'AD 1234 XYZ',
            'price_per_day' => 120000,
            'status' => 'available',
        ]);

        $rentalRequest = RentalRequest::create([
            'user_id' => $user->id,
            'motor_id' => $motor->id,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/rental-requests/{$rentalRequest->id}/reject")
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->assertDatabaseHas('motors', [
            'id' => $motor->id,
            'status' => 'available',
        ]);
    }
}
