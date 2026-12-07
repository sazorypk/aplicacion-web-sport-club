{{-- Avatar con la foto de perfil o las iniciales del nombre. --}}
@props(['user', 'size' => null, 'photo' => false])
@php
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
@endphp
@if($photo && $user->profile_photo_path)
    <img src="{{ route('profile.photo.show') }}" alt="" {{ $attributes->class(['ui-avatar', 'ui-avatar--'.$size => $size]) }}>
@else
    <span {{ $attributes->class(['ui-avatar', 'ui-avatar--'.$size => $size]) }} aria-hidden="true">{{ $initials ?: '?' }}</span>
@endif
