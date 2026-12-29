@props(['icon' => 'bi-calendar2', 'title' => 'Nothing here yet', 'message' => 'When there is something to show, it will appear here.'])
<div class="empty-state"><span><i class="bi {{ $icon }}"></i></span><strong>{{ $title }}</strong><p>{{ $message }}</p>{{ $slot }}</div>
