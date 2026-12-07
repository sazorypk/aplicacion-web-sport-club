{{-- Gráfico de barras de membresías por mes: nuevas, activas y canceladas (Chart.js). --}}
@php
    $series = [
        ['key' => 'new', 'label' => 'Nuevas', 'color' => '#3b6fd4'],
        ['key' => 'active', 'label' => 'Activas', 'color' => '#2e9d55'],
        ['key' => 'cancelled', 'label' => 'Canceladas', 'color' => '#e50914'],
    ];
    $chart = [
        'type' => 'bar',
        'labels' => $months,
        'series' => array_map(fn ($serie) => [
            'label' => $serie['label'],
            'color' => $serie['color'],
            'values' => array_column($data, $serie['key']),
        ], $series),
    ];
@endphp
<div class="dash-card">
    <div class="dash-card__title">Membresías por mes</div>
    <div class="dash-chart">
        <canvas data-chart='@json($chart)' role="img" aria-label="Membresías nuevas, activas y canceladas en los últimos {{ count($months) }} meses"></canvas>
    </div>
    <div class="dash-legend">
        @foreach($series as $serie)
            <span class="dash-legend__item"><span class="dash-legend__swatch" style="background: {{ $serie['color'] }}"></span>{{ $serie['label'] }}</span>
        @endforeach
    </div>
</div>
