{{-- Gráfico de línea de la tendencia de ingresos (pagos con estado "paid"). --}}
@php
    $width = 360; $height = 200; $left = 10; $right = 10; $bottom = 24; $top = 18;
    $plotHeight = $height - $bottom - $top;
    $maximum = max(1, ...$values) * 1.15;
    $count = max(1, count($values));
    $stepX = $count > 1 ? ($width - $left - $right) / ($count - 1) : 0;
    $points = collect($values)->values()->map(fn ($value, $index) => [
        'x' => $left + $index * $stepX,
        'y' => $top + $plotHeight - ($value / $maximum) * $plotHeight,
        'value' => $value,
    ]);
    $line = $points->map(fn ($point) => round($point['x'], 1).','.round($point['y'], 1))->implode(' ');
    $area = $left.','.($top + $plotHeight).' '.$line.' '.($left + ($count - 1) * $stepX).','.($top + $plotHeight);
@endphp
<div class="dash-card">
    <div class="dash-card__title">{{ $title ?? 'Tendencia de ingresos' }}</div>
    <svg class="dash-chart" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $title ?? 'Tendencia de ingresos' }} de los últimos {{ count($months) }} meses">
        @for($tick = 0; $tick <= 3; $tick++)
            @php($y = $top + $plotHeight - ($tick / 3) * $plotHeight)
            <line class="grid" x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $y }}" y2="{{ $y }}"/>
        @endfor
        <polygon points="{{ $area }}" fill="rgba(46, 157, 85, .15)"/>
        <polyline points="{{ $line }}" fill="none" stroke="#2e9d55" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>
        @foreach($points as $index => $point)
            <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" fill="#2e9d55"><title>{{ $months[$index] }}: ${{ number_format($point['value'], 0, ',', '.') }}</title></circle>
            <text x="{{ $point['x'] }}" y="{{ $height - 6 }}" text-anchor="{{ $index === 0 ? 'start' : ($index === $count - 1 ? 'end' : 'middle') }}">{{ $months[$index] }}</text>
        @endforeach
    </svg>
</div>
