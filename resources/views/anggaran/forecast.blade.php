@extends('layouts.app', ['judul' => 'Forecast kode budget'])

@section('isi')
<header>
  <h1>Forecast: {{ $line->nama }}{{ $line->kode ? ' ('.$line->kode.')' : '' }}</h1>
  <p class="lead">PIC: {{ $line->namaPic() ?? 'belum ada' }} · Tema: {{ $line->tema()?->label ?? 'belum ada' }}. Isi jumlah forecast per bulan dalam IDR untuk tiap sub-kegiatan. Bisa diubah setiap awal bulan. Kurs terkini: {{ $kurs ? number_format($kurs->idr_per_aud, 0, ',', '.').' IDR per AUD' : 'belum ada' }}.</p>
</header>
<main>
  <p><a href="{{ route('anggaran.forecast.index') }}">← Daftar kode budget</a></p>
  @include('pesan')

  @if (! $line->aktif)
    <p class="alert err">Kode budget ini nonaktif. Forecast yang sudah ada tetap tampil, tetapi jumlah baru tidak bisa ditambahkan.</p>
  @endif

  @if ($subs->isEmpty())
    <p class="alert err">Belum ada sub-kegiatan di tema ini. Tambahkan dulu di Susun AWP.</p>
  @else
  <form method="post" action="{{ route('anggaran.forecast.simpan', $line) }}">
    @csrf
    <div class="tablewrap"><table class="plain">
      <thead><tr><th>Sub-kegiatan</th>@foreach ($bulan as $b)<th>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $b)->translatedFormat('M y') }}</th>@endforeach<th>Total (IDR)</th></tr></thead>
      <tbody>
      @foreach ($subs as $s)
        <tr>
          <td>{{ $s->nama ?: '(tanpa nama)' }}</td>
          @foreach ($bulan as $b)
            <td><input type="number" min="0" step="1" name="nilai[{{ $s->id }}][{{ $b }}]" value="{{ isset($nilai[$s->id][$b]) ? (int) $nilai[$s->id][$b] : '' }}" aria-label="{{ $s->nama }} {{ $b }}" style="width:110px" @disabled(! $line->aktif && ! isset($nilai[$s->id][$b]))></td>
          @endforeach
          <td>{{ number_format(array_sum($nilai[$s->id] ?? []), 0, ',', '.') }}</td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    <p class="hint">Simpan menggantikan forecast kode budget ini untuk sub-kegiatan di atas. Kosongkan sel untuk menghapus.</p>
    <button class="btn" type="submit">Simpan forecast</button>
  </form>
  @endif
</main>
@endsection
