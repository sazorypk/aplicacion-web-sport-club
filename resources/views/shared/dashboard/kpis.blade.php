{{-- Tarjetas de indicadores: $items = [['label', 'value', 'format' => number|money|text, 'tone', 'hint'?], ...] --}}
<div class="dash-kpis">
    @foreach($items as $item)
        <div class="dash-kpi dash-tone-{{ $item['tone'] ?? 'info' }}">
            <div class="dash-kpi__label"><span class="dash-kpi__dot" aria-hidden="true"></span>{{ $item['label'] }}</div>
            <div class="dash-kpi__value {{ ($item['format'] ?? '') === 'text' ? 'dash-kpi__value--text' : '' }}">
                @switch($item['format'] ?? 'number')
                    @case('money') ${{ number_format((float) $item['value'], 0, ',', '.') }} @break
                    @case('text') {{ $item['value'] }} @break
                    @default {{ number_format((float) $item['value'], 0, ',', '.') }}
                @endswitch
            </div>
            @isset($item['change'])
                <div class="dash-kpi__hint">{{ $item['change'] }}</div>
            @endisset
        </div>
    @endforeach
</div>
