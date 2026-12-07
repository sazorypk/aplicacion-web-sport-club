<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sport Club')</title>
    <link rel="icon" href="{{ asset('assets/img/logo.ico') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/public-header.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-ui.css') }}">
    @stack('styles')
</head>
<body class="app-body">
@guest
    @include('layouts.public-header')
@else
    @php
        $isMaster = auth()->user()->role === 'master';
        $navigation = $isMaster
            ? [
                ['route' => 'admin.dashboard', 'label' => 'Panel maestro', 'active' => 'admin.dashboard'],
                ['route' => 'admin.miembros.index', 'label' => 'Miembros', 'active' => 'admin.miembros.*'],
                ['route' => 'admin.planes.index', 'label' => 'Planes', 'active' => 'admin.planes.*'],
                ['route' => 'admin.privacy-requests.index', 'label' => 'Privacidad', 'active' => 'admin.privacy-requests.*'],
                ['route' => 'clima', 'label' => 'Clima', 'active' => 'clima'],
            ]
            : [
                ['route' => 'dashboard', 'label' => 'Mi panel', 'active' => 'dashboard'],
                ['route' => 'mi-membresia.index', 'label' => 'Mi membresía', 'active' => 'mi-membresia.*'],
                ['route' => 'clima', 'label' => 'Clima', 'active' => 'clima'],
            ];
    @endphp
    <nav class="navbar navbar-expand-lg navbar-dark app-nav" aria-label="Navegación de la cuenta">
        <div class="container">
            <a class="navbar-brand me-lg-4" href="{{ $isMaster ? route('admin.dashboard') : route('dashboard') }}">
                <img src="{{ asset('assets/img/logo-blanco.png') }}" alt="Sport Club" class="app-nav__logo" width="84" height="84">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#app-nav-menu" aria-controls="app-nav-menu" aria-expanded="false" aria-label="Abrir menú de la cuenta">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="app-nav-menu">
                <ul class="navbar-nav">
                    @foreach($navigation as $item)
                        @php($isActive = request()->routeIs($item['active']))
                        <li class="nav-item"><a @class(['nav-link', 'active' => $isActive]) href="{{ route($item['route']) }}" @if($isActive) aria-current="page" @endif>{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
                <div class="app-nav__account ms-lg-auto">
                    <a @class(['app-nav__user', 'active' => request()->routeIs('profile.*')]) href="{{ route('profile.edit') }}">
                        <x-ui.avatar :user="auth()->user()" size="sm" :photo="true" />
                        <span class="app-nav__user-name">{{ auth()->user()->name }}<small>Mi perfil</small></span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-light">Cerrar sesión</button></form>
                </div>
            </div>
        </div>
    </nav>
@endguest
<main>@yield('content')</main>
<footer class="app-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; {{ date('Y') }} Sport Club</span>
        <a href="{{ route('privacy.policy') }}">Política de privacidad</a>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
