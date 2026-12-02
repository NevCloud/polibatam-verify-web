<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ArsipPeriode;
use App\Models\Pendaftaran;
use App\Models\PeriodeAkademik;
use App\Models\Refund;
use App\Models\Tagihan;
use App\Models\User;
use App\Queries\KuotaQuery;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * HW-21 dasbor admin per role (PRD P12; Figma 1562:5585 SILAU, 1562:9599 Keuangan, 1562:6210 Super Admin; Admin Track tanpa
 * frame Figma). Semua kartu memakai data nyata (sumber P03–P11 sudah dibangun). Draf hanya sebagai angka agregat (BR-64).
 */
class DasborController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $admin */
        $admin = $request->user();
        $peran = $admin->namaRole();

        return view('admin.bersama.dasbor', [
            'portal' => PortalContext::dariPengguna($admin, 'Dashboard'),
            'peran' => $peran,
            'diperbarui' => Format::tanggalJam(now()),
        ] + match ($peran) {
            'admin_keuangan' => ['keuangan' => $this->keuangan()],
            'super_admin' => ['superAdmin' => $this->superAdmin()],
            'admin_track' => ['track' => $this->track()],
            default => ['silau' => $this->silau()],
        });
    }

    /** @return array<string, mixed> */
    private function silau(): array
    {
        $periode = KuotaQuery::periode(null);
        $dasar = fn () => Pendaftaran::query()->when($periode, fn ($q) => $q->whereHas('peminatanPeriode', fn ($p) => $p->where('periode_pendaftaran_id', $periode->id)));
        $status = $dasar()->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n);
        $total = (int) $status->sum();
        $diajukan = (int) $dasar()->whereNotNull('waktu_pengajuan')->count();
        $kelompok = fn (string $kolom) => $dasar()->join('peminatan_periodes as pp', 'pp.id', '=', 'pendaftarans.peminatan_periode_id')
            ->join('peminatans as m', 'm.id', '=', 'pp.peminatan_id')->join('tracks as t', 't.id', '=', 'm.track_id')
            ->selectRaw("{$kolom} AS nama, COUNT(*) AS n")->groupBy('nama')->orderByDesc('n')->pluck('n', 'nama')->map(fn ($n) => (int) $n)->all();
        $persen = fn (int $a, int $b) => $b > 0 ? number_format($a / $b * 100, 1, ',', '.').'%' : '0%';

        return [
            'periode' => $periode?->nama,
            'kartu' => [
                ['Total pendaftar', $total, ($status['draf'] ?? 0).' masih draf'],
                ['Total diajukan', $diajukan, $persen($diajukan, $total).' dari pendaftar'],
                ['Menunggu verifikasi', $status['diajukan'] ?? 0, $persen($status['diajukan'] ?? 0, $diajukan).' dari diajukan'],
                ['Masuk Kuota', ($status['masuk_kuota'] ?? 0) + ($status['npd_terbit'] ?? 0), 'termasuk NPD Terbit'],
                ['Perlu Revisi', $status['perlu_revisi'] ?? 0, $persen($status['perlu_revisi'] ?? 0, $diajukan).' dari diajukan'],
            ],
            'perTrack' => $kelompok('t.nama'),
            'perPeminatan' => $kelompok('m.nama'),
            'antrean' => (int) Pendaftaran::untukAdmin()->where('status', 'diajukan')->count(),
            'terbaru' => Pendaftaran::untukAdmin()->with('peminatanPeriode.peminatan')->orderByDesc('waktu_pengajuan')->limit(5)->get()
                ->map(fn (Pendaftaran $p) => ['nama' => $p->nama_lengkap ?: '—', 'nomor' => $p->nomor_pendaftaran, 'peminatan' => $p->peminatanPeriode->peminatan->nama,
                    'status' => $p->labelStatus(), 'waktu' => Format::tanggalJam($p->waktu_pengajuan), 'href' => route('admin.data-pendaftaran.show', $p)])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function keuangan(): array
    {
        $lunas = Tagihan::where('status', 'lunas');
        $mulai = Format::wib(now())->subDays(6)->startOfDay();
        $harian = DB::table('bukti_pembayarans')->whereIn('keputusan', ['diterima', 'ditolak'])->where('diverifikasi_pada', '>=', $mulai->copy()->utc())
            ->get(['keputusan', 'diverifikasi_pada'])->groupBy(fn ($b) => Format::wib($b->diverifikasi_pada)->toDateString());
        $tren = [];
        for ($i = 0; $i < 7; $i++) {
            $hari = $mulai->copy()->addDays($i);
            $isi = $harian->get($hari->toDateString(), collect());
            $tren[] = ['hari' => $hari->translatedFormat('j M'), 'valid' => $isi->where('keputusan', 'diterima')->count(), 'ditolak' => $isi->where('keputusan', 'ditolak')->count()];
        }

        return [
            'kartu' => [
                ['Total dana masuk', Format::rupiah((int) (clone $lunas)->sum('nominal_total')), 'dari '.(clone $lunas)->count().' transaksi valid'],
                ['Pembayaran pending', Tagihan::where('status', 'menunggu_verifikasi')->count(), 'perlu ditinjau'],
                ['Total transaksi valid', (clone $lunas)->count(), 'diverifikasi tim keuangan'],
                ['Refund menunggu proses', Refund::where('status', 'diproses')->count(), 'cocokkan mutasi & transfer dana'],
            ],
            'tren' => $tren,
        ];
    }

    /** @return array<string, mixed> */
    private function superAdmin(): array
    {
        $hariIni = Format::wib(now())->toDateString();
        $rollover = PeriodeAkademik::whereNull('rollover_dijalankan_pada')->where('tanggal_selesai', '>=', $hariIni)->orderBy('tanggal_mulai')->first();
        $arsipGagal = ArsipPeriode::with('periode')->where('status', 'gagal')->get();
        $akun = User::query()->where('is_active', true)->join('model_has_roles as mr', fn ($j) => $j->on('mr.model_id', '=', 'users.id')->where('mr.model_type', (new User)->getMorphClass()))
            ->join('roles as r', 'r.id', '=', 'mr.role_id')->selectRaw('r.name AS peran, COUNT(*) AS n')->groupBy('peran')->pluck('n', 'peran')->map(fn ($n) => (int) $n);

        return [
            'peringatan' => [
                ['Rollover semester', $rollover ? 'H-'.max(0, (int) Carbon::parse($hariIni)->diffInDays($rollover->tanggal_mulai, false)) : 'Aman',
                    $rollover ? "Belum dijalankan · {$rollover->nama} mulai ".Format::tanggal($rollover->tanggal_mulai) : 'Tidak ada rollover tertunda', $rollover ? route('admin.rollover.index', ['periode' => $rollover->id]) : null],
                ['Tagihan tanpa jatuh tempo', (string) Tagihan::where('jenis', 'semester')->whereNull('jatuh_tempo')->whereIn('status', Tagihan::TERBUKA)->count(),
                    'tagihan semester · tetapkan di HW-42', route('admin.tagihan.tanpa-jatuh-tempo')],
                ['Arsip periode', $arsipGagal->count().' gagal', $arsipGagal->isEmpty() ? 'Semua arsip tersedia' : $arsipGagal->pluck('periode.nama')->implode(', ').' · coba buat ulang', route('admin.arsip-periode.index')],
            ],
            'akun' => collect(User::LABEL_ROLE)->map(fn (string $label, string $role) => ['label' => $label, 'n' => $akun[$role] ?? 0])->values()->all(),
            'totalAkun' => (int) $akun->sum(),
        ];
    }

    /** @return array<string, mixed> */
    private function track(): array
    {
        $periode = KuotaQuery::periode(null);
        $baris = $periode ? KuotaQuery::baris($periode) : [];

        return [
            'periode' => $periode ? KuotaQuery::ringkasPeriode($periode) : null,
            'kartu' => [
                ['Peminatan dibuka', count($baris), 'pada periode ini'],
                ['Mencapai minimum', count(array_filter($baris, fn ($b) => $b['nada'] === 'success')), 'NPD Terbit ≥ kuota minimum'],
                ['Perlu perhatian', count(array_filter($baris, fn ($b) => in_array($b['nada'], ['warning', 'error'], true))), 'peringatan / di bawah minimum'],
            ],
        ];
    }
}
