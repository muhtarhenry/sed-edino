@extends('layouts.app', ['judul' => 'Susun AWP'])

@section('isi')
<header>
  <h1>Susun AWP</h1>
  <p class="lead">Setiap tema punya tiga kegiatan. Pilih strategi, EOPO dan IO, progress markers, mitra, serta M atau T pada tiap baris. Pilihan yang tidak dipilih tampil samar dan tidak muncul di AWP SED. Isian tersimpan otomatis.</p>
</header>
<main>
@if ($temaBoleh->isEmpty())
  <p class="alert err">Akun Anda belum dihubungkan ke tema. Minta Amat mengatur tema Anda di menu Pengguna.</p>
@else
  @if ($tetap)
    {{-- Spesialis: tema sudah ditetapkan, jadi tampil sebagai judul, bukan pilihan. --}}
    <div class="tema-judul" data-tema-id="{{ $temaBoleh->first()->id }}">
      <span class="lbl">Tema {{ $fy->kode }}</span>
      <span class="nama">{{ $temaBoleh->first()->label }}</span>
    </div>
  @else
    <section class="filters" aria-label="Tema">
      <div class="field">
        <label class="lbl" for="theme">Tema {{ $fy->kode }}</label>
        <select id="theme"></select>
      </div>
    </section>
  @endif

  <div class="toolbar">
    @if ($tetap)<a class="btn" href="{{ route('anggaran.forecast', $temaBoleh->first()) }}">Forecast anggaran</a>@endif
    <button class="btn" id="btnCopy" type="button"><x-ikon nama="salin" /> Salin tabel (tema ini)</button>
    <button class="btn danger" id="btnReset" type="button"><x-ikon nama="hapus" /> <span>Kosongkan tema ini</span></button>
    <span class="progress" id="progress" aria-live="polite"></span>
    <span class="status" id="status" role="status"></span>
  </div>

  <h2 class="judul-awp" id="judulAwp"></h2>
  <div class="tablewrap">
    <table id="tbl" class="awp">
      <colgroup>
        <col style="width:19%"><col style="width:26%"><col style="width:31%"><col style="width:14%">
        <col style="width:58px"><col style="width:58px"><col style="width:58px"><col style="width:58px">
      </colgroup>
      <thead>
        <tr>
          <th rowspan="2">Activity Name</th>
          <th rowspan="2">Activity Description</th>
          <th rowspan="2">EOPOs, IOs, and Markers</th>
          <th rowspan="2">External Partners</th>
          <th colspan="4" class="mt-kepala">Mainstreaming or Targeting</th>
        </tr>
        <tr>
          <th class="flag" title="Gender Equality">G</th>
          <th class="flag" title="Disability">D</th>
          <th class="flag" title="Social Inclusion">SI</th>
          <th class="flag" title="Climate Change">CC</th>
        </tr>
      </thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
  <datalist id="dl-mitra"></datalist>
  <p class="note">G = Gender Equality, D = Disability, SI = Social Inclusion, CC = Climate Change. M = Mainstreaming, T = Targeting.</p>
  <script>window.SED = @json($boot);</script>
  <script src="{{ asset('assets/susun.js') }}?v={{ filemtime(public_path('assets/susun.js')) }}"></script>
@endif
</main>
@endsection
