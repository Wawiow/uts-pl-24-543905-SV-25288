<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@rentalmotor.test'],
            [
                'name' => 'Admin Rental Motor',
                'password' => Hash::make('password123'),
            ]
        );

        $admin->role = 'admin';
        $admin->save();
    }
}