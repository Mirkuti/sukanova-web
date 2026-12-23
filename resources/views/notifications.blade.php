@extends('layouts.app', ['active' => 'notifications'])

@section('title', 'Notifications · SukaNova')

@section('content')
<div class="page">
    <div class="title-row">
        <h1 class="page-title">Notifications</h1>
        @if (count($alerts) > 0)
            <form method="POST" action="{{ route('notifications.clear') }}"
                  onsubmit="return confirm('Clear all notifications? This cannot be undone.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn subtle small">Clear all</button>
            </form>
        @endif
    </div>

    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif

    @if ($error)
        <div class="banner error">
            <span class="material-symbols-rounded" aria-hidden="true">cloud_off</span>
            <span>Could not load notifications. Check the connection and reload.</span>
        </div>
    @endif

    <div class="alert-list">
    @forelse ($alerts as $alert)
        <div class="alert-row {{ $alert->read ? '' : 'unread' }}"
             style="--c: {{ $alert->severity->color() }}">
            <span class="alert-icon">
                <span class="material-symbols-rounded" aria-hidden="true">{{ $alert->severity->icon() }}</span>
            </span>

            <div class="body">
                <h4>{{ App\Domain\FriendlyText::withoutEmoji($alert->title) }}</h4>
                <p>{{ $alert->message }}</p>
                <time datetime="{{ $alert->timestamp->format(DATE_ATOM) }}">
                    {{ $alert->timestamp->format('M j, H:i') }}
                </time>
            </div>

            <div style="display:flex;flex-direction:column;gap:6px">
                @unless ($alert->read)
                    <form method="POST" action="{{ route('notifications.read', $alert->id) }}">
                        @csrf
                        <button type="submit" class="icon-button" title="Mark as read"
                                aria-label="Mark as read" style="width:34px;height:34px">
                            <span class="material-symbols-rounded" aria-hidden="true"
                                  style="font-size:19px">done</span>
                        </button>
                    </form>
                @endunless

                {{-- Confirmed before it goes: the app offers an Undo in a
                     snackbar, and a page reload has no snackbar to put one
                     in. The delete is a write to Firebase that nothing
                     here can take back. --}}
                <form method="POST" action="{{ route('notifications.destroy', $alert->id) }}"
                      onsubmit="return confirm('Delete this notification?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="icon-button" title="Delete notification"
                            aria-label="Delete notification" style="width:34px;height:34px">
                        <span class="material-symbols-rounded" aria-hidden="true"
                              style="font-size:19px;color:var(--red)">delete</span>
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="state">
            <span class="material-symbols-rounded" aria-hidden="true">notifications_off</span>
            <h3>No notifications yet</h3>
            <p>Alerts about temperature and readiness will show up here.</p>
        </div>
    @endforelse
    </div>
</div>
@endsection
