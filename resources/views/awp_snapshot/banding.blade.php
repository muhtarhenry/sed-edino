@extends('layouts.app', ['judul' => 'Perbandingan snapshot'])

@section('isi')
<header>
  <h1>Perbandingan AWP SED</h1>
  <p class="lead">
    Dari: <b>#{{ $a->id }}</b> ({{ $a->fy->kode }} S{{ $a->semester }}, {{ \App\Support\Waktu::tampil($a->created_at) }})
    → Ke: <b>{{ $b ? '#'.$b->id.' ('.$b->fy->kode.' S'.$b->semester.', '.\App\Support\Waktu::tampil($b->created_at).')' : 'AWP SED sekarang' }}</b>
  </p>
</header>
<main>
  <p><a href="{{ route('awp.snapshot') }}">← Daftar snapshot</a></p>

  @if (! $beda)
    <p class="alert ok">Tidak ada perbedaan isian antara kedua versi.</p>
  @endif

  @foreach ($beda as $t)
    <section class="card">
      <h2>{{ $t['tema'] }}</h2>
      @foreach ($t['baris'] as $r)
        <h3>{{ $r['no'] }}. {{ $r['kategori'] }}</h3>
        <div class="tablewrap">
        <table class="plain">
          <thead><tr><th style="width:22%">Kolom</th><th>Dari</th><th>Ke</th></tr></thead>
          <tbody>
          @foreach ($r['beda'] as $d)
            <tr><td>{{ $d['kolom'] }}</td><td class="muted">{{ $d['lama'] }}</td><td>{{ $d['baru'] }}</td></tr>
          @endforeach
          </tbody>
        </table>
        </div>
      @endforeach
    </section>
  @endforeach
</main>
@endsection
