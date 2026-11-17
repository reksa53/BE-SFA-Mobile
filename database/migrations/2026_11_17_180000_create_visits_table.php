<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->date('visit_date');
            // scheduled = dijadwalkan Manager, visited / not_visited = dilaporkan Sales
            $table->string('status', 20)->default('scheduled');
            $table->text('note')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->timestamps();

            $table->index(['sales_id', 'visit_date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
