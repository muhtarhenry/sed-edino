@extends('layouts.app', ['judul' => 'Ringkasan anggaran'])

@php
  $rp = fn ($v) => $v === null ? '–' : number_format($v, 2, ',', '.');
@endphp

@section('isi')
<header>
  <h1>Ringkasan anggaran {{ $fy->kode }}</h1>
  <p class="lead">Dalam AUD. Forecast dan aktual dicatat dalam IDR lalu dikonversi memakai kurs terkini
    @if ($kurs) ({{ number_format($kurs->idr_per_aud, 0, ',', '.') }} IDR per AUD, berlaku {{ $kurs->berlaku_mulai->format('d M Y') }})
    @else <b class="warn">belum ada kurs</b> @endif.</p>
</header>
<main>
  <div class="toolbar noprint">
    <a class="btn" href="{{ route('anggaran.pengaturan') }}">Pengaturan anggaran</a>
    <a class="btn" href="{{ route('anggaran.aktual') }}">Aktual bulanan</a>
    <a class="btn" href="{{ route('anggaran.forecast.index') }}">Forecast per kode budget</a>
    <button class="btn" type="button" onclick="window.print()"><x-ikon nama="cetak" /> Cetak</button>
  </div>

  <section class="card">
    <h2>Ceiling unit</h2>
    <p>Pagu unit: <b>AUD {{ $rp($pagu_unit_aud) }}</b> · Jumlah pagu kode budget SED: <b>AUD {{ $rp($jumlah_pagu_kode_sed_aud) }}</b>
      @if ($pagu_unit_aud !== null && $jumlah_pagu_kode_sed_aud > $pagu_unit_aud) · <b class="warn">pagu kode budget melebihi pagu unit</b> @endif</p>
  </section>

  <section class="card">
    <h2>Per kode budget</h2>
    <div class="tablewrap"><table class="plain">
      <thead><tr><th>Kode budget</th><th>Pemilik</th><th>PIC</th><th>Anggaran (AUD)</th><th>Forecast tertaut (AUD)</th><th>Belum direncanakan (AUD)</th><th>Aktual (AUD)</th><th>Sisa (AUD)</th><th></th></tr></thead>
      <tbody>
      @foreach ($budget_line as $l)
        <tr @class(['nonaktif' => ! $l['aktif']])>
          <td>{{ $l['nama'] }}{{ $l['kode'] ? ' ('.$l['kode'].')' : '' }}{{ $l['aktif'] ? '' : ' · nonaktif' }}</td>
          <td>{{ $l['pemilik'] }}</td><td>{{ $l['pic'] ?? '–' }}</td>
          <td>{{ $rp($l['anggaran_aud']) }}</td><td>{{ $rp($l['forecast_aud']) }}</td>
          <td>{{ $rp($l['belum_direncanakan_aud']) }}</td><td>{{ $rp($l['aktual_aud']) }}</td><td>{{ $rp($l['sisa_aud']) }}</td><td><a href="{{ route('anggaran.forecast', $l['id']) }}">Forecast</a></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  </section>
</main>
@endsection
