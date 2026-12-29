@props(['label', 'value', 'icon', 'note' => null, 'href' => null])
<{{ $href ? 'a' : 'div' }} class="stat-card" @if ($href) href="{{ $href }}" @endif>
    <div class="stat-card-top">
        <span class="stat-icon"><i class="bi {{ $icon }}"></i></span>
        <span class="stat-label">{{ $label }}</span>
        @if ($href)<i class="bi bi-arrow-right stat-arrow" aria-hidden="true"></i>@endif
    </div>
    <div class="stat-value">{{ $value }}</div>
    @if ($note)<span class="stat-note">{{ $note }}</span>@endif
</{{ $href ? 'a' : 'div' }}>
