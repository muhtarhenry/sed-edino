@extends('layouts.app', ['judul' => 'Data acuan'])

@section('isi')
<header>
  <h1>Data acuan</h1>
  <p class="lead">Acuan program berlaku tetap. Acuan {{ $fy->kode }} hanya berlaku untuk tahun fiskal ini. Yang sudah dipakai baris AWP tidak bisa dinonaktifkan atau dilepas.</p>
</header>
<main>
  @include('pesan')
  <nav class="toc noprint">
    <b>Tahun fiskal:</b> <a href="#fy">Kelola tahun fiskal</a>
    &nbsp;|&nbsp; <b>Acuan program:</b> <a href="#strategi">Strategi</a> · <a href="#eopo">EOPO dan IO</a> · <a href="#mitra">Mitra</a> · <a href="#level">Level marker</a>
    &nbsp;|&nbsp; <b>Acuan {{ $fy->label() }}:</b> <a href="#kategori">Kategori kegiatan</a> · <a href="#tema">Tema</a> · <a href="#marker">Outcome Area dan marker</a> · <a href="#pemetaan">Pemetaan tema ke marker</a>
  </nav>

  {{-- TAHUN FISKAL --}}
  <section id="fy" class="acuan">
    <h2 class="bagian">Tahun fiskal</h2>
    <p class="hint">Hanya satu tahun fiskal yang aktif; spesialis menyusun tema tahun aktif. Tahun baru dibuat kosong atau disalin dari tahun sebelumnya (kategori, Outcome Area, marker, tema, dan pemetaannya; isian AWP tidak ikut). Saat diaktifkan, spesialis dihubungkan ke tema dengan kode yang sama.</p>
    <div class="tablewrap"><table class="plain">
      <thead><tr><th>Kode</th><th>Periode</th><th>Tema</th><th>Status</th><th style="width:160px"></th></tr></thead>
      <tbody>
      @foreach ($daftarFy as $f)
        <tr>
          <td>{{ $f->kode }}</td>
          <td>{{ $f->label() }}</td>
          <td>{{ $f->tema_count }}</td>
          <td>{{ $f->aktif ? 'Aktif' : 'Tidak aktif' }}</td>
          <td>
            @unless ($f->aktif)
              <form method="post" action="{{ route('acuan.fy.aktif', $f) }}">@csrf @method('put')<button class="btn" type="submit">Jadikan aktif</button></form>
            @endunless
          </td>
        </tr>
      @endforeach
      </tbody>
    </table></div>

    <form class="form card-form" method="post" action="{{ route('acuan.fy.baru') }}">
      @csrf
      <h4>Tambah tahun fiskal</h4>
      <label>Kode</label><input type="text" name="kode" required maxlength="10" placeholder="mis. FY4">
      <label>Mulai</label><input type="date" name="mulai" required>
      <label>Selesai</label><input type="date" name="selesai" required>
      <label>Salin acuan dari</label>
      <select name="salin_dari">
        <option value="">Kosong (tanpa acuan)</option>
        @foreach ($daftarFy as $f)<option value="{{ $f->id }}" @selected($f->aktif)>{{ $f->kode }}{{ $f->aktif ? ' (aktif)' : '' }}</option>@endforeach
      </select>
      <div><button class="btn" type="submit"><x-ikon nama="simpan" /> Tambah</button></div>
    </form>
  </section>

  <h2 class="bagian">Acuan program <small>berlaku tetap</small></h2>

  {{-- STRATEGI --}}
  <section id="strategi" class="acuan">
    <h3 class="sub">Strategi</h3>
    <p class="hint">Label tampil di kolom Activity Name. Strategi yang boleh dipilih per kategori kegiatan diatur di <a href="#kategori">Kategori kegiatan</a>.</p>
    <div class="tablewrap"><table class="plain">
      <thead><tr><th style="width:70px">Urutan</th><th>Label</th><th>Keterangan</th><th style="width:60px">Aktif</th><th style="width:110px"></th></tr></thead>
      <tbody>
      @foreach ($strategi as $s)
        <tr @class(['nonaktif' => ! $s->aktif])>
          <td><input form="st{{ $s->id }}" type="number" name="urutan" value="{{ $s->urutan }}" min="1" max="99" aria-label="Urutan"></td>
          <td><input form="st{{ $s->id }}" type="text" name="label" value="{{ $s->label }}" required maxlength="100" aria-label="Label"></td>
          <td><input form="st{{ $s->id }}" type="text" name="keterangan" value="{{ $s->keterangan }}" maxlength="255" aria-label="Keterangan"></td>
          <td class="flagc"><input form="st{{ $s->id }}" type="checkbox" name="aktif" value="1" @checked($s->aktif) aria-label="Aktif"
              @if ($strategiDipakai->has($s->id)) title="Dipakai baris AWP" @endif></td>
          <td><form id="st{{ $s->id }}" method="post" action="{{ route('acuan.strategi', $s) }}">@csrf @method('put')<button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan</button></form></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    <form class="form inline" method="post" action="{{ route('acuan.strategi.baru') }}">
      @csrf
      <input type="text" name="label" required maxlength="100" placeholder="Label strategi baru" aria-label="Label strategi baru">
      <input type="text" name="keterangan" maxlength="255" placeholder="Keterangan (opsional)" aria-label="Keterangan">
      <button class="btn" type="submit"><x-ikon nama="tambah" /> Tambah strategi</button>
    </form>
  </section>

  {{-- EOPO DAN IO --}}
  <section id="eopo" class="acuan">
    <h3 class="sub">EOPO dan IO</h3>
    <p class="hint">Dicentang per baris di kolom EOPOs, IOs, and Markers. Yang sudah dicentang di baris AWP tidak bisa dinonaktifkan.</p>
    <div class="tablewrap"><table class="plain" style="max-width:860px">
      <thead><tr><th style="width:70px">Urutan</th><th style="width:120px">Kode</th><th>Label</th><th style="width:60px">Aktif</th><th style="width:110px"></th></tr></thead>
      <tbody>
      @foreach ($eopo as $e)
        <tr @class(['nonaktif' => ! $e->aktif])>
          <td><input form="eo{{ $e->id }}" type="number" name="urutan" value="{{ $e->urutan }}" min="1" max="99" aria-label="Urutan"></td>
          <td><input form="eo{{ $e->id }}" type="text" name="kode" value="{{ $e->kode }}" required maxlength="20" aria-label="Kode"></td>
          <td><input form="eo{{ $e->id }}" type="text" name="label" value="{{ $e->label }}" required maxlength="150" aria-label="Label"></td>
          <td class="flagc"><input form="eo{{ $e->id }}" type="checkbox" name="aktif" value="1" @checked($e->aktif) aria-label="Aktif"
              @if ($eopoDipakai->has($e->id)) title="Dicentang di baris AWP" @endif></td>
          <td><form id="eo{{ $e->id }}" method="post" action="{{ route('acuan.eopo', $e) }}">@csrf @method('put')<button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan</button></form></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    <form class="form inline" method="post" action="{{ route('acuan.eopo.baru') }}">
      @csrf
      <input type="text" name="kode" required maxlength="20" placeholder="Kode, mis. IO6" aria-label="Kode baru" style="width:150px">
      <input type="text" name="label" required maxlength="150" placeholder="Label" aria-label="Label baru" class="judul">
      <button class="btn" type="submit"><x-ikon nama="tambah" /> Tambah EOPO atau IO</button>
    </form>
  </section>

  {{-- MITRA --}}
  <section id="mitra" class="acuan">
    <h3 class="sub">Daftar mitra</h3>
    <p class="hint">Berlaku untuk semua tahun fiskal. Nama yang diketik spesialis di Susun AWP otomatis masuk ke sini dan menjadi saran. Mengganti nama di sini mengganti nama di semua baris. Mitra yang dipakai baris AWP tidak bisa dihapus.</p>
    @if ($mitra->isEmpty())
      <p class="muted">Belum ada mitra.</p>
    @else
    <div class="tablewrap"><table class="plain" style="max-width:860px">
      <thead><tr><th>Nama mitra</th><th style="width:110px">Dipakai</th><th style="width:220px"></th></tr></thead>
      <tbody>
      @foreach ($mitra as $m)
        <tr>
          <td><input form="mt{{ $m->id }}" type="text" name="nama" value="{{ $m->nama }}" required maxlength="120" aria-label="Nama mitra"></td>
          <td class="muted">{{ $mitraDipakai[$m->id] ?? 0 }} baris</td>
          <td class="aksi">
            <form id="mt{{ $m->id }}" method="post" action="{{ route('acuan.mitra', $m) }}" style="display:inline">@csrf @method('put')<button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan</button></form>
            @unless ($mitraDipakai->has($m->id))
              <form method="post" action="{{ route('acuan.mitra.hapus', $m) }}" style="display:inline">@csrf @method('delete')<button class="btn danger" type="submit"><x-ikon nama="hapus" /> Hapus</button></form>
            @endunless
          </td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    @endif
    <form class="form inline" method="post" action="{{ route('acuan.mitra.baru') }}">
      @csrf
      <input type="text" name="nama" required maxlength="120" placeholder="Nama mitra baru" aria-label="Nama mitra baru" class="judul">
      <button class="btn" type="submit"><x-ikon nama="tambah" /> Tambah mitra</button>
    </form>
  </section>

  {{-- LEVEL --}}
  <section id="level" class="acuan">
    <h3 class="sub">Level marker</h3>
    <p class="hint">Kolom pada tabel Outcome Area. Dipakai di semua tahun fiskal.</p>
    <div class="tablewrap"><table class="plain" style="max-width:640px">
      <thead><tr><th style="width:70px">Urutan</th><th>Label</th><th style="width:110px"></th></tr></thead>
      <tbody>
      @foreach ($level as $l)
        <tr>
          <td><input form="lv{{ $l->id }}" type="number" name="urutan" value="{{ $l->urutan }}" min="1" max="99" aria-label="Urutan"></td>
          <td><input form="lv{{ $l->id }}" type="text" name="label" value="{{ $l->label }}" required maxlength="100" aria-label="Label level"></td>
          <td><form id="lv{{ $l->id }}" method="post" action="{{ route('acuan.level', $l) }}">@csrf @method('put')<button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan</button></form></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  </section>

  <h2 class="bagian">Acuan {{ $fy->label() }} <small>berlaku untuk tahun fiskal ini</small></h2>

  {{-- KATEGORI KEGIATAN --}}
  <section id="kategori" class="acuan">
    <h3 class="sub">Kategori kegiatan</h3>
    <p class="hint">Setiap tema punya satu baris AWP untuk tiap kategori. Tulis <code>[tema]</code> di tempat nama tema; aplikasi menggantinya dengan frasa tiap tema. Strategi yang dicentang menjadi batas pilihan spesialis pada kategori itu; strategi yang sudah dipilih di baris AWP tidak bisa dilepas.</p>
    @foreach ($kategori as $k)
      <form class="form card-form" method="post" action="{{ route('acuan.kategori', $k) }}">
        @csrf @method('put')
        <h4>{{ $k->urutan }}. {{ $k->label }} <span class="muted">· kode hasil {{ $k->kode_hasil }}</span></h4>
        <label>Nama kategori</label><input type="text" name="label" value="{{ $k->label }}" required maxlength="100">
        <label>Nama kegiatan (Activity Name)</label><textarea name="nama_kegiatan" rows="2" required>{{ $k->nama_kegiatan }}</textarea>
        <label>Deskripsi (Activity Description)</label><textarea name="deskripsi" rows="3" required>{{ $k->deskripsi }}</textarea>
        <label>Hasil yang diharapkan (kata keadaan)</label><textarea name="hasil" rows="2" required>{{ $k->hasil }}</textarea>
        <label>Strategi yang boleh dipilih</label>
        <div class="chips">
          @foreach ($strategi as $s)
            <label class="bm-jenis"><input type="checkbox" name="strategi[]" value="{{ $s->id }}" @checked($k->strategi->contains('id', $s->id))> {{ $s->label }}</label>
          @endforeach
        </div>
        <button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan {{ $k->label }}</button>
      </form>
    @endforeach
  </section>

  {{-- TEMA --}}
  <section id="tema" class="acuan">
    <h3 class="sub">Tema</h3>
    <p class="hint">Urutan tema tetap. Frasa mengisi <code>[tema]</code> pada teks kategori kegiatan. Marker untuk tiap tema diatur di <a href="#pemetaan">Pemetaan tema ke marker</a>.</p>
    @foreach ($tema as $t)
      <form class="form card-form" method="post" action="{{ route('acuan.tema', $t) }}">
        @csrf @method('put')
        <h4>{{ $t->urutan }}. {{ $t->label }}</h4>
        <div class="rowform">
          <div><label>Label tema</label><input type="text" name="label" value="{{ $t->label }}" required maxlength="150"></div>
          <div><label>Frasa pengganti [tema]</label><input type="text" name="frasa" value="{{ $t->frasa }}" required maxlength="150"></div>
        </div>
        <label>Judul AWP (tampil sebagai "AWP: [judul], SED")</label><input type="text" name="judul_awp" value="{{ $t->judul_awp }}" required maxlength="100">
        <button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan tema {{ $t->label }}</button>
      </form>
    @endforeach
  </section>

  {{-- OUTCOME AREA DAN MARKER --}}
  <section id="marker" class="acuan">
    <h3 class="sub">Outcome Area dan marker</h3>
    <p class="hint">Teks marker ditulis apa adanya dari sumber, termasuk salah ketik. Periode boleh kosong.</p>
    @foreach ($kelompok as $k)
      <div class="card-form">
        <form class="form inline" method="post" action="{{ route('acuan.kelompok', $k) }}">
          @csrf @method('put')
          <input type="number" name="urutan" value="{{ $k->urutan }}" min="1" max="99" aria-label="Urutan area" style="width:70px">
          <input type="text" name="judul" value="{{ $k->judul }}" required maxlength="150" aria-label="Nama Outcome Area" class="judul">
          <button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan area</button>
        </form>
        <div class="tablewrap"><table class="plain">
          <thead><tr><th style="width:70px">Urutan</th><th style="width:170px">Level</th><th style="width:110px">Periode</th><th>Teks</th><th style="width:60px">Aktif</th><th style="width:110px"></th></tr></thead>
          <tbody>
          @foreach ($k->marker->sortBy(fn ($m) => [$level->firstWhere('id', $m->marker_level_id)?->urutan, $m->urutan]) as $m)
            <tr @class(['nonaktif' => ! $m->aktif])>
              <td><input form="mk{{ $m->id }}" type="number" name="urutan" value="{{ $m->urutan }}" min="1" max="99" aria-label="Urutan"></td>
              <td><select form="mk{{ $m->id }}" name="marker_level_id" aria-label="Level" required>
                <option value="">— pilih —</option>
                @foreach ($level as $l)<option value="{{ $l->id }}" @selected($m->marker_level_id === $l->id)>{{ $l->label }}</option>@endforeach
              </select></td>
              <td><input form="mk{{ $m->id }}" type="text" name="periode" value="{{ $m->periode }}" maxlength="30" placeholder="tanpa periode" aria-label="Periode"></td>
              <td><textarea form="mk{{ $m->id }}" name="teks" rows="2" required aria-label="Teks marker">{{ $m->teks }}</textarea></td>
              <td class="flagc"><input form="mk{{ $m->id }}" type="checkbox" name="aktif" value="1" @checked($m->aktif) aria-label="Aktif"
                  @if ($markerDipakai->has($m->id)) title="Dicentang di baris AWP" @endif></td>
              <td><form id="mk{{ $m->id }}" method="post" action="{{ route('acuan.marker', $m) }}">@csrf @method('put')<button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan</button></form></td>
            </tr>
          @endforeach
          </tbody>
        </table></div>
        <form class="form inline" method="post" action="{{ route('acuan.marker.baru', $k) }}">
          @csrf
          <select name="marker_level_id" required aria-label="Level marker baru">
            <option value="">— level —</option>
            @foreach ($level as $l)<option value="{{ $l->id }}">{{ $l->label }}</option>@endforeach
          </select>
          <input type="text" name="periode" maxlength="30" placeholder="Periode, mis. Dec 2026" aria-label="Periode" style="width:170px">
          <input type="text" name="teks" required maxlength="2000" placeholder="Teks marker" aria-label="Teks marker" class="judul">
          <button class="btn" type="submit"><x-ikon nama="tambah" /> Tambah marker</button>
        </form>
      </div>
    @endforeach
    <form class="form inline" method="post" action="{{ route('acuan.kelompok.baru') }}">
      @csrf
      <input type="text" name="judul" required maxlength="150" placeholder="Nama Outcome Area baru" aria-label="Nama Outcome Area baru" class="judul">
      <button class="btn" type="submit"><x-ikon nama="tambah" /> Tambah Outcome Area</button>
    </form>
  </section>

  {{-- PEMETAAN TEMA KE MARKER --}}
  <section id="pemetaan" class="acuan">
    <h3 class="sub">Pemetaan tema ke marker</h3>
    <p class="hint">Centang marker yang boleh dipilih spesialis tema ini. Marker yang sudah dicentang di baris AWP tema itu tidak bisa dilepas.</p>
    <div class="tab-tema noprint">
      @foreach ($tema as $t)
        <a href="{{ route('acuan', ['tema' => $t->id]) }}#pemetaan" @class(['on' => $temaPeta?->id === $t->id])>{{ $t->label }}</a>
      @endforeach
    </div>
    @if ($temaPeta)
    <form method="post" action="{{ route('acuan.pemetaan', $temaPeta) }}">
      @csrf @method('put')
      <div class="tablewrap"><table class="plain peta">
        <thead><tr><th style="width:16%">Outcome Area</th>@foreach ($level as $l)<th>{{ $l->label }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach ($kelompok as $k)
          <tr>
            <th scope="row">{{ $k->judul }}</th>
            @foreach ($level as $l)
              @php($sel = $k->marker->where('marker_level_id', $l->id)->where('aktif', true))
              <td>
                @forelse ($sel as $m)
                  <label class="mk">
                    <input type="checkbox" name="marker[]" value="{{ $m->id }}" @checked($terpeta->has($m->id))
                      @if ($dipakaiTema->has($m->id)) data-dipakai="1" title="Dicentang di baris AWP tema ini" @endif>
                    <span>@if ($m->periode)<b>{{ $m->periode }}</b> @endif{{ \Illuminate\Support\Str::limit($m->teks, 140) }}@if ($dipakaiTema->has($m->id)) <em class="dipakai">dipakai</em>@endif</span>
                  </label>
                @empty
                  <span class="muted">—</span>
                @endforelse
              </td>
            @endforeach
          </tr>
        @endforeach
        </tbody>
      </table></div>
      <div class="toolbar" style="margin-top:10px">
        <button class="btn primary" type="submit"><x-ikon nama="simpan" /> Simpan pemetaan {{ $temaPeta->label }}</button>
        <span class="muted" style="align-self:center">{{ $terpeta->count() }} marker terpetakan.</span>
      </div>
    </form>
    @endif
  </section>
</main>
@endsection
