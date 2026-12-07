@csrf
<div class="ui-card__body">
    <div class="row g-3">
        <div class="col-md-7">
            <label class="form-label" for="name">Nombre</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" required maxlength="255" value="{{ old('name', $plan->name ?? '') }}">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-5">
            <label class="form-label" for="price">Precio mensual (COP)</label>
            <div class="input-group">
                <span class="input-group-text">$</span>
                <input class="form-control @error('price') is-invalid @enderror" id="price" name="price" type="number" min="0" step="100" required value="{{ old('price', $plan->price ?? '') }}">
            </div>
            @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="description">Descripción</label>
            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3">{{ old('description', $plan->description ?? '') }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-5">
            <label class="form-label" for="discipline_limit">Número de disciplinas a elegir</label>
            <input class="form-control @error('discipline_limit') is-invalid @enderror" id="discipline_limit" name="discipline_limit" type="number" min="1" max="{{ count(\App\Models\Membership::DISCIPLINES) }}" value="{{ old('discipline_limit', $plan->discipline_limit ?? 1) }}" aria-describedby="discipline_limit_help">
            <div class="form-text" id="discipline_limit_help">Se aplica si el plan no incluye todas las disciplinas.</div>
            @error('discipline_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-7 d-flex flex-column justify-content-center gap-2">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="includes_all_disciplines" name="includes_all_disciplines" value="1" @checked(old('includes_all_disciplines', $plan->includes_all_disciplines ?? false))><label class="form-check-label" for="includes_all_disciplines">Incluye todas las disciplinas</label></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $plan->is_active ?? true))><label class="form-check-label" for="is_active">Disponible para inscripciones</label></div>
        </div>
    </div>
</div>
<div class="ui-card__footer">
    <a class="btn btn-light-outline" href="{{ route('admin.planes.index') }}">Cancelar</a>
    <button class="btn btn-primary">Guardar</button>
</div>
