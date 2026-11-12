<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // database/seeders/DatabaseSeeder.php
        User::updateOrCreate(['email' => 'manager@gmail.com'], [
            'name' => 'Manager',
            'password' => Hash::make('12345678'),
            'role' => 'manager',
        ]);
        User::updateOrCreate(['email' => 'sales@gmail.com'], [
            'name' => 'Sales Satu',
            'password' => Hash::make('12345678'),
            'role' => 'sales',
        ]);

        $this->call(ProductSeeder::class);
    }
}
