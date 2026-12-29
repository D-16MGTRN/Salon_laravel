<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class RecurringSchedule extends Model
{
    protected $fillable = [
        'staff_id',
        'day_of_week',
        'starts_at',
        'ends_at',
        'break_start',
        'break_end',
        'schedule_status',
        'notes',
        'is_exception',
        'exception_date',
    ];

    protected $casts = [
        'is_exception' => 'boolean',
        'exception_date' => 'date',
        'starts_at' => 'datetime:H:i:s',
        'ends_at' => 'datetime:H:i:s',
        'break_start' => 'datetime:H:i:s',
        'break_end' => 'datetime:H:i:s',
    ];

    /**
     * The entries that apply to one staff member on a date. A special day
     * replaces the weekly hours. An empty result means they are off; null
     * means no weekly hours are set, so they follow the salon hours.
     *
     * @param  Collection<int, RecurringSchedule>  $staffEntries
     * @return Collection<int, RecurringSchedule>|null
     */
    public static function effectiveOn(Collection $staffEntries, CarbonInterface $date): ?Collection
    {
        $special = $staffEntries->filter(fn (self $entry): bool => $entry->is_exception && $entry->exception_date?->isSameDay($date));
        if ($special->isNotEmpty()) {
            return $special->values();
        }

        $weekly = $staffEntries->where('is_exception', false);
        $entries = $weekly->where('day_of_week', strtolower($date->englishDayOfWeek))->sortBy('starts_at')->values();
        if ($entries->isEmpty() && ! $weekly->contains('schedule_status', 'working')) {
            return null;
        }

        return $entries;
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
