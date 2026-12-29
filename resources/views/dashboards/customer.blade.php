@extends('layouts.customer')

@section('title', 'Your dashboard')
@section('topbar', 'Dashboard')
@section('content')
    <div class="welcome-banner">
        <div><span class="eyebrow">A LITTLE TIME FOR YOU</span><h1>Welcome, {{ explode(' ', auth()->user()->name)[0] }}.</h1><p>Your next moment of self-care is just around the corner.</p></div>
        <a href="{{ route('customer.booking') }}" class="btn btn-salon"><i class="bi bi-plus-lg"></i> Book an appointment</a>
        <span class="welcome-flower"><i class="bi bi-flower1"></i></span>
    </div>
    <div class="stats-grid">
        <x-stat-card :href="route('customer.services')" label="Available services" :value="$serviceCount" icon="bi-scissors" note="Ready for you" />
        <x-stat-card :href="route('customer.appointments')" label="Upcoming visits" :value="$upcomingCount" icon="bi-calendar2-heart" note="Confirmed & pending" />
        <x-stat-card :href="route('customer.appointments')" label="Pending requests" :value="$pendingCount" icon="bi-hourglass-split" note="Awaiting confirmation" />
    </div>
    <section class="content-card section-gap">
        <div class="section-heading"><div><h2>Recent booking history</h2><p>Keep track of your latest salon visits.</p></div><a class="text-link" href="{{ route('customer.appointments') }}">All appointments <i class="bi bi-arrow-up-right"></i></a></div>
        @if ($appointments->isEmpty())
            <x-empty-state icon="bi-calendar2-heart" title="Your next visit starts here" message="Browse our services and book a time that works for you.">
                <a class="btn btn-salon btn-sm mt-2" href="{{ route('customer.services') }}">Explore services</a>
            </x-empty-state>
        @else
            <div class="table-responsive"><table class="table salon-table align-middle mb-0"><thead><tr><th>SERVICE</th><th>STAFF</th><th>DATE & TIME</th><th>STATUS</th><th>DETAILS</th></tr></thead><tbody>
                @foreach ($appointments as $appointment)
                    <tr><td class="fw-semibold">{{ $appointment->service->name }}</td><td>{{ $appointment->staff->name }}</td><td>{{ $appointment->start_at->format('M j, Y · g:i A') }}</td><td><x-status-badge :status="$appointment->status" /></td><td><x-appointment-details :appointment="$appointment" :staff-names="$staffNames" /></td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
@endsection
