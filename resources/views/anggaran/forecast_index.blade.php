@extends('layouts.app', ['judul' => 'Forecast anggaran'])

@section('isi')
<header>
  <h1>Forecast per kode budget {{ $fy->kode }}</h1>
  <p class="lead">Pilih kode budget untuk mengisi forecast per bulan. Setiap kode budget dipegang PIC-nya.</p>
</header>
<main>
  <p><a href="{{ route('anggaran') }}">← Ringkasan anggaran</a></p>
  @include('pesan')

  @if ($lines->isEmpty())
    <p class="alert err">Belum ada kode budget yang menjadi tanggung jawab Anda.</p>
  @else
  <div class="tablewrap"><table class="plain">
    <thead><tr><th>Kode budget</th><th>Tema</th><th>PIC</th><th>Anggaran (AUD)</th><th></th></tr></thead>
    <tbody>
    @foreach ($lines as $l)
      <tr @class(['nonaktif' => ! $l->aktif])>
        <td>{{ $l->nama }}{{ $l->kode ? ' ('.$l->kode.')' : '' }}{{ $l->aktif ? '' : ' · nonaktif' }}</td>
        <td>{{ $l->tema()?->label ?? '–' }}</td>
        <td>{{ $l->namaPic() ?? '–' }}</td>
        <td>{{ $l->anggaran_aud === null ? '–' : number_format($l->anggaran_aud, 2, ',', '.') }}</td>
        <td><a href="{{ route('anggaran.forecast', $l) }}">Isi forecast</a></td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  @endif
</main>
@endsection
