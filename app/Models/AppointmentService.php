<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['appointment_id', 'service_id', 'staff_id', 'price_at_booking'])]
class AppointmentService extends Model
{
    /** @use HasFactory<AppointmentServiceFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * Services on completed appointments, for everyone or one staff member.
     * Services without assigned staff count towards the appointment's main one.
     *
     * @param  Builder<AppointmentService>  $query
     */
    public function scopeCompleted(Builder $query, ?int $staffId = null): void
    {
        $query->join('appointments', 'appointments.id', '=', 'appointment_services.appointment_id')
            ->where('appointments.status', 'completed')
            ->when($staffId !== null, fn (Builder $query) => $query->whereRaw('coalesce(appointment_services.staff_id, appointments.staff_id) = ?', [$staffId]));
    }

    /**
     * Services one staff member performs, without joining appointments so the
     * rows can be updated.
     *
     * @param  Builder<AppointmentService>  $query
     */
    public function scopePerformedBy(Builder $query, int $staffId): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('staff_id', $staffId)
            ->orWhere(fn (Builder $query) => $query->whereNull('staff_id')->whereRelation('appointment', 'staff_id', $staffId)));
    }

    /**
     * One sale per staff member for each completed appointment, newest first.
     * Each row has appointment_id, staff_id, amount and sold_at.
     *
     * @param  Builder<AppointmentService>  $query
     */
    public function scopeSales(Builder $query, ?int $staffId = null): void
    {
        $query->completed($staffId)
            ->selectRaw('appointment_services.appointment_id, coalesce(appointment_services.staff_id, appointments.staff_id) as staff_id, sum(appointment_services.price_at_booking) as amount, coalesce(appointments.completed_at, appointments.start_at) as sold_at')
            ->groupByRaw('appointment_services.appointment_id, coalesce(appointment_services.staff_id, appointments.staff_id), coalesce(appointments.completed_at, appointments.start_at)')
            ->orderByRaw('coalesce(appointments.completed_at, appointments.start_at) desc')
            ->orderByDesc('appointment_services.appointment_id')
            ->withCasts(['staff_id' => 'integer', 'amount' => 'decimal:2', 'sold_at' => 'datetime']);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
