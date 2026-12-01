<?php

namespace Database\Seeders;

use App\Models\BlockSize;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Ensure default block sizes 10, 15, 20 exist
        foreach ([10, 15, 20] as $size) {
            BlockSize::firstOrCreate(['size' => $size]);
        }

        // Create default system user for login
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Plant Manager',
                'password' => Hash::make('password'),
            ]
        );

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
            ]
        );
    }
}
