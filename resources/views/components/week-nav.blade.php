@props(['weekStart', 'route'])
<nav class="week-nav" aria-label="Choose week">
    <a class="btn btn-outline-muted" href="{{ route($route, ['week' => $weekStart->copy()->subWeek()->toDateString()]) }}" aria-label="Previous week"><i class="bi bi-chevron-left"></i></a>
    <strong>{{ $weekStart->format('M j') }} – {{ $weekStart->copy()->addDays(6)->format('M j, Y') }}</strong>
    <a class="btn btn-outline-muted" href="{{ route($route, ['week' => $weekStart->copy()->addWeek()->toDateString()]) }}" aria-label="Next week"><i class="bi bi-chevron-right"></i></a>
    @unless ($weekStart->isSameDay(today()->startOfWeek()))
        <a class="text-link" href="{{ route($route) }}">Back to this week</a>
    @endunless
</nav>
