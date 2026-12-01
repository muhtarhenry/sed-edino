@extends('layouts.app', ['judul' => 'Pengaturan anggaran'])

@section('isi')
<header>
  <h1>Pengaturan anggaran {{ $fy->kode }}</h1>
  <p class="lead">Kurs, pagu unit, dan kode budget. Pagu ada pada kode budget; setiap kode budget punya PIC, dan tema-nya mengikuti tema PIC. Angka dalam AUD; kurs dalam IDR per AUD.</p>
</header>
<main>
  <p><a href="{{ route('anggaran') }}">← Ringkasan anggaran</a></p>
  @include('pesan')

  <section class="card" id="kurs">
    <h2>Kurs</h2>
    <p class="hint">Kurs terbaru yang berlaku sampai hari ini dipakai untuk forecast baru. Setiap baris forecast menyimpan kursnya sendiri, jadi mengubah kurs tidak mengubah angka AUD yang sudah tersimpan.</p>
    <div class="tablewrap"><table class="plain">
      <thead><tr><th>Berlaku mulai</th><th>IDR per AUD</th><th>Catatan</th></tr></thead>
      <tbody>
      @foreach ($kurs as $k)
        <tr><td>{{ $k->berlaku_mulai->format('d M Y') }}</td><td>{{ number_format($k->idr_per_aud, 2, ',', '.') }}</td><td>{{ $k->catatan }}</td></tr>
      @endforeach
      </tbody>
    </table></div>
    <form method="post" action="{{ route('anggaran.kurs') }}" class="inline">
      @csrf
      <label>Berlaku mulai <input type="date" name="berlaku_mulai" required></label>
      <label>IDR per AUD <input type="number" name="idr_per_aud" step="0.01" min="0.01" required></label>
      <label>Catatan <input type="text" name="catatan" maxlength="255"></label>
      <button class="btn" type="submit">Simpan kurs</button>
    </form>
  </section>

  <section class="card" id="pagu">
    <h2>Pagu unit</h2>
    <form method="post" action="{{ route('anggaran.pagu.unit') }}" class="inline">
      @csrf @method('put')
      <label>Pagu unit (AUD) <input type="number" name="pagu_unit_aud" step="0.01" min="0" value="{{ $fy->pagu_unit_aud }}"></label>
      <button class="btn" type="submit">Simpan pagu unit</button>
    </form>
  </section>

  <section class="card" id="budget-line">
    <h2>Kode budget</h2>
    <p class="hint">Pagu (AUD) diisi per kode budget. PIC dipilih langsung; tema kode budget mengikuti tema PIC.</p>
    <div class="tablewrap"><table class="plain">
      <thead><tr><th>Nama, kode, PIC, pemilik, anggaran, aktif</th><th>Tema (dari PIC)</th></tr></thead>
      <tbody>
      @foreach ($lines as $l)
        <tr @class(['nonaktif' => ! $l->aktif])>
          <td>
            <form method="post" action="{{ route('anggaran.line', $l) }}" class="inline">@csrf @method('put')
              <input type="text" name="nama" value="{{ $l->nama }}" required maxlength="150" aria-label="Nama">
              <input type="text" name="kode" value="{{ $l->kode }}" maxlength="40" aria-label="Kode">
              <select name="pic_user_id" aria-label="PIC"><option value="">– belum ada PIC –</option>@foreach ($spesialis as $s)<option value="{{ $s->id }}" @selected($l->pic_user_id === $s->id)>{{ $s->name }}</option>@endforeach</select>
              <select name="pemilik" aria-label="Pemilik">@foreach (\App\Models\BudgetLine::PEMILIK as $k => $v)<option value="{{ $k }}" @selected($l->pemilik === $k)>{{ $v }}</option>@endforeach</select>
              <input type="number" name="anggaran_aud" step="0.01" min="0" value="{{ $l->anggaran_aud }}" aria-label="Anggaran AUD">
              <input type="checkbox" name="aktif" value="1" @checked($l->aktif) aria-label="Aktif">
              <button class="btn" type="submit">Simpan</button>
            </form>
          </td>
          <td>{{ $l->tema()?->label ?? '–' }}</td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    <form method="post" action="{{ route('anggaran.line.baru') }}" class="card-form">
      @csrf
      <h4>Tambah kode budget</h4>
      <label>Nama</label><input type="text" name="nama" required maxlength="150">
      <label>Kode</label><input type="text" name="kode" maxlength="40">
      <label>PIC</label><select name="pic_user_id"><option value="">– belum ada PIC –</option>@foreach ($spesialis as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
      <label>Pemilik</label><select name="pemilik">@foreach (\App\Models\BudgetLine::PEMILIK as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
      <label>Anggaran (AUD)</label><input type="number" name="anggaran_aud" step="0.01" min="0">
      <div><button class="btn" type="submit">Tambah</button></div>
    </form>
  </section>
</main>
@endsection
