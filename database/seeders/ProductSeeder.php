<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    // impor database/data/products.csv; aman dijalankan berulang (kunci: sku)
    public function run(): void
    {
        $rows = array_map('str_getcsv', file(database_path('data/products.csv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $head = array_shift($rows);
        $now = now();

        $data = array_map(function ($r) use ($head, $now) {
            $r = array_combine($head, $r);

            return [
                'sku' => $r['sku'], 'name' => $r['name'],
                'brand' => $r['brand'] ?: null, 'category' => $r['category'] ?: null,
                'unit' => $r['unit'] ?: 'pcs', 'price' => (int) $r['price'],
                'photo_path' => $r['photo_path'] ?: null, 'is_active' => (bool) (int) $r['is_active'],
                'created_at' => $now, 'updated_at' => $now,
            ];
        }, $rows);

        Product::upsert($data, ['sku'], ['name', 'brand', 'category', 'unit', 'price', 'photo_path', 'is_active', 'updated_at']);
    }
}