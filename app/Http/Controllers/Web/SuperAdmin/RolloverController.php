<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Actions\Rollover\PratinjauRollover;
use App\Http\Controllers\Controller;
use App\Jobs\JalankanRollover;
use App\Models\AuditLog;
use App\Models\PeriodeAkademik;
use App\Models\User;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * HW-40 rollover semester: pilih periode → pratinjau → konfirmasi → proses (FR-51, FR-52, BR-44, AC-26.1–26.6, K-35).
 * Super Admin saja (rute + action). Eksekusi lewat job antrean; status dibaca dari periode (selesai) / cache (diproses, gagal).
 */
class RolloverController extends Controller
{
    public function index(Request $request, PratinjauRollover $pratinjau): View
    {
        $semua = PeriodeAkademik::orderByDesc('tanggal_mulai')->get();
        $periode = $semua->firstWhere('id', (int) $request->query('periode'))
            ?? $semua->whereNull('rollover_dijalankan_pada')->sortBy('tanggal_mulai')->first() ?? $semua->first();
        $tahap = match (true) {
            $periode === null => 'pilih',
            $periode->rollover_dijalankan_pada !== null => 'selesai',
            Cache::has(JalankanRollover::kunciProses($periode->id)) => 'diproses',
            default => 'pratinjau',
        };

        return view('admin.superadmin.rollover.index', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Rollover'),
            'periodeTersedia' => $semua->mapWithKeys(fn (PeriodeAkademik $p) => [$p->id => $p->nama.($p->rollover_dijalankan_pada ? ' (sudah rollover)' : '')])->all(),
            'periode' => $periode ? ['id' => $periode->id, 'nama' => $periode->nama, 'mulai' => Format::tanggal($periode->tanggal_mulai)] : null,
            'tahap' => $tahap,
            'kategori' => PratinjauRollover::KATEGORI,
            'pratinjau' => $tahap === 'pratinjau' ? $pratinjau($periode) : null,
            'hasil' => $tahap === 'selesai' ? $this->hasil($periode) : null,
            'gagal' => $periode ? Cache::get(JalankanRollover::kunciGagal($periode->id)) : null,
        ]);
    }

    public function jalankan(Request $request, PeriodeAkademik $periodeAkademik): RedirectResponse
    {
        $request->validate(['setuju' => ['accepted']], ['setuju.accepted' => 'Centang konfirmasi bahwa Anda sudah memeriksa pratinjau.']);
        if ($periodeAkademik->rollover_dijalankan_pada) {
            throw ValidationException::withMessages(['periode' => "Rollover {$periodeAkademik->nama} sudah dijalankan; eksekusi ulang ditolak."]); // AC-26.5
        }
        if (! Cache::add(JalankanRollover::kunciProses($periodeAkademik->id), true, now()->addMinutes(30))) {
            throw ValidationException::withMessages(['periode' => 'Rollover periode ini sedang diproses.']);
        }
        Cache::forget(JalankanRollover::kunciGagal($periodeAkademik->id));

        JalankanRollover::dispatch($periodeAkademik->id, (int) $request->user()->getAuthIdentifier());

        return to_route('admin.rollover.index', ['periode' => $periodeAkademik->id])
            ->with('status', "Rollover {$periodeAkademik->nama} sedang diproses. Hasilnya dikirim lewat notifikasi.");
    }

    /** @return array{waktu: string, oleh: string|null, ringkas: array<string, mixed>} */
    private function hasil(PeriodeAkademik $p): array
    {
        $log = AuditLog::where('aksi', 'rollover')->where('entitas_type', 'periode_akademik')->where('entitas_id', $p->id)->latest('id')->first();

        return [
            'waktu' => Format::tanggalJam($p->rollover_dijalankan_pada),
            'oleh' => $p->rollover_dijalankan_oleh ? User::find($p->rollover_dijalankan_oleh)?->name : null,
            'ringkas' => (array) ($log->nilai_sesudah ?? []),
        ];
    }
}
