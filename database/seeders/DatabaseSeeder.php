<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $dave = User::create([
            'name' => 'Dave',
            'email' => 'dave@example.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        Wallet::create([
            'user_id' => $dave->id,
            'tatap_id' => 'TTP-4091',
            'balance' => 1250.00,
        ]);

        $driver = User::create([
            'name' => 'Driver',
            'email' => 'driver@example.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        Wallet::create([
            'user_id' => $driver->id,
            'tatap_id' => 'TTP-1001',
            'balance' => 200.00,
        ]);
    }
}
