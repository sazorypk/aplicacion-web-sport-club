@extends('layouts.public')
@section('title', 'Editar plan')
@section('content')
<div class="container ui-page ui-page--narrow">
    <x-ui.page-header title="Editar plan" :subtitle="$plan->name" :back="route('admin.planes.index')" back-label="Volver a planes" />
    <form class="ui-card" method="POST" action="{{ route('admin.planes.update', $plan) }}">@method('PUT')@include('admin.plans._form')</form>
</div>
@endsection
