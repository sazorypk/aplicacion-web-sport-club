@extends('layouts.public')

@section('title', 'Mi perfil | Sport Club')

@section('content')
<div class="container ui-page ui-page--narrow">
    <div class="d-flex align-items-center gap-3 mb-4">
        <x-ui.avatar :user="$user" size="lg" :photo="true" />
        <div class="flex-grow-1">
            <x-ui.page-header title="Mi perfil" subtitle="Administra tu información y la seguridad de tu cuenta." />
        </div>
    </div>
    <div class="ui-card"><div class="ui-card__body">@include('profile.partials.profile-photo-form')</div></div>
    <div class="ui-card"><div class="ui-card__body">@include('profile.partials.update-profile-information-form')</div></div>
    <div class="ui-card"><div class="ui-card__body">@include('profile.partials.update-password-form')</div></div>
    <div class="ui-card ui-card--danger"><div class="ui-card__body">@include('profile.partials.delete-user-form')</div></div>
</div>
@endsection
