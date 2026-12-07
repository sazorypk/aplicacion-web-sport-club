@extends('layouts.public')

@section('title', 'Bienvenido')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@vite('resources/js/dashboard.js')
@endpush

@section('content')
<div class="container py-5 dash">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div class="d-flex align-items-center gap-3">
            @if(auth()->user()->profile_photo_path)
                <img src="{{ route('profile.photo.show') }}" alt="Tu foto de perfil" class="rounded-circle object-fit-cover" width="72" height="72">
            @endif
            <div>
                <h1 class="h2 mb-1 dash-greeting"><span class="dash-greeting__wave" aria-hidden="true">👋</span> Bienvenido/a, {{ auth()->user()->name }}</h1>
                <p class="text-secondary mb-0">Rol: {{ auth()->user()->role === 'master' ? 'Administrador' : 'Miembro' }}</p>
            </div>
        </div>
        <div class="dash-actions">
            @if(auth()->user()->role === 'master')
                <a class="btn btn-primary" href="{{ route('admin.dashboard') }}">Ir al panel maestro</a>
            @else
                <a class="btn btn-primary" href="{{ route('mi-membresia.create') }}">Escoger un plan</a>
                <a class="btn btn-outline-primary" href="{{ route('mi-membresia.index') }}">Ver mi membresia</a>
            @endif
        </div>
    </div>

    @if(auth()->user()->role === 'master')
        <p class="mt-4">Desde el panel maestro puedes ver los indicadores del club, administrar los planes y consultar los miembros registrados.</p>
    @else
        @if($dashboard['alerts'] > 0)
            <div class="dash-alert mt-4" role="status">
                <span class="dash-alert__icon" aria-hidden="true">🔔</span>
                <span class="flex-grow-1">Tienes {{ $dashboard['alerts'] }} alerta(s): tu membresía está por vencer, vencida o con el pago pendiente.</span>
                <a class="btn btn-sm btn-outline-dark" href="{{ route('mi-membresia.index') }}">Ver mi membresía</a>
            </div>
        @endif

        @if($dashboard['currentMembership'])
            <div class="dash-card mt-4 d-flex flex-wrap align-items-center gap-3">
                <div class="flex-grow-1">
                    <div class="text-secondary small">Tu membresía actual</div>
                    <div class="fs-5 fw-semibold">{{ $dashboard['currentMembership']['plan'] }} · {{ $dashboard['currentMembership']['sede'] }}</div>
                    @if($dashboard['currentMembership']['end_date'])
                        <div class="small text-secondary">Vence el {{ $dashboard['currentMembership']['end_date'] }}</div>
                    @endif
                </div>
                <span class="dash-chip dash-tone-{{ $dashboard['currentMembership']['status']['tone'] }}">{{ $dashboard['currentMembership']['status']['label'] }}</span>
            </div>
        @else
            <p class="mt-4 mb-0">El siguiente paso es escoger el plan y la sede que prefieres.</p>
        @endif

        <h2 class="dash-section-title">Mis indicadores</h2>
        @include('shared.dashboard.kpis', ['items' => $dashboard['metrics']])

        <div class="dash-charts">
            @include('shared.dashboard.line-chart', ['months' => $dashboard['months'], 'values' => $dashboard['revenueByMonth'], 'title' => 'Mis pagos por mes'])
        </div>

        <h2 class="dash-section-title">Mis últimos registros</h2>
        @include('shared.dashboard.latest', ['items' => $dashboard['latest'], 'showMember' => false])
    @endif
</div>
@endsection
