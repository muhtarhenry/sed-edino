@extends('layouts.app', ['judul' => 'AWP SED'])

@section('isi')
<header>
  <h1>AWP Unit SED</h1>
  <p class="lead">Gabungan AWP yang disusun spesialis, berurutan per tema. Hanya pilihan yang dipilih yang tampil. Halaman ini hanya untuk dibaca.</p>
</header>
<main class="ro">
  <div class="toolbar noprint">
    <a class="btn" href="{{ route('awp.csv') }}"><x-ikon nama="unduh" /> Unduh CSV</a>
    <button class="btn" type="button" onclick="window.print()"><x-ikon nama="cetak" /> Cetak</button>
  </div>

@foreach ($tabel as $t)
  <section class="themeblock">
    <h2>AWP: {{ $t['tema']->judul_awp ?: $t['tema']->label }}, SED</h2>
    <div class="meta">
      {{ $t['tema']->label }} · PIC: {{ $t['pic'] ? implode(', ', $t['pic']) : 'belum ditetapkan' }}
      @if ($t['tema']->awp_diubah_pada)
        · Diperbarui {{ \App\Support\Waktu::tampil($t['tema']->awp_diubah_pada) }} oleh {{ $t['tema']->pengubahAwp?->name ?? '-' }}
      @endif
      @if ($t['belum'] === $t['baris']->count())
        · <b class="warn">Belum ada isian</b>
      @elseif ($t['belum'])
        · <b class="warn">{{ $t['belum'] }} kegiatan belum punya strategi</b>
      @endif
    </div>
    <div class="tablewrap">
    <table class="plain awp">
      <thead>
        <tr><th rowspan="2" style="width:19%">Activity Name</th><th rowspan="2" style="width:27%">Activity Description</th><th rowspan="2">EOPOs, IOs, and Markers</th><th rowspan="2" style="width:13%">External Partners</th><th colspan="4" class="mt-kepala">Mainstreaming or Targeting</th></tr>
        <tr><th class="flagc">G</th><th class="flagc">D</th><th class="flagc">SI</th><th class="flagc">CC</th></tr>
      </thead>
      <tbody>
      @foreach ($t['baris'] as $r)
        <tr @class(['ph' => ! $r['strategi']])>
          <td>
            <div class="wpname">{{ $r['no'] }}. {{ $r['nama'] }}</div>
            <div class="sublbl">Strategi:</div>
            @forelse ($r['strategi'] as $s)<div>{{ $s }}</div>@empty<b class="warn">Belum dipilih.</b>@endforelse
          </td>
          <td>
            <p class="desk">{{ $r['deskripsi'] }}</p>
            <div class="sublbl">Hasil yang diharapkan:</div><p class="desk">{{ $r['hasil'] }}</p>
            <div class="sublbl">Daftar Sub-Kegiatan:</div>
            @if ($r['sub'])<ul class="daftar">@foreach ($r['sub'] as $s)<li>{{ $s }}</li>@endforeach</ul>@else<span class="muted">Belum diisi.</span>@endif
          </td>
          <td>
            @if ($r['eopo'])<div class="sublbl">EOPO &amp; IO</div>@foreach ($r['eopo'] as $e)<div>{{ $e }}</div>@endforeach @endif
            @if ($r['grup']->isNotEmpty())
              <div class="sublbl">Progress Markers</div>
              @foreach ($r['grup'] as $g)
                <div class="grp-judul">{{ $g['judul'] }}</div>
                @foreach ($g['marker'] as $m)<p class="mkline">@if ($m->periode)<b>{{ $m->periode }}:</b> @endif{{ $m->teks }}</p>@endforeach
              @endforeach
            @endif
          </td>
          <td>{!! collect($r['mitra'])->map(fn ($x) => e($x))->implode('<br>') !!}</td>
          <td class="flagc">{{ $r['g'] }}</td><td class="flagc">{{ $r['d'] }}</td><td class="flagc">{{ $r['si'] }}</td><td class="flagc">{{ $r['cc'] }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
    </div>
  </section>
@endforeach
</main>
@endsection
