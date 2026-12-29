@extends('layouts.admin')

@section('title', 'Staff schedules')
@section('topbar', 'Staff schedules')
@section('content')
<div class="schedule-page">
    <x-page-heading title="Staff schedules" subtitle="Set when each staff member works. Customers can only book them during these hours.">
        <button type="button" class="btn btn-salon" data-special-day><i class="bi bi-calendar-plus"></i> Add day off or special hours</button>
    </x-page-heading>

    <section class="content-card">
        <div class="schedule-toolbar">
            <x-week-nav :week-start="$weekStart" route="admin.schedules" />
            <div class="schedule-legend" aria-label="Colour guide">
                <span class="is-working">Working</span><span class="is-day_off">Day off or holiday</span><span class="is-unset">Not set yet</span>
            </div>
        </div>
        @if ($staff->isEmpty())
            <x-empty-state icon="bi-people" title="No staff yet" message="Add a staff member first, then set their working hours here." />
        @else
            <p class="schedule-tip"><i class="bi bi-info-circle"></i> Click a day to change only that date. Use <strong>Edit weekly hours</strong> for the hours that repeat every week.</p>
            <div class="table-responsive">
                <table class="week-table">
                    <thead>
                        <tr>
                            <th scope="col">Staff</th>
                            @foreach ($weeks->first() as $day)
                                <th scope="col" @class(['is-today' => $day['date']->isToday()])>{{ $day['date']->format('D') }}<span>{{ $day['date']->format('M j') }}</span></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            <tr id="staff-schedule-{{ $member->id }}">
                                <th scope="row">
                                    <strong>{{ $member->name }}</strong>
                                    <button type="button" class="btn btn-outline-salon" data-bs-toggle="modal" data-bs-target="#weeklyModal-{{ $member->id }}"><i class="bi bi-pencil"></i> Edit weekly hours</button>
                                </th>
                                @foreach ($weeks[$member->id] as $day)
                                    <td>
                                        <button type="button" class="shift-chip is-{{ $day['status'] }}" data-special-day data-staff="{{ $member->id }}" data-date="{{ $day['date']->toDateString() }}"
                                            title="Change {{ $member->name }} on {{ $day['date']->format('l, M j') }}" @disabled($day['date']->lt(today()))><x-schedule-hours :day="$day" /></button>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="content-card section-gap">
        <div class="section-heading"><div><h2>Upcoming days off and special hours</h2><p>These replace the weekly hours on that date only.</p></div></div>
        @forelse ($specialDays as $special)
            <div class="special-row">
                <div><strong>{{ $special->exception_date->format('D, M j, Y') }}</strong><span>{{ $special->staff->name }}</span></div>
                <span>{{ match ($special->schedule_status) { 'holiday' => 'Holiday', 'day_off' => 'Day off', default => $special->starts_at?->format('g:i A').' – '.$special->ends_at?->format('g:i A') } }}</span>
                <form method="POST" action="{{ route('admin.recurring-schedules.destroy', $special) }}" data-confirm="Remove this entry for {{ $special->staff->name }}? Their weekly hours will apply again.">@csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-muted" aria-label="Remove {{ $special->staff->name }} on {{ $special->exception_date->format('M j') }}"><i class="bi bi-trash"></i> Remove</button>
                </form>
            </div>
        @empty
            <p class="schedule-tip mb-0">None coming up. Everyone follows their weekly hours.</p>
        @endforelse
    </section>

    @foreach ($staff as $member)
        @php
            $isRetry = old('form') === 'weekly-'.$member->id;
            $weekly = $member->recurringSchedules->where('is_exception', false)->keyBy('day_of_week');
        @endphp
        <div class="modal fade" id="weeklyModal-{{ $member->id }}" tabindex="-1" aria-labelledby="weeklyTitle-{{ $member->id }}" aria-hidden="true" @if ($isRetry) data-open-on-load @endif>
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form class="modal-content salon-modal" method="POST" action="{{ route('admin.schedules.weekly', $member) }}" data-weekly-form>@csrf @method('PUT')
                    <input type="hidden" name="form" value="weekly-{{ $member->id }}">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title" id="weeklyTitle-{{ $member->id }}">{{ $member->name }}'s weekly hours</h2>
                            <p>Switch on the days they work, then set the hours. This repeats every week.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if ($isRetry && $errors->any())
                            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                        @endif
                        @foreach ($days as $day)
                            @php
                                $entry = $weekly->get($day);
                                $working = $isRetry ? (bool) old("days.$day.working") : (($weekly->isEmpty() && $salonHours->get($day)?->opens_at) || $entry?->schedule_status === 'working');
                                $value = fn (string $field, string $default = ''): string => $isRetry ? (string) old("days.$day.$field") : ($entry?->{$field}?->format('H:i') ?? ($entry?->schedule_status === 'working' ? '' : $default));
                            @endphp
                            <div class="day-row" data-day-row>
                                <label class="day-switch"><input type="checkbox" name="days[{{ $day }}][working]" value="1" @checked($working)><strong>{{ ucfirst($day) }}</strong><span class="day-off-text">Day off</span></label>
                                <div class="day-hours">
                                    <fieldset><legend>Works</legend>
                                        <input type="time" class="form-control" name="days[{{ $day }}][starts_at]" data-field="starts_at" value="{{ $value('starts_at', $salonHours->get($day)?->opens_at?->format('H:i') ?? '09:00') }}" aria-label="{{ ucfirst($day) }} start time">
                                        <span>to</span>
                                        <input type="time" class="form-control" name="days[{{ $day }}][ends_at]" data-field="ends_at" value="{{ $value('ends_at', $salonHours->get($day)?->closes_at?->format('H:i') ?? '18:00') }}" aria-label="{{ ucfirst($day) }} end time">
                                    </fieldset>
                                    <fieldset><legend>Break (optional)</legend>
                                        <input type="time" class="form-control" name="days[{{ $day }}][break_start]" data-field="break_start" value="{{ $value('break_start') }}" aria-label="{{ ucfirst($day) }} break start">
                                        <span>to</span>
                                        <input type="time" class="form-control" name="days[{{ $day }}][break_end]" data-field="break_end" value="{{ $value('break_end') }}" aria-label="{{ ucfirst($day) }} break end">
                                    </fieldset>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-salon me-auto" data-copy-hours><i class="bi bi-copy"></i> Use the first day's hours for all working days</button>
                        <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-salon">Save weekly hours</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    @php $isSpecialRetry = old('form') === 'special'; @endphp
    <div class="modal fade" id="specialDayModal" tabindex="-1" aria-labelledby="specialDayTitle" aria-hidden="true" @if ($isSpecialRetry) data-open-on-load @endif>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content salon-modal" method="POST" action="{{ route('admin.schedules.special') }}" id="specialDayForm">@csrf
                <input type="hidden" name="form" value="special">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title" id="specialDayTitle">Day off or special hours</h2>
                        <p>This changes only the dates you choose.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if ($isSpecialRetry && $errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif
                    <label class="form-label" for="special-staff">Staff member</label>
                    <select class="form-select" id="special-staff" name="staff_id" required>
                        <option value="">Choose a staff member</option>
                        @foreach ($staff as $member)
                            <option value="{{ $member->id }}" @selected((int) old('staff_id') === $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                    <div class="special-dates">
                        <div><label class="form-label" for="special-date">Date</label><input type="date" class="form-control" id="special-date" name="date" min="{{ today()->toDateString() }}" value="{{ old('date') }}" required></div>
                        <div><label class="form-label" for="special-date-to">Last day (if several)</label><input type="date" class="form-control" id="special-date-to" name="date_to" min="{{ today()->toDateString() }}" value="{{ old('date_to') }}"></div>
                    </div>
                    <fieldset class="special-types">
                        <legend class="form-label">What happens on this date?</legend>
                        @foreach (['day_off' => 'Day off', 'holiday' => 'Holiday', 'working' => 'Different hours'] as $status => $label)
                            <label><input type="radio" name="schedule_status" value="{{ $status }}" @checked(old('schedule_status', 'day_off') === $status)> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    <div class="special-dates" id="special-hours">
                        <div><label class="form-label" for="special-start">Start time</label><input type="time" class="form-control" id="special-start" name="starts_at" value="{{ old('starts_at', '09:00') }}" required></div>
                        <div><label class="form-label" for="special-end">End time</label><input type="time" class="form-control" id="special-end" name="ends_at" value="{{ old('ends_at', '18:00') }}" required></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-salon">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-weekly-form]').forEach(function (form) {
            var rows = Array.prototype.slice.call(form.querySelectorAll('[data-day-row]'));

            function syncRow(row) {
                var working = row.querySelector('input[type="checkbox"]').checked;
                row.classList.toggle('is-off', !working);
                row.querySelectorAll('[data-field]').forEach(function (input) {
                    input.disabled = !working;
                    input.required = working && ['starts_at', 'ends_at'].indexOf(input.dataset.field) !== -1;
                });
            }

            rows.forEach(function (row) {
                row.querySelector('input[type="checkbox"]').addEventListener('change', function () { syncRow(row); });
                syncRow(row);
            });
            form.querySelector('[data-copy-hours]').addEventListener('click', function () {
                var working = rows.filter(function (row) { return !row.classList.contains('is-off'); });
                working.slice(1).forEach(function (row) {
                    row.querySelectorAll('[data-field]').forEach(function (input) {
                        input.value = working[0].querySelector('[data-field="' + input.dataset.field + '"]').value;
                    });
                });
            });
        });

        var specialModal = document.getElementById('specialDayModal');
        var specialForm = document.getElementById('specialDayForm');

        function syncSpecialHours() {
            var custom = specialForm.querySelector('input[name="schedule_status"]:checked').value === 'working';
            var hours = document.getElementById('special-hours');
            hours.hidden = !custom;
            hours.querySelectorAll('input').forEach(function (input) { input.disabled = !custom; });
        }

        specialForm.addEventListener('change', syncSpecialHours);
        syncSpecialHours();
        document.querySelectorAll('[data-special-day]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('special-staff').value = button.dataset.staff || '';
                document.getElementById('special-date').value = button.dataset.date || '';
                document.getElementById('special-date-to').value = '';
                bootstrap.Modal.getOrCreateInstance(specialModal).show();
            });
        });

        var reopen = document.querySelector('[data-open-on-load]');
        if (reopen) { bootstrap.Modal.getOrCreateInstance(reopen).show(); }
    });
</script>
@endpush
