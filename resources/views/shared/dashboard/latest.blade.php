{{-- Últimos registros con el chip de estado calculado por la regla de negocio. --}}
@if(empty($items))
    <p class="text-secondary">Todavía no hay membresías registradas.</p>
@else
    <ul class="dash-latest">
        @foreach($items as $item)
            <li>
                <div class="dash-latest__main">
                    <strong>#{{ $item['id'] }} · {{ $item['plan'] }}</strong>
                    <div class="dash-latest__sub">@if($showMember ?? true){{ $item['member'] }} · @endif{{ $item['sede'] }} · {{ $item['created_at'] }}</div>
                </div>
                <span class="dash-chip dash-tone-{{ $item['status']['tone'] }}">{{ $item['status']['label'] }}</span>
            </li>
        @endforeach
    </ul>
@endif
