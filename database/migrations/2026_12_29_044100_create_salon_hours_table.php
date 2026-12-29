<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store the salon's opening hours, one row per weekday. Null times mean
     * closed. Starts with the hours booking used before: daily, 9 AM to 6 PM.
     */
    public function up(): void
    {
        Schema::create('salon_hours', function (Blueprint $table) {
            $table->id();
            $table->string('day_of_week', 10)->unique();
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day) {
            DB::table('salon_hours')->insert(['day_of_week' => $day, 'opens_at' => '09:00:00', 'closes_at' => '18:00:00', 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('salon_hours');
    }
};
