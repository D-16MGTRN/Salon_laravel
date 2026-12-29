@props(['appointment'])
@if ($appointment->payment_status)
    <div class="table-title">₱{{ number_format($appointment->payment_amount, 2) }} · {{ ucfirst($appointment->payment_option) }}</div>
    <div class="table-subtitle">GCash ref {{ $appointment->payment_reference }}</div>
    @if ($appointment->payment_proof_path && auth()->user()->role !== 'staff')
        <a class="proof-link" href="{{ route('appointments.payment-proof', $appointment) }}" target="_blank" rel="noopener"><img src="{{ route('appointments.payment-proof', $appointment) }}" alt="" loading="lazy"> View proof</a>
    @endif
    <span class="status-badge mt-1 {{ match ($appointment->payment_status) { 'verified' => 'status-confirmed', 'rejected' => 'status-cancelled', default => 'status-pending' } }}">{{ match ($appointment->payment_status) { 'verified' => 'Received', 'rejected' => 'Not received', default => 'Being checked' } }}</span>
    @if ($appointment->balanceDue() > 0 && $appointment->payment_status === 'verified')
        <div class="table-subtitle">Balance ₱{{ number_format($appointment->balanceDue(), 2) }}</div>
    @endif
@else
    <div class="table-title">₱{{ number_format($appointment->totalAmount(), 2) }}</div>
    <div class="table-subtitle">Pay at salon</div>
@endif
