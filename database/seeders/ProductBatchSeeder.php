<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Database\Seeder;

class ProductBatchSeeder extends Seeder
{
    // Satu batch stok awal per produk; aman dijalankan berulang (kunci: product_id + batch_number).
    public function run(): void
    {
        ProductBatch::unguarded(fn () => Product::all()->each(fn ($p) => ProductBatch::firstOrCreate(
            ['product_id' => $p->id, 'batch_number' => 'SEED-' . $p->id],
            [
                'expiry_date'      => now()->addYears(3)->toDateString(),
                'initial_quantity' => 100,
                'quantity'         => 100,
                'received_at'      => today()->toDateString(),
            ],
        )));
    }
}
