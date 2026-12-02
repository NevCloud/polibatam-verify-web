<?php

namespace App\Console\Commands;

use App\Models\ArsipPeriode;
use App\Services\AuditLogger;
use App\Services\Notifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** BR-69, NFR-49 (`arsip:periksa-integritas`, bulanan): cocokkan SHA-256 semua arsip Tersedia; tidak cocok → peringatan Super Admin. */
class PeriksaIntegritasArsip extends Command
{
    protected $signature = 'arsip:periksa-integritas';

    protected $description = 'Memeriksa checksum SHA-256 seluruh arsip periode';

    public function handle(Notifier $notifier, AuditLogger $audit): int
    {
        $rusak = 0;
        foreach (ArsipPeriode::with('periode')->where('status', 'tersedia')->get() as $a) {
            $utuh = $a->utuh();
            $a->forceFill(['diperiksa_pada' => now()])->save(); // kolom ini boleh berubah setelah Tersedia (trigger)
            if (! $utuh) {
                $rusak++;
                $audit->catat('periksa_arsip', 'arsip_periode', $a->id, hasil: 'gagal', alasan: 'Checksum SHA-256 tidak cocok atau file hilang');
                $notifier->kirimKePeran(['super_admin'], 'arsip', "Arsip {$a->periode->nama} tidak lolos pemeriksaan integritas",
                    'Checksum SHA-256 tidak cocok atau file hilang. Pulihkan arsip dari backup.', route('admin.arsip-periode.index'));
            }
        }
        Log::info('arsip:periksa-integritas selesai', ['rusak' => $rusak]);
        $this->info("{$rusak} arsip tidak lolos pemeriksaan.");

        return self::SUCCESS;
    }
}
