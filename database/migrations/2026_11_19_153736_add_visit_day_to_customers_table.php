<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Lepas FK dulu supaya kolomnya aman diubah.
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['assigned_sales_id']);
        });

        // 2) Sales boleh kosong (toko belum ditugaskan) + hari kunjungan tetap.
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedBigInteger('assigned_sales_id')->nullable()->change();
            // 1 = Senin ... 5 = Jumat; null = tidak ada jadwal tetap
            $table->unsignedTinyInteger('visit_day')->nullable()->after('assigned_sales_id');
        });

        // 3) Pasang lagi FK-nya.
        Schema::table('customers', function (Blueprint $table) {
            $table->foreign('assigned_sales_id')
                ->references('id')->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['assigned_sales_id']);
            $table->dropColumn('visit_day');
        });

        // Gagal kalau sudah ada customer tanpa sales: isi dulu sebelum rollback.
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedBigInteger('assigned_sales_id')->nullable(false)->change();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreign('assigned_sales_id')
                ->references('id')->on('users')
                ->restrictOnDelete();
        });
    }
};
