@extends('layouts.app', ['judul' => 'Snapshot AWP'])

@section('isi')
<header>
  <h1>Snapshot AWP SED</h1>
  <p class="lead">Salinan AWP SED pada suatu waktu, untuk dibandingkan (mis. sebelum dan sesudah masukan Direktur). Snapshot dibuat dari halaman AWP SED.</p>
</header>
<main>
  <p><a href="{{ route('awp') }}">← Kembali ke AWP SED</a></p>

  @include('pesan')

  <section class="card">
    <h2>Bandingkan</h2>
    <form method="get" action="{{ route('awp.snapshot.banding') }}" class="inline">
      <label>Dari
        <select name="a" required>
          @foreach ($snapshot as $s)<option value="{{ $s->id }}">#{{ $s->id }} · {{ $s->fy->kode }} S{{ $s->semester }} · {{ \App\Support\Waktu::tampil($s->created_at) }}</option>@endforeach
        </select>
      </label>
      <label>Ke
        <select name="b" required>
          <option value="sekarang">AWP SED sekarang</option>
          @foreach ($snapshot as $s)<option value="{{ $s->id }}">#{{ $s->id }} · {{ $s->fy->kode }} S{{ $s->semester }} · {{ \App\Support\Waktu::tampil($s->created_at) }}</option>@endforeach
        </select>
      </label>
      <button class="btn" type="submit">Bandingkan</button>
    </form>
  </section>

  <section class="card">
    <h2>Daftar snapshot</h2>
    @if ($snapshot->isEmpty())
      <p class="muted">Belum ada snapshot. Buat dari halaman AWP SED dengan tombol "Simpan snapshot".</p>
    @else
    <div class="tablewrap">
    <table class="plain">
      <thead><tr><th>No</th><th>Tahun fiskal</th><th>Semester</th><th>Catatan</th><th>Dibuat</th><th>Oleh</th><th></th></tr></thead>
      <tbody>
      @foreach ($snapshot as $s)
        <tr>
          <td>#{{ $s->id }}</td>
          <td>{{ $s->fy->kode }}</td>
          <td>{{ $s->semester }}</td>
          <td>{{ $s->catatan ?: '-' }}</td>
          <td>{{ \App\Support\Waktu::tampil($s->created_at) }}</td>
          <td>{{ $s->pembuat?->name ?? '-' }}</td>
          <td>
            <a href="{{ route('awp.snapshot.tampil', $s) }}">Lihat</a> ·
            <a href="{{ route('awp.snapshot.banding', ['a' => $s->id, 'b' => 'sekarang']) }}">Bandingkan dengan sekarang</a>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
    </div>
    @endif
  </section>
</main>
@endsection
