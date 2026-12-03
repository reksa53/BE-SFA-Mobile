<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;


// Catatan: jangan pakai trait WithoutModelEvents di sini. Kode customer
// (CUST-XXXXX) dibuat lewat event model, jadi event harus tetap aktif.
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('12345678');

        User::updateOrCreate(
            ['email' => 'manager@gmail.com'],
            ['name' => 'Manager', 'password' => $password, 'role' => 'manager', 'is_active' => true],
        );

        User::updateOrCreate(
            ['email' => 'sales@gmail.com'],
            ['name' => 'Sales Satu', 'password' => $password, 'role' => 'sales', 'is_active' => true],
        );

        // Urutan penting: sales dulu, baru customer.
        $this->call([
            SalesSeeder::class,
            CustomerSeeder::class,
            ProductSeeder::class,
            ProductBatchSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
