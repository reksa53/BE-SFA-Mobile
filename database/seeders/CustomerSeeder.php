<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    private const TOTAL = 50;

    /** Customer terakhir yang sengaja belum ditugaskan ke sales mana pun. */
    private const UNASSIGNED = 3;

    /**
     * 50 customer untuk data uji, dibagi rata ke 10 sales dari SalesSeeder.
     * - 47 customer ditugaskan ke sales, 3 customer terakhir belum (untuk uji "tanpa sales")
     * - Hari kunjungan tetap Senin-Jumat; tiap customer ke-7 tanpa jadwal tetap
     * - Kode customer (CUST-XXXXX) dibuat otomatis oleh model
     * Aman dijalankan berulang (firstOrCreate berdasarkan nama toko).
     */
    public function run(): void
    {
        $sales = $this->seededSales();

        if ($sales->isEmpty()) {
            $this->call(SalesSeeder::class);
            $sales = $this->seededSales();
        }

        mt_srand(20261120); // data sama setiap kali dijalankan

        $prefixes = ['Toko', 'UD', 'CV', 'Kios', 'Warung', 'Depot', 'Grosir', 'Minimarket'];

        $words1 = [
            'Sumber',
            'Maju',
            'Jaya',
            'Berkah',
            'Sentosa',
            'Makmur',
            'Abadi',
            'Harapan',
            'Sinar',
            'Mutiara',
            'Rejeki',
            'Barokah',
            'Lancar',
            'Mandiri',
            'Cahaya',
            'Bintang',
            'Mekar',
            'Karya',
            'Sejahtera',
            'Subur',
            'Purnama',
            'Rembulan',
            'Surya',
            'Nusantara',
            'Amanah',
            'Bersama',
            'Gemilang',
            'Sukses',
            'Tunggal',
            'Anugerah',
            'Mulia',
        ];

        $words2 = [
            'Jaya',
            'Makmur',
            'Abadi',
            'Sentosa',
            'Mandiri',
            'Utama',
            'Lestari',
            'Baru',
            'Indah',
            'Raya',
            'Sejati',
            'Perkasa',
            'Agung',
            'Lancar',
            'Kencana',
        ];

        $firstNames = [
            'Bambang',
            'Slamet',
            'Suparman',
            'Sri',
            'Wahyu',
            'Agus',
            'Budi',
            'Rina',
            'Dewi',
            'Hendra',
            'Joko',
            'Siti',
            'Eko',
            'Tri',
            'Yuni',
            'Sugeng',
            'Heri',
            'Endang',
            'Fajar',
            'Nur',
        ];

        $lastNames = [
            'Sutrisno',
            'Wijaya',
            'Santoso',
            'Hartono',
            'Pratama',
            'Susanto',
            'Rahayu',
            'Lestari',
            'Utomo',
            'Saputra',
            'Handoko',
            'Purnomo',
            'Widodo',
            'Nugroho',
            'Setiawan',
            'Kurniawan',
            'Wibowo',
            'Mulyono',
            'Raharjo',
            'Suryanto',
        ];

        $streets = [
            'Jl. Jend. Soedirman',
            'Jl. Pemuda',
            'Jl. Merdeka',
            'Jl. Diponegoro',
            'Jl. Ahmad Yani',
            'Jl. Veteran',
            'Jl. Kartini',
            'Jl. Gatot Subroto',
            'Jl. Dr. Wahidin',
            'Jl. Mayor Kusmanto',
            'Jl. Pandanaran',
            'Jl. Raya Klaten-Solo',
        ];

        $districts = [
            'Klaten Utara',
            'Klaten Tengah',
            'Klaten Selatan',
            'Delanggu',
            'Prambanan',
            'Wedi',
            'Jatinom',
            'Ceper',
            'Pedan',
            'Karanganom',
            'Manisrenggo',
            'Juwiring',
            'Cawas',
            'Trucuk',
        ];

        $phonePrefixes = ['11', '12', '13', '21', '22', '52', '53', '78', '81', '82', '85', '87', '89'];

        $notes = [
            'Buka pukul 07.00-17.00',
            'Pembayaran tunai',
            'Pelanggan lama, order rutin tiap minggu',
            'Kunjungi pagi hari',
            'Toko tutup hari Minggu',
            'Pembayaran tempo 7 hari',
        ];

        $used = [];

        for ($i = 0; $i < self::TOTAL; $i++) {
            $w1 = $words1[$i % count($words1)];
            $w2 = $words2[($i * 7) % count($words2)];
            if ($w1 === $w2) {
                $w2 = $words2[($i * 7 + 1) % count($words2)];
            }

            $name = $prefixes[$i % count($prefixes)] . " {$w1} {$w2}";
            if (isset($used[$name])) {
                $name .= ' ' . ($i + 1); // jaga-jaga supaya nama unik
            }
            $used[$name] = true;

            $assigned = $i < self::TOTAL - self::UNASSIGNED;
            $salesUser = $assigned ? $sales[$i % $sales->count()] : null;

            // Sales yang sama mendapat hari yang berbeda-beda (Senin-Jumat).
            $visitDay = ($assigned && $i % 7 !== 6) ? intdiv($i, 10) % 5 + 1 : null;

            Customer::firstOrCreate(
                ['name' => $name],
                [
                    'assigned_sales_id' => $salesUser?->id,
                    'visit_day'         => $visitDay,
                    'owner_name'        => $firstNames[mt_rand(0, count($firstNames) - 1)]
                        . ' ' . $lastNames[mt_rand(0, count($lastNames) - 1)],
                    'phone'             => '08' . $phonePrefixes[mt_rand(0, count($phonePrefixes) - 1)]
                        . mt_rand(10000000, 99999999),
                    'address'           => $streets[mt_rand(0, count($streets) - 1)]
                        . ' No. ' . mt_rand(1, 150)
                        . ', Kec. ' . $districts[mt_rand(0, count($districts) - 1)]
                        . ', Kabupaten Klaten',
                    'notes'             => $i % 3 === 0 ? $notes[mt_rand(0, count($notes) - 1)] : null,
                ],
            );
        }
    }

    /** Hanya 10 sales dari SalesSeeder (sales lama di database tidak ikut). */
    private function seededSales()
    {
        return User::where('role', 'sales')
            ->where('is_active', true)
            ->where('email', 'like', 'sales__@gmail.com')
            ->orderBy('id')
            ->get()
            ->values();
    }
}
