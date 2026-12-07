{{-- Chip de estado con el color de la app móvil. Recibe una membresía (estado calculado) o un label y un tono. --}}
@props(['membership' => null, 'label' => null, 'tone' => 'secondary'])
@php
    if ($membership) {
        ['label' => $label, 'tone' => $tone] = app(\App\Services\DashboardData::class)->computedStatus($membership);
    }
@endphp
<span {{ $attributes->class(['ui-chip', 'tone-'.$tone]) }}>{{ $label }}</span>
