@extends('layouts.app', ['judul' => 'Aktual anggaran'])

@section('isi')
<header>
  <h1>Aktual bulanan {{ $fy->kode }}</h1>
  <p class="lead">Actual spending per budget line dari laporan manajemen, dalam AUD, per bulan laporan. Settlement bisa terlambat, jadi aktual tidak dicocokkan ke sub-kegiatan. Kosongkan sel untuk menghapus.</p>
</header>
<main>
  <p><a href="{{ route('anggaran') }}">← Ringkasan anggaran</a></p>
  @include('pesan')

  @if (session('galat'))<p class="alert err">{{ session('galat') }}</p>@endif
  @if (session('aktual_galat'))
    <ul class="alert err">@foreach (session('aktual_galat') as $g)<li>{{ $g }}</li>@endforeach</ul>
  @endif

  @if ($pratinjau)
    <section class="card" id="pratinjau">
      <h2>Pratinjau unggahan</h2>
      <p class="hint">Hanya angka di pratinjau ini yang akan disimpan. Bulan dan budget line lain tidak berubah.</p>
      @if ($pratinjau['galat'])
        <ul class="alert err">@foreach ($pratinjau['galat'] as $g)<li>{{ $g }}</li>@endforeach</ul>
      @endif
      <div class="tablewrap"><table class="plain">
        <thead><tr><th>Budget line</th><th>Bulan</th><th>AUD</th></tr></thead>
        <tbody>
        @foreach ($pratinjau['baris'] as $b)
          @foreach ($b['bulan'] as $bulan => $jumlah)
            <tr><td>{{ $b['nama'] }}</td><td>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $bulan)->translatedFormat('M Y') }}</td><td>{{ number_format($jumlah, 2, ',', '.') }}</td></tr>
          @endforeach
        @endforeach
        </tbody>
      </table></div>
      <form method="post" action="{{ route('anggaran.aktual.simpan') }}" class="inline">
        @csrf @method('put')
        @foreach ($pratinjau['baris'] as $b)
          @foreach ($b['bulan'] as $bulan => $jumlah)
            <input type="hidden" name="aktual[{{ $b['line'] }}][{{ $bulan }}]" value="{{ $jumlah }}">
          @endforeach
        @endforeach
        <button class="btn" type="submit">Konfirmasi dan simpan</button>
      </form>
      <form method="post" action="{{ route('anggaran.aktual.batal') }}" class="inline">
        @csrf
        <button class="btn" type="submit">Batal</button>
      </form>
    </section>
  @endif

  <section class="card" id="unggah">
    <h2>Unggah dari .xlsx</h2>
    <p class="hint">Sheet pertama. Baris pertama berisi judul; kolom A kode budget atau nama budget line; kolom berikutnya berisi bulan (format 2026-07) dan angka AUD.</p>
    <form method="post" action="{{ route('anggaran.aktual.unggah') }}" enctype="multipart/form-data" class="inline">
      @csrf
      <input type="file" name="berkas" accept=".xlsx" required aria-label="Berkas .xlsx">
      <button class="btn" type="submit">Unggah dan pratinjau</button>
    </form>
  </section>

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
