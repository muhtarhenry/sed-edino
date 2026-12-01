@if (session('pesan'))<p class="alert ok" role="status">{{ session('pesan') }}</p>@endif
@if (session('galat'))<p class="alert err" role="alert">{{ session('galat') }}</p>@endif
@if ($errors->any())
  <div class="alert err" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif
