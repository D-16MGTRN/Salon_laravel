<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sales are now worked out from completed appointments. What only the
     * sales table knew is moved first: when each appointment was completed,
     * and the price of old appointments saved without their services.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dateTime('completed_at')->nullable()->after('status');
        });

        $sales = DB::table('sales')->orderBy('id')->get()->groupBy('appointment_id');
        foreach (DB::table('appointments')->where('status', 'completed')->get() as $appointment) {
            DB::table('appointments')->where('id', $appointment->id)->update([
                'completed_at' => $sales->get($appointment->id)?->first()->sold_at ?? $appointment->start_at,
            ]);
        }

        $withoutServices = DB::table('appointments')
            ->whereNotIn('id', DB::table('appointment_services')->select('appointment_id'))
            ->get();
        foreach ($withoutServices as $appointment) {
            $sale = $sales->get($appointment->id)?->first();
            DB::table('appointment_services')->insert([
                'appointment_id' => $appointment->id,
                'service_id' => $appointment->service_id,
                'staff_id' => $sale->staff_id ?? $appointment->staff_id,
                'price_at_booking' => $sale->amount ?? DB::table('services')->where('id', $appointment->service_id)->value('price'),
            ]);
        }

        Schema::drop('sales');
    }

    public function down(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 8, 2);
            $table->dateTime('sold_at');
            $table->timestamps();
            $table->unique(['appointment_id', 'staff_id']);
        });

        $rows = DB::table('appointment_services')
            ->join('appointments', 'appointments.id', '=', 'appointment_services.appointment_id')
            ->where('appointments.status', 'completed')
            ->get(['appointments.id', 'appointments.staff_id as main_staff_id', 'appointment_services.staff_id', 'price_at_booking', 'completed_at', 'start_at']);
        foreach ($rows->groupBy(fn (object $row): string => $row->id.'-'.($row->staff_id ?? $row->main_staff_id)) as $group) {
            $row = $group->first();
            $soldAt = $row->completed_at ?? $row->start_at;
            DB::table('sales')->insert([
                'appointment_id' => $row->id,
                'staff_id' => $row->staff_id ?? $row->main_staff_id,
                'amount' => $group->sum('price_at_booking'),
                'sold_at' => $soldAt,
                'created_at' => $soldAt,
                'updated_at' => $soldAt,
            ]);
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('completed_at');
        });
    }
};
