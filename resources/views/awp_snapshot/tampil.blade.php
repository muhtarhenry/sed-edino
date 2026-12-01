@extends('layouts.app', ['judul' => 'Snapshot #'.$snapshot->id])

@section('isi')
<header>
  <h1>Snapshot #{{ $snapshot->id }}</h1>
  <p class="lead">
    {{ $snapshot->fy->kode }} · Semester {{ $snapshot->semester }} · Dibuat {{ \App\Support\Waktu::tampil($snapshot->created_at) }} oleh {{ $snapshot->pembuat?->name ?? '-' }}
    @if ($snapshot->catatan) · {{ $snapshot->catatan }} @endif
  </p>
</header>
<main class="ro">
  <div class="toolbar noprint">
    <a class="btn" href="{{ route('awp.snapshot') }}">← Daftar snapshot</a>
    <a class="btn" href="{{ route('awp.snapshot.banding', ['a' => $snapshot->id, 'b' => 'sekarang']) }}">Bandingkan dengan sekarang</a>
    <button class="btn" type="button" onclick="window.print()"><x-ikon nama="cetak" /> Cetak</button>
  </div>

  @include('awp.tabel', ['tabel' => $snapshot->isi])
</main>
@endsection
