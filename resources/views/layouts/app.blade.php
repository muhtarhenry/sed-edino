<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $judul ?? 'sed-edino' }} | AWP Unit SED</title>
  <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
</head>
<body>
@auth
  <div class="topbar"><div class="in">
    <span class="brand">AWP Unit SED</span>
    <nav>
      <a href="{{ route('susun') }}" @class(['on' => request()->routeIs('susun')])>Susun AWP</a>
      <a href="{{ route('awp') }}" @class(['on' => request()->routeIs('awp')])>AWP SED</a>
      @can('kelola')
        <a href="{{ route('pengguna') }}" @class(['on' => request()->routeIs('pengguna')])>Pengguna</a>
        <a href="{{ route('anggaran') }}" @class(['on' => request()->routeIs('anggaran*')])>Anggaran</a>
        <a href="{{ route('acuan') }}" @class(['on' => request()->routeIs('acuan')])>Data acuan</a>
        <a href="{{ route('masukan') }}" @class(['on' => request()->routeIs('masukan')])>Masukan</a>
      @endcan
    </nav>
    <span class="me">
      {{ auth()->user()->name }}
      <form method="post" action="{{ route('keluar') }}" style="display:inline">@csrf<button class="linkbtn" type="submit"><x-ikon nama="keluar" /> Keluar</button></form>
    </span>
  </div></div>
@endauth
@yield('isi')
@auth
  <script>window.MASUKAN_URL = @json(route('masukan.kirim'));</script>
  <script src="{{ asset('assets/masukan.js') }}?v={{ filemtime(public_path('assets/masukan.js')) }}" defer></script>
@endauth
</body>
</html>
