@extends('layouts.admin')

@section('title', 'Appointments')
@section('topbar', 'Appointments')
@section('content')
    <x-page-heading title="Appointments" subtitle="Confirm the payment, then accept the booking. Completed visits move to Sales." />
    <section class="content-card" data-filterable>
        <div class="table-responsive"><table class="table salon-table align-middle mb-0"><thead><tr><th>CLIENT</th><th>SERVICE & STAFF</th><th>DATE & TIME</th><th>PAYMENT</th><th>STATUS</th><th>ACTION</th></tr></thead><tbody>
            @forelse ($appointments as $appointment)
                <tr>
                    <td>
                        <div class="table-title">{{ $appointment->customer->name }}</div>
                        <div class="table-subtitle">{{ $appointment->customer->email }}</div>
                    </td>
                    <td><x-booked-services :appointment="$appointment" :staff-names="$staffNames" /></td>
                    <td>{{ $appointment->start_at->format('M j, Y · g:i A') }}</td>
                    <td>
                        <x-payment-details :appointment="$appointment" />
                        <x-payment-review :appointment="$appointment" :action="route('admin.appointments.payment', $appointment)" />
                    </td>
                    <td><x-status-badge :status="$appointment->status" /></td>
                    <td>
                        <div class="row-actions">
                        <x-appointment-details :appointment="$appointment" :staff-names="$staffNames" />
                        @if (in_array($appointment->status, ['pending', 'confirmed']))
                            <form class="action-group" method="POST" action="{{ route('admin.appointments.status', $appointment) }}">@csrf
                                @if ($appointment->status === 'confirmed')
                                    <button class="btn btn-icon is-success" name="status" value="completed" title="Complete" aria-label="Complete"><i class="bi bi-check-lg" aria-hidden="true"></i></button>
                                @elseif (in_array($appointment->payment_status, [null, 'verified'], true))
                                    <button class="btn btn-icon is-success" name="status" value="confirmed" title="Accept"><i class="bi bi-check-lg" aria-hidden="true"></i><span class="visually-hidden">Accept</span></button>
                                @endif
                                <button class="btn btn-icon is-danger" name="status" value="cancelled" data-confirm="{{ $appointment->status === 'confirmed' ? 'Cancel' : 'Reject' }} the booking for {{ $appointment->customer->name }}? This cannot be undone." title="{{ $appointment->status === 'confirmed' ? 'Cancel' : 'Reject' }}" aria-label="{{ $appointment->status === 'confirmed' ? 'Cancel' : 'Reject' }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                            </form>
                        @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state icon="bi-calendar2-week" title="No open appointments" message="New customer bookings will appear here. Completed visits are listed in Sales." /></td></tr>
            @endforelse
        </tbody></table></div>
        <div class="pagination-wrap">{{ $appointments->links() }}</div>
    </section>
@endsection