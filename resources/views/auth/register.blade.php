@extends('layouts.public')
@section('title', 'Crear cuenta')
@section('content')
<div class="container ui-page">
    <div class="ui-auth ui-auth--wide">
        <div class="ui-auth__header">
            <span class="ui-auth__badge"><img src="{{ asset('assets/img/logo-blanco.png') }}" alt="" width="48" height="48"></span>
            <h1 class="ui-auth__title">Crear cuenta</h1>
            <p class="ui-auth__subtitle">Regístrate para elegir tu plan y tu sede.</p>
        </div>
        <div class="ui-card"><div class="ui-card__body">
            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="name">Nombre completo</label><input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label" for="username">Nombre de usuario</label><input class="form-control @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" required maxlength="255" autocomplete="username">@error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label" for="cedula">Cédula</label><input class="form-control @error('cedula') is-invalid @enderror" id="cedula" name="cedula" value="{{ old('cedula') }}" required>@error('cedula')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label" for="phone">Teléfono</label><input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel">@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-12"><label class="form-label" for="email">Correo electrónico</label><input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label" for="password">Contraseña</label><input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" required autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label" for="password_confirmation">Confirmar contraseña</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
                    <div class="col-12"><div class="form-check"><input class="form-check-input @error('privacy_consent') is-invalid @enderror" type="checkbox" id="privacy_consent" name="privacy_consent" value="1" @checked(old('privacy_consent')) required><label class="form-check-label small" for="privacy_consent">Autorizo el tratamiento de mis datos personales para gestionar mi cuenta y membresía, conforme a la <a href="{{ route('privacy.policy') }}" target="_blank" rel="noopener noreferrer">política de privacidad</a>.</label>@error('privacy_consent')<div class="invalid-feedback">{{ $message }}</div>@enderror</div></div>
                </div>
                <button class="btn btn-primary w-100 mt-4">Registrarme</button>
            </form>
        </div></div>
        <p class="ui-auth__switch">¿Ya tienes cuenta? <a href="{{ route('login') }}">Iniciar sesión</a></p>
    </div>
</div>
@endsection
