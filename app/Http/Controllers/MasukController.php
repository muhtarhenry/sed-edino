<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * Masuk hanya dengan akun Google yang emailnya sudah didaftarkan Super Admin.
 * Tidak ada kata sandi aplikasi dan tidak ada email otomatis.
 */
class MasukController extends Controller
{
    public function tampil(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('susun');
        }

        return view('masuk', [
            'googleSiap' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            'masukLokal' => config('app.masuk_lokal'),
            'akunLokal' => config('app.masuk_lokal') ? User::where('aktif', true)->orderBy('peran')->orderBy('name')->get() : collect(),
        ]);
    }

    public function keGoogle(): RedirectResponse
    {
        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function dariGoogle(Request $request): RedirectResponse
    {
        try {
            $g = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Masuk Google gagal: '.$e->getMessage());

            return $this->tolak('Masuk dengan Google gagal atau dibatalkan. Coba lagi.');
        }

        $email = strtolower(trim((string) $g->getEmail()));
        $terverifikasi = (bool) ($g->user['email_verified'] ?? $g->user['verified_email'] ?? false);
        if ($email === '' || ! $terverifikasi) {
            return $this->tolak('Email akun Google ini belum terverifikasi.');
        }

        $user = User::where('email', $email)->first();
        if (! $user || ! $user->aktif) {
            return $this->tolak("Akun {$email} belum didaftarkan atau sudah dinonaktifkan. Hubungi Amat.");
        }
        // Setelah masuk pertama, email terikat ke satu akun Google.
        if ($user->google_id !== null && $user->google_id !== (string) $g->getId()) {
            return $this->tolak('Akun Google ini tidak cocok dengan akun yang terdaftar. Hubungi Amat.');
        }

        $user->forceFill(['google_id' => (string) $g->getId(), 'terakhir_masuk_pada' => now()])->save();

        return $this->masukkan($request, $user);
    }

    /** Hanya laptop (APP_ENV=local dan MASUK_LOKAL=true): masuk sebagai akun terdaftar tanpa Google, untuk mencoba. */
    public function lokal(Request $request): RedirectResponse
    {
        abort_unless(config('app.masuk_lokal'), 404);
        $user = User::where('aktif', true)->findOrFail((int) $request->input('user_id'));
        $user->forceFill(['terakhir_masuk_pada' => now()])->save();

        return $this->masukkan($request, $user);
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function masukkan(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('susun'));
    }

    private function tolak(string $pesan): RedirectResponse
    {
        return redirect()->route('login')->with('galat', $pesan);
    }
}
