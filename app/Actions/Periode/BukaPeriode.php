<?php

namespace App\Actions\Periode;

use App\Models\PeriodePendaftaran;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * FR-50, BR-54, AC-25.3 (`periode:buka`, tiap 15 menit; pasangan `periode:tutup`): periode Dijadwalkan yang tanggal mulainya
 * tercapai → Dibuka. Yang tanggal selesainya juga sudah lewat ikut dibuka lalu ditutup `periode:tutup` (Draf dibatalkan di sana).
 * Idempoten (NFR-25): hanya status `dijadwalkan`, diperiksa ulang di dalam kunci baris.
 */
class BukaPeriode
{
    public function __construct(private AuditLogger $audit) {}

    /** @return int jumlah periode yang dibuka */
    public function __invoke(): int
    {
        $ids = PeriodePendaftaran::where('status', 'dijadwalkan')->where('tanggal_mulai', '<=', now())->pluck('id');

        return $ids->sum(fn (int $id) => DB::transaction(function () use ($id) {
            $p = PeriodePendaftaran::whereKey($id)->lockForUpdate()->first();
            if (! $p || $p->status !== 'dijadwalkan' || $p->tanggal_mulai->greaterThan(now())) {
                return 0;
            }
            $p->update(['status' => 'dibuka']);
            $this->audit->catat('buka_periode', 'periode_pendaftaran', $p->id, sebelum: ['status' => 'dijadwalkan'], sesudah: ['status' => 'dibuka']);

            return 1;
        }));
    }
}
