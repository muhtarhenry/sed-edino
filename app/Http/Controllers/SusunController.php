<?php

namespace App\Http\Controllers;

use App\Awp\AwpService;
use App\Models\TahunFiskal;
use App\Models\Tema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SusunController extends Controller
{
    public function __construct(private AwpService $awp) {}

    public function index(Request $request): View
    {
        $temaBoleh = $this->temaBoleh($request);

        return view('susun', [
            'temaBoleh' => $temaBoleh,
            'fy' => TahunFiskal::aktif(),
            'tetap' => ! $request->user()->isSuperAdmin(),
            'boot' => [
                'acuan' => $this->awp->acuanSusun($temaBoleh),
                'sub' => AwpService::pilihanSub(TahunFiskal::aktif()),
                'tetap' => ! $request->user()->isSuperAdmin(),
                'url' => url('/susun/tema'),
            ],
        ]);
    }

    public function muat(Request $request, Tema $tema): JsonResponse
    {
        $this->izinkan($request, $tema);

        return response()->json($this->awp->muat($tema));
    }

    public function simpan(Request $request, Tema $tema): JsonResponse
    {
        $this->izinkan($request, $tema);
        $baris = $request->input('baris');
        if (! is_array($baris)) {
            return response()->json(['error' => 'Data tidak valid.'], 422);
        }
        $hasil = $this->awp->simpan($tema, $baris, $request->user());

        return response()->json(['ok' => true, 'jumlah' => $hasil['jumlah'], 'sub_baru' => (object) $hasil['sub_baru'], 'disimpan_pada' => now()->toIso8601String()]);
    }

    /** Pembatasan tema di server: spesialis hanya temanya sendiri, dan hanya tema tahun fiskal aktif yang disusun. */
    private function izinkan(Request $request, Tema $tema): void
    {
        abort_unless($request->user()->bolehMenyusun($tema), 403, 'Tema ini tidak tersedia untuk akun Anda.');
        abort_unless($tema->fy_id === TahunFiskal::aktif()->id, 403, 'Tema ini bukan dari tahun fiskal aktif.');
    }

    /** @return Collection<int, Tema> */
    private function temaBoleh(Request $request): Collection
    {
        $user = $request->user();
        $q = Tema::fyAktif()->orderBy('urutan');
        if (! $user->isSuperAdmin()) {
            $q->where('id', $user->tema_id ?? 0);
        }

        return $q->get();
    }
}
