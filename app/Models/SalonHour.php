<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The salon's opening hours for one weekday. Null times mean closed.
 */
#[Fillable(['day_of_week', 'opens_at', 'closes_at'])]
class SalonHour extends Model
{
    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    protected $casts = [
        'opens_at' => 'datetime:H:i:s',
        'closes_at' => 'datetime:H:i:s',
    ];

    /**
     * When the salon opens and closes on a date, or null when it is closed.
     *
     * @return array{opens: CarbonInterface, closes: CarbonInterface}|null
     */
    public static function windowOn(CarbonInterface $date): ?array
    {
        $hours = self::firstWhere('day_of_week', strtolower($date->englishDayOfWeek));
        if ($hours?->opens_at === null || $hours->closes_at === null) {
            return null;
        }

        return [
            'opens' => $date->copy()->setTimeFrom($hours->opens_at),
            'closes' => $date->copy()->setTimeFrom($hours->closes_at),
        ];
    }

    /**
     * The week as short lines, joining days in a row with the same hours.
     *
     * @return array<int, array{days: string, hours: string}>
     */
    public static function summary(): array
    {
        $saved = self::all()->keyBy('day_of_week');
        $groups = [];
        foreach (self::DAYS as $day) {
            $entry = $saved->get($day);
            $hours = $entry?->opens_at && $entry->closes_at
                ? $entry->opens_at->format('g:i A').' – '.$entry->closes_at->format('g:i A')
                : 'Closed';
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last]['hours'] === $hours) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'hours' => $hours];
            }
        }

        $short = fn (string $day): string => ucfirst(substr($day, 0, 3));

        return array_map(fn (array $group): array => [
            'days' => match (true) {
                count($groups) === 1 => 'Daily',
                $group['from'] === $group['to'] => $short($group['from']),
                default => $short($group['from']).' – '.$short($group['to']),
            },
            'hours' => $group['hours'],
        ], $groups);
    }
}
