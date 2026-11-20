<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            // true = dibuat otomatis dari jadwal mingguan toko (bukan manual oleh Manager).
            $table->boolean('is_auto')->default(false)->after('reported_at');
        });

        // Jadwal yang sudah dibuat generator sebelum kolom ini ada: tandai sebagai otomatis.
        DB::table('visit_generations')->orderBy('id')->each(function ($g) {
            $awal = $g->month . '-01';
            $akhir = Carbon::parse($awal)->endOfMonth()->toDateString();
            DB::table('visits')
                ->where('customer_id', $g->customer_id)
                ->where('status', 'scheduled')
                ->whereBetween('visit_date', [$awal, $akhir])
                ->update(['is_auto' => true]);
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn('is_auto');
        });
    }
};
