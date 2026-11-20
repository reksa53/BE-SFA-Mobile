<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SalesSeeder extends Seeder
{
    /**
     * 10 akun sales untuk data uji.
     * Email: sales01@sfa.test ... sales10@sfa.test | Password: 12345678
     * Aman dijalankan berulang (updateOrCreate berdasarkan email).
     */
    public function run(): void
    {
        $names = [
            'Agus Setiawan',
            'Dewi Lestari',
            'Budi Santoso',
            'Rina Wulandari',
            'Hendra Gunawan',
            'Siti Rahayu',
            'Wahyu Prasetyo',
            'Ayu Kartika',
            'Dimas Pratama',
            'Fitri Handayani',
        ];

        $password = Hash::make('12345678');

        foreach ($names as $i => $name) {
            $n = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);

            User::updateOrCreate(
                ['email' => "sales{$n}@gmail.com"],
                [
                    'name'      => $name,
                    'password'  => $password,
                    'role'      => 'sales',
                    'phone'     => '0812345600' . $n,
                    'is_active' => true,
                ],
            );
        }
    }
}
