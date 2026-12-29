@props(['appointment', 'staffNames' => [], 'onlyStaffId' => null])
@php
    $modalId = 'appointment-'.$appointment->id;
    $viewerIsCustomer = auth()->user()->role === 'customer';
    // A staff member's sales record covers only the services they performed
    $ownServices = $onlyStaffId === null ? null : $appointment->services->filter(fn ($service) => (int) ($service->pivot->staff_id ?? $appointment->staff_id) === (int) $onlyStaffId);

    $lines = ($ownServices ?? $appointment->services)->map(fn ($service) => [
        'name' => $service->name,
        'meta' => ($onlyStaffId === null ? 'with '.($staffNames[$service->pivot->staff_id] ?? $appointment->staff->name).' · ' : '').$appointment->timeRangeFor($service).' · '.$appointment->minutesFor($service).' min',
        'price' => (float) $service->pivot->price_at_booking,
    ])->values();
    // Older bookings hold a single service on the appointment itself
    if ($lines->isEmpty()) {
        $lines = collect([['name' => $appointment->service->name, 'meta' => $appointment->service->duration_minutes.' min', 'price' => null]]);
    }
@endphp
<button type="button" class="btn btn-icon is-view" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}" title="View details" aria-label="View details"><i class="bi bi-eye" aria-hidden="true"></i></button>

@pushOnce('modals', $modalId)
    <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content salon-modal detail-modal">
                <div class="modal-header detail-head">
                    <span class="detail-date" aria-hidden="true">
                        <small>{{ $appointment->start_at->format('M') }}</small>
                        <b>{{ $appointment->start_at->format('j') }}</b>
                    </span>
                    <div class="detail-heading">
                        <h2 class="modal-title" id="{{ $modalId }}-title">Appointment details</h2>
                        <p>{{ $appointment->start_at->format('l, F j, Y · g:i A') }}</p>
                        <x-status-badge :status="$appointment->status" />
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @unless ($viewerIsCustomer)
                        <section class="detail-section">
                            <h3>Client</h3>
                            <div class="detail-client">
                                <span class="detail-avatar" aria-hidden="true">{{ strtoupper(substr($appointment->customer->name, 0, 1)) }}</span>
                                <div>
                                    <strong>{{ $appointment->customer->name }}</strong>
                                    <a href="mailto:{{ $appointment->customer->email }}"><i class="bi bi-envelope" aria-hidden="true"></i> {{ $appointment->customer->email }}</a>
                                    @if ($appointment->customer->phone)
                                        <a href="tel:{{ $appointment->customer->phone }}"><i class="bi bi-telephone" aria-hidden="true"></i> {{ $appointment->customer->phone }}</a>
                                    @endif
                                </div>
                            </div>
                        </section>
                    @endunless

                    <section class="detail-section">
                        <h3>Services</h3>
                        <ul class="detail-card">
                            @foreach ($lines as $line)
                                <li>
                                    <span class="detail-icon" aria-hidden="true"><i class="bi bi-scissors"></i></span>
                                    <span class="detail-copy"><strong>{{ $line['name'] }}</strong><small>{{ $line['meta'] }}</small></span>
                                    @if ($line['price'] !== null)
                                        <b>₱{{ number_format($line['price'], 2) }}</b>
                                    @endif
                                </li>
                            @endforeach
                            <li class="detail-total">
                                <span class="detail-copy">{{ $onlyStaffId === null ? 'Total' : 'Your amount' }}</span>
                                <b>₱{{ number_format($onlyStaffId === null ? $appointment->totalAmount() : $lines->sum('price'), 2) }}</b>
                            </li>
                        </ul>
                    </section>

                    @if ($onlyStaffId === null)
                        <section class="detail-section">
                            <h3>Payment</h3>
                            <div class="detail-card detail-payment">
                                @if ($appointment->payment_status)
                                    <div class="detail-row">
                                        <span>{{ ucfirst($appointment->payment_option) }} payment by GCash</span>
                                        <b>₱{{ number_format($appointment->payment_amount, 2) }}</b>
                                    </div>
                                    <div class="detail-row">
                                        <span>Reference no.</span>
                                        <span class="detail-reference">{{ $appointment->payment_reference }}</span>
                                    </div>
                                    <div class="detail-row">
                                        <span>Payment check</span>
                                        <span class="status-badge {{ match ($appointment->payment_status) { 'verified' => 'status-confirmed', 'rejected' => 'status-cancelled', default => 'status-pending' } }}">{{ match ($appointment->payment_status) { 'verified' => 'Received', 'rejected' => 'Not received', default => 'Being checked' } }}</span>
                                    </div>
                                    @if ($appointment->balanceDue() > 0 && $appointment->payment_status === 'verified')
                                        <div class="detail-row">
                                            <span>Balance</span>
                                            <b>₱{{ number_format($appointment->balanceDue(), 2) }}</b>
                                        </div>
                                    @endif
                                    @if ($appointment->payment_proof_path && auth()->user()->role !== 'staff')
                                        <a class="detail-proof" href="{{ route('appointments.payment-proof', $appointment) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('appointments.payment-proof', $appointment) }}" alt="" loading="lazy">
                                            <span>View proof of payment</span>
                                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                @else
                                    <div class="detail-row">
                                        <span>Pay at salon</span>
                                        <b>₱{{ number_format($appointment->totalAmount(), 2) }}</b>
                                    </div>
                                @endif
                            </div>
                        </section>
                    @endif

                    <section class="detail-section">
                        <h3>Notes</h3>
                        <p @class(['detail-notes', 'is-empty' => ! $appointment->notes])>{{ $appointment->notes ?: 'No notes.' }}</p>
                    </section>

                    <div class="detail-times">
                        @if ($appointment->created_at)
                            <span><i class="bi bi-calendar-plus" aria-hidden="true"></i> Booked {{ $appointment->created_at->format('M j, Y · g:i A') }}</span>
                        @endif
                        @if ($appointment->completed_at)
                            <span><i class="bi bi-check-circle" aria-hidden="true"></i> Completed {{ \Illuminate\Support\Carbon::parse($appointment->completed_at)->format('M j, Y · g:i A') }}</span>
                        @endif
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endPushOnce
