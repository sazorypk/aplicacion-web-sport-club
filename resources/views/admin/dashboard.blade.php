@extends('layouts.public')

@section('title', 'Panel maestro')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@vite('resources/js/dashboard.js')
@endpush

@section('content')
<div class="container ui-page dash">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h1 class="mb-1 dash-greeting"><span class="dash-greeting__wave" aria-hidden="true">👋</span> Hola, {{ auth()->user()->name }}</h1>
            <p class="text-secondary mb-0">Rol: Administrador · Panel maestro de Sport Club.</p>
        </div>
        <div class="dash-actions">
            <a class="btn btn-primary" href="{{ route('admin.planes.index') }}">Administrar planes</a>
            <a class="btn btn-outline-primary" href="{{ route('admin.miembros.index') }}">Ver miembros</a>
            <a class="btn btn-outline-primary" href="{{ route('admin.privacy-requests.index') }}">Solicitudes de privacidad</a>
        </div>
    </div>

    @if($dashboard['alerts'] > 0)
        <div class="dash-alert mt-4" role="status">
            <span class="dash-alert__icon" aria-hidden="true">🔔</span>
            <span class="flex-grow-1">Hay {{ $dashboard['alerts'] }} alerta(s) de vencimiento o pago pendiente.</span>
            <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.miembros.index') }}">Ver miembros</a>
        </div>
    @endif

    <h2 class="dash-section-title">Indicadores del club</h2>
    @include('shared.dashboard.kpis', ['items' => $dashboard['metrics']])

    <h2 class="dash-section-title">Comparativo del mes</h2>
    @include('shared.dashboard.kpis', ['items' => array_map(fn ($item) => $item + ['tone' => $item['format'] === 'money' ? 'success' : 'info'], $dashboard['comparison'])])

    <div class="dash-charts">
        @include('shared.dashboard.bar-chart', ['months' => $dashboard['months'], 'data' => $dashboard['membershipsByMonth']])
        @include('shared.dashboard.line-chart', ['months' => $dashboard['months'], 'values' => $dashboard['revenueByMonth']])
        @include('shared.dashboard.pie-chart', ['items' => $dashboard['byPlan']])
    </div>

    <h2 class="dash-section-title">Últimos registros</h2>
    @include('shared.dashboard.latest', ['items' => $dashboard['latest']])
</div>
@endsection
