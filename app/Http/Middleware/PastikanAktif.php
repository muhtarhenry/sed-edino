<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Akun yang dinonaktifkan Super Admin langsung keluar pada permintaan berikutnya. */
class PastikanAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['error' => 'Akun dinonaktifkan.'], 401);
            }

            return redirect()->route('login')->with('galat', 'Akun Anda sudah dinonaktifkan. Hubungi Amat.');
        }

        return $next($request);
    }
}
