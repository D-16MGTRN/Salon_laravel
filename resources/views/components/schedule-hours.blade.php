@props(['day'])
@switch ($day['status'])
    @case ('working')
        @foreach ($day['shifts'] as $shift)
            <strong>{{ $shift->starts_at?->format('g:i A') }} – {{ $shift->ends_at?->format('g:i A') }}</strong>
            @if ($shift->break_start && $shift->break_end)
                <small>Break {{ $shift->break_start->format('g:i') }} – {{ $shift->break_end->format('g:i A') }}</small>
            @endif
        @endforeach
        @break
    @case ('holiday')
        <strong>Holiday</strong>
        @break
    @case ('day_off')
        <strong>Day off</strong>
        @break
    @default
        <strong>Salon hours</strong>
        <small>Not set yet</small>
@endswitch
@if ($day['is_special'])
    <small class="shift-special"><i class="bi bi-star-fill"></i> Special day</small>
@endif
