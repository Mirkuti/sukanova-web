<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#B40E0E">
    <title>@yield('title', 'SukaNova')</title>

    <link rel="icon" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=block" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script>
        // Icons are addressed by ligature, so the markup literally holds
        // the words "notifications" and "local_fire_department". The CSS
        // clips them to one em so a slow font cannot move the layout;
        // this hides the stub letters until the font is actually here.
        // If it never arrives they stay blank, which beats showing "no"
        // in place of a bell — every icon has a text label or an
        // aria-label beside it.
        document.documentElement.classList.add('icons-pending');
        if (document.fonts && document.fonts.load) {
            document.fonts.load('24px "Material Symbols Rounded"').then(function () {
                document.documentElement.classList.remove('icons-pending');
            });
        } else {
            document.documentElement.classList.remove('icons-pending');
        }
    </script>
    @stack('head')
</head>
<body>
@if ($hideNav ?? false)
    <div class="shell no-nav">
        @yield('content')
    </div>
@else
    {{-- Two navigations, one at a time. The curved bar is a phone
         pattern: on a desktop it would be a thin strip of chrome across
         the bottom of a wide empty page, so from 1024px up the sidebar
         takes over and the bar is display:none. Both carry the same
         three links. --}}
    <div class="app">
        @include('partials.sidenav', ['active' => $active ?? 'dashboard'])

        <div class="shell">
            @yield('content')
        </div>
    </div>

    @include('partials.nav', ['active' => $active ?? 'dashboard'])
@endif

<script src="{{ asset('js/nav.js') }}"></script>
@stack('scripts')
</body>
</html>
