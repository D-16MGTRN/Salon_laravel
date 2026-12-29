<?php

namespace App\Http\Controllers;

use App\Models\RecurringSchedule;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecurringScheduleController extends Controller
{
    public function index(): View
    {
        $staff = User::activeStaff()->orderBy('name')->get();

        $recurringSchedules = RecurringSchedule::with('staff')
            ->where('is_exception', false)
            ->orderBy('staff_id')
            ->orderBy('day_of_week')
            ->get();

        // Also get exceptions for context
        $exceptions = RecurringSchedule::with('staff')
            ->where('is_exception', true)
            ->orderBy('exception_date')
            ->get();

        return view('admin.recurring-schedules', [
            'staff' => $staff,
            'recurringSchedules' => $recurringSchedules,
            'exceptions' => $exceptions,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'staff_id' => ['required', Rule::exists('users', 'id')->where('role', 'staff')->whereNull('archived_at')],
            'day_of_week' => ['required', Rule::in(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])],
            'schedule_status' => ['required', Rule::in(['working', 'day_off', 'holiday'])],
            'starts_at' => ['required_if:schedule_status,working', 'date_format:H:i'],
            'ends_at' => ['required_if:schedule_status,working', 'date_format:H:i', 'after:starts_at'],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_end' => ['nullable', 'date_format:H:i', 'after:break_start'],
            'notes' => ['nullable', 'string'],
            'is_exception' => ['boolean'],
            'exception_date' => ['nullable', 'date'],
        ]);

        // Skip time validation for day_off
        if ($data['schedule_status'] !== 'day_off') {
            // Validate break times fall within working hours
            if ($data['break_start'] && $data['break_end']) {
                if ($data['break_start'] < $data['starts_at'] || $data['break_end'] > $data['ends_at']) {
                    return $this->respondError('break_start', 'Break times must fall within working hours.');
                }
            }

            // Prevent overlapping recurring schedules for same staff + day_of_week
            $hasOverlap = RecurringSchedule::query()
                ->where('staff_id', $data['staff_id'])
                ->where('day_of_week', $data['day_of_week'])
                ->where('is_exception', false)
                ->where('schedule_status', 'working')
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
                ->exists();

            if ($hasOverlap) {
                return $this->respondError('starts_at', 'This recurring schedule overlaps an existing schedule for that staff member on this day.');
            }
        }

        $schedule = RecurringSchedule::create($data);

        return $this->respondSuccess('Recurring schedule created.', $schedule);
    }

    public function update(Request $request, RecurringSchedule $recurringSchedule)
    {
        $data = $request->validate([
            'staff_id' => ['required', Rule::exists('users', 'id')->where('role', 'staff')->whereNull('archived_at')],
            'day_of_week' => ['required', Rule::in(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])],
            'schedule_status' => ['required', Rule::in(['working', 'day_off', 'holiday'])],
            'starts_at' => ['required_if:schedule_status,working', 'date_format:H:i'],
            'ends_at' => ['required_if:schedule_status,working', 'date_format:H:i', 'after:starts_at'],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_end' => ['nullable', 'date_format:H:i', 'after:break_start'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($data['schedule_status'] !== 'day_off') {
            if ($data['break_start'] && $data['break_end']) {
                if ($data['break_start'] < $data['starts_at'] || $data['break_end'] > $data['ends_at']) {
                    return $this->respondError('break_start', 'Break times must fall within working hours.');
                }
            }

            $hasOverlap = RecurringSchedule::query()
                ->where('staff_id', $data['staff_id'])
                ->where('day_of_week', $data['day_of_week'])
                ->where('is_exception', false)
                ->where('schedule_status', 'working')
                ->where('id', '!=', $recurringSchedule->id)
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
                ->exists();

            if ($hasOverlap) {
                return $this->respondError('starts_at', 'This recurring schedule overlaps an existing schedule for that staff member on this day.');
            }
        }

        $recurringSchedule->update($data);

        return $this->respondSuccess('Recurring schedule updated.', $recurringSchedule);
    }

    public function destroy(RecurringSchedule $recurringSchedule)
    {
        $recurringSchedule->delete();

        return $this->respondSuccess('The schedule change is removed.');
    }

    protected function respondSuccess(string $message, $data = null)
    {
        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'data' => $data]);
        }

        return back()->with('success', $message);
    }

    protected function respondError(string $field, string $message)
    {
        if (request()->expectsJson()) {
            return response()->json(['success' => false, 'error' => $message, 'errors' => [$field => $message]], 422);
        }

        return back()->withErrors([$field => $message])->withInput();
    }

    public function show(RecurringSchedule $recurringSchedule)
    {
        $recurringSchedule->load('staff');

        return response()->json([
            'success' => true,
            'schedule' => [
                'id' => $recurringSchedule->id,
                'staff_id' => $recurringSchedule->staff_id,
                'day_of_week' => $recurringSchedule->day_of_week,
                'starts_at' => $recurringSchedule->starts_at,
                'ends_at' => $recurringSchedule->ends_at,
                'break_start' => $recurringSchedule->break_start,
                'break_end' => $recurringSchedule->break_end,
                'schedule_status' => $recurringSchedule->schedule_status ?? 'working',
                'notes' => $recurringSchedule->notes,
                'staff_name' => $recurringSchedule->staff->name,
            ],
        ]);
    }

    public function toggleException(Request $request, RecurringSchedule $recurringSchedule): RedirectResponse
    {
        $request->validate([
            'exception_date' => ['required', 'date'],
        ]);

        $date = Carbon::parse($request->exception_date)->format('Y-m-d');
        $dayOfWeek = Carbon::parse($date)->format('l'); // Monday, Tuesday, etc.
        $dayOfWeekLower = strtolower($dayOfWeek);

        // Get the base recurring schedule for this staff + day_of_week
        $base = RecurringSchedule::where('staff_id', $recurringSchedule->staff_id)
            ->where('day_of_week', $dayOfWeekLower)
            ->where('is_exception', false)
            ->first();

        if (! $base) {
            return back()->withErrors(['exception_date' => 'No recurring schedule exists for this day of week.']);
        }

        // Check if an exception already exists for this date
        $existingException = RecurringSchedule::where('staff_id', $recurringSchedule->staff_id)
            ->where('is_exception', true)
            ->where('exception_date', $date)
            ->first();

        if ($existingException) {
            $existingException->delete();

            return back()->with('success', 'Schedule exception removed.');
        }

        // Create exception (copy base settings but override date)
        RecurringSchedule::create([
            'staff_id' => $recurringSchedule->staff_id,
            'day_of_week' => $dayOfWeekLower,
            'starts_at' => $base->starts_at,
            'ends_at' => $base->ends_at,
            'break_start' => $base->break_start,
            'break_end' => $base->break_end,
            'schedule_status' => 'day_off', // default exception: day off
            'notes' => $request->input('notes', 'Schedule exception'),
            'is_exception' => true,
            'exception_date' => $date,
        ]);

        return back()->with('success', 'Schedule exception added.');
    }

    public function getWeekView(Request $request)
    {
        $weekStart = $request->input('start', today()->startOfWeek()->timestamp);

        $weekStartDate = Carbon::createFromTimestamp($weekStart);
        $weekEnd = $weekStartDate->copy()->addWeek()->subDay();

        // Get recurring schedules for this week (weekdays mapped)
        $recurringSchedules = RecurringSchedule::with('staff')
            ->where('is_exception', false)
            ->orderBy('staff_id')
            ->orderBy('day_of_week')
            ->get();

        // Get exceptions for the week
        $exceptions = RecurringSchedule::with('staff')
            ->where('is_exception', true)
            ->whereBetween('exception_date', [$weekStartDate, $weekEnd])
            ->get();

        $staff = User::activeStaff()->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'week_start' => $weekStartDate->format('Y-m-d'),
            'week_end' => $weekEnd->format('Y-m-d'),
            'staff' => $staff->toArray(),
            'recurring_schedules' => $recurringSchedules->toArray(),
            'exceptions' => $exceptions->toArray(),
        ]);
    }
}
