@extends('layouts.app', ['judul' => 'Forecast anggaran'])

@section('isi')
<header>
  <h1>Forecast anggaran: {{ $tema->label }}</h1>
  <p class="lead">Isi jumlah forecast per bulan dalam IDR, per sub-kegiatan dan budget line. Bisa diubah setiap awal bulan. Kurs terkini: {{ $kurs ? number_format($kurs->idr_per_aud, 0, ',', '.').' IDR per AUD' : 'belum ada' }}.</p>
</header>
<main>
  <p><a href="{{ route('susun') }}">← Susun AWP</a></p>
  @include('pesan')

  @if ($subs->isEmpty())
    <p class="alert err">Belum ada sub-kegiatan di tema ini. Tambahkan dulu di Susun AWP.</p>
  @else
  <form method="post" action="{{ route('anggaran.forecast.simpan', $tema) }}">
    @csrf
    <div class="tablewrap"><table class="plain">
      <thead><tr><th>Sub-kegiatan</th><th>Budget line</th>@foreach ($bulan as $b)<th>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $b)->translatedFormat('M y') }}</th>@endforeach<th>Total (IDR)</th></tr></thead>
      <tbody>
      @foreach ($baris as $i => $r)
        <tr>
          <td><select name="baris[{{ $i }}][sub]" aria-label="Sub-kegiatan baris {{ $i + 1 }}"><option value="">–</option>
            @foreach ($subs as $s)<option value="{{ $s->id }}" @selected($r['sub'] === $s->id)>{{ $s->nama ?: '(tanpa nama)' }}</option>@endforeach</select></td>
          <td><select name="baris[{{ $i }}][line]" aria-label="Budget line baris {{ $i + 1 }}"><option value="">–</option>
            @foreach ($lines as $l)<option value="{{ $l->id }}" @selected($r['line'] === $l->id)>{{ $l->nama }}{{ $l->kode ? ' ('.$l->kode.')' : '' }}</option>@endforeach</select></td>
          @foreach ($bulan as $b)
            <td><input type="number" min="0" step="1" name="baris[{{ $i }}][bulan][{{ $b }}]" value="{{ isset($r['bulan'][$b]) ? (int) $r['bulan'][$b] : '' }}" aria-label="{{ $b }} baris {{ $i + 1 }}" style="width:110px"></td>
          @endforeach
          <td>{{ number_format(array_sum($r['bulan'] ?? []), 0, ',', '.') }}</td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    <p class="hint">Simpan akan menggantikan seluruh forecast sub-kegiatan tema ini. Untuk menambah baris, simpan lalu buka lagi; satu baris kosong disediakan setiap kali halaman dibuka.</p>
    <button class="btn" type="submit">Simpan forecast</button>
  </form>
  @endif
</main>
@endsection
