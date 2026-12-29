@php
    $unreadCount = \App\Models\Appointment::unreadBy($currentUser->id)->count();
    $notices = \App\Models\Appointment::forStaff($currentUser->id)->whereNotNull('staff_notified_at')->with(['service', 'services', 'customer'])->latest('staff_notified_at')->limit(8)->get();
@endphp
<div class="dropdown">
    <button type="button" class="icon-button notification-bell" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications, {{ $unreadCount }} unread">
        <i class="bi bi-bell"></i>
        @if ($unreadCount > 0)
            <span class="notification-count">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>
    <div class="dropdown-menu dropdown-menu-end notification-menu">
        <div class="notification-head">
            <strong>Notifications</strong>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('staff.notifications.read') }}">@csrf<button type="submit">Mark all as read</button></form>
            @endif
        </div>
        @forelse ($notices as $notice)
            <form method="POST" action="{{ route('staff.notifications.read', $notice) }}">@csrf
                <button type="submit" @class(['notification-item', 'is-unread' => $notice->isUnreadBy($currentUser->id)])>
                    <strong>{{ $notice->status === 'cancelled' ? 'Booking cancelled' : 'New booking' }}</strong>
                    <span>{{ $notice->staffMessageFor($currentUser->id) }}</span>
                    <small>{{ $notice->staff_notified_at->diffForHumans() }}</small>
                </button>
            </form>
        @empty
            <p class="notification-empty">No notifications yet.</p>
        @endforelse
    </div>
</div>
