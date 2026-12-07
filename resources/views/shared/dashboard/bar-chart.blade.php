{{-- Gráfico de barras de membresías por mes: nuevas, activas y canceladas. --}}
@php
    $series = [
        ['key' => 'new', 'label' => 'Nuevas', 'color' => '#3b6fd4'],
        ['key' => 'active', 'label' => 'Activas', 'color' => '#2e9d55'],
        ['key' => 'cancelled', 'label' => 'Canceladas', 'color' => '#e50914'],
    ];
    $width = 360; $height = 200; $left = 28; $bottom = 24; $top = 10;
    $plotHeight = $height - $bottom - $top;
    $maximum = max(1, ...array_map(fn ($month) => max($month['new'], $month['active'], $month['cancelled']), $data));
    $step = max(1, (int) ceil($maximum / 4));
    $maximum = $step * 4;
    $groupWidth = ($width - $left) / max(1, count($months));
    $barWidth = min(12, ($groupWidth - 10) / count($series));
@endphp
<div class="dash-card">
    <div class="dash-card__title">Membresías por mes</div>
    <svg class="dash-chart" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="Membresías nuevas, activas y canceladas en los últimos {{ count($months) }} meses">
        @for($tick = 0; $tick <= 4; $tick++)
            @php($y = $top + $plotHeight - ($tick / 4) * $plotHeight)
            <line class="grid" x1="{{ $left }}" x2="{{ $width }}" y1="{{ $y }}" y2="{{ $y }}"/>
            <text x="{{ $left - 6 }}" y="{{ $y + 4 }}" text-anchor="end">{{ $tick * $step }}</text>
        @endfor
        @foreach($months as $index => $label)
            @php($groupStart = $left + $index * $groupWidth + ($groupWidth - $barWidth * count($series)) / 2)
            @foreach($series as $position => $serie)
                @php($value = $data[$index][$serie['key']])
                @php($barHeight = $value / $maximum * $plotHeight)
                <rect x="{{ $groupStart + $position * $barWidth }}" y="{{ $top + $plotHeight - $barHeight }}" width="{{ $barWidth - 2 }}" height="{{ $barHeight }}" rx="2" fill="{{ $serie['color'] }}"><title>{{ $label }} · {{ $serie['label'] }}: {{ $value }}</title></rect>
            @endforeach
            <text x="{{ $left + $index * $groupWidth + $groupWidth / 2 }}" y="{{ $height - 6 }}" text-anchor="middle">{{ $label }}</text>
        @endforeach
    </svg>
    <div class="dash-legend">
        @foreach($series as $serie)
            <span class="dash-legend__item"><span class="dash-legend__swatch" style="background: {{ $serie['color'] }}"></span>{{ $serie['label'] }}</span>
        @endforeach
    </div>
</div>
