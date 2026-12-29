@extends('layouts.customer')

@section('title', 'My appointments')
@section('topbar', 'My appointments')
@section('content')
    <x-page-heading title="My appointments" subtitle="Your upcoming visits and booking history.">
        <a class="btn btn-salon" href="{{ route('customer.booking') }}"><i class="bi bi-plus-lg"></i> Book appointment</a>
    </x-page-heading>
    @if (session('success') === 'Your appointment request has been sent.')
        <section class="booking-success" aria-labelledby="bookingSentTitle">
            <span class="booking-success-mark"><i class="bi bi-check-lg"></i></span>
            <div>
                <h2 id="bookingSentTitle">Your booking request is in</h2>
                <ol>
                    <li>The salon checks your GCash payment.</li>
                    <li>They accept the booking.</li>
                    <li>Its status below changes to Confirmed.</li>
                </ol>
            </div>
            <a class="btn btn-outline-salon" href="{{ route('customer.dashboard') }}">Back to dashboard</a>
        </section>
    @endif
    @error('payment_reference')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
    @error('payment_proof')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
    <section class="content-card" data-filterable>
        <div class="table-responsive">
            <table class="table salon-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>SERVICE & STYLIST</th>
                        <th>DATE & TIME</th>
                        <th>PAYMENT</th>
                        <th>STATUS</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($appointments as $appointment)
                        <tr>
                            <td>
                                <x-booked-services :appointment="$appointment" :staff-names="$staffNames" />
                            </td>
                            <td>{{ $appointment->start_at->format('M j, Y · g:i A') }}</td>
                            <td>
                                <x-payment-details :appointment="$appointment" />
                                @if ($appointment->payment_status === 'rejected' && in_array($appointment->status, ['pending', 'confirmed']))
                                    <form class="payment-retry" method="POST" action="{{ route('customer.appointments.payment', $appointment) }}" enctype="multipart/form-data">@csrf
                                        <input class="form-control" name="payment_reference" inputmode="numeric" placeholder="Correct reference no." aria-label="Correct GCash reference number" required>
                                        <input class="form-control" type="file" name="payment_proof" accept="image/png,image/jpeg,image/webp" aria-label="New proof of payment image" required>
                                        <button class="btn btn-xs btn-outline-salon" type="submit">Resend</button>
                                    </form>
                                @endif
                            </td>
                            <td><x-status-badge :status="$appointment->status" /></td>
                            <td>
                                <div class="row-actions">
                                <x-appointment-details :appointment="$appointment" :staff-names="$staffNames" />
                                @if ($appointment->status === 'pending')
                                    <form method="POST" action="{{ route('customer.appointments.cancel', $appointment) }}" data-confirm="Cancel your request for {{ $appointment->start_at->format('M j \a\t g:i A') }}?" data-confirm-label="Yes, cancel it">@csrf<button class="btn btn-xs btn-outline-muted" type="submit">Cancel request</button></form>
                                @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="bi-calendar2-heart" title="No bookings yet" message="Book a service and your appointments will appear here.">
                                    <a class="btn btn-salon btn-sm mt-2" href="{{ route('customer.services') }}">Browse services</a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $appointments->links() }}</div>
    </section>
@endsection
