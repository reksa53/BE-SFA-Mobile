<?php

namespace App\Observers;

use App\Models\Customer;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

/**
 * Kalau sales penanggung jawab atau hari kunjungan toko diubah, jadwal otomatis
 * yang belum dikerjakan (hari ini dan ke depan) dihapus dan dibuat ulang saat
 * Visit dibuka lagi, mengikuti sales dan hari yang baru.
 * Jadwal yang sudah dilaporkan, yang lewat tanggalnya, dan yang dibuat manual
 * oleh Manager tidak disentuh.
 */
class CustomerObserver
{
    public function updated(Customer $customer): void
    {
        if (! $customer->wasChanged(['assigned_sales_id', 'visit_day'])) {
            return;
        }

        DB::transaction(function () use ($customer) {
            Visit::where('customer_id', $customer->id)
                ->where('is_auto', true)
                ->where('status', Visit::SCHEDULED)
                ->whereDate('visit_date', '>=', now()->toDateString())
                ->delete();

            DB::table('visit_generations')
                ->where('customer_id', $customer->id)
                ->where('month', '>=', now()->format('Y-m'))
                ->delete();
        });
    }
}
