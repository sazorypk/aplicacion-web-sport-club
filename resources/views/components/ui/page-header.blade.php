{{-- Encabezado de página: título, descripción opcional, enlace para volver y acciones en el slot. --}}
@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Volver al panel', 'count' => null])
<header class="ui-page-header">
    <div>
        @if($back)
            <a href="{{ $back }}" class="ui-page-header__back"><span aria-hidden="true">←</span> {{ $backLabel }}</a>
        @endif
        <h1 class="ui-page-header__title">{{ $title }}@if(! is_null($count)) <span class="ui-count">{{ $count }}</span>@endif</h1>
        @if($subtitle)
            <p class="ui-page-header__subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @if($slot->isNotEmpty())
        <div class="ui-page-header__actions">{{ $slot }}</div>
    @endif
</header>
