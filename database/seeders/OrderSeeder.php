<?php

namespace Database\Seeders;

use App\Exceptions\InsufficientStockException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /** Hanya N sales pertama (sales01...) yang punya order. */
    private const ACTIVE_SALES = 7;

    /** Rentang data, termasuk bulan ini (sama dengan grafik omzet dashboard). */
    private const MONTHS = 6;

    /** Peluang sales bikin order per hari kerja, dikali bobot sales. */
    private const DAILY_CHANCE = 0.4;

    /** Bobot per sales supaya peringkat di dashboard bervariasi. */
    private const WEIGHTS = [1.3, 1.1, 1.0, 0.9, 0.8, 0.7, 0.6];

    /** Customer terakhir tiap sales berhenti order sejak sekian hari lalu (uji "perlu follow-up"). */
    private const DORMANT_DAYS = 45;

    private const NOTES = ['Kirim pagi', 'Tolong dikemas rapi', 'Pembayaran tempo 7 hari', 'Stok toko menipis'];

    private const REASONS = ['Stok tidak tersedia', 'Pembayaran sebelumnya belum lunas', 'Jumlah pesanan terlalu kecil', 'Alamat pengiriman belum jelas'];

    public function run(): void
    {
        if (Order::withTrashed()->exists()) {
            $this->command?->warn('Order sudah ada, seeder dilewati. Pakai migrate:fresh --seed untuk mengulang.');
            return;
        }

        $manager   = User::where('role', 'manager')->orderBy('id')->firstOrFail();
        $sales     = User::where('role', 'sales')->where('email', 'like', 'sales__@gmail.com')
            ->orderBy('id')->take(self::ACTIVE_SALES)->get();
        $customers = Customer::whereNotNull('assigned_sales_id')->orderBy('id')->get()->groupBy('assigned_sales_id');
        $products  = Product::where('is_active', true)->get(['id', 'name', 'price']);

        if ($sales->isEmpty() || $products->isEmpty()) {
            $this->command?->warn('Jalankan SalesSeeder, CustomerSeeder, dan ProductSeeder dulu.');
            return;
        }

        mt_srand(20261203); // data sama setiap kali dijalankan

        $cutoff = now()->subDays(self::DORMANT_DAYS);
        $start  = now()->startOfMonth()->subMonths(self::MONTHS - 1);

        for ($day = $start->copy(); $day->lte(today()); $day->addDay()) {
            if ($day->isWeekend()) {
                continue;
            }

            foreach ($sales as $i => $s) {
                if (mt_rand() / mt_getrandmax() > self::DAILY_CHANCE * (self::WEIGHTS[$i] ?? 1)) {
                    continue;
                }

                $mine = $customers->get($s->id, collect())->values();
                $pool = $day->lt($cutoff) ? $mine : $mine->slice(0, -1)->values();
                if ($pool->isEmpty()) {
                    continue;
                }

                $this->makeOrder($s, $pool[mt_rand(0, $pool->count() - 1)], $products, $manager, $this->workTime($day));
            }
        }
    }

    private function workTime(Carbon $day): Carbon
    {
        $at = $day->copy()->setTime(8, 0)->addMinutes(mt_rand(0, 540));

        return $at->gt(now()) ? now()->subMinutes(mt_rand(1, 180)) : $at;
    }

    private function makeOrder(User $sales, Customer $customer, $products, User $manager, Carbon $at): void
    {
        $order = new Order([
            'customer_id' => $customer->id,
            'sales_id'    => $sales->id,
            'status'      => 'pending',
            'notes'       => mt_rand(1, 4) === 1 ? self::NOTES[array_rand(self::NOTES)] : null,
        ]);
        $order->created_at = $order->updated_at = $at;
        $order->save();

        $picked = [];
        $n = mt_rand(1, 5);
        while (count($picked) < $n) {
            $p = $products[mt_rand(0, $products->count() - 1)];
            $picked[$p->id] = $p;
        }

        foreach ($picked as $p) {
            $order->items()->create([
                'product_id'   => $p->id,
                'product_name' => $p->name,
                'unit_price'   => $p->price,
                'quantity'     => mt_rand(1, 12),
            ]);
        }

        // Order lama hampir semua sudah diproses, order baru banyak yang masih pending.
        $recent        = abs($at->diffInDays(now())) <= 5;
        $pendingChance = $recent ? 50 : 3;
        $rejectChance  = $recent ? 10 : 15;
        $roll          = mt_rand(1, 100);

        $reviewedAt = $at->copy()->addMinutes(mt_rand(30, 2880));
        if ($reviewedAt->gt(now())) {
            $reviewedAt = now();
        }

        if ($roll <= $pendingChance) {
            return;
        }

        if ($roll <= $pendingChance + $rejectChance) {
            $this->reject($order, $manager, $reviewedAt, self::REASONS[array_rand(self::REASONS)]);
            return;
        }

        try {
            $order->accept($manager, $reviewedAt);
        } catch (InsufficientStockException) {
            $this->reject($order, $manager, $reviewedAt, 'Stok tidak mencukupi');
        }
    }

    private function reject(Order $order, User $manager, Carbon $at, string $reason): void
    {
        $order->update([
            'status'           => 'rejected',
            'reviewed_by'      => $manager->id,
            'reviewed_at'      => $at,
            'rejection_reason' => $reason,
        ]);
    }
}
