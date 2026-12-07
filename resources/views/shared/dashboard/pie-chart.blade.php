{{-- Gráfico de torta (dona) de membresías por plan. --}}
@php
    $colors = ['#5c6bc0', '#26a69a', '#ffa726', '#e50914', '#3b6fd4', '#8d6e63'];
    $total = array_sum(array_column($items, 'value'));
    $radius = 60; $circumference = 2 * M_PI * $radius; $offset = 0;
@endphp
<div class="dash-card">
    <div class="dash-card__title">Membresías por plan</div>
    @if($total === 0)
        <p class="text-secondary mb-0">Todavía no hay membresías registradas.</p>
    @else
        <div class="dash-pie">
            <svg viewBox="0 0 160 160" role="img" aria-label="Distribución de membresías por plan">
                <g transform="rotate(-90 80 80)">
                    @foreach($items as $index => $item)
                        @php($length = $item['value'] / $total * $circumference)
                        <circle cx="80" cy="80" r="{{ $radius }}" fill="none" stroke="{{ $colors[$index % count($colors)] }}" stroke-width="32"
                                stroke-dasharray="{{ $length }} {{ $circumference - $length }}" stroke-dashoffset="{{ -$offset }}"><title>{{ $item['label'] }}: {{ $item['value'] }}</title></circle>
                        @php($offset += $length)
                    @endforeach
                </g>
                <text x="80" y="78" text-anchor="middle" font-size="22" font-weight="700" fill="#212529">{{ $total }}</text>
                <text x="80" y="96" text-anchor="middle" font-size="11" fill="#6c757d">membresías</text>
            </svg>
            <div class="dash-legend">
                @foreach($items as $index => $item)
                    <span class="dash-legend__item"><span class="dash-legend__swatch" style="background: {{ $colors[$index % count($colors)] }}"></span>{{ $item['label'] }} · {{ $item['value'] }} ({{ round($item['value'] / $total * 100) }}%)</span>
                @endforeach
            </div>
        </div>
    @endif
</div>
