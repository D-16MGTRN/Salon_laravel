@props(['appointment', 'staffNames'])
@forelse ($appointment->services as $service)
    <div @class(['mt-2' => ! $loop->first])>
        <div class="table-title">{{ $service->name }}</div>
        <div class="table-subtitle">with {{ $staffNames[$service->pivot->staff_id] ?? $appointment->staff->name }} · {{ $appointment->timeRangeFor($service) }} ({{ $appointment->minutesFor($service) }} min) · ₱{{ number_format($service->pivot->price_at_booking, 2) }}</div>
    </div>
@empty
    <div class="table-title">{{ $appointment->service->name }}</div>
    <div class="table-subtitle">with {{ $appointment->staff->name }} · {{ $appointment->service->duration_minutes }} min</div>
@endforelse
