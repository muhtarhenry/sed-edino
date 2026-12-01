@extends('layouts.app', ['judul' => 'Pengguna'])

@section('isi')
<header>
  <h1>Pengguna</h1>
  <p class="lead">Daftarkan nama dan email Gmail. Yang bersangkutan masuk dengan akun Google itu; aplikasi tidak mengirim email, jadi beri tahu mereka sendiri. Spesialis memegang satu tema dan hanya menyusun AWP tema itu.</p>
</header>
<main>
  @include('pesan')

  <h2 class="sub">Tambah pengguna</h2>
  <form class="form rowform" method="post" action="{{ route('pengguna.store') }}" autocomplete="off">
    @csrf
    <div><label for="n">Nama</label><input type="text" id="n" name="name" value="{{ old('name') }}" required maxlength="120"></div>
    <div><label for="e">Email Gmail</label><input type="email" id="e" name="email" value="{{ old('email') }}" required placeholder="nama@gmail.com"></div>
    <div><label for="p">Peran</label>
      <select id="p" name="peran" data-peran>
        @foreach (\App\Models\User::PERAN as $k => $v)<option value="{{ $k }}" @selected(old('peran', 'spesialis') === $k)>{{ $v }}</option>@endforeach
      </select></div>
    <div><label for="t">Tema (spesialis)</label>
      <select id="t" name="tema_id" data-tema>
        <option value="">— pilih tema —</option>
        @foreach ($tema as $tm)<option value="{{ $tm->id }}" @selected((int) old('tema_id') === $tm->id)>{{ $tm->label }}</option>@endforeach
      </select></div>
    <div><button class="btn primary" type="submit"><x-ikon nama="tambah" /> Tambah</button></div>
  </form>

  <h2 class="sub" style="margin-top:28px">Daftar pengguna</h2>
  <div class="tablewrap"><table class="plain">
    <thead><tr><th>Nama</th><th>Email Gmail</th><th>Peran</th><th>Tema</th><th>Aktif</th><th>Terakhir masuk</th><th></th></tr></thead>
    <tbody>
    @foreach ($pengguna as $u)
      <tr @class(['nonaktif' => ! $u->aktif])>
        <td><input form="f{{ $u->id }}" type="text" name="name" value="{{ $u->name }}" required maxlength="120" aria-label="Nama"></td>
        <td><input form="f{{ $u->id }}" type="email" name="email" value="{{ $u->email }}" required aria-label="Email"></td>
        <td><select form="f{{ $u->id }}" name="peran" aria-label="Peran" data-peran>
          @foreach (\App\Models\User::PERAN as $k => $v)<option value="{{ $k }}" @selected($u->peran === $k)>{{ $v }}</option>@endforeach
        </select></td>
        <td><select form="f{{ $u->id }}" name="tema_id" aria-label="Tema" data-tema>
          <option value="">— tanpa tema —</option>
          @foreach ($tema as $tm)<option value="{{ $tm->id }}" @selected($u->tema_id === $tm->id)>{{ $tm->label }}</option>@endforeach
        </select></td>
        <td class="flagc"><input form="f{{ $u->id }}" type="checkbox" name="aktif" value="1" @checked($u->aktif) aria-label="Aktif"></td>
        <td class="muted">{{ $u->terakhir_masuk_pada ? \App\Support\Waktu::tampil($u->terakhir_masuk_pada) : 'belum pernah' }}</td>
        <td><form id="f{{ $u->id }}" method="post" action="{{ route('pengguna.update', $u) }}">@csrf @method('put')<button class="btn" type="submit"><x-ikon nama="simpan" /> Simpan</button></form></td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  <p class="note">Pengguna tidak dihapus; nonaktifkan bila tidak lagi dipakai. Mengganti email berarti yang bersangkutan masuk dengan akun Google email baru.</p>
</main>
<script>
  // Tema hanya untuk spesialis: kotak tema dimatikan bila peran Super Admin.
  document.querySelectorAll('[data-peran]').forEach(function (p) {
    var row = p.closest('tr') || p.closest('form');
    var t = row.querySelector('[data-tema]');
    var sync = function () { t.disabled = p.value === 'super_admin'; if (t.disabled) t.value = ''; };
    p.addEventListener('change', sync); sync();
  });
</script>
@endsection
