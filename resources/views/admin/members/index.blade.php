@extends('layouts.public')
@section('title', 'Miembros registrados')
@section('content')
@php
    $currentMembershipOf = fn ($member) => $member->memberships->first(fn ($item) => in_array($item->status, ['active', 'pending'], true)) ?? $member->memberships->first();
    $filterUrl = fn (?string $key) => route('admin.miembros.index', array_filter(['buscar' => $search ?: null, 'estado' => $key]));
@endphp
<div class="container ui-page">
    <x-ui.page-header title="Miembros registrados" subtitle="Consulta los datos de cada persona y gestiona sus membresías." :back="route('admin.dashboard')" :count="$counts['todos']" />

    @include('shared.flash')

    <section class="ui-card" aria-label="Listado de miembros">
        <div class="ui-toolbar">
            <form class="ui-search" method="GET" action="{{ route('admin.miembros.index') }}" role="search">
                @if($status)<input type="hidden" name="estado" value="{{ $status }}">@endif
                <label class="visually-hidden" for="buscar">Buscar miembros</label>
                <input class="form-control" id="buscar" name="buscar" type="search" value="{{ $search }}" placeholder="Nombre, usuario, correo, cédula o teléfono">
                <button class="btn btn-primary" type="submit">Buscar</button>
            </form>
            @if($search !== '' || $status)
                <a class="btn btn-sm btn-light-outline" href="{{ route('admin.miembros.index') }}">Limpiar filtros</a>
            @endif
        </div>

        <nav class="ui-filters" aria-label="Filtrar por estado de la membresía">
            <a class="ui-filter" href="{{ $filterUrl(null) }}" @if(! $status) aria-current="true" @endif>Todos <span class="ui-filter__count">{{ $counts['todos'] }}</span></a>
            @foreach($statusFilters as $key => $filter)
                <a class="ui-filter tone-{{ $filter['tone'] }}" href="{{ $filterUrl($key) }}" @if($status === $key) aria-current="true" @endif>
                    <span class="ui-filter__dot" aria-hidden="true"></span>{{ $filter['label'] }} <span class="ui-filter__count">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        @if($members->isEmpty())
            <x-ui.empty-state :title="$search !== '' || $status ? 'No hay miembros con estos filtros' : 'No hay usuarios registrados'" icon="🔍">
                @if($search !== '' || $status)
                    <a href="{{ route('admin.miembros.index') }}">Ver todos los miembros</a>
                @endif
            </x-ui.empty-state>
        @else
            <table class="ui-table ui-table--stack">
                <thead>
                    <tr><th scope="col">Miembro</th><th scope="col">Documento</th><th scope="col">Teléfono</th><th scope="col">Membresía actual</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach($members as $member)
                        @php($currentMembership = $currentMembershipOf($member))
                        <tr>
                            <td class="ui-table__primary">
                                <div class="ui-person">
                                    <x-ui.avatar :user="$member" />
                                    <div style="min-width: 0">
                                        <div class="ui-person__name">
                                            {{ $member->name }}
                                            @if($member->is(auth()->user()))
                                                <span class="ui-chip ui-chip--plain tone-info">Tu cuenta</span>
                                            @elseif($member->role === 'master')
                                                <span class="ui-chip ui-chip--plain tone-indigo">Cuenta maestra</span>
                                            @endif
                                        </div>
                                        <div class="ui-person__meta">@if($member->username){{ '@'.$member->username }} · @endif{{ $member->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Documento">{{ $member->cedula ?: '—' }}</td>
                            <td data-label="Teléfono">{{ $member->phone ?: '—' }}</td>
                            <td data-label="Membresía">
                                @if($currentMembership)
                                    <div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 justify-content-end justify-content-md-start">
                                            <span class="fw-semibold">{{ $currentMembership->plan->name }}</span>
                                            <x-ui.status-chip :membership="$currentMembership" />
                                        </div>
                                        <span class="ui-sub">{{ $currentMembership->sede->name }}@if($currentMembership->end_date) · vence {{ $currentMembership->end_date->format('d/m/Y') }}@endif</span>
                                    </div>
                                @else
                                    <span class="text-secondary">Sin membresía</span>
                                @endif
                            </td>
                            <td class="ui-table__actions">
                                @if($member->memberships->isNotEmpty() || $member->role !== 'master')
                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#member-{{ $member->id }}">
                                        Gestionar <span class="visually-hidden">a {{ $member->name }}</span>
                                    </button>
                                @else
                                    <span class="text-secondary small">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @if($members->hasPages())
        <div class="mt-4 d-flex justify-content-center">{{ $members->links() }}</div>
    @endif
</div>

{{-- Ventanas para gestionar cada miembro. --}}
@foreach($members as $member)
    @continue($member->memberships->isEmpty() && $member->role === 'master')
    <div class="modal fade" id="member-{{ $member->id }}" tabindex="-1" aria-labelledby="member-{{ $member->id }}-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="ui-person">
                        <x-ui.avatar :user="$member" />
                        <div>
                            <h2 class="modal-title fs-5" id="member-{{ $member->id }}-title">{{ $member->name }}</h2>
                            <div class="ui-person__meta">{{ $member->role === 'master' ? 'Administrador' : 'Miembro' }} · registrado el {{ $member->created_at?->format('d/m/Y') }}</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <dl class="ui-details mb-4">
                        <div><dt>Usuario</dt><dd>{{ $member->username ? '@'.$member->username : '—' }}</dd></div>
                        <div><dt>Correo</dt><dd>{{ $member->email }}</dd></div>
                        <div><dt>Cédula</dt><dd>{{ $member->cedula ?: '—' }}</dd></div>
                        <div><dt>Teléfono</dt><dd>{{ $member->phone ?: '—' }}</dd></div>
                    </dl>

                    <h3 class="h6 fw-bold mb-2">Membresías ({{ $member->memberships->count() }})</h3>
                    @forelse($member->memberships as $membership)
                        <div class="ui-membership">
                            <div class="ui-membership__head">
                                <div>
                                    <strong>#{{ $membership->id }} · {{ $membership->plan->name }}</strong>
                                    <span class="ui-sub">{{ $membership->sede->name }} · ${{ number_format($membership->price_at_signup, 0, ',', '.') }} COP @if($membership->start_date)· {{ $membership->start_date->format('d/m/Y') }} – {{ $membership->end_date?->format('d/m/Y') }}@else· creada el {{ $membership->created_at?->format('d/m/Y') }}@endif</span>
                                </div>
                                <x-ui.status-chip :membership="$membership" />
                            </div>
                            @if(in_array($membership->status, ['pending', 'active'], true))
                                <form class="mt-2" method="POST" action="{{ route('admin.membresias.cancelar', $membership) }}" onsubmit="return confirm('¿Deseas cancelar esta membresía? Se conservarán sus pagos.')">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Cancelar membresía</button>
                                </form>
                            @elseif($membership->status === 'cancelled')
                                <form class="mt-2 d-flex flex-wrap align-items-center gap-2" method="POST" action="{{ route('admin.membresias.destroy', $membership) }}" onsubmit="return confirm('¿Eliminar definitivamente esta membresía y todos sus pagos asociados? Esta acción no se puede deshacer.')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar membresía</button>
                                    <span class="small text-secondary">También borra sus pagos de forma permanente.</span>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-secondary mb-0">Este usuario todavía no tiene membresías.</p>
                    @endforelse

                    @if($member->role !== 'master')
                        <div class="ui-danger-zone">
                            <h3 class="h6 fw-bold mb-1">Eliminar cuenta</h3>
                            @if($member->memberships->isNotEmpty())
                                <p class="small text-secondary mb-0">Para borrar la cuenta, cancela y elimina cada membresía. Si solo la cancelas, conservas el historial.</p>
                            @else
                                <p class="small text-secondary mb-2">La cuenta se elimina de forma permanente.</p>
                                <form method="POST" action="{{ route('admin.miembros.destroy', $member) }}" onsubmit="return confirm('¿Eliminar definitivamente esta cuenta de usuario? Esta acción no se puede deshacer.')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit">Eliminar usuario</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-outline" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection
