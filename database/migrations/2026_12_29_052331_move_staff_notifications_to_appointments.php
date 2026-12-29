<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Staff notifications are now worked out from bookings: the booking keeps
     * when its staff were last told, and each booked service keeps when its
     * staff member read it.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dateTime('staff_notified_at')->nullable()->after('completed_at');
        });
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->dateTime('staff_read_at')->nullable();
        });

        // Oldest first, so the newest notification for a booking wins
        foreach (DB::table('notifications')->orderBy('created_at')->get() as $notification) {
            $appointmentId = json_decode($notification->data, true)['appointment_id'] ?? null;
            DB::table('appointments')->where('id', $appointmentId)->update(['staff_notified_at' => $notification->created_at]);
            DB::table('appointment_services')
                ->where('appointment_id', $appointmentId)
                ->where('staff_id', $notification->notifiable_id)
                ->update(['staff_read_at' => $notification->read_at]);
        }

        Schema::drop('notifications');
    }

    /**
     * Brings the table back empty; past notifications are not rebuilt.
     */
    public function down(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->dropColumn('staff_read_at');
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('staff_notified_at');
        });
    }
};
