@extends('layouts.public')
@section('title', 'Nuevo plan')
@section('content')
<div class="container ui-page ui-page--narrow">
    <x-ui.page-header title="Crear plan" subtitle="Define el nombre, el precio y las disciplinas del plan." :back="route('admin.planes.index')" back-label="Volver a planes" />
    <form class="ui-card" method="POST" action="{{ route('admin.planes.store') }}">@include('admin.plans._form')</form>
</div>
@endsection
