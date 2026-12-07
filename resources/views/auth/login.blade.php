@extends('layouts.public')
@section('title', 'Iniciar sesión')
@section('content')
<div class="container ui-page">
    <div class="ui-auth">
        <div class="ui-auth__header">
            <span class="ui-auth__badge"><img src="{{ asset('assets/img/logo-blanco.png') }}" alt="" width="48" height="48"></span>
            <h1 class="ui-auth__title">Iniciar sesión</h1>
            <p class="ui-auth__subtitle">Entra con tu nombre de usuario para ver tu panel.</p>
        </div>
        <div class="ui-card"><div class="ui-card__body">
            @if(session('status'))<div class="ui-alert ui-alert--success" role="status">{{ session('status') }}</div>@endif
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="username">Nombre de usuario</label>
                    <input class="form-control @error('username') is-invalid @enderror" id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username">
                    @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <label class="form-label" for="password">Contraseña</label>
                        @if(Route::has('password.request'))<a class="small" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>@endif
                    </div>
                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" required autocomplete="current-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-check mb-3"><input class="form-check-input" id="remember" type="checkbox" name="remember"><label class="form-check-label" for="remember">Recordarme</label></div>
                <button class="btn btn-primary w-100">Entrar</button>
            </form>
        </div></div>
        <p class="ui-auth__switch">¿Aún no tienes cuenta? <a href="{{ route('register') }}">Crear cuenta</a></p>
    </div>
</div>
@endsection
