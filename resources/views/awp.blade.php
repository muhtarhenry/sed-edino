@extends('layouts.app', ['judul' => 'AWP SED'])

@section('isi')
<header>
  <h1>AWP Unit SED</h1>
  <p class="lead">Gabungan AWP yang disusun spesialis, berurutan per tema. Hanya pilihan yang dipilih yang tampil. Halaman ini hanya untuk dibaca.</p>
  <p class="lead">{{ $semester }}</p>
</header>
<main class="ro">
  <div class="toolbar noprint">
    <a class="btn" href="{{ route('awp.csv') }}"><x-ikon nama="unduh" /> Unduh CSV</a>
    <button class="btn" type="button" onclick="window.print()"><x-ikon nama="cetak" /> Cetak</button>
    @can('kelola')
      <a class="btn" href="{{ route('awp.snapshot') }}">Snapshot dan perbandingan</a>
      <form method="post" action="{{ route('awp.snapshot.simpan') }}" class="inline">
        @csrf
        <input type="text" name="catatan" maxlength="255" placeholder="Catatan snapshot (opsional)" aria-label="Catatan snapshot">
        <button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan snapshot</button>
      </form>
    @endcan
  </div>
  <div class="noprint">@include('pesan')</div>

  @include('awp.tabel', ['tabel' => $tabel])
</main>
@endsection
