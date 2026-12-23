{{--
    The curved bottom nav. Three tabs, matching MainNavigation.

    Notifications is deliberately NOT a tab: it lives in the dashboard
    header with the unread badge, which is where it was moved to in the
    app. Adding it back here would undo that.

    The SVG path is empty on the server and drawn by public/js/nav.js,
    which needs the measured pixel width to place the notch. Without JS
    the bar still renders as a plain white strip with working links.
--}}
@php
    $tabs = [
        ['key' => 'dashboard', 'route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'tour' => null],
        ['key' => 'analytics', 'route' => 'analytics', 'label' => 'Analytics', 'icon' => 'insights', 'tour' => 'nav-analytics'],
        ['key' => 'settings',  'route' => 'settings',  'label' => 'Settings',  'icon' => 'settings', 'tour' => 'settings'],
    ];
    $activeIcon = collect($tabs)->firstWhere('key', $active)['icon'] ?? 'home';
@endphp

<nav class="nav" aria-label="Main">
    <svg preserveAspectRatio="none" aria-hidden="true">
        <path class="bar-fill" d=""></path>
    </svg>

    <div class="nav-items">
        @foreach ($tabs as $tab)
            <a href="{{ route($tab['route']) }}"
               class="nav-item {{ $active === $tab['key'] ? 'active' : '' }}"
               @if ($tab['tour']) data-tour="{{ $tab['tour'] }}" @endif
               @if ($active === $tab['key']) aria-current="page" @endif>
                <span class="material-symbols-rounded" aria-hidden="true">{{ $tab['icon'] }}</span>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Decorative: the tab underneath owns the link and the label. --}}
    <div class="nav-circle" aria-hidden="true">
        <span class="material-symbols-rounded">{{ $activeIcon }}</span>
    </div>
</nav>
