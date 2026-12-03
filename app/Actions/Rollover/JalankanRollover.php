<?php

namespace App\Actions\Rollover;

use App\Actions\Tagihan\TerbitkanTagihan;
use App\Models\PeriodeAkademik;
use App\Models\PesertaDidik;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\States\PesertaDidik\BelumAktif;
use App\States\PesertaDidik\SelesaiMasaProgram;
use App\States\PesertaDidik\Tertahan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-52, BR-44, BR-45, AC-26.2–26.6 (TRX rollover): satu transaksi — gagal di tengah = rollback seluruhnya.
 * Hanya Super Admin; satu kali per periode akademik (`rollover_dijalankan_pada` diperiksa di dalam kunci baris).
 * Naik semester memicu FR-27 (tagihan N+1 untuk periode tujuan; tarif belum ada → peringatan, peserta tetap naik, AD-08).
 * Notifikasi peserta Selesai/Tertahan dikirim setelah commit (A-47); notifikasi tagihan dari TerbitkanTagihan ikut transaksi.
 */
class JalankanRollover
{
    public function __construct(private PratinjauRollover $pratinjau, private TerbitkanTagihan $tagihan, private AuditLogger $audit, private Notifier $notifier) {}

    /** @return array{naik: int, selesai: int, tertahan: int, dilewati: int, tagihan_terbit: int} */
    public function __invoke(PeriodeAkademik $periode, User $admin): array
    {
        abort_unless($admin->hasRole('super_admin'), 403); // BR-44

        $kabar = [];
        $ringkas = DB::transaction(function () use ($periode, $admin, &$kabar) {
            $p = PeriodeAkademik::whereKey($periode->id)->lockForUpdate()->firstOrFail();
            if ($p->rollover_dijalankan_pada) {
                throw ValidationException::withMessages(['periode' => "Rollover {$p->nama} sudah dijalankan; eksekusi ulang ditolak."]); // AC-26.5
            }

            $kelompok = ($this->pratinjau)($p, kunci: true);
            $pd = PesertaDidik::with('pendaftaran.peminatanPeriode.peminatan', 'pendaftaran.user', 'user')
                ->whereIn('id', array_column(array_merge($kelompok['naik'], $kelompok['selesai'], $kelompok['tertahan']), 'id'))
                ->get()->keyBy('id');
            $terbit = 0;

            foreach ($kelompok['naik'] as $r) {
                $x = $pd[$r['id']];
                $x->semester_berjalan = $r['semester'] + 1;
                $x->status->transitionTo(BelumAktif::class); // menyimpan semester_berjalan sekaligus
                $terbit += $this->tagihan->semester($x, $r['semester'] + 1, $p) ? 1 : 0; // FR-27
            }
            foreach ($kelompok['selesai'] as $r) {
                $pd[$r['id']]->status->transitionTo(SelesaiMasaProgram::class);
                $kabar[] = [$pd[$r['id']]->user, 'Masa program selesai', "Selamat, masa program Anda ({$r['peminatan']}, {$r['durasi']} semester) telah selesai."];
            }
            foreach ($kelompok['tertahan'] as $r) {
                $pd[$r['id']]->status->transitionTo(Tertahan::class);
                $kabar[] = [$pd[$r['id']]->user, 'Status Tertahan (Tunggakan)',
                    "Tagihan Semester {$r['semester']} belum Lunas sehingga Anda belum dapat mengikuti semester berikutnya. Lunasi tagihan tersebut untuk aktif kembali."];
            }

            $p->update(['rollover_dijalankan_pada' => now(), 'rollover_dijalankan_oleh' => $admin->id]);
            $ringkas = ['naik' => count($kelompok['naik']), 'selesai' => count($kelompok['selesai']), 'tertahan' => count($kelompok['tertahan']),
                'dilewati' => count($kelompok['dilewati']), 'tagihan_terbit' => $terbit];
            $this->audit->catat('rollover', 'periode_akademik', $p->id, sesudah: $ringkas, pelaku: $admin); // AC-26.6

            return $ringkas;
        });

        foreach ($kabar as [$user, $judul, $isi]) {
            $this->notifier->kirim($user, 'status_peserta', $judul, $isi, route('tagihan.index'));
        }

        return $ringkas;
    }
}
