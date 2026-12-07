@if(session('success'))<div class="ui-alert ui-alert--success" role="status"><span class="ui-alert__icon" aria-hidden="true">✓</span><div>{{ session('success') }}</div></div>@endif
@if(session('error'))<div class="ui-alert ui-alert--danger" role="alert"><span class="ui-alert__icon" aria-hidden="true">!</span><div>{{ session('error') }}</div></div>@endif
@if($errors->any())<div class="ui-alert ui-alert--danger" role="alert"><span class="ui-alert__icon" aria-hidden="true">!</span><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
