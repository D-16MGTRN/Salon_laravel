<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The new index is added first because MySQL needs one on appointment_id
     * for the foreign key.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->unique(['appointment_id', 'staff_id']);
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['appointment_id']);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->unique('appointment_id');
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['appointment_id', 'staff_id']);
        });
    }
};
