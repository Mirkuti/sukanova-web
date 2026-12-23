{{--
    The desktop navigation, shown from 1024px up where the curved bottom
    bar is hidden. Same three destinations, plus the two the dashboard
    header carries on a phone — on a wide screen there is room to put
    Notifications and the tutorial in the rail instead of behind icons.
--}}
<aside class="sidenav" aria-label="Main">
    <div class="sidenav-brand">
        <img src="{{ asset('images/icon.png') }}" alt="" width="34" height="34">
        <span class="wordmark"><span class="suka">Suka</span><span class="nova">Nova</span></span>
    </div>

    <nav class="sidenav-links">
        {{-- The tour ids match the bottom bar's. Only one of the two
             navigations is on screen at a time, and the tour lights up
             whichever one that is, so its last two steps have a target at
             every width. --}}
        @foreach ([
            ['key' => 'dashboard', 'route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'tour' => null],
            ['key' => 'analytics', 'route' => 'analytics', 'label' => 'Analytics', 'icon' => 'insights', 'tour' => 'nav-analytics'],
            ['key' => 'settings',  'route' => 'settings',  'label' => 'Settings',  'icon' => 'settings', 'tour' => 'settings'],
        ] as $tab)
            <a href="{{ route($tab['route']) }}"
               class="sidenav-link {{ $active === $tab['key'] ? 'active' : '' }}"
               @if ($tab['tour']) data-tour="{{ $tab['tour'] }}" @endif
               @if ($active === $tab['key']) aria-current="page" @endif>
                <span class="material-symbols-rounded" aria-hidden="true">{{ $tab['icon'] }}</span>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach

        {{-- Not in the loop above because the bottom bar has no
             Notifications tab, but the rail does, so it needs the same
             active treatment the three destinations get. --}}
        <a href="{{ route('notifications') }}"
           class="sidenav-link {{ $active === 'notifications' ? 'active' : '' }}"
           @if ($active === 'notifications') aria-current="page" @endif>
            <span class="material-symbols-rounded" aria-hidden="true">notifications</span>
            <span>Notifications</span>
            @if (($unread ?? 0) > 0)
                <span class="sidenav-count">{{ $unread > 99 ? '99+' : $unread }}</span>
            @endif
        </a>
    </nav>

    <div class="sidenav-foot">
        {{-- data-tour-href is the fallback for the pages that have no
             tour targets: Analytics and Settings send you to the
             dashboard and the tour starts when it loads. --}}
        <a href="{{ route('dashboard') }}?tour=1" class="sidenav-link"
           data-tour-start data-tour-href="{{ route('dashboard') }}?tour=1">
            <span class="material-symbols-rounded" aria-hidden="true">help</span>
            <span>Show tutorial</span>
        </a>

        <form method="POST" action="{{ route('logout') }}"
              onsubmit="return confirm('Sign out? You will need to sign in again to see your vinegar\'s progress.')">
            @csrf
            <button type="submit" class="sidenav-link danger">
                <span class="material-symbols-rounded" aria-hidden="true">logout</span>
                <span>Sign out</span>
            </button>
        </form>

        <p class="sidenav-who">{{ session('firebase.email') }}</p>
    </div>
</aside>
