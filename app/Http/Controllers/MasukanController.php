<?php

namespace App\Http\Controllers;

use App\Models\Masukan;
use App\Models\Tema;
use App\Support\EksporMasukan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class MasukanController extends Controller
{
    /** Satu endpoint untuk tombol "Beri masukan" (semua pengguna yang masuk). */
    public function kirim(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(Masukan::JENIS))],
            'isi' => ['required', 'string', 'max:2000'],
            'url' => ['required', 'string', 'max:500'],
            'selector' => ['nullable', 'string', 'max:500'],
            'teks_elemen' => ['nullable', 'string', 'max:500'],
            'tema_id' => ['nullable', 'integer'],
            'layar' => ['nullable', 'string', 'max:20', 'regex:/^\d{2,5}x\d{2,5}$/'],
        ], ['isi.required' => 'Tulis isi masukan dulu.']);

        $user = $request->user();
        $path = $this->jalurLokal($data['url']);
        if ($path === null) {
            return response()->json(['error' => 'Alamat halaman tidak valid.'], 422);
        }

        // Tema hanya disimpan bila memang boleh dibuka pengirim.
        $tema = isset($data['tema_id']) ? Tema::find($data['tema_id']) : null;
        $temaId = $tema && $user->bolehMenyusun($tema) ? $tema->id : null;

        $teks = isset($data['teks_elemen']) ? trim(preg_replace('/\s+/u', ' ', $data['teks_elemen'])) : null;

        Masukan::create([
            'user_id' => $user->id,
            'jenis' => $data['jenis'],
            'isi' => trim($data['isi']),
            'status' => 'baru',
            'url' => $path,
            'route' => $this->namaRoute($path),
            'selector' => filled($data['selector'] ?? null) ? $data['selector'] : null,
            'teks_elemen' => filled($teks) ? mb_substr($teks, 0, 150) : null,
            'tema_id' => $temaId,
            'layar' => $data['layar'] ?? null,
        ]);

        return response()->json(['ok' => true]);
    }

    public function index(Request $request): View
    {
        $jenis = $request->query('jenis');
        $status = $request->query('status');
        $q = Masukan::with(['user', 'tema'])->latest();
        if (array_key_exists((string) $jenis, Masukan::JENIS)) {
            $q->where('jenis', $jenis);
        }
        if (array_key_exists((string) $status, Masukan::STATUS)) {
            $q->where('status', $status);
        }

        return view('masukan', [
            'masukan' => $q->paginate(50)->withQueryString(),
            'jenis' => $jenis,
            'status' => $status,
            'jumlahBaru' => Masukan::where('status', 'baru')->count(),
        ]);
    }

    public function status(Request $request, Masukan $masukan): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Masukan::STATUS))]]);
        $masukan->update($data);

        return back()->with('pesan', "Masukan #{$masukan->id} menjadi ".Masukan::STATUS[$data['status']].'.');
    }

    public function ekspor(EksporMasukan $ekspor): Response
    {
        return response($ekspor->markdown(), 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="masukan-baru.md"',
        ]);
    }

    /** Ambil path + query dari URL, hanya untuk alamat aplikasi ini. */
    private function jalurLokal(string $url): ?string
    {
        $p = parse_url($url);
        if ($p === false) {
            return null;
        }
        if (isset($p['host']) && strcasecmp($p['host'], request()->getHost()) !== 0) {
            return null;
        }
        $path = '/'.ltrim($p['path'] ?? '/', '/');

        return mb_substr($path.(isset($p['query']) ? '?'.$p['query'] : ''), 0, 500);
    }

    /** Nama route ditentukan server dari path, bukan dikirim peramban. */
    private function namaRoute(string $path): ?string
    {
        try {
            return Route::getRoutes()->match(Request::create(strtok($path, '?') ?: '/', 'GET'))->getName();
        } catch (Throwable) {
            return null;
        }
    }
}
