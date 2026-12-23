@extends('layouts.app', ['active' => 'analytics'])

@section('title', 'Analytics · SukaNova')

@section('content')
<div class="page">
    <h1 class="page-title">Analytics</h1>

    @if ($error)
        <div class="banner error">
            <span class="material-symbols-rounded" aria-hidden="true">cloud_off</span>
            <span>Could not load history. Check the connection and try Refresh.</span>
        </div>
    @endif

    <div class="tabs" role="tablist">
        <button role="tab" aria-selected="true" aria-controls="panel-ph" id="tab-ph">pH Trend</button>
        <button role="tab" aria-selected="false" aria-controls="panel-temp" id="tab-temp">Temperature</button>
    </div>

    @if ($charts->ph->isEmpty() && $charts->temperature->isEmpty())
        <div class="state">
            <span class="material-symbols-rounded" aria-hidden="true">show_chart</span>
            <h3>No historical data for the last 24 hours.</h3>
            <p>The device logs a reading every minute. This fills in once it has been
               running for a while.</p>
        </div>
    @else
        @foreach ([
            ['id' => 'ph',   'panel' => 'panel-ph',   'tab' => 'tab-ph',   'series' => $charts->ph,
             'title' => 'pH Level (Last 24h)',   'unit' => 'pH',  'decimals' => 2,
             'color' => \App\Domain\Palette::LEAF_DEEP, 'min' => 2.0, 'max' => 7.0,
             'target' => 3.0, 'targetLabel' => 'Target pH (3.0)'],
            ['id' => 'temp', 'panel' => 'panel-temp', 'tab' => 'tab-temp', 'series' => $charts->temperature,
             'title' => 'Temperature (Last 24h)', 'unit' => '°C', 'decimals' => 2,
             'color' => \App\Domain\Palette::GOLD, 'min' => 0.0, 'max' => 40.0,
             'target' => 35.0, 'targetLabel' => 'Critical (35°C)'],
        ] as $c)
            @php $s = $c['series']; @endphp
            <section id="{{ $c['panel'] }}" role="tabpanel" aria-labelledby="{{ $c['tab'] }}"
                     @if ($c['id'] !== 'ph') hidden @endif>

                <div class="stat-strip">
                    <div class="s"><span class="k">Min</span>
                        <span class="v">{{ number_format($s->min, $c['decimals']) }}</span></div>
                    <div class="s"><span class="k">Avg</span>
                        <span class="v">{{ number_format($s->avg, $c['decimals']) }}</span></div>
                    <div class="s"><span class="k">Max</span>
                        <span class="v">{{ number_format($s->max, $c['decimals']) }}</span></div>
                    <div class="s"><span class="k">Readings</span>
                        <span class="v">{{ $s->sampleCount }}</span></div>
                </div>

                <div class="section-header"><h2>{{ $c['title'] }}</h2></div>
                <div class="chart-wrap">
                    <canvas id="chart-{{ $c['id'] }}"
                            data-series="{{ json_encode($s->toArray()) }}"
                            data-color="{{ $c['color'] }}"
                            data-unit="{{ $c['unit'] }}"
                            data-min="{{ $c['min'] }}"
                            data-max="{{ $c['max'] }}"
                            data-target="{{ $c['target'] }}"
                            data-target-label="{{ $c['targetLabel'] }}"></canvas>
                </div>
            </section>
        @endforeach
    @endif
</div>

<button type="button" class="fab" onclick="window.location.reload()">
    <span class="material-symbols-rounded" aria-hidden="true">refresh</span> Refresh
</button>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    'use strict';

    // Tabs. Panels are hidden rather than unmounted so Chart.js keeps its
    // canvas and does not have to re-render on every switch.
    var tabs = document.querySelectorAll('[role="tab"]');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) {
                var panel = document.getElementById(t.getAttribute('aria-controls'));
                var on = t === tab;
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                if (panel) panel.hidden = !on;
            });
        });
    });

    if (typeof Chart === 'undefined') return;

    document.querySelectorAll('canvas[data-series]').forEach(function (canvas) {
        var s = JSON.parse(canvas.getAttribute('data-series'));
        if (!s.values || s.values.length === 0) return;

        var color = canvas.getAttribute('data-color');
        var unit = canvas.getAttribute('data-unit');
        var target = parseFloat(canvas.getAttribute('data-target'));
        var targetLabel = canvas.getAttribute('data-target-label');

        var labels = s.timestamps.map(function (t) {
            var d = new Date(t * 1000);
            return d.getHours().toString().padStart(2, '0') + ':' +
                   d.getMinutes().toString().padStart(2, '0');
        });

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: unit,
                        data: s.values,
                        borderColor: color,
                        backgroundColor: color + '22',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 0,
                        pointHitRadius: 12
                    },
                    {
                        label: targetLabel,
                        data: s.values.map(function () { return target; }),
                        borderColor: '#B40E0E',
                        borderDash: [6, 5],
                        borderWidth: 1.5,
                        fill: false,
                        pointRadius: 0
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        min: parseFloat(canvas.getAttribute('data-min')),
                        max: parseFloat(canvas.getAttribute('data-max')),
                        grid: { color: '#EDE4DA' },
                        ticks: { color: '#7A6A64', font: { size: 11 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: '#A2928C',
                            font: { size: 10 },
                            maxTicksLimit: 6,
                            autoSkip: true
                        }
                    }
                },
                plugins: {
                    legend: { display: true, labels: { boxWidth: 12, font: { size: 11 }, color: '#7A6A64' } },
                    tooltip: { backgroundColor: '#2A1412', titleFont: { size: 12 }, bodyFont: { size: 12 } }
                }
            }
        });
    });
})();
</script>
@endpush
