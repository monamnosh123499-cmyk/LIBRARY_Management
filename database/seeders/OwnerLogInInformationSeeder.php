<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class OwnerLogInInformationSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['phone' => '0900000000'],
            [
                'name' => 'Library Owner',
                'email' => 'owner@example.com',
                'password' => '12345678',
                'role' => 'library_owner',
                'phone_verified_at' => now(),
            ]
        );
    }
}
