<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store service categories and the staff specialty each one needs. These
     * were hard-coded before, so the same values are filled in here.
     */
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('staff_role_id')->nullable()->constrained('staff_roles')->restrictOnDelete();
            $table->timestamps();
        });

        $now = now();
        foreach (['Hair Specialist', 'Nail Technician', 'Facial & Skin Care', 'Massage Therapist', 'Colorist'] as $roleName) {
            if (DB::table('staff_roles')->where('role_name', $roleName)->doesntExist()) {
                DB::table('staff_roles')->insert(['role_name' => $roleName, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        $roleIds = DB::table('staff_roles')->pluck('id', 'role_name');
        $requiredRoles = ['Hair' => 'Hair Specialist', 'Nails' => 'Nail Technician', 'Skin' => 'Facial & Skin Care', 'Makeup' => null, 'Other' => null];
        $names = DB::table('services')->distinct()->pluck('category')->merge(array_keys($requiredRoles));
        foreach ($names as $name) {
            if (DB::table('service_categories')->where('name', $name)->doesntExist()) {
                DB::table('service_categories')->insert([
                    'name' => $name,
                    'staff_role_id' => $roleIds[$requiredRoles[$name] ?? ''] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Schema::table('services', function (Blueprint $table) {
            $table->foreign('category')->references('name')->on('service_categories')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['category']);
        });
        Schema::dropIfExists('service_categories');
    }
};
