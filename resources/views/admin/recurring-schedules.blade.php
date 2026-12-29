@extends('layouts.admin')

@section('title', 'Recurring Staff Schedules')
@section('topbar', 'Recurring Schedules')

@section('content')
    <x-page-heading title="Weekly Recurring Schedules" subtitle="Configure weekly working hours for each staff member. Changes apply to all future weeks."></x-page-heading>

    {{-- Weekly Schedule Grid --}}
@foreach ($staff as $member)
    <section class="content-card mb-4" id="staff-schedule-{{ $member->id }}">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-3">
                <span class="avatar avatar-lg avatar-soft">{{ strtoupper(substr($member->name, 0, 1)) }}</span>
                <div>
                    <h5 class="fw-bold mb-0">{{ $member->name }}</h5>
                    <small class="text-muted">{{ $member->email }}</small>
                </div>
            </div>
            <button class="btn btn-sm btn-outline-muted" onclick="copySchedule({{ $member->id }})" title="Copy to another staff">
                <i class="bi bi-clipboard me-1"></i> Copy Week
            </button>
        </div>

        <div class="table-responsive">
            <table class="table salon-table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 130px;">Day</th>
                        <th>Status</th>
                        <th style="width: 160px;">Start Time</th>
                        <th style="width: 160px;">End Time</th>
                        <th style="width: 160px;">Break Start</th>
                        <th style="width: 160px;">Break End</th>
                        <th>Notes</th>
                        <th class="text-end" style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $memberSchedules = $recurringSchedules->where('staff_id', $member->id)->keyBy('day_of_week');
                        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                    @endphp
                    @foreach ($days as $day)
                        @php
                            $schedule = $memberSchedules->get($day);
                        @endphp
                        <tr data-day="{{ $day }}" data-staff="{{ $member->id }}">
                            <td>
                                <span class="badge bg-light text-dark fw-medium">{{ ucfirst($day) }}</span>
                            </td>
                            <td>
                                <div class="form-check form-switch">
                                    <input class="form-check-input schedule-status-toggle" type="checkbox"
                                        role="switch"
                                        id="status-{{ $member->id }}-{{ $day }}"
                                        {{ $schedule && $schedule->schedule_status === 'working' ? 'checked' : '' }}
                                        data-staff="{{ $member->id }}"
                                        data-day="{{ $day }}"
                                        onchange="toggleDayStatus(this)">
                                </div>
                            </td>
                            <td>
                                <input type="time" class="form-control form-control-sm time-input"
                                    id="start-{{ $member->id }}-{{ $day }}"
                                    value="{{ $schedule?->starts_at ? \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('H:i') : '09:00' }}"
                                    {{ !$schedule || $schedule->schedule_status === 'day_off' ? 'disabled' : '' }}>
                            </td>
                            <td>
                                <input type="time" class="form-control form-control-sm time-input"
                                    id="end-{{ $member->id }}-{{ $day }}"
                                    value="{{ $schedule?->ends_at ? \Illuminate\Support\Carbon::parse($schedule->ends_at)->format('H:i') : '17:00' }}"
                                    {{ !$schedule || $schedule->schedule_status === 'day_off' ? 'disabled' : '' }}>
                            </td>
                            <td>
                                <input type="time" class="form-control form-control-sm time-input"
                                    id="break-start-{{ $member->id }}-{{ $day }}"
                                    value="{{ $schedule?->break_start ? \Illuminate\Support\Carbon::parse($schedule->break_start)->format('H:i') : '' }}"
                                    {{ !$schedule || $schedule->schedule_status === 'day_off' ? 'disabled' : '' }}
                                    placeholder="—">
                            </td>
                            <td>
                                <input type="time" class="form-control form-control-sm time-input"
                                    id="break-end-{{ $member->id }}-{{ $day }}"
                                    value="{{ $schedule?->break_end ? \Illuminate\Support\Carbon::parse($schedule->break_end)->format('H:i') : '' }}"
                                    {{ !$schedule || $schedule->schedule_status === 'day_off' ? 'disabled' : '' }}
                                    placeholder="—">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm"
                                    id="notes-{{ $member->id }}-{{ $day }}"
                                    value="{{ $schedule?->notes ?? '' }}"
                                    placeholder="Optional notes"
                                    {{ !$schedule || $schedule->schedule_status === 'day_off' ? 'disabled' : '' }}>
                            </td>
                            <td class="text-end">
                                @if ($schedule)
                                    <button class="btn btn-sm btn-salon" onclick="saveDaySchedule({{ $member->id }}, '{{ $day }}', {{ $schedule->id }}, this)">
                                        <i class="bi bi-check-lg me-1"></i> Save
                                    </button>
                                @else
                                    <button class="btn btn-sm btn-outline-muted" onclick="saveDaySchedule({{ $member->id }}, '{{ $day }}', null, this)">
                                        <i class="bi bi-plus-lg me-1"></i> Add
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endforeach

