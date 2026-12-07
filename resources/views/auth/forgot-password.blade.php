@extends('layouts.public')

@section('title', 'Recuperar contraseña | Sport Club')

@section('content')
<div class="container ui-page">
    <div class="ui-auth">
        <div class="ui-auth__header"><span class="ui-auth__badge"><img src="{{ asset('assets/img/logo-blanco.png') }}" alt="" width="48" height="48"></span></div>
            <div class="ui-card">
                <div class="ui-card__body">
                    <h1 class="ui-auth__title mb-2">Recuperar contraseña</h1>
                    <p class="text-secondary small">Ingresa el correo de tu cuenta y te enviaremos un enlace para crear una nueva contraseña.</p>
                    @if (session('status'))
                        <div class="ui-alert ui-alert--success" role="status">{{ session('status') }}</div>
                    @endif
                    <form method="POST" action="{{ route('password.email') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="email">Correo electrónico</label>
                            <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                            @error('email')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary" type="submit">Enviar enlace de recuperación</button>
                        <a class="btn btn-light-outline" href="{{ route('login') }}">Volver a iniciar sesión</a>
                    </form>
                </div>
            </div>
    </div>
</div>
@endsection
