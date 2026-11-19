<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Penanda: jadwal mingguan satu toko untuk satu bulan sudah dibuat.
    // Supaya jadwal yang dihapus Manager (mis. toko libur) tidak dibuat ulang.
    public function up(): void
    {
        Schema::create('visit_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->char('month', 7); // format Y-m, mis. 2026-11
            $table->timestamps();

            $table->unique(['customer_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_generations');
    }
};
