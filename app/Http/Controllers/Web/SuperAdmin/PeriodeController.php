<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Actions\Periode\KelolaPeriode;
use App\Http\Controllers\Controller;
use App\Models\PeriodeAkademik;
use App\Models\PeriodePendaftaran;
use App\Models\User;
use App\Services\Pengaturan;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** HW-38 periode pendaftaran & HW-39 periode akademik (FR-50, BR-35, BR-54, AC-25.1–25.3). Super Admin saja (rute). `?ubah={id}` mengisi formulir. */
class PeriodeController extends Controller
{
    public const STATUS = ['dijadwalkan' => 'Dijadwalkan', 'dibuka' => 'Dibuka', 'ditutup' => 'Ditutup'];

    public function pendaftaran(Request $request): View
    {
        $periode = PeriodePendaftaran::orderByDesc('tanggal_mulai')->get();
        $ubah = $periode->firstWhere('id', (int) $request->query('ubah'));

        return view('admin.superadmin.periode-pendaftaran.index', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Periode'),
            'baris' => $periode->map(fn (PeriodePendaftaran $p) => [
                'id' => $p->id, 'nama' => $p->nama, 'mulai' => Format::tanggal($p->tanggal_mulai), 'selesai' => Format::tanggal($p->tanggal_selesai),
                'status' => self::STATUS[$p->status] ?? $p->status, 'nada' => ['dibuka' => 'success', 'dijadwalkan' => 'info'][$p->status] ?? 'neutral',
                'bisa_ubah' => $p->status !== 'ditutup',
            ])->all(),
            'ubah' => $ubah && $ubah->status !== 'ditutup' ? [
                'id' => $ubah->id, 'nama' => $ubah->nama, 'dibuka' => $ubah->status === 'dibuka',
                'mulai' => Format::wib($ubah->tanggal_mulai)->toDateString(), 'selesai' => Format::wib($ubah->tanggal_selesai)->toDateString(),
            ] : null,
        ]);
    }

    public function simpanPendaftaran(Request $request, KelolaPeriode $kelola, ?PeriodePendaftaran $periode = null): RedirectResponse
    {
        $wajibMulai = $periode?->status === 'dibuka' ? 'nullable' : 'required';
        /** @var array{nama: string, tanggal_mulai: string, tanggal_selesai: string} $data */
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => [$wajibMulai, 'date'],
            'tanggal_selesai' => ['required', 'date'],
        ], self::PESAN) + ['tanggal_mulai' => ''];
        /** @var User $admin */
        $admin = $request->user();
        $p = $kelola->pendaftaran($data, $periode, $admin);

        return to_route('admin.periode-pendaftaran.index')->with('status', "Periode {$p->nama} tersimpan (".(self::STATUS[$p->status] ?? $p->status).').');
    }

    public function akademik(Request $request, Pengaturan $pengaturan): View
    {
        $hari = $pengaturan->int('jatuh_tempo_semester_hari_sebelum');
        $periode = PeriodeAkademik::orderByDesc('tanggal_mulai')->get();
        $ubah = $periode->firstWhere('id', (int) $request->query('ubah'));

        return view('admin.superadmin.periode-akademik.index', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Periode'),
            'hariJatuhTempo' => $hari,
            'baris' => $periode->map(fn (PeriodeAkademik $p) => [
                'id' => $p->id, 'nama' => $p->nama, 'mulai' => Format::tanggal($p->tanggal_mulai), 'selesai' => Format::tanggal($p->tanggal_selesai),
                'jatuh_tempo' => Format::tanggal($p->tanggal_mulai->copy()->subDays($hari)), // BR-35
                'rollover' => $p->rollover_dijalankan_pada ? 'Selesai' : 'Belum dijalankan',
                'bisa_ubah' => $p->rollover_dijalankan_pada === null,
            ])->all(),
            'ubah' => $ubah && ! $ubah->rollover_dijalankan_pada ? [
                'id' => $ubah->id, 'nama' => $ubah->nama, 'mulai' => $ubah->tanggal_mulai->toDateString(), 'selesai' => $ubah->tanggal_selesai->toDateString(),
            ] : null,
        ]);
    }

    public function simpanAkademik(Request $request, KelolaPeriode $kelola, ?PeriodeAkademik $periode = null): RedirectResponse
    {
        /** @var array{nama: string, tanggal_mulai: string, tanggal_selesai: string} $data */
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date'],
        ], self::PESAN);
        /** @var User $admin */
        $admin = $request->user();
        $p = $kelola->akademik($data, $periode, $admin);

        return to_route('admin.periode-akademik.index')->with('status', "Periode akademik {$p->nama} tersimpan.");
    }

    private const PESAN = [
        'nama.required' => 'Isi nama periode.',
        'tanggal_mulai.required' => 'Isi tanggal mulai.',
        'tanggal_selesai.required' => 'Isi tanggal selesai.',
        '*.date' => 'Tanggal tidak valid.',
    ];
}