{{-- Exceptions Table --}}
<section class="content-card mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Schedule Exceptions</h5>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge bg-info text-dark">Exceptions override recurring schedules for specific dates</span>
            <button class="btn btn-sm btn-salon" onclick="showAddExceptionModal()">
                <i class="bi bi-plus-lg me-1"></i> Add Exception
            </button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table salon-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Staff Member</th>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Hours</th>
                    <th>Notes</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($exceptions as $exc)
                    <tr>
                        <td>
                            <div class="person-cell">
                                <span class="avatar avatar-soft">{{ strtoupper(substr($exc->staff->name, 0, 1)) }}</span>
                                <span class="fw-semibold">{{ $exc->staff->name }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="fw-semibold">{{ $exc->exception_date->format('M j, Y') }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark">{{ $exc->exception_date->format('l') }}</span>
                        </td>
                        <td>
                            @if ($exc->schedule_status === 'day_off')
                                <span class="text-muted fst-italic">Day Off</span>
                            @else
                                <span>{{ date('g:i A', strtotime($exc->starts_at)) }} – {{ date('g:i A', strtotime($exc->ends_at)) }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="text-muted small">{{ $exc->notes ?? 'Schedule exception' }}</span>
                        </td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-muted" onclick="deleteRecurringSchedule({{ $exc->id }})" title="Remove Exception"><i class="bi bi-trash text-danger"></i></button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No schedule exceptions configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- Add Exception Modal --}}
<div class="modal fade" id="addExceptionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content salon-modal">
            <form id="exceptionForm" onsubmit="event.preventDefault(); handleSaveException();">
                <input type="hidden" name="id" id="exception-id">
                <input type="hidden" name="staff_id" id="exception-staff-id">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title" id="exceptionModalLabel">Add Schedule Exception</h2>
                        <p>Set a specific date's schedule that overrides the recurring schedule.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Exception Date</label>
                            <input type="date" class="form-control" id="exception-date" name="exception_date" required min="{{ today()->format('Y-m-d') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Staff Member</label>
                            <select class="form-select" id="exception-staff" name="staff_id" required>
                                <option value="">Select staff member</option>
                                @foreach ($staff as $member)
                                    <option value="{{ $member->id }}">{{ $member->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Status</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="schedule_status" id="exc-status-working" value="working" checked>
                                <label class="form-check-label" for="exc-status-working">Working</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="schedule_status" id="exc-status-day-off" value="day_off">
                                <label class="form-check-label" for="exc-status-day-off">Day Off</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="schedule_status" id="exc-status-holiday" value="holiday">
                                <label class="form-check-label" for="exc-status-holiday">Holiday</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Start Time</label>
                            <input type="time" class="form-control" id="exc-starts-at" name="starts_at">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Time</label>
                            <input type="time" class="form-control" id="exc-ends-at" name="ends_at">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Break Start</label>
                            <input type="time" class="form-control" id="exc-break-start" name="break_start">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Break End</label>
                            <input type="time" class="form-control" id="exc-break-end" name="break_end">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" id="exc-notes" name="notes" rows="2" placeholder="e.g., Holiday, Special hours, Training"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-salon">Save Exception</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Weekly Schedule Grid Management
const RECURRING_URLS = {
    store: '{{ route('admin.recurring-schedules.store') }}',
    update: '{{ route('admin.recurring-schedules.update', 0) }}'.replace('/0', '/{id}'),
    destroy: '{{ route('admin.recurring-schedules.destroy', 0) }}'.replace('/0', '/{id}'),
    exceptionStore: '{{ route('admin.recurring-schedules.store') }}', // Reuse store with is_exception=true
};

function toggleDayStatus(toggle) {
    const staffId = toggle.dataset.staff;
    const day = toggle.dataset.day;
    const isWorking = toggle.checked;

    const fields = [
        `start-${staffId}-${day}`,
        `end-${staffId}-${day}`,
        `break-start-${staffId}-${day}`,
        `break-end-${staffId}-${day}`,
        `notes-${staffId}-${day}`
    ];

    fields.forEach(id => {
        const el = document.getElementById(id);
        el.disabled = !isWorking;
        if (!isWorking) el.value = '';
    });

    // Update status label visually - keep the input's id intact
    if (isWorking) {
        toggle.checked = true;
    } else {
        toggle.checked = false;
    }
}

function saveDaySchedule(staffId, day, scheduleId, btn) {
    btn = btn || event.target;  // fallback for backward compat
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

    const isWorking = document.getElementById(`status-${staffId}-${day}`).checked;

    const formData = {
        staff_id: staffId,
        day_of_week: day,
        schedule_status: isWorking ? 'working' : 'day_off',
        starts_at: isWorking ? document.getElementById(`start-${staffId}-${day}`).value : null,
        ends_at: isWorking ? document.getElementById(`end-${staffId}-${day}`).value : null,
        break_start: isWorking ? document.getElementById(`break-start-${staffId}-${day}`).value : null,
        break_end: isWorking ? document.getElementById(`break-end-${staffId}-${day}`).value : null,
        notes: isWorking ? document.getElementById(`notes-${staffId}-${day}`).value : null,
    };

    // Validate working hours
    if (isWorking) {
        if (!formData.starts_at || !formData.ends_at) {
            showToast('Please set start and end times', 'error');
            btn.disabled = false;
            btn.innerHTML = scheduleId ? '<i class="bi bi-check-lg me-1"></i> Save' : '<i class="bi bi-plus-lg me-1"></i> Add';
            return;
        }
        if (formData.starts_at >= formData.ends_at) {
            showToast('End time must be after start time', 'error');
            btn.disabled = false;
            btn.innerHTML = scheduleId ? '<i class="bi bi-check-lg me-1"></i> Save' : '<i class="bi bi-plus-lg me-1"></i> Add';
            return;
        }
        if (formData.break_start && formData.break_end) {
            if (formData.break_start >= formData.break_end) {
                showToast('Break end must be after break start', 'error');
                btn.disabled = false;
                btn.innerHTML = scheduleId ? '<i class="bi bi-check-lg me-1"></i> Save' : '<i class="bi bi-plus-lg me-1"></i> Add';
                return;
            }
            if (formData.break_start < formData.starts_at || formData.break_end > formData.ends_at) {
                showToast('Break must be within working hours', 'error');
                btn.disabled = false;
                btn.innerHTML = scheduleId ? '<i class="bi bi-check-lg me-1"></i> Save' : '<i class="bi bi-plus-lg me-1"></i> Add';
                return;
            }
        }
    }

    const url = scheduleId ? RECURRING_URLS.update.replace('{id}', scheduleId) : RECURRING_URLS.store;
    const method = scheduleId ? 'PUT' : 'POST';

    fetch(url, {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(formData),
    })
    .then(resp => resp.json())
    .then(result => {
        if (result.success || resp.ok) {
            showToast(scheduleId ? 'Schedule updated!' : 'Schedule added!');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(result.error || 'Failed to save schedule', 'error');
            btn.disabled = false;
            btn.innerHTML = scheduleId ? '<i class="bi bi-check-lg me-1"></i> Save' : '<i class="bi bi-plus-lg me-1"></i> Add';
        }
    })
    .catch(() => {
        showToast('Error saving schedule', 'error');
        btn.disabled = false;
        btn.innerHTML = scheduleId ? '<i class="bi bi-check-lg me-1"></i> Save' : '<i class="bi bi-plus-lg me-1"></i> Add';
    });
}

function copySchedule(staffId) {
    // TODO: Implement copy week to another staff member
    showToast('Copy week feature coming soon', 'error');
}

// Exception Modal
function showAddExceptionModal(staffId = null) {
    document.getElementById('exceptionForm').reset();
    document.getElementById('exception-id').value = '';
    document.getElementById('exception-date').value = '{{ today()->format('Y-m-d') }}';
    document.getElementById('exc-starts-at').disabled = false;
    document.getElementById('exc-ends-at').disabled = false;
    document.querySelector('#exc-status-working').checked = true;
    if (staffId) {
        document.getElementById('exception-staff').value = staffId;
    }
    const modal = new bootstrap.Modal(document.getElementById('addExceptionModal'));
    modal.show();
}

function toggleExceptionTimeFields(status) {
    const disabled = status === 'day_off';
    ['exc-starts-at', 'exc-ends-at'].forEach(id => {
        const el = document.getElementById(id);
        el.disabled = disabled;
        if (disabled) el.value = '';
    });
}

function handleSaveException() {
    const formData = {
        staff_id: document.getElementById('exception-staff').value,
        exception_date: document.getElementById('exception-date').value,
        schedule_status: document.querySelector('#exceptionForm input[name="schedule_status"]:checked').value,
        starts_at: document.getElementById('exc-starts-at').value,
        ends_at: document.getElementById('exc-ends-at').value,
        break_start: document.getElementById('exc-break-start').value,
        break_end: document.getElementById('exc-break-end').value,
        notes: document.getElementById('exc-notes').value,
        is_exception: true,
    };

    // Get day of week from date
    const date = new Date(formData.exception_date + 'T00:00:00');
    const days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
    formData.day_of_week = days[date.getDay()];

    if (!formData.staff_id || !formData.exception_date) {
        showToast('Please select staff and date', 'error');
        return;
    }

    if (formData.schedule_status === 'working') {
        if (!formData.starts_at || !formData.ends_at) {
            showToast('Please set start and end times', 'error');
            return;
        }
        if (formData.starts_at >= formData.ends_at) {
            showToast('End time must be after start time', 'error');
            return;
        }
    }

    const btn = event.target.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

    fetch(RECURRING_URLS.store, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(formData),
    })
    .then(resp => resp.json())
    .then(result => {
        if (result.success || resp.ok) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('addExceptionModal'));
            modal.hide();
            showToast('Exception added!');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(result.error || 'Failed to add exception', 'error');
            btn.disabled = false;
            btn.innerHTML = 'Save Exception';
        }
    })
    .catch(() => {
        showToast('Error adding exception', 'error');
        btn.disabled = false;
        btn.innerHTML = 'Save Exception';
    });
}

function deleteRecurringSchedule(id) {
    if (!confirm('Are you sure you want to remove this?')) return;
    fetch(RECURRING_URLS.destroy.replace('{id}', id), {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'X-Requested-With': 'XMLHttpRequest',
        },
    })
    .then(resp => resp.json())
    .then(result => {
        if (result.success || resp.ok) {
            showToast('Removed!');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(result.error || 'Failed to remove', 'error');
        }
    })
    .catch(() => showToast('Error removing', 'error'));
}

// Toast notification
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer') || (() => {
        const el = document.createElement('div');
        el.id = 'toastContainer';
        el.style.position = 'fixed';
        el.style.bottom = '20px';
        el.style.right = '20px';
        el.style.zIndex = '9999';
        document.body.appendChild(el);
        return el;
    })();
    const toastId = 'toast-' + Date.now();
    const toastHtml = `
        <div class="toast align-items-center text-bg-${type === 'success' ? 'primary' : 'danger'} border-0" role="alert" aria-live="assertive" aria-atomic="true" data-toast-id="${toastId}">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i> ${message}
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', toastHtml);
    const toastElement = document.querySelector(`[data-toast-id="${toastId}"]`);
    const bsToast = new bootstrap.Toast(toastElement);
    bsToast.show();
    toastElement.addEventListener('hidden.bs.toast', () => toastElement.remove());
}

document.addEventListener('DOMContentLoaded', () => {
    // Exception modal radio listeners
    document.querySelectorAll('#exceptionForm input[name="schedule_status"]').forEach(radio => {
        radio.addEventListener('change', (e) => toggleExceptionTimeFields(e.target.value));
    });

    // Quick add exception buttons for each staff row
    document.querySelectorAll('[id^="staff-schedule-"]').forEach(section => {
        const staffId = section.id.replace('staff-schedule-', '');
        // Could add a floating "Add Exception" button per staff member
    });
});
</script>
@endpush