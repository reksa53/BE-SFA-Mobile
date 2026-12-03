<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')->update(['unit' => 'box']); // termasuk yang soft delete

        Schema::table('products', function (Blueprint $table) {
            $table->string('unit', 20)->default('box')->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('unit', 20)->default('pcs')->change();
        });
    }
};