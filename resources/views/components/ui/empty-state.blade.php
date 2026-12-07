{{-- Mensaje para listas vacías. --}}
@props(['title', 'icon' => '📭'])
<div class="ui-empty">
    <div class="ui-empty__icon" aria-hidden="true">{{ $icon }}</div>
    <p class="ui-empty__title">{{ $title }}</p>
    @if($slot->isNotEmpty())
        <div>{{ $slot }}</div>
    @endif
</div>
