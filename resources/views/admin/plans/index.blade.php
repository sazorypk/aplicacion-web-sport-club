@extends('layouts.public')
@section('title', 'Administrar planes')
@section('content')
<div class="container ui-page">
    <x-ui.page-header title="Planes" subtitle="Crea y edita los planes que los miembros pueden elegir." :back="route('admin.dashboard')" :count="$plans->total()">
        <a class="btn btn-primary" href="{{ route('admin.planes.create') }}">+ Nuevo plan</a>
    </x-ui.page-header>

    @include('shared.flash')

    <section class="ui-card" aria-label="Listado de planes">
        @if($plans->isEmpty())
            <x-ui.empty-state title="Aún no hay planes." icon="🏷️">
                <a href="{{ route('admin.planes.create') }}">Crea el primer plan</a>
            </x-ui.empty-state>
        @else
            <table class="ui-table ui-table--stack">
                <thead>
                    <tr><th scope="col">Plan</th><th scope="col">Precio mensual</th><th scope="col">Disciplinas</th><th scope="col">Estado</th><th scope="col">Inscripciones</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach($plans as $plan)
                        <tr>
                            <td class="ui-table__primary">
                                <div class="ui-person__name">{{ $plan->name }}</div>
                                @if($plan->description)<span class="ui-sub">{{ \Illuminate\Support\Str::limit($plan->description, 90) }}</span>@endif
                            </td>
                            <td data-label="Precio" class="fw-semibold">${{ number_format($plan->price, 0, ',', '.') }}</td>
                            <td data-label="Disciplinas">{{ $plan->includes_all_disciplines ? 'Todas' : $plan->discipline_limit }}</td>
                            <td data-label="Estado"><x-ui.status-chip :label="$plan->is_active ? 'Activo' : 'Inactivo'" :tone="$plan->is_active ? 'success' : 'secondary'" /></td>
                            <td data-label="Inscripciones">{{ $plan->memberships_count }}</td>
                            <td class="ui-table__actions">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.planes.edit', $plan) }}">Editar <span class="visually-hidden">{{ $plan->name }}</span></a>
                                <form method="POST" action="{{ route('admin.planes.destroy', $plan) }}" onsubmit="return confirm(@js('¿Eliminar el plan '.$plan->name.'? Esta acción no se puede deshacer.'))">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Eliminar <span class="visually-hidden">{{ $plan->name }}</span></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @if($plans->hasPages())
        <div class="mt-4 d-flex justify-content-center">{{ $plans->links() }}</div>
    @endif
</div>
@endsection
