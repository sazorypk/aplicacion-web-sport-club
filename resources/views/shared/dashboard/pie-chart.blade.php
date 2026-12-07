{{-- Gráfico de dona de membresías por plan (Chart.js). --}}
@php
    $palette = ['#5c6bc0', '#26a69a', '#ffa726', '#e50914', '#3b6fd4', '#8d6e63'];
    $total = array_sum(array_column($items, 'value'));
    $colors = array_map(fn ($index) => $palette[$index % count($palette)], array_keys($items));
    $chart = ['type' => 'doughnut', 'labels' => array_column($items, 'label'), 'values' => array_column($items, 'value'), 'colors' => $colors];
@endphp
<div class="dash-card">
    <div class="dash-card__title">Membresías por plan</div>
    @if($total === 0)
        <p class="text-secondary mb-0">Todavía no hay membresías registradas.</p>
    @else
        <div class="dash-pie">
            <div class="dash-pie__chart">
                <canvas data-chart='@json($chart)' role="img" aria-label="Distribución de membresías por plan"></canvas>
                <div class="dash-pie__total"><strong>{{ $total }}</strong><span>membresías</span></div>
            </div>
            <div class="dash-legend">
                @foreach($items as $index => $item)
                    <span class="dash-legend__item"><span class="dash-legend__swatch" style="background: {{ $colors[$index] }}"></span>{{ $item['label'] }} · {{ $item['value'] }} ({{ round($item['value'] / $total * 100) }}%)</span>
                @endforeach
            </div>
        </div>
    @endif
</div>
