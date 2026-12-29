<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\RecurringSchedule;
use App\Models\SalonHour;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $weekStart = $this->weekStart($request);
        $staff = User::activeStaff()->with('recurringSchedules')->orderBy('name')->get();

        return view('admin.schedules', [
            'staff' => $staff,
            'days' => SalonHour::DAYS,
            'salonHours' => SalonHour::all()->keyBy('day_of_week'),
            'weekStart' => $weekStart,
            'weeks' => $staff->mapWithKeys(fn (User $member): array => [$member->id => $this->weekFor($member->recurringSchedules, $weekStart)]),
            'specialDays' => RecurringSchedule::with('staff')
                ->where('is_exception', true)
                ->whereIn('staff_id', $staff->modelKeys())
                ->whereDate('exception_date', '>=', today())
                ->orderBy('exception_date')
                ->get(),
        ]);
    }

    /**
     * Replace a staff member's weekly hours. Every day is stored, so a day off
     * is saved as one instead of being left blank.
     */
    public function updateWeek(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'staff', 404);

        $rules = ['days' => ['required', 'array']];
        $names = [];
        foreach (SalonHour::DAYS as $day) {
            $rules["days.{$day}.starts_at"] = ["required_with:days.{$day}.working", 'nullable', 'date_format:H:i'];
            $rules["days.{$day}.ends_at"] = ["required_with:days.{$day}.working", 'nullable', 'date_format:H:i', "after:days.{$day}.starts_at"];
            $rules["days.{$day}.break_start"] = ['nullable', "required_with:days.{$day}.break_end", 'date_format:H:i', "after:days.{$day}.starts_at"];
            $rules["days.{$day}.break_end"] = ['nullable', "required_with:days.{$day}.break_start", 'date_format:H:i', "after:days.{$day}.break_start", "before:days.{$day}.ends_at"];
            foreach (['starts_at' => 'start time', 'ends_at' => 'end time', 'break_start' => 'break start', 'break_end' => 'break end'] as $field => $label) {
                $names["days.{$day}.{$field}"] = ucfirst($day).' '.$label;
            }
        }
        $data = $request->validate($rules, [
            'required_with' => 'Please enter the :attribute.',
            'after' => 'The :attribute is too early.',
            'before' => 'The :attribute must be before the shift ends.',
        ], $names);

        DB::transaction(function () use ($user, $data, $request): void {
            $user->recurringSchedules()->where('is_exception', false)->delete();
            foreach (SalonHour::DAYS as $day) {
                $working = $request->boolean("days.{$day}.working");
                $hours = $data['days'][$day] ?? [];
                $user->recurringSchedules()->create([
                    'day_of_week' => $day,
                    'schedule_status' => $working ? 'working' : 'day_off',
                    'starts_at' => $working ? $hours['starts_at'] : null,
                    'ends_at' => $working ? $hours['ends_at'] : null,
                    'break_start' => $working ? ($hours['break_start'] ?? null) : null,
                    'break_end' => $working ? ($hours['break_end'] ?? null) : null,
                    'is_exception' => false,
                ]);
            }
        });

        return back()->with('success', "{$user->name}'s weekly hours are saved.");
    }

    /**
     * Give a staff member a day off, holiday or different hours on one or more
     * dates. Saving a date again replaces what was there.
     */
    public function storeSpecialDay(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', Rule::exists('users', 'id')->where('role', 'staff')->whereNull('archived_at')],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date', 'before:'.Carbon::parse($request->date('date') ?? today())->addDays(60)->toDateString()],
            'schedule_status' => ['required', Rule::in(['working', 'day_off', 'holiday'])],
            'starts_at' => ['exclude_unless:schedule_status,working', 'required', 'date_format:H:i'],
            'ends_at' => ['exclude_unless:schedule_status,working', 'required', 'date_format:H:i', 'after:starts_at'],
        ], ['date_to.before' => 'Please choose 60 days or fewer at a time.'], ['date_to' => 'last day', 'date' => 'date', 'staff_id' => 'staff member']);

        $from = Carbon::parse($data['date'])->startOfDay();
        $to = Carbon::parse($data['date_to'] ?? $data['date'])->startOfDay();

        DB::transaction(function () use ($data, $from, $to): void {
            RecurringSchedule::where('staff_id', $data['staff_id'])
                ->where('is_exception', true)
                ->whereDate('exception_date', '>=', $from->toDateString())
                ->whereDate('exception_date', '<=', $to->toDateString())
                ->delete();
            for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
                RecurringSchedule::create([
                    'staff_id' => $data['staff_id'],
                    'day_of_week' => strtolower($date->englishDayOfWeek),
                    'schedule_status' => $data['schedule_status'],
                    'starts_at' => $data['starts_at'] ?? null,
                    'ends_at' => $data['ends_at'] ?? null,
                    'is_exception' => true,
                    'exception_date' => $date->toDateString(),
                ]);
            }
        });

        $bookings = Appointment::forStaff((int) $data['staff_id'])
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereBetween('start_at', [$from, $to->copy()->endOfDay()])
            ->count();
        $response = back()->with('success', 'The schedule change is saved.');

        return $bookings > 0
            ? $response->with('error', "This staff member already has {$bookings} booking(s) on the changed dates. Please check them on the Appointments page.")
            : $response;
    }

    private function weekStart(Request $request): Carbon
    {
        $request->validate(['week' => ['nullable', 'date']]);

        return Carbon::parse($request->query('week') ?? today())->startOfWeek();
    }

    /**
     * What a staff member does on each day of the week.
     *
     * @param  Collection<int, RecurringSchedule>  $entries
     * @return array<int, array{date: Carbon, status: string, is_special: bool, shifts: Collection<int, RecurringSchedule>}>
     */
    private function weekFor(Collection $entries, Carbon $weekStart): array
    {
        return array_map(function (int $offset) use ($entries, $weekStart): array {
            $date = $weekStart->copy()->addDays($offset);
            $today = RecurringSchedule::effectiveOn($entries, $date);

            return [
                'date' => $date,
                'status' => match (true) {
                    $today === null => 'unset',
                    $today->isEmpty() => 'day_off',
                    default => $today->firstWhere('schedule_status', '!=', 'working')?->schedule_status ?? 'working',
                },
                'is_special' => (bool) $today?->first()?->is_exception,
                'shifts' => $today ?? collect(),
            ];
        }, range(0, 6));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', Rule::exists('users', 'id')->where('role', 'staff')->whereNull('archived_at')],
            'period_start' => ['required', 'date', 'after_or_equal:today'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'days_selected' => ['required', 'array', 'min:1'],
            'days_selected.*' => ['integer', 'between:1,7'], // 1=Mon ... 7=Sun
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'schedule_status' => ['required', Rule::in(['working', 'day_off'])],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_end' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['starts_at'] .= ':00';
        $data['ends_at'] .= ':00';
        if (! empty($data['break_start'])) {
            $data['break_start'] .= ':00';
        }
        if (! empty($data['break_end'])) {
            $data['break_end'] .= ':00';
        }

        $dayMap = [1 => 'monday', 2 => 'tuesday', 3 => 'wednesday', 4 => 'thursday', 5 => 'friday', 6 => 'saturday', 7 => 'sunday'];
        $createdCount = 0;

        foreach ($data['days_selected'] as $dayNum) {
            $dayOfWeek = $dayMap[$dayNum];

            // Check for overlap with existing recurring schedules
            if ($data['schedule_status'] !== 'day_off') {
                $hasOverlap = RecurringSchedule::query()
                    ->where('staff_id', $data['staff_id'])
                    ->where('day_of_week', $dayOfWeek)
                    ->where('is_exception', false)
                    ->where('schedule_status', 'working')
                    ->where('starts_at', '<', $data['ends_at'])
                    ->where('ends_at', '>', $data['starts_at'])
                    ->exists();

                if ($hasOverlap) {
                    return back()
                        ->withErrors(['starts_at' => "This schedule overlaps an existing recurring schedule for {$dayOfWeek}."])
                        ->withInput();
                }
            }

            RecurringSchedule::create([
                'staff_id' => $data['staff_id'],
                'day_of_week' => $dayOfWeek,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'break_start' => $data['break_start'] ?? null,
                'break_end' => $data['break_end'] ?? null,
                'schedule_status' => $data['schedule_status'],
                'notes' => $data['notes'] ?? null,
                'is_exception' => false,
            ]);
            $createdCount++;
        }

        return back()->with('success', "Created {$createdCount} recurring schedule(s).");
    }

    public function staffIndex(Request $request): View
    {
        $weekStart = $this->weekStart($request);

        return view('staff.schedule', [
            'weekStart' => $weekStart,
            'week' => $this->weekFor($request->user()->recurringSchedules, $weekStart),
        ]);
    }
}
