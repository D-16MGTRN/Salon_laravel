<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('payment_option', 10)->nullable();
            $table->decimal('payment_amount', 10, 2)->nullable();
            $table->string('payment_reference', 20)->nullable()->unique();
            $table->string('payment_status', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique(['payment_reference']);
            $table->dropColumn(['payment_option', 'payment_amount', 'payment_reference', 'payment_status']);
        });
    }
};
