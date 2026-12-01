@extends('layouts.app', ['judul' => 'Masuk'])

@section('isi')
<div class="box">
  <h1>AWP Unit SED</h1>
  <p class="lead" style="margin-bottom:14px">Masuk dengan akun Google yang sudah didaftarkan Amat.</p>

  @if (session('galat'))
    <p class="alert err" role="alert">{{ session('galat') }}</p>
  @endif

  @if ($googleSiap)
    <a class="btn primary block" href="{{ route('masuk.google') }}"><x-ikon nama="masuk" /> Masuk dengan Google</a>
  @else
    <p class="alert err">Masuk Google belum disiapkan: isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di berkas .env (lihat docs/panduan-google.md).</p>
  @endif

  @if ($masukLokal)
    <div class="lokal">
      <p class="hint"><b>Hanya laptop:</b> masuk tanpa Google untuk mencoba. Tidak tersedia di server.</p>
      @if ($akunLokal->isEmpty())
        <p class="hint">Belum ada akun. Jalankan <code>php artisan edino:super-admin email@gmail.com "Nama"</code>.</p>
      @else
        <form method="post" action="{{ route('masuk.lokal') }}" class="form">
          @csrf
          <label for="user_id">Akun</label>
          <select id="user_id" name="user_id">
            @foreach ($akunLokal as $a)
              <option value="{{ $a->id }}">{{ $a->name }} ({{ \App\Models\User::PERAN[$a->peran] }}{{ $a->tema ? ', '.$a->tema->label : '' }})</option>
            @endforeach
          </select>
          <button class="btn" type="submit"><x-ikon nama="masuk" /> Masuk sebagai akun ini</button>
        </form>
      @endif
    </div>
  @endif
</div>
@endsection
