@extends('layouts.app', ['judul' => 'Masukan'])

@section('isi')
<header>
  <h1>Masukan</h1>
  <p class="lead">Komentar pengguna dari tombol "Beri masukan". {{ $jumlahBaru }} berstatus Baru. Ekspor tidak mengubah status.</p>
</header>
<main>
  @include('pesan')
  <form class="filters" method="get" action="{{ route('masukan') }}">
    <div class="field"><label class="lbl" for="fj">Jenis</label>
      <select id="fj" name="jenis" onchange="this.form.submit()">
        <option value="">Semua jenis</option>
        @foreach (\App\Models\Masukan::JENIS as $k => $v)<option value="{{ $k }}" @selected($jenis === $k)>{{ $v }}</option>@endforeach
      </select></div>
    <div class="field"><label class="lbl" for="fs">Status</label>
      <select id="fs" name="status" onchange="this.form.submit()">
        <option value="">Semua status</option>
        @foreach (\App\Models\Masukan::STATUS as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach
      </select></div>
    <noscript><button class="btn" type="submit"><x-ikon nama="saring" /> Saring</button></noscript>
    <div class="field" style="align-self:flex-end;min-width:0"><a class="btn" href="{{ route('masukan.ekspor') }}"><x-ikon nama="unduh" /> Unduh daftar tugas (Baru, .md)</a></div>
  </form>

  @if ($masukan->isEmpty())
    <p class="empty">Belum ada masukan{{ $jenis || $status ? ' untuk saringan ini' : '' }}.</p>
  @else
  <div class="tablewrap"><table class="plain">
    <thead><tr><th style="width:50px">#</th><th style="width:150px">Waktu</th><th style="width:150px">Dari</th><th style="width:90px">Jenis</th><th>Isi</th><th style="width:26%">Halaman dan elemen</th><th style="width:160px">Status</th></tr></thead>
    <tbody>
    @foreach ($masukan as $m)
      <tr>
        <td>{{ $m->id }}</td>
        <td class="muted">{{ \App\Support\Waktu::tampil($m->created_at) }}</td>
        <td>{{ $m->user?->name ?? '-' }}@if ($m->tema)<div class="muted">{{ $m->tema->label }}</div>@endif</td>
        <td>{{ \App\Models\Masukan::JENIS[$m->jenis] ?? $m->jenis }}</td>
        <td style="white-space:pre-line">{{ $m->isi }}</td>
        <td class="muted">
          <a href="{{ $m->url }}">{{ $m->url }}</a>@if ($m->route) <span>({{ $m->route }})</span>@endif
          @if ($m->selector)
            <div>Elemen: {{ $m->teks_elemen ?: '(tanpa teks)' }}</div><div><code>{{ $m->selector }}</code></div>
          @else
            <div>Catatan bebas</div>
          @endif
          @if ($m->layar)<div>Layar {{ $m->layar }}</div>@endif
        </td>
        <td>
          <form method="post" action="{{ route('masukan.status', $m) }}">@csrf @method('put')
            <select name="status" aria-label="Status masukan #{{ $m->id }}" onchange="this.form.submit()">
              @foreach (\App\Models\Masukan::STATUS as $k => $v)<option value="{{ $k }}" @selected($m->status === $k)>{{ $v }}</option>@endforeach
            </select>
            <noscript><button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan</button></noscript>
          </form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  @if ($masukan->hasPages())
    <div class="toolbar" style="margin-top:10px">
      @if ($masukan->previousPageUrl())<a class="btn" href="{{ $masukan->previousPageUrl() }}"><x-ikon nama="sebelum" /> Sebelumnya</a>@endif
      <span class="muted" style="align-self:center">Halaman {{ $masukan->currentPage() }} dari {{ $masukan->lastPage() }}</span>
      @if ($masukan->nextPageUrl())<a class="btn" href="{{ $masukan->nextPageUrl() }}">Berikutnya <x-ikon nama="berikut" /></a>@endif
    </div>
  @endif
  @endif
  <p class="note">Untuk sesi Claude Code: jalankan <code>php artisan edino:masukan</code>, hasilnya di <code>docs/masukan-baru.md</code>.</p>
</main>
@endsection
