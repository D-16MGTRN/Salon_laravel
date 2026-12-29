@extends('layouts.admin')

@section('title', 'Admin dashboard')
@section('topbar', 'Dashboard')
@section('content')
    <x-page-heading title="Good day, {{ explode(' ', auth()->user()->name)[0] }}" subtitle="Here's what's happening at your salon today." />
    <div class="stats-grid">
        <x-stat-card label="Total services" :value="$serviceCount" icon="bi-scissors" :href="route('admin.services')" note="In your menu" />
        <x-stat-card label="Our staff" :value="$staffCount" icon="bi-people" :href="route('admin.staff')" note="Team members" />
        <x-stat-card label="Appointments" :value="$appointmentCount" icon="bi-calendar2-check" :href="route('admin.appointments')" note="All time" />
        <x-stat-card label="Total sales" :value="'₱'.number_format($salesTotal, 2)" icon="bi-cash-stack" :href="route('admin.sales')" note="Completed services" />
    </div>
    <section class="content-card section-gap">
        <div class="section-heading"><div><h2>Recent appointments</h2><p>Your latest bookings at a glance.</p></div><a class="text-link" href="{{ route('admin.appointments') }}">View all <i class="bi bi-arrow-up-right"></i></a></div>
        @if ($appointments->isEmpty())
            <x-empty-state icon="bi-calendar2-week" title="No appointments yet" message="New bookings will show up here." />
        @else
            <div class="table-responsive"><table class="table salon-table align-middle mb-0"><thead><tr><th>CLIENT</th><th>SERVICE</th><th>STAFF</th><th>DATE & TIME</th><th>STATUS</th><th>DETAILS</th></tr></thead><tbody>
                @foreach ($appointments as $appointment)
                    <tr><td class="fw-semibold">{{ $appointment->customer->name }}</td><td>{{ $appointment->service->name }}</td><td>{{ $appointment->staff->name }}</td><td>{{ $appointment->start_at->format('M j, Y · g:i A') }}</td><td><x-status-badge :status="$appointment->status" /></td><td><x-appointment-details :appointment="$appointment" :staff-names="$staffNames" /></td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
    <section class="content-card section-gap">
        <div class="section-heading"><div><h2>Recent sales</h2><p>Revenue from completed appointments.</p></div><a class="text-link" href="{{ route('admin.sales') }}">View all <i class="bi bi-arrow-up-right"></i></a></div>
        @if ($sales->isEmpty())
            <x-empty-state icon="bi-receipt" title="No sales recorded" message="Sales are recorded when an appointment is completed." />
        @else
            <div class="table-responsive"><table class="table salon-table align-middle mb-0"><thead><tr><th>SERVICE</th><th>STAFF MEMBER</th><th>DATE</th><th class="text-end">AMOUNT</th><th>DETAILS</th></tr></thead><tbody>
                @foreach ($sales as $sale)
                    <tr><td class="fw-semibold">{{ $sale->appointment->serviceNamesFor($sale->staff_id) }}</td><td>{{ $sale->staff->name }}</td><td>{{ $sale->sold_at->format('M j, Y') }}</td><td class="text-end fw-semibold">₱{{ number_format($sale->amount, 2) }}</td><td><x-appointment-details :appointment="$sale->appointment" :staff-names="$staffNames" /></td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
@endsection