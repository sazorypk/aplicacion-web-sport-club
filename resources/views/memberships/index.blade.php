@extends('layouts.public')
@section('title', 'Mi membresía')
@section('content')
<div class="container ui-page ui-page--narrow">
    <x-ui.page-header title="Mi membresía" subtitle="Consulta tu plan, tu sede, tus disciplinas y el estado de tus pagos." :back="route('dashboard')">
        @if(! $memberships->contains(fn ($m) => in_array($m->status, ['pending', 'active'])))
            <a class="btn btn-primary" href="{{ route('mi-membresia.create') }}">Elegir plan</a>
        @endif
    </x-ui.page-header>

    @include('shared.flash')

    @forelse($memberships as $membership)
        @php($lastPayment = $membership->payments->last())
        <article class="ui-card">
            <header class="ui-card__header">
                <div>
                    <h2 class="ui-card__title">{{ $membership->plan->name }} · {{ $membership->sede->name }}</h2>
                    <span class="ui-sub">Membresía #{{ $membership->id }}</span>
                </div>
                <x-ui.status-chip :membership="$membership" />
            </header>
            <div class="ui-card__body">
                <dl class="ui-details mb-3">
                    <div><dt>Precio registrado</dt><dd>${{ number_format($membership->price_at_signup, 0, ',', '.') }} COP</dd></div>
                    @if($membership->start_date)
                        <div><dt>Vigencia</dt><dd>{{ $membership->start_date->format('d/m/Y') }} – {{ $membership->end_date?->format('d/m/Y') }}</dd></div>
                    @endif
                    @if($lastPayment)
                        <div><dt>Último pago</dt><dd>{{ $lastPayment->status === 'paid' ? 'Pagado' : ucfirst($lastPayment->status) }} · Ref. {{ $lastPayment->reference }}</dd></div>
                    @endif
                </dl>

                @if($membership->plan->includes_all_disciplines)
                    <p class="mb-0">Incluye todas las disciplinas.</p>
                @elseif($membership->disciplines)
                    <p class="mb-0">Disciplinas: {{ implode(', ', $membership->disciplines) }}</p>
                @elseif($membership->discipline)
                    <p class="mb-0">Disciplina: {{ $membership->discipline }}</p>
                @else
                    <p class="mb-0 text-secondary">Disciplinas pendientes de selección.</p>
                @endif

                @if(! $membership->plan->includes_all_disciplines && in_array($membership->status, ['active', 'pending'], true) && count($membership->disciplines ?? ($membership->discipline ? [$membership->discipline] : [])) < $membership->plan->discipline_limit)
                    <form method="POST" action="{{ route('mi-membresia.disciplinas', $membership) }}" class="ui-membership mt-3">
                        @csrf @method('PATCH')
                        <fieldset>
                            <legend class="fs-6 fw-bold">Completa tu selección de disciplinas</legend>
                            <p class="small text-secondary">Tu plan incluye {{ $membership->plan->discipline_limit }} disciplinas. Selecciona esa cantidad para completar tu inscripción.</p>
                            <div class="ui-options">
                                @foreach(\App\Models\Membership::DISCIPLINES as $discipline)
                                    <div class="ui-option"><input type="checkbox" id="membership-{{ $membership->id }}-discipline-{{ $loop->index }}" name="disciplines[]" value="{{ $discipline }}" @checked(in_array($discipline, (array) old('disciplines', $membership->disciplines ?? ($membership->discipline ? [$membership->discipline] : [])), true))><label for="membership-{{ $membership->id }}-discipline-{{ $loop->index }}">{{ $discipline }}</label></div>
                                @endforeach
                            </div>
                            @error('disciplines')<div class="field-error">{{ $message }}</div>@enderror
                            @error('disciplines.*')<div class="field-error">{{ $message }}</div>@enderror
                            <button class="btn btn-sm btn-primary mt-3" type="submit">Guardar disciplinas</button>
                        </fieldset>
                    </form>
                @endif
            </div>
            @if($membership->status === 'pending')
                <div class="ui-card__footer justify-content-between align-items-center">
                    <span class="small text-secondary">Tu membresía se activa cuando registras el pago.</span>
                    <form method="POST" action="{{ route('mi-membresia.pago-simulado', $membership) }}">@csrf<button class="btn btn-success">Simular pago y activar</button></form>
                </div>
            @endif
        </article>
    @empty
        <div class="ui-card">
            <x-ui.empty-state title="Todavía no tienes una membresía." icon="🏋️">
                <p class="mb-3">Puedes elegir un plan cuando quieras.</p>
                <a class="btn btn-primary" href="{{ route('mi-membresia.create') }}">Elegir plan</a>
            </x-ui.empty-state>
        </div>
    @endforelse
</div>
@endsection
