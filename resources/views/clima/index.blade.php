@extends('layouts.public')
@section('title', 'Clima de sedes')
@section('content')
@php
    $describir = fn (?int $codigo) => match (true) {
        $codigo === null => 'Sin datos',
        $codigo === 0 => 'Despejado',
        $codigo <= 3 => 'Parcialmente nublado',
        $codigo <= 48 => 'Neblina',
        $codigo <= 67 => 'Lluvia',
        $codigo <= 77 => 'Nieve',
        $codigo <= 82 => 'Chubascos',
        default => 'Tormenta',
    };
    $panel = auth()->user()->role === 'master' ? route('admin.dashboard') : route('dashboard');
@endphp
<div class="container ui-page ui-page--narrow">
    <x-ui.page-header title="Clima de sedes" subtitle="Consulta el clima actual de cada sede para decidir si puedes entrenar al aire libre." :back="$panel" />

    @forelse($reportes as $reporte)
        @php($clima = $reporte['weather'])
        <article class="ui-card">
            <header class="ui-card__header">
                <div>
                    <h2 class="ui-card__title">{{ $reporte['sede']['name'] }}</h2>
                    <span class="ui-sub">{{ $reporte['sede']['city'] }}</span>
                </div>
                @if($reporte['available'])
                    <span class="ui-chip" style="--tone: {{ $clima['outdoor_suitable'] ? '#198754' : '#d97706' }}">{{ $clima['outdoor_suitable'] ? 'Apto para entrenar afuera' : 'Mejor entrenar bajo techo' }}</span>
                @endif
            </header>
            <div class="ui-card__body">
                @if($reporte['available'])
                    <dl class="ui-details">
                        <div><dt>Cielo</dt><dd>{{ $describir($clima['weather_code']) }}</dd></div>
                        <div><dt>Temperatura</dt><dd>{{ $clima['temperature_c'] }} °C</dd></div>
                        <div><dt>Humedad</dt><dd>{{ $clima['humidity_percent'] }} %</dd></div>
                        <div><dt>Precipitación</dt><dd>{{ $clima['precipitation_mm'] }} mm</dd></div>
                        <div><dt>Viento</dt><dd>{{ $clima['wind_speed_kmh'] }} km/h</dd></div>
                    </dl>
                    @if($clima['time'])
                        <p class="small text-secondary mt-3 mb-0">Actualizado: {{ \Illuminate\Support\Carbon::parse($clima['time'])->format('d/m/Y h:i a') }}</p>
                    @endif
                @else
                    <p class="mb-0 text-secondary">No pudimos consultar el clima de esta sede en este momento. Intenta de nuevo en unos minutos.</p>
                @endif
            </div>
        </article>
    @empty
        <div class="ui-card"><x-ui.empty-state title="No hay sedes activas." icon="☀️" /></div>
    @endforelse
</div>
@endsection
