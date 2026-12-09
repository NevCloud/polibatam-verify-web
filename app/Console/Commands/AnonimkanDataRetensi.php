<?php

namespace App\Console\Commands;

use App\Actions\Pendaftaran\AnonimkanRetensi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** NFR-13: terjadwal bulanan (routes/console.php). Setiap eksekusi tercatat di log (NFR-25). */
class AnonimkanDataRetensi extends Command
{
    protected $signature = 'retensi:anonimkan';

    protected $description = 'Menganonimkan data pendaftar berstatus Dibatalkan yang melewati masa retensi';

    public function handle(AnonimkanRetensi $anonimkan): int
    {
        $jumlah = $anonimkan();
        Log::info('retensi:anonimkan selesai', ['dianonimkan' => $jumlah]);
        $this->info("{$jumlah} pendaftaran dianonimkan.");

        return self::SUCCESS;
    }
}
