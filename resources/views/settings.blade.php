@extends('layouts.app', ['active' => 'settings'])

@section('title', 'Settings · SukaNova')

@section('content')
<div class="page settings-wrap">
    <h1 class="page-title">Settings</h1>

    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif

    @if ($error)
        <div class="banner error">
            <span class="material-symbols-rounded" aria-hidden="true">cloud_off</span>
            <span>Could not load your settings. The values below are defaults — saving
                  will overwrite whatever is in Firebase.</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="banner error">
            <span class="material-symbols-rounded" aria-hidden="true">error</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- One form wrapping all four sections, because Save changes acts on
         all of them. Folding the button into a section would strand the
         other three. --}}
    <form method="POST" action="{{ route('settings.save') }}">
        @csrf

        <details class="section-card">
            <summary>
                Temperature Alerts
                <span class="material-symbols-rounded chev" aria-hidden="true">expand_more</span>
            </summary>
            <div class="section-body">
                {{-- No "Too warm warning" control: the 32–35°C band is shown
                     on the dashboard but never notifies, so there is nothing
                     to tune. --}}
                <div class="field">
                    <label for="temperature_critical">Too hot warning</label>
                    <div class="range-row">
                        <input type="range" id="temperature_critical" name="temperature_critical"
                               min="25" max="45" step="0.5"
                               value="{{ old('temperature_critical', $config->temperatureCritical) }}"
                               oninput="this.nextElementSibling.value = this.value + '°C'">
                        <output>{{ number_format((float) old('temperature_critical', $config->temperatureCritical), 1) }}°C</output>
                    </div>
                    <p class="help">Above this, the app raises a critical alert. The 32–35°C
                       band is shown on the dashboard but never notifies.</p>
                </div>
            </div>
        </details>

        <details class="section-card">
            <summary>
                Fermentation Target
                <span class="material-symbols-rounded chev" aria-hidden="true">expand_more</span>
            </summary>
            <div class="section-body">
                <div class="field">
                    <label for="ready_target_percent">Ready-to-bottle target</label>
                    <div class="range-row">
                        <input type="range" id="ready_target_percent" name="ready_target_percent"
                               min="50" max="100" step="1"
                               value="{{ old('ready_target_percent', $config->readyTargetPercent) }}"
                               oninput="this.nextElementSibling.value = this.value + '%'">
                        <output>{{ number_format((float) old('ready_target_percent', $config->readyTargetPercent), 0) }}%</output>
                    </div>
                    <p class="help">The dispenser firmware unlocks at 95%. Set this below 95
                       and the alert fires before the buttons work.</p>
                </div>
            </div>
        </details>

        <details class="section-card">
            <summary>
                Starting Sugar
                <span class="material-symbols-rounded chev" aria-hidden="true">expand_more</span>
            </summary>
            <div class="section-body">
                <div class="field">
                    <label for="starting_brix">Starting sugar (°Brix)</label>
                    <input type="number" id="starting_brix" name="starting_brix"
                           min="0" max="30" step="0.1"
                           value="{{ old('starting_brix', $config->startingBrix) }}">
                    <p class="help">Read the raw sugarcane juice with the refractometer before
                       fermentation starts. Leave it at 0 and the Sugar tile shows a prompt
                       instead of a number.</p>
                </div>
            </div>
        </details>

        <details class="section-card">
            <summary>
                Reading Interval
                <span class="material-symbols-rounded chev" aria-hidden="true">expand_more</span>
            </summary>
            <div class="section-body">
                <div class="field">
                    <label for="reading_interval_seconds">How often the device reports</label>
                    <div class="range-row">
                        <input type="range" id="reading_interval_seconds" name="reading_interval_seconds"
                               min="1" max="60" step="1"
                               value="{{ old('reading_interval_seconds', $config->readingIntervalSeconds) }}"
                               oninput="this.nextElementSibling.value = this.value + 's'">
                        <output>{{ (int) old('reading_interval_seconds', $config->readingIntervalSeconds) }}s</output>
                    </div>
                    <p class="help">This page polls on the same interval, floored at
                       {{ config('sukanova.poll_floor_seconds') }}s.</p>
                </div>
            </div>
        </details>

        <button type="submit" class="btn" style="margin-bottom:12px">Save changes</button>
    </form>

    <details class="section-card">
        <summary>
            Help
            <span class="material-symbols-rounded chev" aria-hidden="true">expand_more</span>
        </summary>
        <div class="section-body">
            <form method="POST" action="{{ route('settings.replay-tour') }}">
                @csrf
                <button type="submit" class="btn subtle">Replay tutorial</button>
                <p class="help">Walk through the dashboard again.</p>
            </form>
        </div>
    </details>

    {{-- Sign out lives here, not on the dashboard. --}}
    <form method="POST" action="{{ route('logout') }}"
          onsubmit="return confirm('Sign out? You will need to sign in again to see your vinegar\'s progress.')">
        @csrf
        <button type="submit" class="btn" style="margin-top:6px">Sign out</button>
    </form>

    <p class="hint" style="text-align:center;margin-top:14px">
        Signed in as {{ session('firebase.email') }}
    </p>
</div>
@endsection
