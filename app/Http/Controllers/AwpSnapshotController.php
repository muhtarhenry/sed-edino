<?php

namespace App\Http\Controllers;

use App\Awp\AwpService;
use App\Models\AwpSnapshot;
use App\Models\TahunFiskal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Snapshot AWP SED (Tahap 2): simpan, lihat, dan bandingkan. Hanya Super Admin. */
class AwpSnapshotController extends Controller
{
    public function __construct(private AwpService $awp) {}

    public function index(): View
    {
        return view('awp_snapshot.index', [
            'snapshot' => AwpSnapshot::with(['fy', 'pembuat'])->latest()->get(),
            'sekarang' => $this->awp->ringkas($this->awp->tabelSed()),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:255']]);
        $fy = TahunFiskal::aktif();
        $snapshot = AwpSnapshot::create([
            'fy_id' => $fy->id,
            'semester' => TahunFiskal::semesterDari(now()),
            'catatan' => trim((string) ($data['catatan'] ?? '')) ?: null,
            'isi' => $this->awp->ringkas($this->awp->tabelSed()),
            'dibuat_oleh' => $request->user()->id,
        ]);

        return back()->with('pesan', 'Snapshot tersimpan: '.$fy->labelSemester(now()).'. Lihat di "Snapshot dan perbandingan".');
    }

    public function tampil(AwpSnapshot $snapshot): View
    {
        $snapshot->load(['fy', 'pembuat']);

        return view('awp_snapshot.tampil', ['snapshot' => $snapshot]);
    }

    /** Bandingkan snapshot a dengan b; b = "sekarang" berarti AWP SED saat ini. */
    public function banding(Request $request): View
    {
        $data = $request->validate([
            'a' => ['required', 'integer', 'exists:awp_snapshot,id'],
            'b' => ['required', 'string', 'regex:/^(\d+|sekarang)$/'],
        ]);
        $a = AwpSnapshot::with(['fy', 'pembuat'])->findOrFail($data['a']);
        $b = $data['b'] === 'sekarang' ? null : AwpSnapshot::with(['fy', 'pembuat'])->findOrFail((int) $data['b']);
        $isiB = $b ? $b->isi : $this->awp->ringkas($this->awp->tabelSed());

        return view('awp_snapshot.banding', [
            'a' => $a,
            'b' => $b,
            'beda' => $this->awp->bandingkan($a->isi, $isiB),
        ]);
    }
}
