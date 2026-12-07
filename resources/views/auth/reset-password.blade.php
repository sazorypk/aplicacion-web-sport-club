@extends('layouts.public')

@section('title', 'Crear nueva contraseña | Sport Club')

@section('content')
<div class="container ui-page">
    <div class="ui-auth">
        <div class="ui-auth__header"><span class="ui-auth__badge"><img src="{{ asset('assets/img/logo-blanco.png') }}" alt="" width="48" height="48"></span></div>
            <div class="ui-card">
                <div class="ui-card__body">
                    <h1 class="ui-auth__title mb-3">Crear nueva contraseña</h1>
                    <form method="POST" action="{{ route('password.store') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $request->route('token') }}">
                        <div class="mb-3">
                            <label class="form-label" for="email">Correo electrónico</label>
                            <input class="form-control" id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="email">
                            @error('email')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">Nueva contraseña</label>
                            <input class="form-control" id="password" type="password" name="password" required autocomplete="new-password">
                            @error('password')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password_confirmation">Confirmar contraseña</label>
                            <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                            @error('password_confirmation')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary" type="submit">Guardar contraseña</button>
                        <a class="btn btn-light-outline" href="{{ route('login') }}">Volver a iniciar sesión</a>
                    </form>
                </div>
            </div>
    </div>
</div>
@endsection
