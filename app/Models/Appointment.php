<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

#[Fillable(['service_id', 'customer_id', 'staff_id', 'start_at', 'status', 'completed_at', 'staff_notified_at', 'notes', 'payment_option', 'payment_amount', 'payment_reference', 'payment_proof_path', 'payment_status'])]
class Appointment extends Model
{
    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'completed_at' => 'datetime', 'staff_notified_at' => 'datetime', 'payment_amount' => 'decimal:2'];
    }

    /**
     * Total of every service booked on this appointment. Legacy appointments
     * without pivot rows fall back to the lead service price.
     */
    public function totalAmount(): float
    {
        return (float) $this->services->sum('pivot.price_at_booking') ?: (float) $this->service->price;
    }

    /**
     * Amount still owed once the verified GCash payment is deducted.
     */
    public function balanceDue(): float
    {
        $paid = $this->payment_status === 'verified' ? (float) $this->payment_amount : 0.0;

        return max(0, round($this->totalAmount() - $paid, 2));
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'appointment_services')
            ->withPivot('staff_id', 'price_at_booking', 'staff_read_at', 'starts_after_minutes', 'duration_minutes')
            ->orderBy('appointment_services.starts_after_minutes');
    }

    /**
     * Length of a booked service, as it was when booked.
     */
    public function minutesFor(Service $service): int
    {
        return (int) ($service->pivot->duration_minutes ?? $service->duration_minutes);
    }

    /**
     * When a booked service starts and ends.
     */
    public function timeRangeFor(Service $service): string
    {
        $start = $this->start_at->copy()->addMinutes((int) $service->pivot->starts_after_minutes);

        return $start->format('g:i A').' – '.$start->copy()->addMinutes($this->minutesFor($service))->format('g:i A');
    }

    /**
     * When one staff member's first service on this booking begins.
     */
    public function startTimeFor(int $staffId): Carbon
    {
        $offset = $this->services
            ->filter(fn (Service $service): bool => ($service->pivot->staff_id ?? $this->staff_id) === $staffId)
            ->min('pivot.starts_after_minutes');

        return $this->start_at->copy()->addMinutes((int) $offset);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    /**
     * Appointments where the staff member performs at least one service.
     *
     * @param  Builder<Appointment>  $query
     */
    public function scopeForStaff(Builder $query, int $staffId): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('appointments.staff_id', $staffId)
            ->orWhereHas('services', fn (Builder $query) => $query->where('appointment_services.staff_id', $staffId)));
    }

    /**
     * Bookings the staff member was told about but has not opened yet.
     *
     * @param  Builder<Appointment>  $query
     */
    public function scopeUnreadBy(Builder $query, int $staffId): void
    {
        $query->whereNotNull('staff_notified_at')
            ->whereHas('services', fn (Builder $query) => $query
                ->whereNull('appointment_services.staff_read_at')
                ->whereRaw('coalesce(appointment_services.staff_id, appointments.staff_id) = ?', [$staffId]));
    }

    public function isUnreadBy(int $staffId): bool
    {
        return $this->services->contains(fn (Service $service): bool => ($service->pivot->staff_id ?? $this->staff_id) === $staffId
            && $service->pivot->staff_read_at === null);
    }

    /**
     * What a staff member is told about this booking.
     */
    public function staffMessageFor(int $staffId): string
    {
        return sprintf('%s for %s on %s', $this->serviceNamesFor($staffId), $this->customer->name, $this->startTimeFor($staffId)->format('M j, Y \a\t g:i A'));
    }

    /**
     * What each staff member earned, keyed by staff id. Services without an
     * assigned staff member count towards the appointment's main one.
     *
     * @return Collection<int, float>
     */
    public function amountsByStaff(): Collection
    {
        if ($this->services->isEmpty()) {
            return collect([$this->staff_id => $this->totalAmount()]);
        }

        return $this->services
            ->groupBy(fn (Service $service): int => $service->pivot->staff_id ?? $this->staff_id)
            ->map(fn (Collection $services): float => (float) $services->sum('pivot.price_at_booking'));
    }

    /**
     * Names of the services one staff member performs on this appointment.
     */
    public function serviceNamesFor(int $staffId): string
    {
        $names = $this->services
            ->filter(fn (Service $service): bool => ($service->pivot->staff_id ?? $this->staff_id) === $staffId)
            ->pluck('name');

        return $names->isEmpty() ? $this->service->name : $names->join(', ');
    }
}
