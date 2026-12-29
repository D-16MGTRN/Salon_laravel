<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 8, 2);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        // Prices could not be edited before, so today's price has applied since each service was added
        DB::table('service_prices')->insertUsing(
            ['service_id', 'price', 'created_at'],
            DB::table('services')->select('id', 'price', 'created_at'),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('service_prices');
    }
};
