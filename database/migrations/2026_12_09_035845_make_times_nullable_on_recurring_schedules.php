<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('recurring_schedules', function (Blueprint $table) {
            $table->time('starts_at')->nullable()->change();
            $table->time('ends_at')->nullable()->change();
            $table->time('break_start')->nullable()->change();
            $table->time('break_end')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recurring_schedules', function (Blueprint $table) {
            $table->time('starts_at')->default('09:00')->nullable(false)->change();
            $table->time('ends_at')->default('17:00')->nullable(false)->change();
            $table->time('break_start')->nullable()->change();
            $table->time('break_end')->nullable()->change();
        });
    }
};
