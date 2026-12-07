@extends('layouts.public')
@section('title', 'Solicitudes de privacidad')
@section('content')
@php
    $statusChips = [
        'pending' => ['label' => 'Pendiente', 'tone' => 'warning'],
        'in_review' => ['label' => 'En revisión', 'tone' => 'info'],
        'completed' => ['label' => 'Atendida', 'tone' => 'success'],
    ];
@endphp
<div class="container ui-page">
    <x-ui.page-header title="Solicitudes de eliminación" subtitle="Revisa cada solicitud y contacta al titular antes de anonimizar su cuenta." :back="route('admin.dashboard')" :count="$requests->total()" />

    <div class="ui-alert ui-alert--info">
        <span class="ui-alert__icon" aria-hidden="true">ℹ</span>
        <div>La anonimización es irreversible: desactiva la cuenta y conserva las membresías y pagos simulados sin los datos directos del usuario. Revisa por separado posibles datos en correos, copias y registros de proveedores.</div>
    </div>

    @include('shared.flash')
    @if ($errors->anonymization->any())
        <div class="ui-alert ui-alert--danger" role="alert"><span class="ui-alert__icon" aria-hidden="true">!</span><div>{{ $errors->anonymization->first() }}</div></div>
    @endif

    <section class="ui-card" aria-label="Solicitudes de eliminación">
        @if($requests->isEmpty())
            <x-ui.empty-state title="No hay solicitudes de eliminación." icon="🛡️" />
        @else
            <table class="ui-table ui-table--stack">
                <thead>
                    <tr><th scope="col">Usuario</th><th scope="col">Fecha</th><th scope="col">Estado</th><th scope="col"><span class="visually-hidden">Acción</span></th></tr>
                </thead>
                <tbody>
                    @foreach($requests as $item)
                        @php($chip = $statusChips[$item->status] ?? ['label' => 'Desconocido', 'tone' => 'secondary'])
                        <tr>
                            <td class="ui-table__primary">
                                <div class="ui-person__name">{{ $item->user?->name ?? 'Cuenta no disponible' }}</div>
                                <span class="ui-sub">{{ $item->status === 'completed' ? '—' : ($item->user?->email ?? '—') }}</span>
                            </td>
                            <td data-label="Fecha">{{ $item->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Estado"><x-ui.status-chip :label="$chip['label']" :tone="$chip['tone']" /></td>
                            <td class="ui-table__actions">
                                @if($item->status === 'pending')
                                    <form method="POST" action="{{ route('admin.privacy-requests.update', $item) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary">Marcar en revisión</button></form>
                                @elseif($item->status === 'in_review' && $item->user && $item->user->role !== 'master')
                                    <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#anonymize-{{ $item->id }}">Anonimizar cuenta</button>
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

    @if($requests->hasPages())
        <div class="mt-4 d-flex justify-content-center">{{ $requests->links() }}</div>
    @endif
</div>

@foreach($requests as $item)
    @continue(! ($item->status === 'in_review' && $item->user && $item->user->role !== 'master'))
    <div class="modal fade" id="anonymize-{{ $item->id }}" tabindex="-1" aria-labelledby="anonymize-{{ $item->id }}-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="{{ route('admin.privacy-requests.anonymize', $item) }}" onsubmit="return confirm('Esta acción es irreversible. ¿Anonimizar la cuenta y cancelar sus membresías activas o pendientes?')">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="anonymize-{{ $item->id }}-title">Anonimizar a {{ $item->user->name }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="text-secondary">Se desactivará la cuenta, se sustituirán sus datos de identificación y se cancelarán sus membresías activas o pendientes.</p>
                    <label class="form-label" for="admin-password-{{ $item->id }}">Tu contraseña</label>
                    <input class="form-control mb-3" id="admin-password-{{ $item->id }}" name="password" type="password" autocomplete="current-password" required>
                    <div class="form-check"><input class="form-check-input" id="confirm-{{ $item->id }}" name="confirm_anonymization" type="checkbox" value="1" required><label class="form-check-label" for="confirm-{{ $item->id }}">Confirmo la anonimización irreversible</label></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-outline" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Anonimizar cuenta</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
