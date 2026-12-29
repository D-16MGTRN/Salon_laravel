<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Staff hours are kept in recurring_schedules, so this table is unused.
     */
    public function up(): void
    {
        Schema::dropIfExists('staff_schedules');
    }

    public function down(): void
    {
        Schema::create('staff_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
            $table->date('schedule_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->text('notes')->nullable();
            $table->enum('schedule_status', ['working', 'day_off'])->default('working');
            $table->timestamps();
            $table->index(['staff_id', 'schedule_date']);
        });
    }
};
