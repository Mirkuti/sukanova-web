@extends('layouts.app', ['active' => 'dashboard'])

@section('title', 'Dashboard · SukaNova')

@php
    use App\Domain\FriendlyText;

    // The tiles' own figures live in ReadingTiles; what is left here is
    // what the hero and the dispenser card need.
    $online = $reading?->isDeviceConnected() ?? false;
    $hasPh  = $reading?->hasPhReading() ?? false;
    $mat    = $reading?->maturityPercent() ?? 0.0;
@endphp

@section('content')
<div data-tour-host
     data-has-reading="{{ $reading ? '1' : '0' }}"
     data-tour-replay="{{ session('replay_tour') ? '1' : '0' }}"
     data-live
     data-live-url="{{ route('live') }}"
     data-poll-seconds="{{ $pollSeconds }}">

    @include('partials.header', ['unread' => $unread])

    <div class="page">
        <div class="title-row">
            <h1 class="page-title">Your Vinegar</h1>
            <span class="status-pill {{ $online ? 'live' : 'offline' }}" data-field="status-pill">
                <span class="dot"></span><span class="label">{{ $online ? 'Live' : 'Offline' }}</span>
            </span>
        </div>
        <p class="page-subtitle">Track how ferment is coming along.</p>

        @if ($error)
            <div class="banner error">
                <span class="material-symbols-rounded" aria-hidden="true">cloud_off</span>
                <span>Cannot connect right now. Check that your device is turned on and
                      connected to Wi-Fi, then try again.</span>
            </div>
        @endif

        @if (! $reading)
            <div class="state">
                <span class="material-symbols-rounded" aria-hidden="true">sensors_off</span>
                <h3>Waiting for your vinegar device…</h3>
                <p>Make sure the sensor device is switched on. Readings will appear here
                   as soon as it reports.</p>
            </div>
        @else
        {{-- One column on a phone, two from 1024px up: the things you
             watch on the left, the numbers you read on the right. --}}
        <div class="dash-grid">
        <div class="dash-col">

            {{-- Temperature banners. Gated on $online: without that, stale
                 Firebase data shows "Getting warm" with no device connected. --}}
            @if ($online && $reading->isTemperatureCritical())
                <div class="banner critical">
                    <span class="material-symbols-rounded" aria-hidden="true">local_fire_department</span>
                    <span>Too hot! It is {{ number_format($reading->temperature, 0) }}°C —
                          move the batch somewhere cooler.</span>
                </div>
            @elseif ($online && $reading->isTemperatureWarning())
                <div class="banner warn">
                    <span class="material-symbols-rounded" aria-hidden="true">thermostat</span>
                    <span>Getting warm ({{ number_format($reading->temperature, 0) }}°C).
                          Keep an eye on it so it does not overheat.</span>
                </div>
            @endif

            {{-- ── Hero progress card ───────────────────────────────────
                 Gated on the device being connected, not merely on a pH
                 reading existing. Firebase keeps the last reading forever,
                 so a batch whose device has been unplugged for a week
                 would otherwise go on reporting the progress it had made
                 when the Wi-Fi dropped, as though it were still
                 fermenting. This is what _HeroCard does in the app.

                 Both states are rendered and toggled with `hidden`, so a
                 device coming back is a swap rather than a reload. --}}
            @php $hasProgress = $online && $hasPh; @endphp
            <div class="card hero" data-tour="maturity">

                <div data-field="progress" {{ $hasProgress ? '' : 'hidden' }}>
                    <p class="eyebrow">Your vinegar is</p>
                    {{-- The icon stands where the app puts an emoji. It is
                         the page's own icon font, so it takes the headline's
                         colour and weight instead of the reader's system
                         emoji face. --}}
                    <p class="headline">
                        <span class="material-symbols-rounded" aria-hidden="true"
                              data-field="headlineIcon">{{ FriendlyText::maturityIcon($mat) }}</span><span data-field="headline">{{ FriendlyText::maturityHeadline($mat) }}</span>
                    </p>
                    <div class="pct">
                        <span data-field="maturityPercent">{{ number_format($mat, 0) }}</span><small>%</small>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill" data-field="maturityFill"
                             style="width: {{ max(0, min(100, $mat)) }}%;
                                    background: {{ FriendlyText::maturityColor($mat) }}"></div>
                    </div>
                    <div class="hero-scale"><span>Fresh</span><span data-field="stage">{{ $reading->maturityStage()->label() }}</span><span>Ready to bottle</span></div>
                    <div class="advice">
                        <h4>What to do now</h4>
                        <p data-field="advice">{{ FriendlyText::maturityAdvice($mat) }}</p>
                    </div>
                </div>

                <div data-field="no-progress" {{ $hasProgress ? 'hidden' : '' }}>
                    <p class="eyebrow">No progress to show</p>
                    <p class="headline">
                        <span class="material-symbols-rounded" aria-hidden="true"
                              data-field="noProgressIcon">{{ $online ? 'power_off' : 'wifi_off' }}</span><span data-field="noProgress">{{ $online ? 'No sensor reading' : 'Waiting for device…' }}</span>
                    </p>
                    <p class="hero-why" data-field="noProgressWhy">
                        {{ $online
                            ? 'Reconnect the pH sensor to resume tracking progress.'
                            : 'Progress will resume once the device reconnects.' }}
                    </p>
                </div>
            </div>

            {{-- ── Dispenser lock ──────────────────────────────────────────
                 Reported, never decided here. The lock lives in the ESP32
                 firmware and is judged on pH alone, so it holds with the
                 Wi-Fi down. This must give the same answer or the screen
                 contradicts the buttons under the visitor's finger:
                 UNLOCK_PERCENT 95.0, PH_START 6.50, PH_TARGET 3.00. --}}
            @php
                $lockKnown = $online && $hasPh;
                $ready = $reading->isReadyForBottling();
                $lockClass = ! $lockKnown ? 'unknown' : ($ready ? 'unlocked' : 'locked');
            @endphp
            <div class="lock-card {{ $lockClass }}" data-field="lock">
                <span class="material-symbols-rounded" aria-hidden="true">
                    {{ $lockKnown && $ready ? 'lock_open' : 'lock' }}
                </span>
                <div>
                    <h4>{{ $lockKnown && $ready ? 'Dispenser unlocked' : 'Dispenser locked' }}</h4>
                    <p>
                        @if (! $lockKnown)
                            Waiting for a pH reading from the device.
                        @elseif ($ready)
                            The batch is {{ number_format($reading->readinessPercent(), 0) }}% ready.
                            The buttons on the dispenser will work.
                        @else
                            The batch is {{ number_format($reading->readinessPercent(), 0) }}% ready.
                            The buttons stay off until 95%.
                        @endif
                    </p>
                </div>
            </div>

        </div>{{-- /dash-col --}}
        <div class="dash-col">

            {{-- ── Stat tiles ────────────────────────────────────────────
                 Always on screen, even with the device offline. A reading
                 is a claim about right now, and Firebase keeps the last one
                 forever, so when nothing is arriving the tile shows an em
                 dash and an empty ring rather than yesterday's "Just
                 right". The reader learns there is no reading in the place
                 they already look for one, which is what the app does. --}}
            <div class="section-header"><h2>Readings</h2></div>

            <div data-field="readings">
            <p class="hint">Tap a tile to learn what it means</p>

            <div class="tile-grid">
                @foreach (App\Domain\ReadingTiles::all($reading, $online, $config->startingBrix) as $key => $tile)
                    @include('partials.tile', ['key' => $key, 'tile' => $tile])
                @endforeach
            </div>

            <p class="updated">
                Updated
                <time datetime="{{ $reading->timestamp?->format(DATE_ATOM) }}">
                    {{ $reading->timestamp?->format('M j, H:i') ?? 'never' }}
                </time>
            </p>
            </div>{{-- /readings --}}

        </div>{{-- /dash-col --}}
        </div>{{-- /dash-grid --}}

            {{-- ── Recent alerts ─────────────────────────────────────────
                 Outside the two-column grid and full width on a desktop.
                 Left in place in the DOM so the phone order is unchanged:
                 banners, hero, lock, tiles, numbers, alerts. --}}
            <div class="section-header">
                <h2>Recent Alerts</h2>
                <a href="{{ route('notifications') }}">View All</a>
            </div>

            <div class="alert-list">
                @forelse ($alerts as $alert)
                    <div class="alert-row {{ $alert->read ? '' : 'unread' }}"
                         style="--c: {{ $alert->severity->color() }}">
                        {{-- The severity icon, where the title used to carry
                             an emoji. Same meaning, in the page's own icon
                             font and the severity's own colour. --}}
                        <span class="alert-icon">
                            <span class="material-symbols-rounded" aria-hidden="true">{{ $alert->severity->icon() }}</span>
                        </span>
                        <div class="body">
                            <h4>{{ FriendlyText::withoutEmoji($alert->title) }}</h4>
                            <p>{{ $alert->message }}</p>
                            <time datetime="{{ $alert->timestamp->format(DATE_ATOM) }}">
                                {{ $alert->timestamp->format('M j, H:i') }}
                            </time>
                        </div>
                    </div>
                @empty
                    <div class="card" style="text-align:center;color:var(--text-muted);font-size:13px">
                        No alerts yet.
                    </div>
                @endforelse
            </div>
        @endif
    </div>
</div>

{{-- One dialog per tile, opened by the tile. Native <dialog>, so Escape
     and the backdrop work without any script. --}}
@if ($reading)
    @foreach (['ph' => ['Sourness', FriendlyText::sournessExplain()],
               'temperature' => ['Warmth', FriendlyText::warmthExplain()],
               'acidity' => ['Strength', FriendlyText::strengthExplain()],
               'sugar' => ['Sugar', FriendlyText::sugarExplain()]] as $key => $info)
        <dialog id="explain-{{ $key }}" class="card" style="max-width:340px;border:none">
            <h3 style="margin:0 0 10px;font-size:17px;font-weight:800">{{ $info[0] }}</h3>
            <p style="margin:0 0 16px;font-size:13.5px;line-height:1.55;color:var(--text-secondary);white-space:pre-line">{{ $info[1] }}</p>
            <form method="dialog"><button class="btn">Got it!</button></form>
        </dialog>
    @endforeach
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/live.js') }}"></script>
<script src="{{ asset('js/tour.js') }}"></script>
<script>
    document.querySelectorAll('[data-explain]').forEach(function (tile) {
        tile.addEventListener('click', function () {
            var dlg = document.getElementById('explain-' + tile.getAttribute('data-explain'));
            if (dlg && typeof dlg.showModal === 'function') dlg.showModal();
        });
    });
</script>
@endpush
