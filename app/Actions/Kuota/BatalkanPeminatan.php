<?php

namespace App\Actions\Kuota;

use App\Actions\Refund\HitungRefund;
use App\Events\PeminatanDibatalkan;
use App\Models\PeminatanPeriode;
use App\Models\Pendaftaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\States\Pendaftaran\Dibatalkan;
use App\States\PesertaDidik\Dibatalkan as PesertaDibatalkan;
use App\States\Tagihan\Dibatalkan as TagihanDibatalkan;
use App\Support\Ui\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-40, FR-41, BR-24, BR-47, BR-48, K-16, K-19, K-34, K-42 (TRX-04). Hanya Super Admin (rute + cek di sini).
 * Atomik: peminatan_periode → dibatalkan; semua pendaftaran (termasuk Draf & NPD Terbit) → Dibatalkan;
 * Peserta Didik → Dibatalkan; refund dibuat dari tagihan Lunas/Menunggu Verifikasi; tagihan belum Lunas → Dibatalkan.
 * Dasar `kuota_minimum`: hanya setelah periode ditutup dan NPD Terbit < kuota minimum (BR-23).
 * Dasar `kesepakatan`: kapan saja, alasan wajib (keputusan pemilik 28-11-2026). Notifikasi setelah commit (A-47).
 */
class BatalkanPeminatan
{
    public const DASAR = ['kuota_minimum' => 'Kuota minimum tidak terpenuhi', 'kesepakatan' => 'Kesepakatan terbaru'];

    /** Status pendaftaran yang ikut dibatalkan; Dibatalkan sudah final. */
    public const STATUS_TERDAMPAK = ['draf', 'diajukan', 'perlu_revisi', 'masuk_kuota', 'npd_terbit'];

    public function __construct(private HitungRefund $hitung, private AuditLogger $audit, private Notifier $notifier) {}

