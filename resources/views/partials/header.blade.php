{{--
    The dashboard header: logo, wordmark, help, and notifications with its
    unread badge. The badge sits outside the round button so the circle
    cannot clip it — the same fix the app needed.
--}}
<header class="app-header">
    {{-- Logo then wordmark, the way the app's header has it: 40px at a
         12px radius, 10px of air, then the name. --}}
    <div class="header-brand">
        <img src="{{ asset('images/icon.png') }}" alt="" class="header-logo"
             width="40" height="40">
        <div class="wordmark"><span class="suka">Suka</span><span class="nova">Nova</span></div>
    </div>

    <div class="header-actions">
        <button type="button" class="icon-button" data-tour-start title="Show tutorial again"
                aria-label="Show tutorial again">
            <span class="material-symbols-rounded" aria-hidden="true">help</span>
        </button>

        <a href="{{ route('notifications') }}" class="icon-button" title="Notifications"
           aria-label="Notifications{{ ($unread ?? 0) > 0 ? ', '.$unread.' unread' : '' }}">
            <span class="material-symbols-rounded" aria-hidden="true">notifications</span>
            <span class="count-bubble" data-field="unread" aria-hidden="true"
                  @if (($unread ?? 0) <= 0) hidden @endif>{{ ($unread ?? 0) > 99 ? '99+' : ($unread ?? 0) }}</span>
        </a>
    </div>
</header>
