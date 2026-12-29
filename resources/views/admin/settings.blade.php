@extends('layouts.admin')

@section('title', 'Salon settings')
@section('topbar', 'Salon settings')
@section('content')
<div class="schedule-page settings-page">
    <x-page-heading title="Salon settings" subtitle="Opening hours, service categories and staff specialties." />
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="content-card">
        <div class="section-heading"><div><h2>Salon hours</h2><p>Customers can only book while the salon is open. Bookings already made are not changed.</p></div></div>
        @php $isRetry = old('form') === 'hours'; @endphp
        <form method="POST" action="{{ route('admin.settings.hours') }}">@csrf @method('PUT')
            <input type="hidden" name="form" value="hours">
            @foreach ($days as $day)
                @php
                    $entry = $hours->get($day);
                    $open = $isRetry ? (bool) old("days.$day.open") : $entry?->opens_at !== null;
                @endphp
                <div class="day-row" data-day-row>
                    <label class="day-switch"><input type="checkbox" name="days[{{ $day }}][open]" value="1" @checked($open)><strong>{{ ucfirst($day) }}</strong><span class="day-off-text">Closed</span></label>
                    <div class="day-hours">
                        <fieldset><legend class="visually-hidden">{{ ucfirst($day) }} hours</legend>
                            <input type="time" class="form-control" name="days[{{ $day }}][opens_at]" value="{{ $isRetry ? old("days.$day.opens_at", '09:00') : ($entry?->opens_at?->format('H:i') ?? '09:00') }}" aria-label="{{ ucfirst($day) }} opening time" required>
                            <span>to</span>
                            <input type="time" class="form-control" name="days[{{ $day }}][closes_at]" value="{{ $isRetry ? old("days.$day.closes_at", '18:00') : ($entry?->closes_at?->format('H:i') ?? '18:00') }}" aria-label="{{ ucfirst($day) }} closing time" required>
                        </fieldset>
                    </div>
                </div>
            @endforeach
            <button type="submit" class="btn btn-salon mt-3">Save salon hours</button>
        </form>
    </section>

    <section class="content-card section-gap">
        <div class="section-heading"><div><h2>Service categories</h2><p>Choose which specialty staff need for each category.</p></div></div>
        @foreach ($categories as $category)
            <div class="setting-row">
                <div><strong>{{ $category->name }}</strong><small>{{ $category->services_count }} {{ Str::plural('service', $category->services_count) }}</small></div>
                <form method="POST" action="{{ route('admin.settings.categories.update', $category) }}">@csrf @method('PUT')
                    <select class="form-select" name="staff_role_id" aria-label="Specialty needed for {{ $category->name }}">
                        <option value="">Any staff member</option>
                        @foreach ($specialties as $specialty)
                            <option value="{{ $specialty->id }}" @selected($category->staff_role_id === $specialty->id)>{{ $specialty->role_name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-outline-salon">Save</button>
                </form>
                <form method="POST" action="{{ route('admin.settings.categories.destroy', $category) }}" data-confirm="Remove the {{ $category->name }} category?">@csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-muted" aria-label="Remove {{ $category->name }}" @disabled($category->services_count > 0) title="{{ $category->services_count > 0 ? 'Still has services' : 'Remove' }}"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        @endforeach
        <form class="setting-add" method="POST" action="{{ route('admin.settings.categories.store') }}">@csrf
            <input class="form-control" name="name" value="{{ old('name') }}" maxlength="80" placeholder="New category name" aria-label="New category name" required>
            <select class="form-select" name="staff_role_id" aria-label="Specialty needed for the new category">
                <option value="">Any staff member</option>
                @foreach ($specialties as $specialty)
                    <option value="{{ $specialty->id }}">{{ $specialty->role_name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-salon">Add category</button>
        </form>
    </section>

    <section class="content-card section-gap">
        <div class="section-heading"><div><h2>Staff specialties</h2><p>Give these to each person on the Staff page.</p></div></div>
        @foreach ($specialties as $specialty)
            <div class="setting-row">
                <div><strong>{{ $specialty->role_name }}</strong><small>{{ $specialty->staff_specs_count }} staff</small></div>
                @php $inUse = $specialty->staff_specs_count > 0 || $specialty->service_categories_count > 0; @endphp
                <form method="POST" action="{{ route('admin.settings.specialties.destroy', $specialty) }}" data-confirm="Remove the {{ $specialty->role_name }} specialty?">@csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-muted" aria-label="Remove {{ $specialty->role_name }}" @disabled($inUse) title="{{ $inUse ? 'Still in use' : 'Remove' }}"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        @endforeach
        <form class="setting-add" method="POST" action="{{ route('admin.settings.specialties.store') }}">@csrf
            <input class="form-control" name="role_name" value="{{ old('role_name') }}" maxlength="80" placeholder="New specialty, such as Makeup Artist" aria-label="New specialty name" required>
            <button type="submit" class="btn btn-salon">Add specialty</button>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-day-row]').forEach(function (row) {
        var open = row.querySelector('input[type="checkbox"]');
        function sync() {
            row.classList.toggle('is-off', !open.checked);
            row.querySelectorAll('input[type="time"]').forEach(function (input) { input.disabled = !open.checked; });
        }
        open.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