    public function __invoke(PeminatanPeriode $pp, string $dasar, ?string $alasan, User $admin): int
    {
        abort_unless($admin->hasRole('super_admin'), 403); // BR-24: hanya Super Admin
        $alasan = trim((string) $alasan) ?: null;
        if (! isset(self::DASAR[$dasar])) {
            throw ValidationException::withMessages(['dasar' => 'Pilih dasar pembatalan.']);
        }
        if ($dasar === 'kesepakatan' && $alasan === null) {
            throw ValidationException::withMessages(['alasan' => 'Alasan wajib diisi untuk pembatalan karena kesepakatan terbaru.']); // FR-40
        }

        $kabar = [];
        $refund = DB::transaction(function () use ($pp, $dasar, $alasan, $admin, &$kabar) {
            $pp = PeminatanPeriode::whereKey($pp->id)->with('peminatan', 'periode')->lockForUpdate()->firstOrFail();
            if ($pp->status === 'dibatalkan') {
                throw ValidationException::withMessages(['dasar' => 'Peminatan ini sudah dibatalkan.']);
            }
            $npd = Pendaftaran::where('peminatan_periode_id', $pp->id)->where('status', 'npd_terbit')->count();
            if ($dasar === 'kuota_minimum' && ! self::bolehKuotaMinimum($pp, $npd)) {
                throw ValidationException::withMessages(['dasar' => "Dasar kuota minimum hanya untuk periode yang sudah ditutup dengan NPD Terbit di bawah minimum ({$npd} dari {$pp->kuota_min})."]);
            }

            $pp->update(['status' => 'dibatalkan', 'dasar_pembatalan' => $dasar, 'alasan_pembatalan' => $alasan,
                'dibatalkan_oleh' => $admin->id, 'dibatalkan_pada' => now()]);
            $alasanBatal = "Peminatan {$pp->peminatan->nama} dibatalkan: ".self::DASAR[$dasar].($alasan ? " — {$alasan}" : '');
            $jumlah = ['pendaftaran' => 0, 'peserta_didik' => 0, 'refund' => 0, 'nominal_refund' => 0];

            $daftar = Pendaftaran::where('peminatan_periode_id', $pp->id)->whereIn('status', self::STATUS_TERDAMPAK)
                ->with('user', 'pesertaDidik')->orderBy('id')->lockForUpdate()->get();
            foreach ($daftar as $p) {
                $refund = $this->hitung->buat($p, 'peminatan_dibatalkan'); // sebelum tagihan Menunggu Verifikasi dibatalkan
                Tagihan::where('pendaftaran_id', $p->id)->whereIn('status', Tagihan::TERBUKA)->lockForUpdate()->get()
                    ->each(fn (Tagihan $t) => $t->status->transitionTo(TagihanDibatalkan::class));

                $p->forceFill(['alasan_batal' => mb_substr($alasanBatal, 0, 255)]);
                $p->status->transitionTo(Dibatalkan::class);
                if ($p->pesertaDidik?->status->canTransitionTo(PesertaDibatalkan::class)) {
                    $p->pesertaDidik->status->transitionTo(PesertaDibatalkan::class); // K-34
                    $jumlah['peserta_didik']++;
                }
                $jumlah['pendaftaran']++;

                if ($refund) {
                    $jumlah['refund']++;
                    $jumlah['nominal_refund'] += $refund->nominal;
                    $kabar[] = [$p->user, 'Peminatan dibatalkan — refund disiapkan',
                        "Peminatan {$pp->peminatan->nama} ({$pp->periode->nama}) dibatalkan. Pendaftaran {$p->nomor_pendaftaran} berstatus Dibatalkan. "
                        .'Refund '.Format::rupiah($refund->nominal).' disiapkan: lengkapi data rekening Anda di menu Refund.', route('refund.show', $refund)];
                } else {
                    $kabar[] = [$p->user, 'Peminatan dibatalkan',
                        "Peminatan {$pp->peminatan->nama} ({$pp->periode->nama}) dibatalkan. Pendaftaran {$p->nomor_pendaftaran} berstatus Dibatalkan. "
                        .'Tidak ada pembayaran yang perlu dikembalikan.', route('status')];
                }
            }

            $this->audit->catat('batal_peminatan', 'peminatan_periode', $pp->id,
                sebelum: ['status' => 'berjalan', 'npd_terbit' => $npd, 'kuota_min' => $pp->kuota_min],
                sesudah: ['status' => 'dibatalkan', 'dasar' => $dasar] + $jumlah, alasan: $alasan, pelaku: $admin); // AC-18.5
            PeminatanDibatalkan::dispatch($pp);

            return $jumlah['refund'];
        });

        foreach ($kabar as [$user, $judul, $isi, $url]) {
            $this->notifier->kirim($user, 'refund', $judul, $isi, $url); // AC-18.3, setelah commit (A-47)
        }

        return $refund;
    }

    public static function bolehKuotaMinimum(PeminatanPeriode $pp, int $npdTerbit): bool
    {
        $ditutup = $pp->periode->status === 'ditutup' || now()->greaterThanOrEqualTo($pp->periode->tanggal_selesai);

        return $ditutup && $npdTerbit < $pp->kuota_min;
    }

    /**
     * Pratinjau panel "Dampak" HW-41: pendaftar terdampak, refund yang akan dibuat & nominalnya.
     *
     * @return array{pendaftar: int, refund: int, nominal: int}
     */
    public static function dampak(PeminatanPeriode $pp): array
    {
        $ids = Pendaftaran::where('peminatan_periode_id', $pp->id)->whereIn('status', self::STATUS_TERDAMPAK)->pluck('id');
        $bayar = Tagihan::whereIn('pendaftaran_id', $ids)->whereIn('status', ['lunas', 'menunggu_verifikasi'])
            ->whereNotExists(fn ($q) => $q->from('refund_items')->whereColumn('refund_items.tagihan_id', 'tagihans.id'));

        return [
            'pendaftar' => $ids->count(),
            'refund' => (clone $bayar)->distinct()->count('pendaftaran_id'),
            'nominal' => (int) $bayar->sum('nominal_dasar'),
        ];
    }
}
