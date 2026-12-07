{{-- Gráfico de línea de la tendencia de ingresos (pagos con estado "paid") con Chart.js. --}}
@php
    $chart = ['type' => 'line', 'labels' => $months, 'values' => array_values($values), 'color' => '#2e9d55'];
@endphp
<div class="dash-card">
    <div class="dash-card__title">{{ $title ?? 'Tendencia de ingresos' }}</div>
    <div class="dash-chart">
        <canvas data-chart='@json($chart)' role="img" aria-label="{{ $title ?? 'Tendencia de ingresos' }} de los últimos {{ count($months) }} meses"></canvas>
    </div>
</div>
