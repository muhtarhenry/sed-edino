@extends('layouts.app', ['judul' => 'Aktual anggaran'])

@section('isi')
<header>
  <h1>Aktual bulanan {{ $fy->kode }}</h1>
  <p class="lead">Actual spending per budget line dari laporan manajemen, dalam AUD, per bulan laporan. Settlement bisa terlambat, jadi aktual tidak dicocokkan ke sub-kegiatan. Kosongkan sel untuk menghapus.</p>
</header>
<main>
  <p><a href="{{ route('anggaran') }}">← Ringkasan anggaran</a></p>
  @include('pesan')
  <form method="post" action="{{ route('anggaran.aktual.simpan') }}">
    @csrf @method('put')
    <div class="tablewrap"><table class="plain">
      <thead><tr><th>Budget line</th>@foreach ($bulan as $b)<th>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $b)->translatedFormat('M y') }}</th>@endforeach</tr></thead>
      <tbody>
      @foreach ($lines as $l)
        <tr @class(['nonaktif' => ! $l->aktif])>
          <td>{{ $l->nama }}</td>
          @foreach ($bulan as $b)
            <td><input type="number" min="0" step="0.01" name="aktual[{{ $l->id }}][{{ $b }}]" value="{{ isset($nilai[$l->id.'|'.$b]) ? (float) $nilai[$l->id.'|'.$b] : '' }}" aria-label="{{ $l->nama }} {{ $b }}" style="width:110px"></td>
          @endforeach
        </tr>
      @endforeach
      </tbody>
    </table></div>
    <button class="btn" type="submit">Simpan aktual</button>
  </form>
</main>
@endsection
