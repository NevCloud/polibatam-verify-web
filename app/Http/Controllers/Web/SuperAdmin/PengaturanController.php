<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Actions\Pengaturan\KelolaKriteria;
use App\Actions\Pengaturan\UbahPengaturan;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\KriteriaChecklist;
use App\Models\User;
use App\Services\Pengaturan;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** HW-47 pengaturan sistem (NFR-40, AE-14) & HW-48 kriteria checklist dokumen (K-39, A-64). Super Admin saja (rute + action). */
class PengaturanController extends Controller
{
    public function index(Request $request, Pengaturan $pengaturan): View
    {
        $format = (string) $pengaturan->get('format_npd');
        $rentang = $pengaturan->get('kode_unik_rentang');

        return view('admin.superadmin.pengaturan.index', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Pengaturan Sistem'),
            'parameter' => collect(UbahPengaturan::DEFINISI)->map(function (array $d, string $kunci) use ($pengaturan) {
                $nilai = $pengaturan->get($kunci);

                return $d + ['kunci' => $kunci, 'nilai' => is_array($nilai) ? implode(', ', $nilai) : (string) $nilai];
            })->values()->all(),
            'contohNpd' => strtr($format, ['{KODE_PEMINATAN}' => 'TRPL', '{TAHUN}' => (string) Format::wib(now())->year, '{URUT4}' => '0001']),
            'kodeUnik' => sprintf('%03d–%03d', $rentang['min'] ?? 1, $rentang['maks'] ?? 999),
        ]);
    }

    public function simpan(Request $request, UbahPengaturan $ubah): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $n = $ubah((array) $request->input('nilai', []), $admin);

        return to_route('admin.pengaturan.index')->with('status', $n ? "{$n} parameter diperbarui, berlaku langsung, dan tercatat di audit log." : 'Tidak ada perubahan.');
    }

    public function kriteria(Request $request): View
    {
        $jenis = array_key_exists($j = (string) $request->query('jenis'), Dokumen::JENIS) ? $j : array_key_first(Dokumen::JENIS);
        $daftar = KriteriaChecklist::where('jenis_dokumen', $jenis)->orderBy('urutan')->orderBy('id')->get();
        $ubah = $daftar->firstWhere('id', (int) $request->query('ubah'));

        return view('admin.superadmin.kriteria-checklist.index', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Kriteria Checklist'),
            'jenis' => $jenis,
            'jenisTersedia' => array_map(fn (array $i) => $i['label'], Dokumen::JENIS),
            'baris' => $daftar->map(fn (KriteriaChecklist $k) => ['id' => $k->id, 'teks' => $k->teks, 'urutan' => $k->urutan, 'aktif' => (bool) $k->is_active])->all(),
            'ubah' => $ubah ? ['id' => $ubah->id, 'teks' => $ubah->teks, 'urutan' => $ubah->urutan] : null,
            'urutanBerikut' => (int) $daftar->max('urutan') + 1,
        ]);
    }

    public function simpanKriteria(Request $request, KelolaKriteria $kelola, ?KriteriaChecklist $kriteria = null): RedirectResponse
    {
        /** @var array{jenis_dokumen?: string, teks: string, urutan: int} $data */
        $data = $request->validate([
            'jenis_dokumen' => [$kriteria ? 'nullable' : 'required', 'string'],
            'teks' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
        ], ['teks.required' => 'Isi teks kriteria.', 'urutan.*' => 'Urutan harus angka 1–99.']);
        /** @var User $admin */
        $admin = $request->user();
        $k = $kelola->simpan($data, $kriteria, $admin);

        return to_route('admin.kriteria-checklist.index', ['jenis' => $k->jenis_dokumen])->with('status', 'Kriteria tersimpan dan tercatat di audit log.');
    }

    public function statusKriteria(Request $request, KriteriaChecklist $kriteria, KelolaKriteria $kelola): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $k = $kelola->status($kriteria, ! $kriteria->is_active, $admin);

        return to_route('admin.kriteria-checklist.index', ['jenis' => $k->jenis_dokumen])->with('status', $k->is_active ? 'Kriteria diaktifkan.' : 'Kriteria dinonaktifkan; riwayat verifikasi lama tidak berubah.');
    }
}
