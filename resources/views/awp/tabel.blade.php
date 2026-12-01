{{-- Tabel AWP SED per tema. $tabel = hasil AwpService::ringkas(). Dipakai halaman AWP SED dan snapshot. --}}
@foreach ($tabel as $t)
  <section class="themeblock">
    <h2>AWP: {{ $t['judul_awp'] ?: $t['label'] }}, SED</h2>
    <div class="meta">
      {{ $t['label'] }} · PIC: {{ $t['pic'] ? implode(', ', $t['pic']) : 'belum ditetapkan' }}
      @if ($t['diubah_pada'])
        · Diperbarui {{ \App\Support\Waktu::tampil(\Illuminate\Support\Carbon::parse($t['diubah_pada'])) }} oleh {{ $t['diubah_oleh'] ?? '-' }}
      @endif
      @if ($t['belum'] === count($t['baris']))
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
            @if ($r['grup'])
              <div class="sublbl">Progress Markers</div>
              @foreach ($r['grup'] as $g)
                <div class="grp-judul">{{ $g['judul'] }}</div>
                @foreach ($g['marker'] as $m)<p class="mkline">@if ($m['periode'])<b>{{ $m['periode'] }}:</b> @endif{{ $m['teks'] }}</p>@endforeach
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
