@extends('layouts.public')
@section('title', 'Elegir membresía')
@section('content')
<div class="container ui-page ui-page--narrow">
    <x-ui.page-header title="Elige tu plan y sede" subtitle="Escoge el plan, la sede donde vas a entrenar y tus disciplinas." :back="route('dashboard')" />

    @include('shared.flash')

    <form class="ui-card" method="POST" action="{{ route('mi-membresia.store') }}">
        @csrf
        <div class="ui-card__body">
            <div class="row g-3">
                <div class="col-md-7">
                    <label class="form-label" for="plan_id">Plan</label>
                    <select class="form-select @error('plan_id') is-invalid @enderror" id="plan_id" name="plan_id" required>
                        <option value="">Selecciona un plan</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" data-all-disciplines="{{ $plan->includes_all_disciplines ? '1' : '0' }}" data-discipline-limit="{{ $plan->discipline_limit }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} — ${{ number_format($plan->price, 0, ',', '.') }}/mes</option>
                        @endforeach
                    </select>
                    @error('plan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="sede_id">Sede</label>
                    <select class="form-select @error('sede_id') is-invalid @enderror" id="sede_id" name="sede_id" required>
                        <option value="">Selecciona una sede</option>
                        @foreach($sedes as $sede)<option value="{{ $sede->id }}" @selected(old('sede_id') == $sede->id)>{{ $sede->name }}</option>@endforeach
                    </select>
                    @error('sede_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <fieldset id="discipline-field">
                        <legend class="form-label fs-6 mb-1">Disciplinas que deseas practicar</legend>
                        <p class="small text-secondary" id="discipline-hint">Selecciona las disciplinas correspondientes a tu plan.</p>
                        <div class="ui-options">
                            @foreach($disciplines as $discipline)
                                <div class="ui-option">
                                    <input type="checkbox" id="discipline-{{ $loop->index }}" name="disciplines[]" value="{{ $discipline }}" @checked(in_array($discipline, (array) old('disciplines', [])))>
                                    <label for="discipline-{{ $loop->index }}">{{ $discipline }}</label>
                                </div>
                            @endforeach
                        </div>
                        @error('disciplines')<div class="field-error">{{ $message }}</div>@enderror
                        @error('disciplines.*')<div class="field-error">{{ $message }}</div>@enderror
                    </fieldset>
                    <div class="ui-alert ui-alert--info mb-0" id="all-disciplines-message" hidden><span class="ui-alert__icon" aria-hidden="true">✓</span><div>Este plan incluye todas las disciplinas.</div></div>
                </div>
            </div>
        </div>
        <div class="ui-card__footer">
            <a class="btn btn-light-outline" href="{{ route('dashboard') }}">Cancelar</a>
            <button class="btn btn-primary">Continuar</button>
        </div>
    </form>
</div>
<script src="{{ asset('js/membership-selection.js') }}" defer></script>
@endsection
