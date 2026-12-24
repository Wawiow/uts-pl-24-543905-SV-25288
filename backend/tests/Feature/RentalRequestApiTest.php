<?php

namespace Tests\Feature;

use App\Models\Motor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalRequestApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_only_three_pending_rental_requests(): void
    {
        $user = User::factory()->create();

        $motor = Motor::create([
            'name' => 'Honda Vario 160',
            'brand' => 'Honda',
            'plate_number' => 'AD 1234 XYZ',
            'price_per_day' => 120000,
            'status' => 'available',
        ]);

        $payload = [
            'motor_id' => $motor->id,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ];

        $this->actingAs($user, 'sanctum');

        // Tiga pengajuan pertama harus berhasil.
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/rental-requests', $payload)
                ->assertCreated();
        }

        // Pengajuan keempat harus ditolak.
        $this->postJson('/api/rental-requests', $payload)
            ->assertUnprocessable();
    }
}
