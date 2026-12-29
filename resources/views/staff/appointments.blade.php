@extends('layouts.staff')

@section('title', 'My appointments')
@section('topbar', 'My appointments')
@section('content')
    <x-page-heading title="My appointments" subtitle="Bookings assigned to you. The salon admin accepts them and you are notified here." />
    <section class="content-card" data-filterable>
        <div class="table-responsive"><table class="table salon-table align-middle mb-0"><thead><tr><th>CLIENT</th><th>SERVICE</th><th>DATE & TIME</th><th>PAYMENT</th><th>STATUS</th><th>DETAILS</th></tr></thead><tbody>
            @forelse ($appointments as $appointment)
                <tr><td><div class="table-title">{{ $appointment->customer->name }}</div><div class="table-subtitle">{{ $appointment->customer->phone ?: $appointment->customer->email }}</div></td><td><x-booked-services :appointment="$appointment" :staff-names="$staffNames" /></td><td>{{ $appointment->start_at->format('M j, Y · g:i A') }}</td><td><x-payment-details :appointment="$appointment" /></td><td><x-status-badge :status="$appointment->status" /></td><td><x-appointment-details :appointment="$appointment" :staff-names="$staffNames" /></td></tr>
            @empty
                <tr><td colspan="6"><x-empty-state icon="bi-calendar2-week" title="No assigned appointments" message="New bookings assigned to you will show up here." /></td></tr>
            @endforelse
        </tbody></table></div>
        <div class="pagination-wrap">{{ $appointments->links() }}</div>
    </section>
@endsection
