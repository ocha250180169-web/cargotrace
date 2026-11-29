@extends('layouts.app')
@section('title', 'Notifications')
@section('heading', 'Notifications')
@section('content')
<section class="panel notification-panel">
    <div class="panel-head">
        <div><h2>Notifications</h2><p class="muted">Shipment updates and account activity.</p></div>
        <form method="POST" action="{{ route('notifications.read') }}">
            @csrf
            <button class="btn secondary" type="submit">Mark all as read</button>
        </form>
    </div>
    <div class="notification-list">
        @forelse($notifications as $notification)
            @php($status = strtolower($notification->data['status'] ?? ''))
            @php($message = strtolower($notification->data['message'] ?? ''))
            @php($iconClass = str_contains($message, 'exception') ? 'danger' : (str_contains($message, 'delay') ? 'warning' : (str_contains($message, 'resolved') || $status === 'delivered' ? 'success' : 'info')))
            <article class="notification-item {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                <span class="notification-icon {{ $iconClass }}" aria-hidden="true">
                    @if($iconClass === 'success')
                        <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>
                    @elseif($iconClass === 'info')
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path d="M12 11v5m0-8h.01"/></svg>
                    @elseif($iconClass === 'danger')
                        <svg viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg>
                    @else
                        <svg viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg>
                    @endif
                </span>
                <div class="notification-content">
                    <div class="notification-title-row">
                        <h3>{{ $notification->data['message'] ?? 'Shipment update' }}</h3>
                        @unless($notification->read_at)<span class="notification-new">New</span>@endunless
                    </div>
                    <p>
                        @if(!empty($notification->data['shipment_number']))
                            <span>{{ $notification->data['shipment_number'] }}</span>
                        @endif
                        @if(!empty($notification->data['status']))
                            <span class="status {{ $status }}">{{ str_replace('_', ' ', $notification->data['status']) }}</span>
                        @endif
                    </p>
                </div>
                <time class="notification-time" datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->format('d M Y, H:i') }}">
                    {{ $notification->created_at->diffForHumans() }}
                </time>
                @if(!empty($notification->data['url']))
                    <a class="notification-open" href="{{ $notification->data['url'] }}">View shipment <span aria-hidden="true">→</span></a>
                @endif
            </article>
        @empty
            <div class="empty"><x-ship-illustration class="empty-ship" /><span>No notifications yet. Your shipment updates will appear here.</span></div>
        @endforelse
    </div>
    <div class="pagination">{{ $notifications->links() }}</div>
</section>
@endsection
