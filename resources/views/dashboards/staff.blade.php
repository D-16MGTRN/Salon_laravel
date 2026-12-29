@extends('layouts.staff')

@section('title', 'Staff dashboard')
@section('topbar', 'Dashboard')
@section('content')
    <x-page-heading title="Welcome back, {{ explode(' ', auth()->user()->name)[0] }}" subtitle="Here's your schedule and performance at a glance." />
    <div class="stats-grid">
        <x-stat-card label="Today's appointments" :value="$todayCount" icon="bi-calendar2-day" :href="route('staff.appointments')" note="Today" />
        <x-stat-card label="Pending requests" :value="$pendingCount" icon="bi-hourglass-split" :href="route('staff.appointments')" note="Waiting for admin" />
        <x-stat-card label="Completed visits" :value="$completedCount" icon="bi-check2-circle" :href="route('staff.appointments')" note="All time" />
        <x-stat-card label="Personal sales" :value="'₱'.number_format($salesTotal, 2)" icon="bi-cash-stack" :href="route('staff.sales')" note="Completed services" />
    </div>
    @if ($next = $appointments->first())
        @php $nextAt = $next->startTimeFor(auth()->id()); @endphp
        <div class="next-visit">
            <span class="next-visit-date"><small>{{ $next->start_at->format('M') }}</small><b>{{ $next->start_at->format('j') }}</b></span>
            <div class="next-visit-copy">
                <span>Next client · {{ $nextAt->isToday() ? 'Today' : $nextAt->format('l') }} at {{ $nextAt->format('g:i A') }}</span>
                <strong>{{ $next->customer->name }}</strong>
                <span>{{ $next->serviceNamesFor(auth()->id()) }}</span>
            </div>
            <x-status-badge :status="$next->status" />
        </div>
    @endif
    <section class="content-card section-gap">
        <div class="section-heading"><div><h2>Upcoming appointments</h2><p>Your next scheduled clients.</p></div><a class="text-link" href="{{ route('staff.appointments') }}">View appointments <i class="bi bi-arrow-up-right"></i></a></div>
        @if ($appointments->isEmpty())
            <x-empty-state icon="bi-calendar2-week" title="Your schedule is clear" message="Assigned appointments will appear here." />
        @else
            <div class="table-responsive"><table class="table salon-table align-middle mb-0"><thead><tr><th>CLIENT</th><th>SERVICE</th><th>DATE & TIME</th><th>STATUS</th><th>DETAILS</th></tr></thead><tbody>
                @foreach ($appointments as $appointment)
                    <tr><td class="fw-semibold">{{ $appointment->customer->name }}</td><td>{{ $appointment->serviceNamesFor(auth()->id()) }}</td><td>{{ $appointment->start_at->format('M j, Y · g:i A') }}</td><td><x-status-badge :status="$appointment->status" /></td><td><x-appointment-details :appointment="$appointment" :staff-names="$staffNames" /></td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
@endsection
