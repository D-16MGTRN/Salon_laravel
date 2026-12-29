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
        Schema::create('recurring_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('users')->onDelete('cascade');
            $table->enum('day_of_week', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']);
            $table->time('starts_at');
            $table->time('ends_at');
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->enum('schedule_status', ['working', 'day_off'])->default('working');
            $table->text('notes')->nullable();
            $table->boolean('is_exception')->default(false);
            $table->date('exception_date')->nullable();
            $table->timestamps();

            $table->index(['staff_id', 'day_of_week']);
            $table->index(['staff_id', 'is_exception', 'exception_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recurring_schedules');
    }
};
