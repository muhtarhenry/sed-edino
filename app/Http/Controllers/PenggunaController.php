<?php

namespace App\Http\Controllers;

use App\Models\Tema;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Super Admin mendaftarkan nama dan email Gmail spesialis. Tidak ada email otomatis. */
class PenggunaController extends Controller
{
    public function index(): View
    {
        return view('pengguna', [
            'pengguna' => User::with('tema')->orderByDesc('aktif')->orderBy('peran')->orderBy('name')->get(),
            'tema' => Tema::fyAktif()->orderBy('urutan')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $this->validasi($request);
        User::create($data + ['aktif' => true]);

        return back()->with('pesan', "Pengguna {$data['name']} ditambahkan. Beri tahu yang bersangkutan untuk masuk dengan akun Google {$data['email']}.");
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $this->validasi($request, $pengguna);
        $data['aktif'] = $request->boolean('aktif');

        $diriSendiri = $pengguna->id === $request->user()->id;
        if ($diriSendiri && ($data['peran'] !== User::SUPER_ADMIN || ! $data['aktif'])) {
            return back()->with('galat', 'Anda tidak dapat menurunkan peran atau menonaktifkan akun Anda sendiri.');
        }
        if ($pengguna->email !== $data['email']) {
            $pengguna->google_id = null; // email baru: akun Google diikat ulang saat masuk berikutnya
        }
        $pengguna->fill($data)->save();

        return back()->with('pesan', "Pengguna {$pengguna->name} diperbarui.");
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request, ?User $pengguna = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($pengguna?->id)],
            'peran' => ['required', Rule::in(array_keys(User::PERAN))],
            'tema_id' => ['nullable', 'integer', 'exists:tema,id', Rule::requiredIf($request->input('peran') === User::SPESIALIS)],
        ], [
            'email.unique' => 'Email ini sudah terdaftar.',
            'tema_id.required' => 'Spesialis wajib punya satu tema.',
        ]);
        if ($data['peran'] === User::SUPER_ADMIN) {
            $data['tema_id'] = null;
        }

        return $data;
    }
}
