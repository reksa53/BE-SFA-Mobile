<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Membuat jadwal kunjungan mingguan otomatis dari customers.visit_day
 * (1 = Senin ... 5 = Jumat) untuk toko milik satu sales (customers.assigned_sales_id).
 *
 * - Hanya tanggal hari ini dan ke depan yang dibuat (tidak ada jadwal "Terlewat"
 *   palsu untuk tanggal yang sudah lewat).
 * - Satu toko hanya diproses sekali per bulan (tabel visit_generations), jadi
 *   jadwal yang dihapus / diubah Manager tidak dibuat ulang.
 * - Jadwal yang sudah ada untuk toko dan tanggal yang sama dilewati.
 */
class VisitScheduleGenerator
{
    public function ensureMonth(int $salesId, Carbon $month): void
    {
        $month = $month->copy()->startOfMonth();
        $hariIni = now()->startOfDay();

        // Bulan yang sudah lewat seluruhnya tidak dibuatkan jadwal.
        if ($month->copy()->endOfMonth()->lt($hariIni)) {
            return;
        }

        $key = $month->format('Y-m');

        $tokoList = Customer::query()
            ->where('assigned_sales_id', $salesId)
            ->whereBetween('visit_day', [1, 5])
            ->whereNotExists(function ($q) use ($key) {
                $q->select(DB::raw(1))
                    ->from('visit_generations')
                    ->whereColumn('visit_generations.customer_id', 'customers.id')
                    ->where('visit_generations.month', $key);
            })
            ->get(['id', 'visit_day']);

        foreach ($tokoList as $toko) {
            DB::transaction(function () use ($toko, $salesId, $month, $hariIni, $key) {
                foreach ($this->tanggalDalamBulan($month, (int) $toko->visit_day) as $tgl) {
                    if ($tgl->lt($hariIni)) {
                        continue;
                    }
                    $sudahAda = Visit::where('customer_id', $toko->id)
                        ->whereDate('visit_date', $tgl->toDateString())
                        ->exists();
                    if ($sudahAda) {
                        continue;
                    }
                    // is_auto = true: jadwal buatan sistem, boleh dibuat ulang kalau
                    // sales / hari kunjungan toko diubah.
                    Visit::forceCreate([
                        'sales_id'    => $salesId,
                        'customer_id' => $toko->id,
                        'visit_date'  => $tgl->toDateString(),
                        'status'      => Visit::SCHEDULED,
                        'is_auto'     => true,
                    ]);
                }

                DB::table('visit_generations')->insert([
                    'customer_id' => $toko->id,
                    'month'       => $key,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            });
        }
    }

    /** @return Carbon[] semua tanggal di bulan itu yang jatuh pada hari tertentu. */
    private function tanggalDalamBulan(Carbon $month, int $isoHari): array
    {
        $hasil = [];
        $tgl = $month->copy()->startOfMonth();
        $akhir = $month->copy()->endOfMonth();
        while ($tgl->lte($akhir)) {
            if ($tgl->isoWeekday() === $isoHari) {
                $hasil[] = $tgl->copy();
            }
            $tgl->addDay();
        }

        return $hasil;
    }
}
