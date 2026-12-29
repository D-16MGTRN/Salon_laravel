<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing bookings keep 0, so their services still start together as booked
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->unsignedSmallInteger('starts_after_minutes')->default(0);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->dropColumn(['starts_after_minutes', 'duration_minutes']);
        });
    }
};
