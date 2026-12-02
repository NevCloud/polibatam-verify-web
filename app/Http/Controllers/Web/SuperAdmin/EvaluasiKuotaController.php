<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Actions\Kuota\BatalkanPeminatan;
use App\Http\Controllers\Controller;
use App\Models\PeminatanPeriode;
use App\Models\User;
use App\Queries\KuotaQuery;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * HW-41 evaluasi kuota & pembatalan peminatan (FR-39, FR-40, BR-23, BR-24, AC-18.1–18.5). Super Admin saja (rute + action).
 * Evaluasi = KuotaQuery (NPD Terbit vs kuota minimum, K-42). `?batal={id}` membuka formulir + panel dampak.
 */
class EvaluasiKuotaController extends Controller
{
    public function index(Request $request): View
    {
        $periode = KuotaQuery::periode($request->query('periode'));
        $baris = $periode ? KuotaQuery::baris($periode) : [];
        $pilihan = $periode ? PeminatanPeriode::with('peminatan', 'periode')->where('periode_pendaftaran_id', $periode->id)
            ->where('status', 'berjalan')->find((int) $request->query('batal')) : null;
        $npdPilihan = $pilihan ? (int) (collect($baris)->firstWhere('id', $pilihan->id)['npd_terbit'] ?? 0) : 0;

        return view('admin.superadmin.evaluasi-kuota.index', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Evaluasi Kuota'),
            'periode' => $periode ? ['id' => $periode->id] + KuotaQuery::ringkasPeriode($periode) : null,
            'periodeTersedia' => KuotaQuery::daftarPeriode(),
            'baris' => $baris,
            'pilihan' => $pilihan ? [
                'id' => $pilihan->id,
                'peminatan' => $pilihan->peminatan->nama,
                'npd_terbit' => $npdPilihan,
                'kuota_min' => $pilihan->kuota_min,
                'boleh_kuota_minimum' => BatalkanPeminatan::bolehKuotaMinimum($pilihan, $npdPilihan),
                'dampak' => ($d = BatalkanPeminatan::dampak($pilihan)) + ['nominal_teks' => Format::rupiah($d['nominal'])],
            ] : null,
            'dasar' => BatalkanPeminatan::DASAR,
        ]);
    }

    public function batalkan(Request $request, PeminatanPeriode $peminatanPeriode, BatalkanPeminatan $batalkan): RedirectResponse
    {
        $data = $request->validate(['dasar' => ['required', 'string'], 'alasan' => ['nullable', 'string', 'max:1000']],
            ['dasar.required' => 'Pilih dasar pembatalan.']);
        /** @var User $admin */
        $admin = $request->user();
        $refund = $batalkan($peminatanPeriode, $data['dasar'], $data['alasan'] ?? null, $admin);

        return to_route('admin.evaluasi-kuota.index', ['periode' => $peminatanPeriode->periode_pendaftaran_id])
            ->with('status', "Peminatan {$peminatanPeriode->peminatan->nama} dibatalkan. {$refund} refund dibuat; pendaftar terdampak diberi notifikasi.");
    }
}
